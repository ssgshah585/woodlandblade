<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Models\TrackingLink;

class AttributionService
{
    private const COOKIE_NAME = 'wb_attr';

    public function recordClickAndResolveDestination(string $slug, Request $request): ?array
    {
        $link = TrackingLink::findActiveBySlug($slug);
        if (!$link) {
            return null;
        }

        $ua = $request->userAgent();
        $isBot = $this->isLikelyBot($ua);
        $isAdminPreview = Session::has('admin_id');

        $ip = $request->ip();
        $secret = (string) config('app.key', 'woodland_blade_secret');
        $visitorHash = hash_hmac('sha256', Session::id() . '|' . $ip, $secret);
        $uaHash = hash('sha256', $ua);

        // Exclude admin previews from corrupting click metrics, mark bots transparently
        if (!$isAdminPreview) {
            Database::insert(
                'INSERT INTO tracking_visits (tracking_link_id, visitor_hash, session_id, referrer, user_agent_hash, is_bot, landed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    (int) $link['id'],
                    $visitorHash,
                    Session::id(),
                    $request->referer(),
                    $uaHash,
                    $isBot ? 1 : 0,
                    gmdate('Y-m-d H:i:s'),
                ]
            );
        }

        // Last-eligible-campaign-click attribution stored in session & signed first-party cookie
        $windowDays = (int) config('app.attribution_window_days', 30);
        $clickTime = gmdate('Y-m-d H:i:s');
        $payload = [
            'tracking_link_id' => (int) $link['id'],
            'campaign_id' => !empty($link['campaign_id']) ? (int) $link['campaign_id'] : null,
            'platform' => (string) $link['platform'],
            'link_slug' => (string) $link['slug'],
            'campaign_name' => (string) ($link['campaign_name'] ?: $link['name']),
            'click_timestamp' => $clickTime,
            'expires_ts' => time() + ($windowDays * 86400),
        ];

        Session::set('wb_attribution', $payload);
        $this->writeSignedCookie($payload, $windowDays);

        // Auto-apply optional coupon if configured on the tracking link
        if (!empty($link['coupon_code'])) {
            $cartService = new CartService();
            $cart = $cartService->getOrCreateCart();
            Database::execute('UPDATE carts SET coupon_code = ? WHERE id = ?', [$link['coupon_code'], $cart['id']]);
        }

        return [
            'link' => $link,
            'destination' => TrackingLink::resolveDestinationUrl($link),
        ];
    }

    public function getCurrentAttribution(): ?array
    {
        $attr = Session::get('wb_attribution');
        if (is_array($attr) && ($attr['expires_ts'] ?? 0) >= time()) {
            return $attr;
        }
        $cookieVal = $_COOKIE[self::COOKIE_NAME] ?? null;
        if (is_string($cookieVal) && str_contains($cookieVal, '.')) {
            [$encoded, $sig] = explode('.', $cookieVal, 2);
            $expected = hash_hmac('sha256', $encoded, (string) config('app.key', 'woodland_blade_secret'));
            if (hash_equals($expected, $sig)) {
                $decoded = json_decode(base64_decode($encoded), true);
                if (is_array($decoded) && ($decoded['expires_ts'] ?? 0) >= time()) {
                    Session::set('wb_attribution', $decoded);
                    return $decoded;
                }
            }
        }
        return null;
    }

    public function attachToOrder(int $orderId): void
    {
        $attr = $this->getCurrentAttribution();
        if (!$attr || empty($attr['tracking_link_id'])) {
            return;
        }
        $windowDays = (int) config('app.attribution_window_days', 30);
        Database::insert(
            'INSERT INTO order_attributions (order_id, tracking_link_id, campaign_id, platform, link_slug_snapshot, campaign_name_snapshot, attribution_model, click_timestamp, attributed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $orderId,
                (int) $attr['tracking_link_id'],
                $attr['campaign_id'] ?: null,
                (string) $attr['platform'],
                (string) $attr['link_slug'],
                (string) $attr['campaign_name'],
                "last_eligible_click_{$windowDays}d",
                (string) $attr['click_timestamp'],
                gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    private function writeSignedCookie(array $payload, int $days): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $encoded = base64_encode(json_encode($payload));
        $sig = hash_hmac('sha256', $encoded, (string) config('app.key', 'woodland_blade_secret'));
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie(self::COOKIE_NAME, $encoded . '.' . $sig, [
            'expires' => time() + ($days * 86400),
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function isLikelyBot(string $ua): bool
    {
        if ($ua === '') {
            return true;
        }
        return (bool) preg_match('/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|whatsapp|pinterest|curl|wget|python|headless/i', $ua);
    }
}

