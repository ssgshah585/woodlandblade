<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;

class BannerController
{
    public function index(Request $request): void
    {
        $banners = Database::fetchAll('SELECT * FROM announcement_banners ORDER BY display_order ASC, id DESC');
        $editId = (int) $request->query('edit', 0);
        $editBanner = null;
        if ($editId > 0) {
            $editBanner = Database::fetchOne('SELECT * FROM announcement_banners WHERE id = ? LIMIT 1', [$editId]);
        }
        $promoSections = Database::fetchAll("SELECT * FROM homepage_sections WHERE section_key IN ('hero', 'promo_banner') ORDER BY display_order ASC");

        Response::html(View::render('admin/marketing/banners', [
            'pageTitle' => 'Animated Sale & Header Banners | Woodland Blade Admin',
            'activeNav' => 'banners',
            'banners' => $banners,
            'editBanner' => $editBanner,
            'promoSections' => $promoSections,
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $this->saveBanner(null, $request);
        Session::flash('success', 'Animated announcement banner published.');
        Response::redirect('/admin/marketing/banners');
    }

    public function update(Request $request, array $params): void
    {
        $this->saveBanner((int) ($params['id'] ?? 0), $request);
        Session::flash('success', 'Announcement banner updated.');
        Response::redirect('/admin/marketing/banners');
    }

    public function toggle(Request $request, array $params): void
    {
        Database::execute('UPDATE announcement_banners SET is_active = 1 - is_active WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('success', 'Banner activation toggled.');
        Response::redirect('/admin/marketing/banners');
    }

    public function delete(Request $request, array $params): void
    {
        Database::execute('DELETE FROM announcement_banners WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Banner deleted.');
        Response::redirect('/admin/marketing/banners');
    }

    private function saveBanner(?int $id, Request $request): void
    {
        $rawMessages = trim((string) $request->input('messages_text', ''));
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawMessages) ?: [])));
        if (empty($lines)) {
            $lines = ['PREMIUM DAMASCUS STEEL COLLECTION'];
        }
        $data = [
            trim((string) $request->input('title', 'Storefront Announcement')),
            json_encode($lines, JSON_UNESCAPED_UNICODE),
            trim((string) $request->input('separator_symbol', '•')) ?: '•',
            Security::isSafeHexColor($request->input('text_color'), '#F2EDE4'),
            Security::isSafeHexColor($request->input('bg_color'), '#183A2C'),
            max(10, min(24, (int) $request->input('font_size_px', 12))),
            in_array($request->input('font_weight', '600'), ['400', '500', '600', '700'], true) ? $request->input('font_weight') : '600',
            max(15, min(300, (int) $request->input('scroll_speed_pps', 65))),
            $request->input('scroll_direction', 'left') === 'right' ? 'right' : 'left',
            !empty($request->input('pause_on_hover')) ? 1 : 0,
            in_array($request->input('position', 'below_hero'), ['above_header', 'below_hero', 'both'], true) ? $request->input('position') : 'below_hero',
            in_array($request->input('link_type', 'none'), ['none', 'shop', 'custom'], true) ? $request->input('link_type') : 'none',
            trim((string) $request->input('link_target', '')) ?: null,
            !empty($request->input('starts_at')) ? str_replace('T', ' ', (string) $request->input('starts_at')) : null,
            !empty($request->input('ends_at')) ? str_replace('T', ' ', (string) $request->input('ends_at')) : null,
            !empty($request->input('is_active')) ? 1 : 0,
            (int) $request->input('display_order', 0),
            gmdate('Y-m-d H:i:s'),
        ];

        if ($id) {
            Database::execute(
                'UPDATE announcement_banners SET title=?, messages_json=?, separator_symbol=?, text_color=?, bg_color=?, font_size_px=?, font_weight=?, scroll_speed_pps=?, scroll_direction=?, pause_on_hover=?, position=?, link_type=?, link_target=?, starts_at=?, ends_at=?, is_active=?, display_order=?, updated_at=? WHERE id=?',
                array_merge($data, [$id])
            );
        } else {
            Database::insert(
                'INSERT INTO announcement_banners (title, messages_json, separator_symbol, text_color, bg_color, font_size_px, font_weight, scroll_speed_pps, scroll_direction, pause_on_hover, position, link_type, link_target, starts_at, ends_at, is_active, display_order, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                $data
            );
        }
    }
}

