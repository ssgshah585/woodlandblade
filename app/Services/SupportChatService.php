<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Core\Session;

class SupportChatService
{
    public const COOKIE_NAME = 'wb_sup_vid';

    /**
     * Resolve or mint a signed visitor token bound to this browser/session so customers
     * only ever access their own support threads.
     */
    public function getVisitorTokenHash(): string
    {
        $raw = (string) Session::get('support_visitor_raw', '');
        if ($raw === '' && !empty($_COOKIE[self::COOKIE_NAME])) {
            $cookieVal = (string) $_COOKIE[self::COOKIE_NAME];
            if ($this->verifySignedVisitorToken($cookieVal)) {
                $raw = explode('.', $cookieVal, 2)[0];
                Session::set('support_visitor_raw', $raw);
            }
        }

        if ($raw === '') {
            $raw = bin2hex(random_bytes(20));
            Session::set('support_visitor_raw', $raw);
            $signed = $this->signVisitorToken($raw);
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                setcookie(self::COOKIE_NAME, $signed, [
                    'expires' => time() + (86400 * 180),
                    'path' => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                    'secure' => is_https_request(),
                ]);
            }
        }

        return hash('sha256', 'wb-vis:' . $raw);
    }

    private function signVisitorToken(string $raw): string
    {
        $secret = (string) config('app.key', 'woodland-blade-support');
        return $raw . '.' . hash_hmac('sha256', $raw, $secret);
    }

    private function verifySignedVisitorToken(string $token): bool
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || !preg_match('/^[a-f0-9]{40}$/', $parts[0])) {
            return false;
        }
        $secret = (string) config('app.key', 'woodland-blade-support');
        return hash_equals(hash_hmac('sha256', $parts[0], $secret), $parts[1]);
    }

    public function checkRateLimit(string $actionType, string $rateKey, int $maxAttempts = 30, int $windowSeconds = 300): bool
    {
        $hashed = hash('sha256', $rateKey);
        $cutoff = gmdate('Y-m-d H:i:s', time() - $windowSeconds);
        try {
            // Opportunistic old-row cleanup
            if (random_int(1, 20) === 1) {
                Database::execute('DELETE FROM support_rate_limits WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]);
            }
            $cnt = (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM support_rate_limits WHERE rate_key = ? AND action_type = ? AND created_at >= ?',
                [$hashed, $actionType, $cutoff]
            );
            if ($cnt >= $maxAttempts) {
                return false;
            }
            Database::insert(
                'INSERT INTO support_rate_limits (rate_key, action_type, created_at) VALUES (?, ?, ?)',
                [$hashed, $actionType, gmdate('Y-m-d H:i:s')]
            );
        } catch (\Throwable) {
            return true;
        }
        return true;
    }

    public function getAvailabilityStatus(?array $settings = null): array
    {
        $settings ??= App::settings();
        $liveEnabled = ($settings['support_live_enabled'] ?? '1') === '1';
        $aiEnabled = ($settings['support_ai_enabled'] ?? '1') === '1';
        if (!$liveEnabled) {
            return [
                'status' => 'offline',
                'label' => $aiEnabled ? 'AI Assistant Online · Live Agents Offline' : 'Support Messaging Offline',
                'ai_enabled' => $aiEnabled,
                'live_enabled' => false,
            ];
        }

        $mode = strtolower((string) ($settings['support_presence_mode'] ?? 'auto'));
        if (in_array($mode, ['online', 'busy', 'offline'], true)) {
            $labels = [
                'online' => 'Live Specialists Online',
                'busy' => 'High Volume · Specialists Busy',
                'offline' => 'Specialists Away · Leave Message',
            ];
            return [
                'status' => $mode,
                'label' => $labels[$mode],
                'ai_enabled' => $aiEnabled,
                'live_enabled' => $mode !== 'offline',
            ];
        }

        // Auto schedule + live admin heartbeat check
        $lastBeat = (string) ($settings['support_admin_last_heartbeat_at'] ?? '');
        $recentAdminActive = $lastBeat !== '' && (strtotime($lastBeat . ' UTC') ?: 0) >= (time() - 120);

        $tzName = (string) config('app.display_timezone', 'America/New_York');
        try {
            $dt = new \DateTimeImmutable('now', new \DateTimeZone($tzName));
        } catch (\Throwable) {
            $dt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        }
        $dayNum = (int) $dt->format('N'); // 1=Mon .. 7=Sun
        $hm = $dt->format('H:i');

        $allowedDays = array_filter(array_map('intval', explode(',', (string) ($settings['support_work_days'] ?? '1,2,3,4,5,6'))));
        $start = (string) ($settings['support_work_start'] ?? '08:00');
        $end = (string) ($settings['support_work_end'] ?? '20:00');
        $inSchedule = in_array($dayNum, $allowedDays, true) && $hm >= $start && $hm <= $end;

        $status = ($recentAdminActive || $inSchedule) ? 'online' : 'offline';
        return [
            'status' => $status,
            'label' => $status === 'online' ? 'Online · 24/7 AI + Atelier Desk' : 'Away · AI Active / Leave Offline Note',
            'ai_enabled' => $aiEnabled,
            'live_enabled' => true,
            'schedule' => "{$start}–{$end} ({$tzName})",
        ];
    }

    public function touchAdminHeartbeat(): void
    {
        try {
            \App\Models\Setting::set('support_admin_last_heartbeat_at', gmdate('Y-m-d H:i:s'), 'support', 'string');
        } catch (\Throwable) {
        }
    }

    public function findOwnedConversation(string $uuid): ?array
    {
        $uuid = trim($uuid);
        if ($uuid === '') {
            return null;
        }
        $visitorHash = $this->getVisitorTokenHash();
        $custId = (int) Session::get('customer_id', 0);

        if ($custId > 0) {
            $conv = Database::fetchOne(
                'SELECT * FROM support_conversations WHERE conversation_uuid = ? AND (visitor_token_hash = ? OR customer_id = ?) LIMIT 1',
                [$uuid, $visitorHash, $custId]
            );
        } else {
            $conv = Database::fetchOne(
                'SELECT * FROM support_conversations WHERE conversation_uuid = ? AND visitor_token_hash = ? LIMIT 1',
                [$uuid, $visitorHash]
            );
        }
        return $conv ?: null;
    }

    public function listOwnedConversations(?string $activeUuid = null, int $limit = 20): array
    {
        $visitorHash = $this->getVisitorTokenHash();
        $custId = (int) Session::get('customer_id', 0);
        $lim = max(1, min(30, $limit));

        $where = $custId > 0
            ? '(sc.visitor_token_hash = ? OR sc.customer_id = ?)'
            : 'sc.visitor_token_hash = ?';
        $params = $custId > 0 ? [$visitorHash, $custId] : [$visitorHash];

        $rows = Database::fetchAll(
            "SELECT sc.id, sc.conversation_uuid, sc.mode, sc.status, sc.ai_paused, sc.last_message_at, sc.created_at,
                    (SELECT COUNT(*) FROM support_messages m WHERE m.conversation_id = sc.id AND m.sender_type = 'customer') AS customer_msg_count,
                    (SELECT m.body FROM support_messages m WHERE m.conversation_id = sc.id AND m.sender_type = 'customer' ORDER BY m.id ASC LIMIT 1) AS first_customer_msg,
                    (SELECT m.body FROM support_messages m WHERE m.conversation_id = sc.id ORDER BY m.id DESC LIMIT 1) AS last_msg_body
             FROM support_conversations sc
             WHERE {$where}
             ORDER BY COALESCE(sc.last_message_at, sc.created_at) DESC, sc.id DESC
             LIMIT {$lim}",
            $params
        );

        $activeTrim = trim((string) $activeUuid);
        $out = [];
        foreach ($rows as $r) {
            $isCurrent = ($activeTrim !== '' && $r['conversation_uuid'] === $activeTrim);
            // Hide untouched empty "+ new chat" drafts unless it is the currently open thread
            if ((int) ($r['customer_msg_count'] ?? 0) === 0 && !$isCurrent) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    public function getOrCreateConversation(?string $requestedUuid = null, string $lang = 'en', ?string $pageUrl = null, bool $forceNew = false, array $contact = []): array
    {
        $visitorHash = $this->getVisitorTokenHash();
        $custUser = Session::get('customer_user');
        $custId = $custUser ? (int) $custUser['id'] : null;

        if (!$forceNew && $requestedUuid) {
            $existing = $this->findOwnedConversation($requestedUuid);
            if ($existing) {
                $this->syncCustomerIdentity($existing, $custUser);
                return Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [$existing['id']]) ?: $existing;
            }
        }

        if (!$forceNew) {
            if ($custId) {
                $latest = Database::fetchOne(
                    'SELECT * FROM support_conversations WHERE (customer_id = ? OR visitor_token_hash = ?) AND status IN ("open", "pending_human") ORDER BY id DESC LIMIT 1',
                    [$custId, $visitorHash]
                );
            } else {
                $latest = Database::fetchOne(
                    'SELECT * FROM support_conversations WHERE visitor_token_hash = ? AND status IN ("open", "pending_human") ORDER BY id DESC LIMIT 1',
                    [$visitorHash]
                );
            }
            if ($latest) {
                $this->syncCustomerIdentity($latest, $custUser);
                return Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [$latest['id']]) ?: $latest;
            }
        }

        if (!ChatContact::complete($contact)) {
            throw new \InvalidArgumentException('A complete chat contact is required.');
        }
        $uuid = $this->generateUuid();
        $langNorm = 'en';
        $now = gmdate('Y-m-d H:i:s');
        $settings = App::settings();
        $aiEnabled = ($settings['support_ai_enabled'] ?? '1') === '1';

        $convId = (int) Database::insert(
            'INSERT INTO support_conversations (
                conversation_uuid, visitor_token_hash, customer_id, customer_name, customer_email, customer_phone,
                language, mode, ai_paused, status, priority, page_url, ip_address, customer_last_seen_at, last_message_at, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "open", "normal", ?, ?, ?, ?, ?, ?)',
            [
                $uuid,
                $visitorHash,
                $custId,
                $contact['customer_name'],
                $contact['customer_email'],
                $contact['customer_phone'],
                $langNorm,
                $aiEnabled ? 'ai' : 'human_pending',
                $aiEnabled ? 0 : 1,
                substr((string) ($pageUrl ?? ''), 0, 250) ?: null,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                $now,
                $now,
                $now,
                $now,
            ]
        );

        $welcomeEn = trim((string) ($settings['support_welcome_en'] ?? '')) ?: "Welcome to Woodland Blade! 👋\n\nLooking for a premium Damascus knife, sword, axe, or custom-made blade?\n\nI'm your virtual shopping assistant. How may I assist you today?";
        $welcomeUr = trim((string) ($settings['support_welcome_ur'] ?? '')) ?: "وڈلینڈ بلیڈ میں خوش آمدید! 👋\n\nکیا آپ اعلیٰ معیار کی دمشقی چاقو، تلوار، کلہاڑی یا کسٹم بلیڈ تلاش کر رہے ہیں؟\n\nمیں آپ کا ورچوئل شاپنگ اسسٹنٹ ہوں۔ آج میں آپ کی کیا مدد کر سکتا ہوں؟";

        $this->postMessage(
            $convId,
            'ai',
            $langNorm === 'ur' ? $welcomeUr : $welcomeEn,
            'quick_actions',
            [
                'language' => $langNorm,
                'actions' => $this->defaultQuickActions($langNorm),
            ],
            null,
            'Woodland AI Chat Support'
        );

        return Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [$convId]);
    }

    public function defaultQuickActions(string $lang = 'en'): array
    {
        return [
            ['id' => 'browse', 'label' => 'Browse Products', 'prompt' => 'Show me your featured Damascus knives, swords, and axes'],
            ['id' => 'product_info', 'label' => 'Product Information', 'prompt' => 'Tell me about Damascus steel specifications and blade care'],
            ['id' => 'wholesale', 'label' => 'Wholesale & Bulk Orders', 'prompt' => 'Tell me about wholesale and bulk trade orders'],
            ['id' => 'shipping', 'label' => 'Shipping & Delivery', 'prompt' => 'What are your shipping & delivery options and policies?'],
            ['id' => 'track', 'label' => 'Track My Order', 'prompt' => 'I would like to track my order'],
            ['id' => 'human', 'label' => 'Talk to a Human', 'action' => 'request_human'],
        ];
    }

    private function syncCustomerIdentity(array $conv, ?array $custUser): void
    {
        if (!$custUser) {
            return;
        }
        $needsUpdate = empty($conv['customer_id'])
            || (empty($conv['customer_name']) && !empty($custUser['full_name']))
            || (empty($conv['customer_email']) && !empty($custUser['email']));
        if ($needsUpdate) {
            Database::execute(
                'UPDATE support_conversations SET customer_id = COALESCE(customer_id, ?), customer_name = COALESCE(NULLIF(customer_name, ""), ?), customer_email = COALESCE(NULLIF(customer_email, ""), ?), customer_phone = COALESCE(NULLIF(customer_phone, ""), ?), updated_at = ? WHERE id = ?',
                [(int) $custUser['id'], $custUser['full_name'] ?? null, $custUser['email'] ?? null, $custUser['phone'] ?? null, gmdate('Y-m-d H:i:s'), (int) $conv['id']]
            );
        }
    }

    public function postMessage(
        int $convId,
        string $senderType,
        string $body,
        string $messageType = 'text',
        array $metadata = [],
        ?int $adminId = null,
        ?string $senderName = null
    ): array {
        $now = gmdate('Y-m-d H:i:s');
        $readCust = ($senderType === 'customer') ? 1 : 0;
        $readAdmin = ($senderType === 'admin' || $senderType === 'ai') ? 1 : 0;

        $msgId = (int) Database::insert(
            'INSERT INTO support_messages (
                conversation_id, sender_type, sender_admin_id, sender_name, message_type, body, metadata_json,
                is_read_by_customer, is_read_by_admin, read_by_customer_at, read_by_admin_at, created_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $convId,
                $senderType,
                $adminId,
                $senderName,
                $messageType,
                $body,
                !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                $readCust,
                $readAdmin,
                $readCust ? $now : null,
                $readAdmin ? $now : null,
                $now,
            ]
        );

        if ($senderType === 'admin') {
            Database::execute(
                'UPDATE support_conversations SET first_human_reply_at = COALESCE(first_human_reply_at, ?), admin_typing_at = NULL, last_message_at = ?, updated_at = ? WHERE id = ?',
                [$now, $now, $now, $convId]
            );
        } elseif ($senderType === 'customer') {
            Database::execute(
                'UPDATE support_conversations SET customer_typing_at = NULL, customer_last_seen_at = ?, last_message_at = ?, updated_at = ? WHERE id = ?',
                [$now, $now, $now, $convId]
            );
        } else {
            Database::execute(
                'UPDATE support_conversations SET last_message_at = ?, updated_at = ? WHERE id = ?',
                [$now, $now, $convId]
            );
        }

        $row = Database::fetchOne('SELECT * FROM support_messages WHERE id = ?', [$msgId]);
        return $this->hydrateMessage($row ?: ['id' => $msgId, 'sender_type' => $senderType, 'message_type' => $messageType, 'body' => $body, 'created_at' => $now]);
    }

    public function getMessages(int $convId, int $afterId = 0): array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM support_messages WHERE conversation_id = ? AND id > ? ORDER BY id ASC LIMIT 200',
            [$convId, $afterId]
        );
        return array_map([$this, 'hydrateMessage'], $rows);
    }

    public function hydrateMessage(array $row): array
    {
        $meta = [];
        if (!empty($row['metadata_json'])) {
            $decoded = json_decode((string) $row['metadata_json'], true);
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }
        return [
            'id' => (int) ($row['id'] ?? 0),
            'conversation_id' => (int) ($row['conversation_id'] ?? 0),
            'sender_type' => (string) ($row['sender_type'] ?? 'system'),
            'sender_name' => (string) ($row['sender_name'] ?? ''),
            'message_type' => (string) ($row['message_type'] ?? 'text'),
            'body' => (string) ($row['body'] ?? ''),
            'metadata' => $meta,
            'is_read_by_customer' => !empty($row['is_read_by_customer']),
            'is_read_by_admin' => !empty($row['is_read_by_admin']),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ];
    }

    public function requestHumanHandoff(
        array $conv,
        string $name,
        string $email,
        string $phone,
        string $issueSummary,
        string $reason = 'Customer requested live support'
    ): array {
        $convId = (int) $conv['id'];
        $settings = App::settings();
        $avail = $this->getAvailabilityStatus($settings);
        $isOffline = $avail['status'] === 'offline' || !$avail['live_enabled'];
        $newMode = $isOffline ? 'offline_message' : 'human_pending';
        $now = gmdate('Y-m-d H:i:s');

        Database::execute(
            'UPDATE support_conversations SET
                customer_name = COALESCE(NULLIF(?, ""), customer_name),
                customer_email = COALESCE(NULLIF(?, ""), customer_email),
                customer_phone = COALESCE(NULLIF(?, ""), customer_phone),
                subject = COALESCE(NULLIF(?, ""), subject),
                mode = ?,
                ai_paused = 1,
                status = "pending_human",
                escalated_reason = ?,
                updated_at = ?
             WHERE id = ?',
            [
                trim($name),
                trim($email),
                trim($phone),
                substr(trim($issueSummary), 0, 195),
                $newMode,
                substr(trim($reason), 0, 250),
                $now,
                $convId,
            ]
        );

        $summaryLine = "Customer: " . ($name ?: ($conv['customer_name'] ?: 'Guest'))
            . ($email ? " | Email: {$email}" : '')
            . ($phone ? " | Phone: {$phone}" : '')
            . ($issueSummary ? "\nIssue: {$issueSummary}" : '');

        $this->postMessage($convId, 'customer', $summaryLine, 'text', ['handoff_form' => true], null, $name ?: 'Customer');

        $lang = ($conv['language'] ?? 'en') === 'ur' ? 'ur' : 'en';
        if ($isOffline) {
            $offlineEn = trim((string) ($settings['support_offline_message_en'] ?? ''));
            $sysMsg = $lang === 'ur'
                ? 'ہمارے اسپیشلسٹ اس وقت آف لائن ہیں۔ آپ کا پیغام اور رابطے کی تفصیلات محفوظ کر لی گئی ہیں — ہماری ٹیم جلد جواب دے گی۔'
                : ($offlineEn !== '' ? $offlineEn : 'Our specialists are currently away. Your message & contact details have been queued for an immediate reply once back online.');
        } else {
            $sysMsg = $lang === 'ur'
                ? 'آپ کی گفتگو ووڈلینڈ بلیڈ کی لائیو سپورٹ ٹیم کو بھیج دی گئی ہے۔ خودکار AI جوابات روک دیے گئے ہیں — ایک ایجنٹ جلد شامل ہوگا۔'
                : 'Live support request created. Automated AI replies are paused while a Woodland Blade specialist joins your chat.';
        }

        $this->postMessage($convId, 'system', $sysMsg, 'system', ['mode' => $newMode, 'is_offline' => $isOffline], null, 'System');
        $this->sendAdminAlertEmail($convId, $name ?: 'Customer', $email, $issueSummary ?: $reason, $isOffline);

        return Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [$convId]);
    }

    private function sendAdminAlertEmail(int $convId, string $custName, string $custEmail, string $summary, bool $isOffline): void
    {
        try {
            $settings = App::settings();
            if (($settings['support_email_alerts'] ?? '1') !== '1' || ($settings['smtp_enabled'] ?? '0') !== '1') {
                return;
            }
            $adminEmail = trim((string) ($settings['contact_email'] ?? config('mail.admin_notify_email', '')));
            if ($adminEmail === '') {
                return;
            }
            $label = $isOffline ? 'Offline Customer Support Message' : 'New Live Chat Support Request';
            $mailer = new \App\Libraries\SmtpMailer();
            $cfg = config('mail');
            $cfg['enabled'] = true;
            foreach (['host' => 'smtp_host', 'port' => 'smtp_port', 'encryption' => 'smtp_encryption', 'username' => 'smtp_username', 'from_email' => 'smtp_from_email', 'from_name' => 'smtp_from_name'] as $k => $sk) {
                if (!empty($settings[$sk])) {
                    $cfg[$k] = $k === 'port' ? (int) $settings[$sk] : $settings[$sk];
                }
            }
            if (!empty($settings['smtp_password'])) {
                $cfg['password'] = $settings['smtp_password'];
            }
            $html = '<div style="font-family:sans-serif;padding:16px;background:#0C0E0D;color:#F2EDE4;border-radius:10px;">'
                . '<h2 style="color:#C4A46A;margin:0 0 8px;">' . e($label) . '</h2>'
                . '<p><strong>Conversation #' . $convId . '</strong> — ' . e($custName) . ($custEmail ? ' (' . e($custEmail) . ')' : '') . '</p>'
                . '<p style="background:#171A18;padding:12px;border-radius:8px;border:1px solid #C4A46A33;">' . nl2br(e($summary)) . '</p>'
                . '<p><a href="' . e(full_url('/admin/support?id=' . $convId)) . '" style="color:#C4A46A;">Open Live Support Inbox &rarr;</a></p></div>';
            $mailer->send($cfg, $adminEmail, 'Woodland Blade Support', "[Woodland Blade] {$label} #{$convId}", $html);
        } catch (\Throwable) {
            // Never interrupt support messaging flow if SMTP fails
        }
    }

    public function adminJoin(int $convId, array $admin): array
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::execute(
            'UPDATE support_conversations SET assigned_admin_id = ?, ai_paused = 1, mode = "human_active", status = "open", admin_last_seen_at = ?, updated_at = ? WHERE id = ?',
            [(int) $admin['id'], $now, $now, $convId]
        );
        $this->postMessage(
            $convId,
            'system',
            trim((string) ($admin['full_name'] ?? 'Woodland Blade Specialist')) . ' has joined the conversation.',
            'system',
            ['admin_joined' => true, 'admin_name' => $admin['full_name'] ?? 'Specialist'],
            (int) $admin['id'],
            'System'
        );
        return Database::fetchOne('SELECT * FROM support_conversations WHERE id = ?', [$convId]);
    }

    public function setAiPaused(int $convId, bool $paused, array $admin): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $mode = $paused ? 'human_active' : 'ai';
        Database::execute(
            'UPDATE support_conversations SET ai_paused = ?, mode = ?, updated_at = ? WHERE id = ?',
            [$paused ? 1 : 0, $mode, $now, $convId]
        );
        $this->postMessage(
            $convId,
            'system',
            $paused ? 'AI assistant paused for personal human assistance.' : 'Woodland AI chat support reactivated for instant support.',
            'system',
            ['ai_paused' => $paused],
            (int) $admin['id'],
            'System'
        );
    }

    public function resolveConversation(int $convId, string $newStatus, bool $resolvedByAi = false): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $isRes = in_array($newStatus, ['resolved', 'closed'], true);
        Database::execute(
            'UPDATE support_conversations SET status = ?, ai_resolved = CASE WHEN ? THEN 1 ELSE ai_resolved END, resolved_at = CASE WHEN ? THEN COALESCE(resolved_at, ?) ELSE NULL END, updated_at = ? WHERE id = ?',
            [$newStatus, $resolvedByAi ? 1 : 0, $isRes ? 1 : 0, $now, $now, $convId]
        );
    }

    public function markReadByCustomer(int $convId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::execute(
            'UPDATE support_messages SET is_read_by_customer = 1, read_by_customer_at = COALESCE(read_by_customer_at, ?) WHERE conversation_id = ? AND sender_type != "customer" AND is_read_by_customer = 0',
            [$now, $convId]
        );
        Database::execute('UPDATE support_conversations SET customer_last_seen_at = ? WHERE id = ?', [$now, $convId]);
    }

    public function markReadByAdmin(int $convId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        Database::execute(
            'UPDATE support_messages SET is_read_by_admin = 1, read_by_admin_at = COALESCE(read_by_admin_at, ?) WHERE conversation_id = ? AND sender_type = "customer" AND is_read_by_admin = 0',
            [$now, $convId]
        );
        Database::execute('UPDATE support_conversations SET admin_last_seen_at = ? WHERE id = ?', [$now, $convId]);
    }

    public function setTyping(int $convId, string $party): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if ($party === 'admin') {
            Database::execute('UPDATE support_conversations SET admin_typing_at = ?, admin_last_seen_at = ? WHERE id = ?', [$now, $now, $convId]);
        } else {
            Database::execute('UPDATE support_conversations SET customer_typing_at = ?, customer_last_seen_at = ? WHERE id = ?', [$now, $now, $convId]);
        }
    }

    public function isTypingRecent(?string $ts): bool
    {
        if (!$ts) {
            return false;
        }
        return (strtotime($ts . ' UTC') ?: 0) >= (time() - 5);
    }

    public function getAdminNotificationSummary(): array
    {
        try {
            $pendingHuman = (int) Database::fetchColumn('SELECT COUNT(*) FROM support_conversations WHERE status = "pending_human"');
            $unreadMsgs = (int) Database::fetchColumn('SELECT COUNT(*) FROM support_messages WHERE is_read_by_admin = 0 AND sender_type = "customer"');
            return [
                'pending_human' => $pendingHuman,
                'unread_messages' => $unreadMsgs,
                'attention_total' => $pendingHuman + $unreadMsgs,
            ];
        } catch (\Throwable) {
            return ['pending_human' => 0, 'unread_messages' => 0, 'attention_total' => 0];
        }
    }

    public function getDashboardAnalytics(): array
    {
        $totals = Database::fetchOne(
            'SELECT
                COUNT(*) AS total_chats,
                SUM(CASE WHEN mode = "ai" AND status = "resolved" THEN 1 ELSE 0 END) + SUM(CASE WHEN ai_resolved = 1 THEN 1 ELSE 0 END) AS ai_resolved_approx,
                SUM(CASE WHEN mode = "ai" THEN 1 ELSE 0 END) AS ai_chats,
                SUM(CASE WHEN mode IN ("human_pending","human_active","offline_message") THEN 1 ELSE 0 END) AS human_requests,
                SUM(CASE WHEN status = "pending_human" THEN 1 ELSE 0 END) AS pending_requests,
                SUM(CASE WHEN status IN ("resolved","closed") THEN 1 ELSE 0 END) AS resolved_chats,
                AVG(CASE WHEN first_human_reply_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, created_at, first_human_reply_at) ELSE NULL END) AS avg_reply_seconds,
                AVG(rating_score) AS avg_rating,
                COUNT(rating_score) AS rating_count
             FROM support_conversations'
        ) ?: [];

        $aiOnlyResolved = (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM support_conversations WHERE (ai_resolved = 1 OR (mode = "ai" AND status IN ("resolved","closed"))) AND escalated_reason IS NULL'
        );

        $dailyRows = Database::fetchAll(
            'SELECT DATE(created_at) AS d,
                    COUNT(*) AS total,
                    SUM(CASE WHEN mode IN ("human_pending","human_active","offline_message") THEN 1 ELSE 0 END) AS human_count
             FROM support_conversations
             WHERE created_at >= DATE_SUB(UTC_DATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC'
        );
        $byDate = [];
        foreach ($dailyRows as $r) {
            $byDate[$r['d']] = $r;
        }
        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = gmdate('Y-m-d', strtotime("-{$i} days"));
            $series[] = [
                'bucket' => gmdate('M d', strtotime($day)),
                'revenue' => (int) ($byDate[$day]['total'] ?? 0),
                'net_profit' => (int) ($byDate[$day]['human_count'] ?? 0),
            ];
        }

        return [
            'total_inquiries' => (int) ($totals['total_chats'] ?? 0),
            'ai_resolved' => $aiOnlyResolved,
            'human_requests' => (int) ($totals['human_requests'] ?? 0),
            'pending_conversations' => (int) ($totals['pending_requests'] ?? 0),
            'resolved_conversations' => (int) ($totals['resolved_chats'] ?? 0),
            'avg_response_seconds' => $totals['avg_reply_seconds'] !== null ? (int) round((float) $totals['avg_reply_seconds']) : null,
            'avg_rating' => $totals['avg_rating'] !== null ? round((float) $totals['avg_rating'], 1) : null,
            'rating_count' => (int) ($totals['rating_count'] ?? 0),
            'chart_series' => $series,
        ];
    }

    public function buildProductSharePayload(int $productId): ?array
    {
        $p = Database::fetchOne(
            'SELECT p.id, p.name, p.slug, p.sku, p.selling_price, p.sale_price, p.sale_starts_at, p.sale_ends_at,
                    p.stock_quantity, p.reserved_quantity, c.name AS category_name,
                    (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC LIMIT 1) AS image_path
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.is_archived = 0 LIMIT 1',
            [$productId]
        );
        if (!$p) {
            return null;
        }
        $price = product_effective_price($p);
        $avail = max(0, (int) $p['stock_quantity'] - (int) $p['reserved_quantity']);
        return [
            'id' => (int) $p['id'],
            'name' => (string) $p['name'],
            'sku' => (string) $p['sku'],
            'category' => (string) ($p['category_name'] ?? 'Damascus Blade'),
            'price_formatted' => money($price),
            'regular_price_formatted' => $price < (float) $p['selling_price'] ? money((float) $p['selling_price']) : null,
            'available_qty' => $avail,
            'in_stock' => $avail > 0,
            'url' => url('/product/' . $p['slug']),
            'image' => asset($p['image_path'] ?: 'assets/images/products/hunting-knife.jpg'),
        ];
    }

    public function purgeExpiredConversations(int $retentionDays = 180): int
    {
        $retentionDays = max(7, $retentionDays);
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($retentionDays * 86400));
        return Database::execute(
            'DELETE FROM support_conversations WHERE status IN ("resolved", "closed") AND last_message_at < ?',
            [$cutoff]
        );
    }

    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
