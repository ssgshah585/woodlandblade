<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Uploader;
use App\Services\SupportAiService;
use App\Services\SupportChatService;

class SupportController
{
    private SupportChatService $chat;
    private SupportAiService $ai;

    public function __construct()
    {
        $this->chat = new SupportChatService();
        $this->ai = new SupportAiService($this->chat);
    }

    public function bootstrap(Request $request): void
    {
        $uuid = trim((string) $request->query('conversation_uuid', ''));
        $lang = 'en';
        $pageUrl = trim((string) $request->query('page', ''));
        $forceNew = $request->query('new', '0') === '1';

        $settings = App::settings();
        $conv = $this->chat->getOrCreateConversation($uuid ?: null, $lang, $pageUrl ?: null, $forceNew);
        $this->chat->markReadByCustomer((int) $conv['id']);

        $messages = $this->chat->getMessages((int) $conv['id'], 0);
        $avail = $this->chat->getAvailabilityStatus($settings);
        $quickActions = $this->chat->defaultQuickActions((string) ($conv['language'] ?? 'en'));

        Response::json([
            'ok' => true,
            'csrf' => Session::csrfToken(),
            'availability' => $avail,
            'config' => [
                'accent' => $settings['support_widget_accent'] ?? '#C4A46A',
                'header_bg' => $settings['support_widget_header_bg'] ?? '#121815',
                'ai_enabled' => ($settings['support_ai_enabled'] ?? '1') === '1',
                'live_enabled' => ($settings['support_live_enabled'] ?? '1') === '1',
                'quick_actions' => $quickActions,
            ],
            'conversation' => $this->formatConversationPublic($conv),
            'messages' => $messages,
        ]);
    }

    public function listHistory(Request $request): void
    {
        $activeUuid = trim((string) $request->query('conversation_uuid', ''));
        $rows = $this->chat->listOwnedConversations($activeUuid ?: null, 20);
        $items = array_map(static function (array $r) use ($activeUuid): array {
            $titleRaw = trim((string) ($r['first_customer_msg'] ?? ''));
            $title = $titleRaw !== ''
                ? mb_strimwidth(preg_replace('/\s+/', ' ', $titleRaw) ?? $titleRaw, 0, 56, '…')
                : 'New Conversation';
            $previewRaw = trim((string) ($r['last_msg_body'] ?? ''));
            $preview = mb_strimwidth(preg_replace('/\s+/', ' ', $previewRaw) ?? $previewRaw, 0, 72, '…');
            $ts = (string) ($r['last_message_at'] ?: $r['created_at']);
            return [
                'uuid' => (string) $r['conversation_uuid'],
                'title' => $title,
                'preview' => $preview,
                'mode' => (string) $r['mode'],
                'status' => (string) $r['status'],
                'is_current' => ($activeUuid !== '' && $r['conversation_uuid'] === $activeUuid),
                'time_label' => $ts !== '' ? substr($ts, 5, 11) . ' UTC' : '',
            ];
        }, $rows);

        Response::json([
            'ok' => true,
            'csrf' => Session::csrfToken(),
            'conversations' => $items,
        ]);
    }

    public function sendMessage(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $body = trim((string) $request->input('message', ''));
        if ($body === '') {
            Response::json(['ok' => false, 'error' => 'Please enter a message.'], 422);
            return;
        }
        if (mb_strlen($body) > 2000) {
            Response::json(['ok' => false, 'error' => 'Message is too long (maximum 2000 characters).'], 422);
            return;
        }

        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false, 'error' => 'Conversation session not found.'], 404);
            return;
        }

        $rateKey = 'msg:' . ($request->ip() ?? '127.0.0.1') . ':' . $conv['visitor_token_hash'];
        if (!$this->chat->checkRateLimit('customer_msg', $rateKey, 25, 180)) {
            Response::json(['ok' => false, 'error' => 'Too many messages sent quickly. Please wait a brief moment.'], 429);
            return;
        }

        if (($conv['status'] ?? 'open') === 'resolved' || ($conv['status'] ?? 'open') === 'closed') {
            Database::execute('UPDATE support_conversations SET status = "open", resolved_at = NULL, updated_at = ? WHERE id = ?', [gmdate('Y-m-d H:i:s'), (int) $conv['id']]);
            $conv['status'] = 'open';
        }

        $custMsg = $this->chat->postMessage(
            (int) $conv['id'],
            'customer',
            $body,
            'text',
            ['language' => $this->ai->resolveLanguage($body, (string) ($conv['language'] ?? 'en'))],
            null,
            $conv['customer_name'] ?: 'You'
        );

        $created = [$custMsg];
        $convFresh = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [(int) $conv['id']]) ?: $conv;

        // Strictly run AI replies ONLY when AI is NOT paused for human takeover and mode allows AI
        if (empty($convFresh['ai_paused']) && ($convFresh['mode'] ?? 'ai') === 'ai') {
            $aiRes = $this->ai->respondToCustomer($convFresh, $body);
            if (!empty($aiRes['messages'])) {
                $created = array_merge($created, $aiRes['messages']);
            }
            $convFresh = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [(int) $conv['id']]) ?: $convFresh;
        }

        Response::json([
            'ok' => true,
            'conversation' => $this->formatConversationPublic($convFresh),
            'messages' => $created,
            'availability' => $this->chat->getAvailabilityStatus(),
        ]);
    }

    public function uploadAttachment(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $caption = trim((string) $request->input('caption', ''));
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false, 'error' => 'Conversation session not found.'], 404);
            return;
        }

        $rateKey = 'up:' . ($request->ip() ?? '127.0.0.1') . ':' . $conv['visitor_token_hash'];
        if (!$this->chat->checkRateLimit('customer_upload', $rateKey, 8, 600)) {
            Response::json(['ok' => false, 'error' => 'Upload limit reached temporarily. Please wait a few minutes.'], 429);
            return;
        }

        $file = $request->file('image');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Response::json(['ok' => false, 'error' => 'Please select a PNG, JPG, or WEBP image file.'], 422);
            return;
        }

        try {
            $uploaded = Uploader::uploadPublicImage($file, 'support', true);
        } catch (\Throwable $e) {
            Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
            return;
        }

        $msg = $this->chat->postMessage(
            (int) $conv['id'],
            'customer',
            $caption !== '' ? $caption : 'Attached reference image for consultation.',
            'image',
            [
                'image_url' => asset($uploaded['file_path']),
                'thumb_url' => asset($uploaded['thumbnail_path']),
                'original_name' => $uploaded['original_name'],
            ],
            null,
            $conv['customer_name'] ?: 'You'
        );

        $created = [$msg];
        $convFresh = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [(int) $conv['id']]) ?: $conv;
        if (empty($convFresh['ai_paused']) && ($convFresh['mode'] ?? 'ai') === 'ai') {
            $lang = ($convFresh['language'] ?? 'en') === 'ur' ? 'ur' : 'en';
            $ackText = $lang === 'ur'
                ? "آپ کی تصویر موصول ہو گئی ہے! اگر آپ اس ڈیزائن پر مبنی کسٹم بلیڈ یا کوٹیشن چاہتے ہیں تو براہ کرم نیچے **لائیو ایجنٹ سے بات کریں** پر کلک کریں۔"
                : "Thank you — I've received your reference image! If you'd like our workshop specialist to review it for a bespoke commission or quote, click **Talk to a Human** below and we will attach it directly.";
            $created[] = $this->chat->postMessage(
                (int) $conv['id'],
                'ai',
                $ackText,
                'handoff',
                ['show_handoff_form' => true, 'language' => $lang],
                null,
                'Woodland AI Chat Support'
            );
        }

        Response::json([
            'ok' => true,
            'conversation' => $this->formatConversationPublic($convFresh),
            'messages' => $created,
        ]);
    }

    public function requestHandoff(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false, 'error' => 'Conversation session not found.'], 404);
            return;
        }

        $name = trim((string) $request->input('name', $conv['customer_name'] ?? ''));
        $email = trim((string) $request->input('email', $conv['customer_email'] ?? ''));
        $phone = trim((string) $request->input('phone', $conv['customer_phone'] ?? ''));
        $issue = trim((string) $request->input('issue', ''));

        if ($name === '' || mb_strlen($name) < 2) {
            Response::json(['ok' => false, 'error' => 'Please provide your name so our support team can address you.'], 422);
            return;
        }
        if ($email === '' && $phone === '') {
            Response::json(['ok' => false, 'error' => 'Please enter your email address or phone/WhatsApp number.'], 422);
            return;
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
            return;
        }

        $updated = $this->chat->requestHumanHandoff($conv, $name, $email, $phone, $issue, $issue ?: 'Customer live support request');
        $messages = $this->chat->getMessages((int) $conv['id'], 0);

        Response::json([
            'ok' => true,
            'conversation' => $this->formatConversationPublic($updated),
            'messages' => $messages,
            'availability' => $this->chat->getAvailabilityStatus(),
        ]);
    }

    public function poll(Request $request): void
    {
        $uuid = trim((string) $request->query('conversation_uuid', ''));
        $afterId = max(0, (int) $request->query('after_id', 0));
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false, 'error' => 'Session expired'], 404);
            return;
        }

        $this->chat->markReadByCustomer((int) $conv['id']);
        $delta = $this->chat->getMessages((int) $conv['id'], $afterId);
        $convFresh = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [(int) $conv['id']]) ?: $conv;

        // Fetch updated read status on customer's recent outgoing messages
        $readIds = Database::fetchAll(
            'SELECT id FROM support_messages WHERE conversation_id = ? AND sender_type = "customer" AND is_read_by_admin = 1 ORDER BY id DESC LIMIT 30',
            [(int) $conv['id']]
        );

        Response::json([
            'ok' => true,
            'conversation' => $this->formatConversationPublic($convFresh),
            'availability' => $this->chat->getAvailabilityStatus(),
            'admin_typing' => $this->chat->isTypingRecent($convFresh['admin_typing_at'] ?? null),
            'messages' => $delta,
            'read_customer_msg_ids' => array_map(static fn ($r) => (int) $r['id'], $readIds),
        ]);
    }

    public function typing(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false], 404);
            return;
        }
        $this->chat->setTyping((int) $conv['id'], 'customer');
        Response::json(['ok' => true]);
    }

    public function setLanguage(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $lang = 'en';
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false], 404);
            return;
        }
        Database::execute('UPDATE support_conversations SET language = ?, updated_at = ? WHERE id = ?', [$lang, gmdate('Y-m-d H:i:s'), (int) $conv['id']]);
        Response::json([
            'ok' => true,
            'language' => $lang,
            'quick_actions' => $this->chat->defaultQuickActions($lang),
        ]);
    }

    public function searchProducts(Request $request): void
    {
        $q = trim((string) $request->query('q', ''));
        $sql = 'SELECT p.id, p.name, p.slug, p.sku, p.selling_price, p.sale_price, p.sale_starts_at, p.sale_ends_at,
                       (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC LIMIT 1) AS image_path
                FROM products p
                WHERE p.is_active = 1 AND p.is_archived = 0';
        $params = [];
        if ($q !== '') {
            $lk = '%' . $q . '%';
            $sql .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.tags LIKE ?)';
            array_push($params, $lk, $lk, $lk);
        }
        $sql .= ' ORDER BY p.is_featured DESC, p.id ASC LIMIT 12';
        $rows = Database::fetchAll($sql, $params);
        $items = array_map(static function ($r) {
            $price = product_effective_price($r);
            return [
                'id' => (int) $r['id'],
                'name' => $r['name'],
                'sku' => $r['sku'],
                'price_formatted' => money($price),
                'url' => url('/product/' . $r['slug']),
                'image' => asset($r['image_path'] ?: 'assets/images/products/hunting-knife.jpg'),
            ];
        }, $rows);
        Response::json(['ok' => true, 'products' => $items]);
    }

    public function shareProduct(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $pid = (int) $request->input('product_id', 0);
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv) {
            Response::json(['ok' => false, 'error' => 'Session not found.'], 404);
            return;
        }
        $card = $this->chat->buildProductSharePayload($pid);
        if (!$card) {
            Response::json(['ok' => false, 'error' => 'Product not found.'], 404);
            return;
        }
        $msg = $this->chat->postMessage(
            (int) $conv['id'],
            'customer',
            'Shared product inquiry: ' . $card['name'] . ' (' . $card['price_formatted'] . ')',
            'product_card',
            ['product' => $card, 'language' => $conv['language'] ?? 'en'],
            null,
            $conv['customer_name'] ?: 'You'
        );
        $created = [$msg];
        if (empty($conv['ai_paused']) && ($conv['mode'] ?? 'ai') === 'ai') {
            $lang = ($conv['language'] ?? 'en') === 'ur' ? 'ur' : 'en';
            $reply = $lang === 'ur'
                ? "**{$card['name']}** (`{$card['sku']}`) کی قیمت **{$card['price_formatted']}** ہے — دستیاب اسٹاک: {$card['available_qty']}۔ کیا آپ اس کے اسٹیل، ہینڈل یا شپنگ کے بارے میں مزید پوچھنا چاہیں گے؟"
                : "**{$card['name']}** (`{$card['sku']}`) is currently **{$card['price_formatted']}** with {$card['available_qty']} piece(s) available in stock. Would you like details on its blade specs, custom sheath, or courier delivery?";
            $created[] = $this->chat->postMessage((int) $conv['id'], 'ai', $reply, 'text', ['language' => $lang], null, 'Woodland AI Chat Support');
        }
        Response::json(['ok' => true, 'messages' => $created]);
    }

    public function submitRating(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $score = (int) $request->input('score', 0);
        $comment = substr(trim((string) $request->input('comment', '')), 0, 480);
        $conv = $this->chat->findOwnedConversation($uuid);
        if (!$conv || $score < 1 || $score > 5) {
            Response::json(['ok' => false, 'error' => 'Please select a rating between 1 and 5 stars.'], 422);
            return;
        }
        Database::execute(
            'UPDATE support_conversations SET rating_score = ?, rating_comment = ?, updated_at = ? WHERE id = ?',
            [$score, $comment ?: null, gmdate('Y-m-d H:i:s'), (int) $conv['id']]
        );
        Response::json(['ok' => true, 'rating_score' => $score]);
    }

    public function resetConversation(Request $request): void
    {
        $uuid = trim((string) $request->input('conversation_uuid', ''));
        $existing = $uuid !== '' ? $this->chat->findOwnedConversation($uuid) : null;
        if ($existing && !in_array($existing['status'], ['resolved', 'closed'], true)) {
            $byAi = ($existing['mode'] ?? 'ai') === 'ai';
            $this->chat->resolveConversation((int) $existing['id'], 'closed', $byAi);
        }
        $lang = $request->input('lang', 'en') === 'ur' ? 'ur' : 'en';
        $fresh = $this->chat->getOrCreateConversation(null, $lang, null, true);
        Response::json([
            'ok' => true,
            'conversation' => $this->formatConversationPublic($fresh),
            'messages' => $this->chat->getMessages((int) $fresh['id'], 0),
            'quick_actions' => $this->chat->defaultQuickActions($lang),
        ]);
    }

    private function formatConversationPublic(array $conv): array
    {
        return [
            'uuid' => (string) $conv['conversation_uuid'],
            'mode' => (string) $conv['mode'],
            'status' => (string) $conv['status'],
            'language' => (string) $conv['language'],
            'ai_paused' => !empty($conv['ai_paused']),
            'customer_name' => (string) ($conv['customer_name'] ?? ''),
            'customer_email' => (string) ($conv['customer_email'] ?? ''),
            'customer_phone' => (string) ($conv['customer_phone'] ?? ''),
            'rating_score' => $conv['rating_score'] !== null ? (int) $conv['rating_score'] : null,
        ];
    }
}
