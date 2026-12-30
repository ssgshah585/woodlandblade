<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Models\Setting;
use App\Services\SupportAiService;
use App\Services\SupportChatService;

class SupportController
{
    private SupportChatService $chat;

    public function __construct()
    {
        $this->chat = new SupportChatService();
    }

    public function index(Request $request): void
    {
        $this->chat->touchAdminHeartbeat();

        $tab = trim((string) $request->query('tab', 'all'));
        $search = trim((string) $request->query('q', ''));
        $priorityFilter = trim((string) $request->query('priority', ''));
        $selectedId = (int) $request->query('id', 0);

        $conversations = $this->queryConversationList($tab, $search, $priorityFilter);

        if ($selectedId === 0 && !empty($conversations)) {
            $selectedId = (int) $conversations[0]['id'];
        }

        $activeConv = null;
        $messages = [];
        $notes = [];
        $relatedOrders = [];
        $pastInquiries = [];

        if ($selectedId > 0) {
            $activeConv = Database::fetchOne(
                'SELECT sc.*, a.full_name AS assigned_admin_name
                 FROM support_conversations sc
                 LEFT JOIN admins a ON a.id = sc.assigned_admin_id
                 WHERE sc.id = ? LIMIT 1',
                [$selectedId]
            );
            if ($activeConv) {
                $messages = $this->chat->getMessages($selectedId, 0);
                $notes = Database::fetchAll(
                    'SELECT n.*, a.full_name AS admin_name
                     FROM support_internal_notes n
                     LEFT JOIN admins a ON a.id = n.admin_id
                     WHERE n.conversation_id = ? ORDER BY n.id DESC',
                    [$selectedId]
                );

                // Authorized related customer orders & previous contact inquiries
                if (!empty($activeConv['customer_id'])) {
                    $relatedOrders = Database::fetchAll(
                        'SELECT id, order_number, grand_total, currency_code, order_status, payment_status, created_at
                         FROM orders WHERE customer_id = ? ORDER BY id DESC LIMIT 6',
                        [(int) $activeConv['customer_id']]
                    );
                } elseif (!empty($activeConv['customer_email'])) {
                    $relatedOrders = Database::fetchAll(
                        'SELECT id, order_number, grand_total, currency_code, order_status, payment_status, created_at
                         FROM orders WHERE LOWER(guest_email) = LOWER(?) ORDER BY id DESC LIMIT 6',
                        [(string) $activeConv['customer_email']]
                    );
                }

                if (!empty($activeConv['customer_email'])) {
                    $pastInquiries = Database::fetchAll(
                        'SELECT id, subject, status, created_at FROM contact_inquiries WHERE LOWER(email) = LOWER(?) ORDER BY id DESC LIMIT 5',
                        [(string) $activeConv['customer_email']]
                    );
                }
            }
        }

        $quickReplies = Database::fetchAll('SELECT * FROM support_quick_replies WHERE is_active = 1 ORDER BY title ASC');
        $shareableProducts = Database::fetchAll(
            'SELECT id, name, sku, selling_price, sale_price, sale_starts_at, sale_ends_at FROM products WHERE is_active = 1 AND is_archived = 0 ORDER BY is_featured DESC, name ASC LIMIT 40'
        );

        Response::html(View::render('admin/support/index', [
            'pageTitle' => 'Customer Support & Live Chat | Woodland Blade Admin',
            'activeNav' => 'support_inbox',
            'analytics' => $this->chat->getDashboardAnalytics(),
            'availability' => $this->chat->getAvailabilityStatus(),
            'conversations' => $conversations,
            'activeConv' => $activeConv,
            'messages' => $messages,
            'notes' => $notes,
            'relatedOrders' => $relatedOrders,
            'pastInquiries' => $pastInquiries,
            'quickReplies' => $quickReplies,
            'shareableProducts' => $shareableProducts,
            'filters' => ['tab' => $tab, 'q' => $search, 'priority' => $priorityFilter],
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    private function queryConversationList(string $tab, string $search, string $priority): array
    {
        $where = ['(NULLIF(TRIM(sc.customer_name), "") IS NOT NULL OR EXISTS
            (SELECT 1 FROM support_messages m WHERE m.conversation_id = sc.id AND m.sender_type = "customer"))'];
        $params = [];

        if ($tab === 'ai') {
            $where[] = 'sc.mode = "ai" AND sc.status IN ("open","resolved")';
        } elseif ($tab === 'live') {
            $where[] = 'sc.mode IN ("human_active","human_pending") AND sc.status != "resolved"';
        } elseif ($tab === 'pending') {
            $where[] = '(sc.status = "pending_human" OR sc.mode = "offline_message")';
        } elseif ($tab === 'resolved') {
            $where[] = 'sc.status IN ("resolved","closed")';
        }

        if (in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
            $where[] = 'sc.priority = ?';
            $params[] = $priority;
        }
        if ($search !== '') {
            $lk = '%' . $search . '%';
            $where[] = '(sc.customer_name LIKE ? OR sc.customer_email LIKE ? OR sc.subject LIKE ? OR sc.conversation_uuid LIKE ?)';
            array_push($params, $lk, $lk, $lk, $lk);
        }

        return Database::fetchAll(
            'SELECT sc.*,
                    (SELECT COUNT(*) FROM support_messages sm WHERE sm.conversation_id = sc.id AND sm.sender_type = "customer" AND sm.is_read_by_admin = 0) AS unread_count,
                    (SELECT body FROM support_messages sm WHERE sm.conversation_id = sc.id ORDER BY sm.id DESC LIMIT 1) AS last_preview
             FROM support_conversations sc
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY (sc.status = "pending_human") DESC, sc.last_message_at DESC, sc.id DESC
             LIMIT 60',
            $params
        );
    }

    public function poll(Request $request): void
    {
        $this->chat->touchAdminHeartbeat();
        $convId = (int) $request->query('conversation_id', 0);
        $afterId = max(0, (int) $request->query('after_id', 0));
        $tab = trim((string) $request->query('tab', 'all'));

        $delta = [];
        $custTyping = false;
        $conv = null;
        $readCustomerByAdminIds = [];

        if ($convId > 0) {
            $conv = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ? LIMIT 1', [$convId]);
            if ($conv) {
                $delta = $this->chat->getMessages($convId, $afterId);
                $custTyping = $this->chat->isTypingRecent($conv['customer_typing_at'] ?? null);
                $readRows = Database::fetchAll(
                    'SELECT id FROM support_messages WHERE conversation_id = ? AND sender_type = "admin" AND is_read_by_customer = 1 ORDER BY id DESC LIMIT 30',
                    [$convId]
                );
                $readCustomerByAdminIds = array_map(static fn ($r) => (int) $r['id'], $readRows);
            }
        }

        Response::json([
            'ok' => true,
            'availability' => $this->chat->getAvailabilityStatus(),
            'notifications' => $this->chat->getAdminNotificationSummary(),
            'conversations' => $this->queryConversationList($tab, '', ''),
            'active_conv' => $conv ? [
                'id' => (int) $conv['id'],
                'mode' => $conv['mode'],
                'status' => $conv['status'],
                'ai_paused' => !empty($conv['ai_paused']),
                'priority' => $conv['priority'],
            ] : null,
            'customer_typing' => $custTyping,
            'messages' => $delta,
            'read_admin_msg_ids' => $readCustomerByAdminIds,
        ]);
    }

    public function notifications(Request $request): void
    {
        $this->chat->touchAdminHeartbeat();
        Response::json([
            'ok' => true,
            'csrf' => csrf_token(),
            'notifications' => $this->chat->getAdminNotificationSummary(),
        ]);
    }

    public function csrfToken(Request $request): void
    {
        Response::json(['ok' => true, 'csrf' => csrf_token()]);
    }

    public function setPresence(Request $request): void
    {
        $mode = strtolower(trim((string) $request->input('presence_mode', 'auto')));
        if (!in_array($mode, ['auto', 'online', 'busy', 'offline'], true)) {
            $mode = 'auto';
        }
        Setting::set('support_presence_mode', $mode, 'support', 'string');
        $this->chat->touchAdminHeartbeat();
        Security::auditLog((int) Session::get('admin_id'), 'support.presence_changed', 'settings', null, null, ['mode' => $mode]);
        if ($request->isAjax()) {
            Response::json(['ok' => true, 'availability' => $this->chat->getAvailabilityStatus()]);
            return;
        }
        Session::flash('success', 'Support team availability set to: ' . ucfirst($mode));
        Response::redirect($request->referer() ?: '/admin/support');
    }

    public function joinConversation(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $conv = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ? LIMIT 1', [$id]);
        if (!$conv) {
            Response::notFound();
            return;
        }
        $admin = Session::get('admin_user') ?? ['id' => Session::get('admin_id'), 'full_name' => 'Support Specialist'];
        $this->chat->adminJoin($id, $admin);
        Security::auditLog((int) Session::get('admin_id'), 'support.joined', 'support_conversation', $id);
        if ($request->isAjax()) {
            Response::json(['ok' => true, 'messages' => $this->chat->getMessages($id, 0)]);
            return;
        }
        Session::flash('success', 'Joined live conversation. AI automated replies paused cleanly.');
        Response::redirect('/admin/support?id=' . $id);
    }

    public function reply(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $conv = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ? LIMIT 1', [$id]);
        if (!$conv) {
            Response::json(['ok' => false, 'error' => 'Conversation not found.'], 404);
            return;
        }

        $admin = Session::get('admin_user') ?? ['id' => Session::get('admin_id'), 'full_name' => 'Support Specialist'];
        $productId = (int) $request->input('product_id', 0);
        $body = trim((string) $request->input('message', ''));

        // Whenever an admin replies directly, ensure AI pauses cleanly and live human mode is active
        if (empty($conv['ai_paused']) || ($conv['mode'] ?? '') !== 'human_active') {
            Database::execute(
                'UPDATE support_conversations SET assigned_admin_id = COALESCE(assigned_admin_id, ?), ai_paused = 1, mode = "human_active", status = "open", updated_at = ? WHERE id = ?',
                [(int) ($admin['id'] ?? 0), gmdate('Y-m-d H:i:s'), $id]
            );
        }

        $created = [];
        if ($productId > 0) {
            $card = $this->chat->buildProductSharePayload($productId);
            if ($card) {
                $created[] = $this->chat->postMessage(
                    $id,
                    'admin',
                    ($body !== '' ? $body . "\n" : '') . $card['name'] . ' — ' . $card['price_formatted'],
                    'product_card',
                    ['product' => $card],
                    (int) ($admin['id'] ?? 0),
                    (string) ($admin['full_name'] ?? 'Specialist')
                );
            }
        } elseif ($body !== '') {
            $created[] = $this->chat->postMessage(
                $id,
                'admin',
                $body,
                'text',
                ['language' => $conv['language'] ?? 'en'],
                (int) ($admin['id'] ?? 0),
                (string) ($admin['full_name'] ?? 'Specialist')
            );
        } else {
            Response::json(['ok' => false, 'error' => 'Reply cannot be empty.'], 422);
            return;
        }

        if ($request->isAjax()) {
            Response::json(['ok' => true, 'messages' => $created]);
            return;
        }
        Response::redirect('/admin/support?id=' . $id);
    }

    public function typing(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id > 0) {
            $this->chat->setTyping($id, 'admin');
        }
        Response::json(['ok' => true]);
    }

    public function toggleAi(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $conv = Database::fetchOne('SELECT * FROM support_conversations WHERE id = ? LIMIT 1', [$id]);
        if (!$conv) {
            Response::notFound();
            return;
        }
        $admin = Session::get('admin_user') ?? ['id' => Session::get('admin_id'), 'full_name' => 'Admin'];
        $nextPaused = empty($conv['ai_paused']);
        $this->chat->setAiPaused($id, $nextPaused, $admin);
        Session::flash('info', $nextPaused ? 'AI responses paused for this conversation.' : 'AI chat support reactivated for this conversation.');
        Response::redirect('/admin/support?id=' . $id);
    }

    public function moderate(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        $action = $request->input('action');
        $message = (int) $request->input('message_id', 0);
        if ($action === 'read') {
            Database::execute('UPDATE support_messages SET is_read_by_admin = 1, read_by_admin_at = COALESCE(read_by_admin_at, ?)
                WHERE conversation_id = ? AND sender_type = "customer" AND id <= ? AND is_read_by_admin = 0',
                [gmdate('Y-m-d H:i:s'), $id, (int) $request->input('through', 0)]);
            Session::flash('success', 'Messages marked as read.');
        } elseif ($action === 'delete_message' && $message > 0) {
            Database::execute('DELETE FROM support_messages WHERE conversation_id = ? AND id = ?', [$id, $message]);
            Session::flash('success', 'Message deleted.');
        } elseif ($action === 'delete_chat') {
            Database::execute('DELETE FROM support_conversations WHERE id = ?', [$id]);
            Session::flash('success', 'Conversation deleted.');
            Response::redirect('/admin/support');
        }
        Response::redirect('/admin/support?id=' . $id);
    }

    public function updateStatus(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $status = trim((string) $request->input('status', ''));
        $priority = trim((string) $request->input('priority', ''));

        if (in_array($status, ['open', 'pending_human', 'resolved', 'closed'], true)) {
            $this->chat->resolveConversation($id, $status, false);
        }
        if (in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
            Database::execute('UPDATE support_conversations SET priority = ?, updated_at = ? WHERE id = ?', [$priority, gmdate('Y-m-d H:i:s'), $id]);
        }

        Security::auditLog((int) Session::get('admin_id'), 'support.status_updated', 'support_conversation', $id, null, ['status' => $status, 'priority' => $priority]);
        Session::flash('success', 'Conversation status & priority updated.');
        Response::redirect('/admin/support?id=' . $id);
    }

    public function addNote(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $note = trim((string) $request->input('note_body', ''));
        if ($note !== '') {
            Database::insert(
                'INSERT INTO support_internal_notes (conversation_id, admin_id, note_body, created_at) VALUES (?, ?, ?, ?)',
                [$id, (int) Session::get('admin_id'), $note, gmdate('Y-m-d H:i:s')]
            );
            Session::flash('success', 'Internal admin note recorded.');
        }
        Response::redirect('/admin/support?id=' . $id);
    }

    public function settings(Request $request): void
    {
        $settings = App::settings();
        $faqs = Database::fetchAll('SELECT * FROM support_faqs ORDER BY display_order ASC, id ASC');
        $docs = Database::fetchAll('SELECT * FROM support_knowledge_docs ORDER BY id DESC');
        $quickReplies = Database::fetchAll('SELECT * FROM support_quick_replies ORDER BY title ASC');
        $hasApiKey = Security::decryptSecret((string) ($settings['support_ai_api_key_enc'] ?? '')) !== '';

        Response::html(View::render('admin/support/settings', [
            'pageTitle' => 'Chatbot & Live Support Settings | Woodland Blade Admin',
            'activeNav' => 'support_settings',
            'settings' => $settings,
            'faqs' => $faqs,
            'docs' => $docs,
            'quickReplies' => $quickReplies,
            'hasApiKey' => $hasApiKey,
        ], 'layouts/admin'));
    }

    public function saveSettings(Request $request): void
    {
        $provider = strtolower(trim((string) $request->input('support_ai_provider', 'builtin_rag')));
        if (!in_array($provider, ['builtin_rag', 'openai', 'gemini', 'anthropic'], true)) {
            $provider = 'builtin_rag';
        }
        $rawApiKey = trim((string) $request->input('support_ai_api_key', ''));
        if ($provider === 'builtin_rag' && $rawApiKey !== '' && empty($request->input('clear_ai_api_key'))) {
            $inferred = SupportAiService::detectProviderFromApiKey($rawApiKey);
            if ($inferred !== null) {
                $provider = $inferred;
            }
        }
        $escRules = array_values(array_intersect(
            (array) $request->input('escalation_rules', []),
            ['human_request', 'custom_quote', 'wholesale_negotiation', 'order_issue', 'complaint', 'low_confidence']
        ));

        $pairs = [
            'support_ai_enabled' => !empty($request->input('support_ai_enabled')) ? '1' : '0',
            'support_live_enabled' => !empty($request->input('support_live_enabled')) ? '1' : '0',
            'support_presence_mode' => in_array($request->input('support_presence_mode'), ['auto', 'online', 'busy', 'offline'], true) ? $request->input('support_presence_mode') : 'auto',
            'support_work_start' => preg_match('/^\d{2}:\d{2}$/', (string) $request->input('support_work_start', '08:00')) ? $request->input('support_work_start') : '08:00',
            'support_work_end' => preg_match('/^\d{2}:\d{2}$/', (string) $request->input('support_work_end', '20:00')) ? $request->input('support_work_end') : '20:00',
            'support_work_days' => preg_replace('/[^0-9,]/', '', (string) $request->input('support_work_days', '1,2,3,4,5,6')) ?: '1,2,3,4,5,6',
            'support_welcome_en' => trim((string) $request->input('support_welcome_en', '')),
            'support_handoff_message_en' => trim((string) $request->input('support_handoff_message_en', '')),
            'support_offline_message_en' => trim((string) $request->input('support_offline_message_en', '')),
            'support_widget_accent' => Security::isSafeHexColor((string) $request->input('support_widget_accent', '#C4A46A'), '#C4A46A'),
            'support_widget_header_bg' => Security::isSafeHexColor((string) $request->input('support_widget_header_bg', '#121815'), '#121815'),
            'support_email_alerts' => !empty($request->input('support_email_alerts')) ? '1' : '0',
            'support_retention_days' => (string) max(7, min(730, (int) $request->input('support_retention_days', 180))),
            'support_escalation_rules' => implode(',', $escRules),
            'support_ai_provider' => $provider,
            'support_ai_model' => SupportAiService::normalizeModelForProvider($provider, (string) $request->input('support_ai_model', '')),
        ];

        if (!empty($request->input('clear_ai_api_key'))) {
            $pairs['support_ai_api_key_enc'] = '';
        } elseif ($rawApiKey !== '') {
            $pairs['support_ai_api_key_enc'] = Security::encryptSecret($rawApiKey);
        }

        Setting::setMany($pairs, 'support');
        Security::auditLog((int) Session::get('admin_id'), 'support.settings_saved', 'settings', null, null, ['provider' => $provider, 'model' => $pairs['support_ai_model']]);
        Session::flash('success', 'Customer support, AI chatbot & appearance settings updated.');
        Response::redirect('/admin/support/settings');
    }

    public function testAiConnection(Request $request): void
    {
        $provider = strtolower(trim((string) $request->input('provider', 'gemini')));
        if (!in_array($provider, ['builtin_rag', 'openai', 'gemini', 'anthropic'], true)) {
            $provider = 'builtin_rag';
        }
        $model = trim((string) $request->input('model', ''));
        $rawKey = trim((string) $request->input('api_key', ''));
        if ($rawKey === '') {
            $settings = App::settings();
            $rawKey = Security::decryptSecret((string) ($settings['support_ai_api_key_enc'] ?? ''));
        }
        if ($provider === 'builtin_rag' && $rawKey !== '') {
            $inferred = SupportAiService::detectProviderFromApiKey($rawKey);
            if ($inferred !== null) {
                $provider = $inferred;
            }
        }

        $ai = new SupportAiService($this->chat);
        $res = $ai->testConnection($provider, $model, $rawKey);
        $res['provider'] = $provider;
        Response::json($res, !empty($res['ok']) ? 200 : 422);
    }

    public function saveFaq(Request $request): void
    {
        $id = (int) $request->input('id', 0);
        $qEn = trim((string) $request->input('question_en', ''));
        $aEn = trim((string) $request->input('answer_en', ''));
        if ($qEn === '' || $aEn === '') {
            Session::flash('error', 'English question and answer are required.');
            Response::redirect('/admin/support/settings');
            return;
        }
        $data = [
            $qEn,
            trim((string) $request->input('question_ur', '')) ?: null,
            trim((string) $request->input('keywords', '')) ?: null,
            $aEn,
            trim((string) $request->input('answer_ur', '')) ?: null,
            trim((string) $request->input('category', 'General')) ?: 'General',
            (int) $request->input('display_order', 0),
            !empty($request->input('is_active')) ? 1 : 0,
            gmdate('Y-m-d H:i:s'),
        ];
        if ($id > 0) {
            $data[] = $id;
            Database::execute(
                'UPDATE support_faqs SET question_en=?, question_ur=?, keywords=?, answer_en=?, answer_ur=?, category=?, display_order=?, is_active=?, updated_at=? WHERE id=?',
                $data
            );
            Session::flash('success', 'FAQ updated in AI knowledge base.');
        } else {
            Database::insert(
                'INSERT INTO support_faqs (question_en, question_ur, keywords, answer_en, answer_ur, category, display_order, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),?)',
                $data
            );
            Session::flash('success', 'FAQ added to AI knowledge base.');
        }
        Response::redirect('/admin/support/settings');
    }

    public function deleteFaq(Request $request, array $params): void
    {
        Database::execute('DELETE FROM support_faqs WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'FAQ removed from chatbot knowledge base.');
        Response::redirect('/admin/support/settings');
    }

    public function saveDoc(Request $request): void
    {
        $id = (int) $request->input('id', 0);
        $title = trim((string) $request->input('title', ''));
        $content = trim((string) $request->input('content', ''));
        if ($title === '' || $content === '') {
            Session::flash('error', 'Knowledge article title and content are required.');
            Response::redirect('/admin/support/settings');
            return;
        }
        $adminId = (int) Session::get('admin_id');
        if ($id > 0) {
            Database::execute(
                'UPDATE support_knowledge_docs SET title=?, topic=?, content=?, is_active=?, updated_by_admin_id=?, updated_at=? WHERE id=?',
                [$title, trim((string) $request->input('topic', 'Policy')) ?: 'Policy', $content, !empty($request->input('is_active')) ? 1 : 0, $adminId, gmdate('Y-m-d H:i:s'), $id]
            );
            Session::flash('success', 'Knowledge base document updated.');
        } else {
            Database::insert(
                'INSERT INTO support_knowledge_docs (title, topic, content, is_active, updated_by_admin_id, created_at, updated_at) VALUES (?,?,?,?,?,?,?)',
                [$title, trim((string) $request->input('topic', 'Policy')) ?: 'Policy', $content, !empty($request->input('is_active')) ? 1 : 0, $adminId, gmdate('Y-m-d H:i:s'), gmdate('Y-m-d H:i:s')]
            );
            Session::flash('success', 'Approved business document added to AI knowledge.');
        }
        Response::redirect('/admin/support/settings');
    }

    public function deleteDoc(Request $request, array $params): void
    {
        Database::execute('DELETE FROM support_knowledge_docs WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Knowledge document removed.');
        Response::redirect('/admin/support/settings');
    }

    public function saveQuickReply(Request $request): void
    {
        $title = trim((string) $request->input('title', ''));
        $body = trim((string) $request->input('body', ''));
        if ($title === '' || $body === '') {
            Session::flash('error', 'Quick reply title and message body are required.');
            Response::redirect('/admin/support/settings');
            return;
        }
        Database::insert(
            'INSERT INTO support_quick_replies (title, shortcut, body, category, is_active, created_at) VALUES (?, ?, ?, ?, 1, ?)',
            [$title, trim((string) $request->input('shortcut', '')) ?: null, $body, trim((string) $request->input('category', 'Support')) ?: 'Support', gmdate('Y-m-d H:i:s')]
        );
        Session::flash('success', 'Quick reply template added.');
        Response::redirect('/admin/support/settings');
    }

    public function deleteQuickReply(Request $request, array $params): void
    {
        Database::execute('DELETE FROM support_quick_replies WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Quick reply removed.');
        Response::redirect('/admin/support/settings');
    }

    public function purgeOldConversations(Request $request): void
    {
        $days = (int) (App::settings()['support_retention_days'] ?? 180);
        $removed = $this->chat->purgeExpiredConversations($days);
        Security::auditLog((int) Session::get('admin_id'), 'support.retention_purged', 'support_conversations', null, null, ['deleted' => $removed, 'days' => $days]);
        Session::flash('success', "Cleaned {$removed} expired closed conversation(s) older than {$days} days.");
        Response::redirect('/admin/support/settings');
    }
}
