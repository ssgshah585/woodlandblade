<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;
use App\Core\Database;
use App\Core\Session;
use App\Helpers\Security;
use App\Models\BankAccount;
use App\Models\Order;

class SupportAiService
{
    public function __construct(private SupportChatService $chatService)
    {
    }

    /**
     * Generate a grounded, database-backed reply (or trigger smart handover when escalation rules apply).
     * Never invents prices, discounts, shipping promises, or performs order/payment mutations.
     */
    public function respondToCustomer(array $conversation, string $userMessage): array
    {
        $settings = App::settings();
        if (($settings['support_ai_enabled'] ?? '1') !== '1' || !empty($conversation['ai_paused'])) {
            return ['responded' => false, 'reason' => 'ai_disabled_or_paused'];
        }

        $convId = (int) $conversation['id'];
        $lang = $this->resolveLanguage($userMessage, (string) ($conversation['language'] ?? 'en'));
        if ($lang !== ($conversation['language'] ?? 'en')) {
            Database::execute('UPDATE support_conversations SET language = ?, updated_at = ? WHERE id = ?', [$lang, gmdate('Y-m-d H:i:s'), $convId]);
        }

        // 1. Check escalation triggers BEFORE guessing
        $escalationReason = $this->detectEscalationTrigger($userMessage, $settings);
        if ($escalationReason !== null) {
            return $this->emitEscalationReply($convId, $lang, $escalationReason, $settings);
        }

        // 2. Check secure verified order lookup inside chat
        if ($this->isOrderTrackingQuery($userMessage)) {
            $trackingResult = $this->handleOrderTrackingQuery($userMessage, $conversation, $lang);
            $aiMsg = $this->chatService->postMessage(
                $convId,
                'ai',
                $trackingResult['text'],
                !empty($trackingResult['show_handoff']) ? 'handoff' : 'text',
                array_filter([
                    'language' => $lang,
                    'source' => 'order_tracking',
                    'show_handoff_form' => !empty($trackingResult['show_handoff']),
                ]),
                null,
                'Woodland AI Chat Support'
            );
            return ['responded' => true, 'messages' => [$aiMsg]];
        }

        // 3. Determine AI provider & retrieve real database context (Products, Categories, FAQs, Knowledge Docs, Shipping, Banking)
        $provider = strtolower((string) ($settings['support_ai_provider'] ?? 'builtin_rag'));
        $apiKey = Security::decryptSecret((string) ($settings['support_ai_api_key_enc'] ?? ''));
        $hasExternalAi = ($provider !== 'builtin_rag' && $apiKey !== '');
        $rag = $this->retrieveDatabaseContext($userMessage, $hasExternalAi);

        // 4. Check low-confidence match flag
        $rules = array_filter(array_map('trim', explode(',', (string) ($settings['support_escalation_rules'] ?? 'human_request,custom_quote,wholesale_negotiation,order_issue,complaint,low_confidence'))));
        $hasNoDirectMatch = empty($rag['products']) && empty($rag['faqs']) && empty($rag['docs']) && $rag['intent'] === 'general';

        // 5. Try configured external AI provider with strictly grounded DB facts + recent chat turns
        $replyText = null;
        $usedExternal = false;
        $usedModel = '';

        if ($hasExternalAi) {
            $configuredModel = self::normalizeModelForProvider($provider, (string) ($settings['support_ai_model'] ?? ''));
            $history = $this->getRecentConversationTurns($convId, 8);
            $llmResult = $this->callExternalLlm($provider, $configuredModel, $apiKey, $userMessage, $rag, $lang, $history);
            if ($llmResult['ok'] && $llmResult['text'] !== '') {
                $replyText = $llmResult['text'];
                $usedExternal = true;
                $usedModel = $llmResult['model'];
            }
        }

        if ($replyText === null) {
            if ($hasNoDirectMatch && in_array('low_confidence', $rules, true) && strlen(trim($userMessage)) > 18 && !$this->isGreeting($userMessage)) {
                return $this->emitEscalationReply($convId, $lang, 'Outside automated catalog/policy knowledge', $settings);
            }
            $replyText = $this->synthesizeDeterministicReply($userMessage, $rag, $lang);
        }

        $created = [];
        $created[] = $this->chatService->postMessage(
            $convId,
            'ai',
            $replyText,
            'text',
            array_filter([
                'language' => $lang,
                'intent' => $rag['intent'],
                'provider' => $usedExternal ? $provider : 'builtin_rag',
                'model' => $usedModel !== '' ? $usedModel : null,
            ]),
            null,
            'Woodland AI Chat Support'
        );

        // Attach up to 2 relevant product cards strictly when the message explicitly asks about products/pricing
        $wantsProductCards = $rag['intent'] === 'products'
            || (in_array($rag['intent'], ['wholesale', 'general'], true)
                && (bool) preg_match('/\b(knife|knives|sword|swords|axe|axes|dagger|daggers|pocket|bowie|hunting|chef|kitchen|fillet|sheath|product|catalog|show|recommend|gift|price|cost|which)\b/i', $userMessage));
        if (!empty($rag['products']) && $wantsProductCards) {
            foreach (array_slice($rag['products'], 0, 2) as $prod) {
                $card = $this->chatService->buildProductSharePayload((int) $prod['id']);
                if ($card) {
                    $created[] = $this->chatService->postMessage(
                        $convId,
                        'ai',
                        $card['name'] . ' — ' . $card['price_formatted'],
                        'product_card',
                        ['product' => $card, 'language' => $lang],
                        null,
                        'Woodland AI Chat Support'
                    );
                }
            }
        }

        return ['responded' => true, 'messages' => $created];
    }

    private function emitEscalationReply(int $convId, string $lang, string $reason, array $settings): array
    {
        $textEn = trim((string) ($settings['support_handoff_message_en'] ?? ''))
            ?: "I'll transfer your conversation to our Woodland Blade support team so a specialist can assist you directly.";

        $msg = $this->chatService->postMessage(
            $convId,
            'ai',
            $textEn,
            'handoff',
            [
                'language' => 'en',
                'show_handoff_form' => true,
                'escalation_reason' => $reason,
            ],
            null,
            'Woodland AI Chat Support'
        );
        return ['responded' => true, 'escalated' => true, 'reason' => $reason, 'messages' => [$msg]];
    }

    public function resolveLanguage(string $text, string $fallback = 'en'): string
    {
        return 'en';
    }

    private function detectEscalationTrigger(string $text, array $settings): ?string
    {
        $rules = array_filter(array_map('trim', explode(',', (string) ($settings['support_escalation_rules'] ?? 'human_request,custom_quote,wholesale_negotiation,order_issue,complaint,low_confidence'))));

        if (in_array('human_request', $rules, true)) {
            if (preg_match('/\b(human|human agent|live agent|support agent|admin|representative|real person|live support|live chat|speak to someone|talk to someone|talk to a human|manager|owner)\b/i', $text)) {
                return 'Customer requested a human specialist';
            }
        }
        if (in_array('custom_quote', $rules, true)) {
            if (preg_match('/\b(custom quote|custom quotation|issue custom quote|bespoke price|commission quote|quote from admin)\b/i', $text)) {
                return 'Custom quotation request';
            }
        }
        if (in_array('wholesale_negotiation', $rules, true)) {
            if (preg_match('/\b(negotiate|wholesale discount|bulk discount|best trade price|dealer deal|container order|moq pricing)\b/i', $text)) {
                return 'Wholesale pricing negotiation';
            }
        }
        if (in_array('complaint', $rules, true)) {
            if (preg_match('/\b(complaint|damaged|broken|defective|scam|wrong item|refund issue|payment dispute|dispute|missing package|lost order|chargeback)\b/i', $text)) {
                return 'Customer complaint or dispute escalation';
            }
        }
        if (in_array('order_issue', $rules, true)) {
            if (preg_match('/\b(cancel my order|change shipping address|modify order|wrong payment|double charged)\b/i', $text)) {
                return 'Order modification or payment verification issue';
            }
        }
        return null;
    }

    private function isGreeting(string $text): bool
    {
        $clean = trim(strtolower($text));
        return (bool) preg_match('/^(hi|hello|hey|salam|assalam|aoa|good morning|good afternoon|good evening|thanks|thank you|ok|okay|great)\b/i', $clean)
            && str_word_count($clean) <= 5;
    }

    private function isOrderTrackingQuery(string $text): bool
    {
        return (bool) preg_match('/\bWB-[A-Z0-9-]+\b/i', $text)
            || (bool) preg_match('/\b(track my order|track order|order status|where is my order|shipment status|verification status)\b/i', $text);
    }

    private function handleOrderTrackingQuery(string $text, array $conv, string $lang): array
    {
        preg_match('/\b(WB-[A-Z0-9-]+)\b/i', $text, $ordMatch);
        preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $emailMatch);

        $orderNum = $ordMatch[1] ?? '';
        $email = $emailMatch[0] ?? (string) ($conv['customer_email'] ?? '');
        $loggedCustId = (int) Session::get('customer_id', 0);

        if ($orderNum === '') {
            return [
                'text' => "Please share your Order Number (for example `WB-251109-1001`) and order email address so I can look it up for you, or visit " . full_url('/track-order') . ".",
            ];
        }

        $order = null;
        if ($loggedCustId > 0) {
            $row = Database::fetchOne('SELECT id FROM orders WHERE UPPER(order_number) = UPPER(?) AND customer_id = ? LIMIT 1', [$orderNum, $loggedCustId]);
            if ($row) {
                $order = Order::findDetailed((int) $row['id']);
            }
        }
        if (!$order && $email !== '') {
            $order = Order::findByNumberAndEmail($orderNum, $email);
        }

        if (!$order) {
            if ($loggedCustId === 0 && $email === '') {
                return [
                    'text' => "Please provide the email address used on order `{$orderNum}` so I can verify ownership and check the status.",
                ];
            }
            return [
                'text' => "I couldn't find order `{$orderNum}` under that email address. Please verify both details on " . full_url('/track-order') . " or share your order details with a specialist below.",
                'show_handoff' => true,
            ];
        }

        $statusLabel = ucwords(str_replace('_', ' ', (string) $order['order_status']));
        $payLabel = ucwords(str_replace('_', ' ', (string) $order['payment_status']));
        $shipInfo = '';
        if (!empty($order['shipments'][0])) {
            $sh = $order['shipments'][0];
            $shipInfo = ' Tracking: ' . ($sh['courier_name'] ?? 'Courier') . (!empty($sh['tracking_number']) ? ' (' . $sh['tracking_number'] . ')' : '') . '.';
        }

        $text = "Order `{$order['order_number']}` is currently **{$statusLabel}** with payment **{$payLabel}** (Total: **"
            . money((float) $order['grand_total'], (string) $order['currency_code']) . "**)." . $shipInfo;

        return ['text' => $text];
    }

    public function retrieveDatabaseContext(string $query, bool $includeCatalogOverview = false): array
    {
        $lower = strtolower($query);
        $intent = 'general';

        if (preg_match('/\b(return|refund|exchange|damaged|warranty|guarantee|policy)\b/i', $query) && !preg_match('/\b(pay|ship|wholesale|custom)\b/i', $query)) {
            $intent = 'return';
        } elseif (preg_match('/\b(ship|shipping|delivery|courier|dhl|fedex|ups|country|restrict|customs)\b/i', $query)) {
            $intent = 'shipping';
        } elseif (preg_match('/\b(pay|payment|bank|wire|cod|cash on delivery|deposit|advance|transfer)\b/i', $query)) {
            $intent = 'payment';
        } elseif (preg_match('/\b(wholesale|bulk|dealer|stockist|reseller|retailer|moq|minimum order)\b/i', $query)) {
            $intent = 'wholesale';
        } elseif (preg_match('/\b(custom|bespoke|engrave|made to order|commission|personalize)\b/i', $query)) {
            $intent = 'custom_made';
        } elseif (preg_match('/\b(care|oil|rust|wash|clean|sharpen|sheath|maintain)\b/i', $query)) {
            $intent = 'care';
        } elseif (preg_match('/\b(browse|featured|best|catalog|knife|knives|sword|swords|axe|axes|dagger|daggers|pocket|bowie|hunting|chef|kitchen|fillet|price|cost|steel|damascus|order|buy|gift)\b/i', $query)) {
            $intent = 'products';
        }

        // Extract meaningful search terms + lightweight singular normalization for catalog lookup
        $stop = ['the', 'and', 'for', 'with', 'your', 'you', 'how', 'much', 'what', 'which', 'are', 'is', 'do', 'does', 'did', 'can', 'could', 'show', 'me', 'tell', 'about', 'looking', 'want', 'buy', 'get', 'find', 'product', 'products', 'price', 'prices', 'cost', 'information', 'please', 'have', 'woodland', 'blade', 'blades', 'offer', 'order'];
        $rawTokens = preg_split('/[\s,?.!\/\-]+/u', $lower) ?: [];
        $tokens = [];
        foreach ($rawTokens as $w) {
            if (strlen($w) < 3 || in_array($w, $stop, true)) {
                continue;
            }
            $tokens[] = $w;
            if ($w === 'knives') {
                $tokens[] = 'knife';
            } elseif ($w === 'axes') {
                $tokens[] = 'axe';
            } elseif (str_ends_with($w, 's') && strlen($w) >= 5 && !str_ends_with($w, 'ss')) {
                $tokens[] = substr($w, 0, -1);
            }
        }
        $tokens = array_values(array_unique($tokens));

        // Product query: search matching items/categories; fallback to featured when explicitly browsing products
        $products = [];
        if (!empty($tokens)) {
            $likes = [];
            $params = [];
            foreach (array_slice($tokens, 0, 6) as $tok) {
                $lk = '%' . $tok . '%';
                $likes[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.product_type LIKE ? OR p.blade_material LIKE ? OR p.tags LIKE ? OR c.name LIKE ?)';
                array_push($params, $lk, $lk, $lk, $lk, $lk, $lk);
            }
            $products = Database::fetchAll(
                'SELECT p.id, p.name, p.slug, p.sku, p.selling_price, p.sale_price, p.sale_starts_at, p.sale_ends_at, p.wholesale_price,
                        p.stock_quantity, p.reserved_quantity, p.blade_material, p.blade_length, p.overall_length, p.blade_thickness,
                        p.handle_material, p.sheath_info, p.weight_grams, p.short_description, c.name AS category_name
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.is_active = 1 AND p.is_archived = 0 AND (' . implode(' OR ', $likes) . ')
                 ORDER BY p.is_featured DESC, p.is_best_seller DESC, p.id DESC LIMIT 4',
                $params
            );
        }

        if (empty($products) && ($intent === 'products' || str_contains($lower, 'browse'))) {
            $products = Database::fetchAll(
                'SELECT p.id, p.name, p.slug, p.sku, p.selling_price, p.sale_price, p.sale_starts_at, p.sale_ends_at, p.wholesale_price,
                        p.stock_quantity, p.reserved_quantity, p.blade_material, p.blade_length, p.overall_length, p.blade_thickness,
                        p.handle_material, p.sheath_info, p.weight_grams, p.short_description, c.name AS category_name
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.is_active = 1 AND p.is_archived = 0
                 ORDER BY p.is_featured DESC, p.is_best_seller DESC, p.id ASC LIMIT 3'
            );
        }

        // Match active FAQs
        $allFaqs = Database::fetchAll('SELECT * FROM support_faqs WHERE is_active = 1 ORDER BY display_order ASC, id ASC');
        $matchedFaqs = [];
        foreach ($allFaqs as $faq) {
            $hay = strtolower(($faq['question_en'] ?? '') . ' ' . ($faq['keywords'] ?? '') . ' ' . ($faq['category'] ?? ''));
            $score = 0;
            foreach ($tokens as $tok) {
                if (str_contains($hay, $tok)) {
                    $score += 2;
                }
            }
            if ($intent === 'payment' && stripos($faq['category'] . ' ' . $faq['keywords'], 'payment') !== false) $score += 4;
            if ($intent === 'shipping' && stripos($faq['category'] . ' ' . $faq['keywords'], 'shipping') !== false) $score += 4;
            if ($intent === 'wholesale' && stripos($faq['category'] . ' ' . $faq['keywords'], 'wholesale') !== false) $score += 4;
            if ($intent === 'custom_made' && stripos($faq['category'] . ' ' . $faq['keywords'], 'custom') !== false) $score += 4;
            if ($intent === 'care' && stripos($faq['category'] . ' ' . $faq['keywords'], 'care') !== false) $score += 4;
            if ($intent === 'return' && stripos($faq['category'] . ' ' . $faq['keywords'], 'return') !== false) $score += 4;
            if ($score > 0) {
                $faq['_score'] = $score;
                $matchedFaqs[] = $faq;
            }
        }
        usort($matchedFaqs, static fn ($a, $b) => ($b['_score'] ?? 0) <=> ($a['_score'] ?? 0));

        // Match Knowledge Docs
        $allDocs = Database::fetchAll('SELECT * FROM support_knowledge_docs WHERE is_active = 1 ORDER BY id ASC');
        $matchedDocs = [];
        foreach ($allDocs as $doc) {
            $hay = strtolower(($doc['title'] ?? '') . ' ' . ($doc['topic'] ?? '') . ' ' . ($doc['content'] ?? ''));
            $score = 0;
            foreach ($tokens as $tok) {
                if (str_contains($hay, $tok)) {
                    $score++;
                }
            }
            if ($score > 0) {
                $matchedDocs[] = $doc;
            }
        }

        $categories = Database::fetchAll('SELECT name, slug FROM categories WHERE is_active = 1 AND parent_id IS NULL ORDER BY display_order ASC LIMIT 12');
        $zones = Database::fetchAll(
            'SELECT name AS zone_name, countries_json, base_rate, per_kg_rate, free_shipping_threshold, estimated_days, carrier_name
             FROM shipping_zones WHERE is_active = 1 AND is_excluded_zone = 0 ORDER BY base_rate ASC LIMIT 8'
        );
        $banks = BankAccount::getActive();

        $policyPages = [];
        $catalogOverview = [];
        if ($includeCatalogOverview) {
            $catalogOverview = Database::fetchAll(
                'SELECT p.id, p.name, p.slug, p.sku, p.selling_price, p.sale_price, p.sale_starts_at, p.sale_ends_at, p.wholesale_price,
                        p.stock_quantity, p.reserved_quantity, p.blade_material, p.blade_length, p.handle_material, c.name AS category_name
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.is_active = 1 AND p.is_archived = 0
                 ORDER BY p.is_featured DESC, p.is_best_seller DESC, p.id ASC LIMIT 18'
            );
            try {
                $pages = Database::fetchAll(
                    "SELECT slug, title, body_html FROM content_pages WHERE slug IN ('wholesale', 'shipping-policy', 'return-refund-policy', 'payment-policy')"
                );
                foreach ($pages as $pg) {
                    $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($pg['body_html'] ?? '')), ENT_QUOTES, 'UTF-8')) ?? '');
                    if ($plain !== '') {
                        $policyPages[] = ['title' => $pg['title'], 'summary' => substr($plain, 0, 320)];
                    }
                }
            } catch (\Throwable) {
            }
        }

        return [
            'intent' => $intent,
            'tokens' => $tokens,
            'products' => $products,
            'catalog_overview' => $catalogOverview,
            'policy_pages' => $policyPages,
            'faqs' => $includeCatalogOverview ? $allFaqs : array_slice($matchedFaqs, 0, 2),
            'docs' => $includeCatalogOverview ? $allDocs : array_slice($matchedDocs, 0, 2),
            'categories' => $categories,
            'shipping_zones' => $zones,
            'banks_count' => count($banks),
        ];
    }

    private function synthesizeDeterministicReply(string $query, array $rag, string $lang): string
    {
        if ($this->isGreeting($query)) {
            return "Hello! Looking for a specific Damascus blade, price, or shipping info?";
        }

        if ($rag['intent'] === 'wholesale') {
            if (!empty($rag['products'])) {
                $p = $rag['products'][0];
                $ws = (float) ($p['wholesale_price'] ?? 0) > 0 ? money((float) $p['wholesale_price']) : 'tiered trade rates';
                return "Yes, we offer wholesale pricing starting at 10+ pieces — for example, **{$p['name']}** wholesale is **{$ws}** per unit (retail " . money(product_effective_price($p)) . "). Which products and quantities do you need?";
            }
            return "Yes, we offer wholesale pricing for bulk orders (batch minimums begin at 10 pieces). Which products are you interested in?";
        }

        if ($rag['intent'] === 'custom_made') {
            return "Yes, you can submit your blade design, dimensions, handle preference, or reference photo on our Custom Made page (" . full_url('/custom-made') . ") for a tailored forge quote. What style of custom blade are you looking for?";
        }

        if ($rag['intent'] === 'shipping' && !empty($rag['shipping_zones'])) {
            $z = $rag['shipping_zones'][0];
            return "Shipping charges depend on destination and weight (starting from " . money((float) $z['base_rate']) . " for North America, \$32.00 for Europe/UK, or \$38.00+ worldwide, with free shipping on qualifying totals). Which country should we ship to?";
        }

        if ($rag['intent'] === 'payment') {
            $settings = App::settings();
            $mode = ($settings['payment_advance_mode'] ?? 'full_advance') === 'partial_deposit'
                ? 'Advance Deposit (' . (int) ($settings['partial_deposit_percent'] ?? 50) . '%)'
                : 'Verified Advance Bank Transfer';
            return "We accept **{$mode}** across {$rag['banks_count']} bank account(s) shown at checkout (Cash on Delivery is not offered). Once transferred, upload your receipt in My Account for fast verification.";
        }

        if (!empty($rag['products'])) {
            $top = array_slice($rag['products'], 0, 2);
            $summary = implode(', ', array_map(static function ($p) {
                $avail = max(0, (int) $p['stock_quantity'] - (int) $p['reserved_quantity']);
                $stockTxt = $avail > 0 ? "{$avail} in stock" : 'made to order';
                return "**{$p['name']}** (" . money(product_effective_price($p)) . ", {$stockTxt})";
            }, $top));
            return "We have {$summary} available. Would you like specifications or to see another style in our collection (" . full_url('/shop') . ")?";
        }

        if (!empty($rag['faqs'])) {
            return (string) $rag['faqs'][0]['answer_en'];
        }

        if (!empty($rag['docs'])) {
            return (string) $rag['docs'][0]['content'];
        }

        $catNames = implode(', ', array_map(static fn ($c) => $c['name'], array_slice($rag['categories'], 0, 5)));
        return "We craft Damascus steel blades across {$catNames} (" . full_url('/shop') . "). What type of blade, price, or order detail are you looking for?";
    }

    public static function defaultModelForProvider(string $provider): string
    {
        return match (strtolower(trim($provider))) {
            'gemini' => 'gemini-3.1-flash-lite',
            'openai' => 'gpt-4o-mini',
            'anthropic' => 'claude-3-5-haiku-latest',
            default => 'builtin-rag',
        };
    }

    public static function detectProviderFromApiKey(string $apiKey): ?string
    {
        $k = trim($apiKey);
        if ($k === '') {
            return null;
        }
        if (str_starts_with($k, 'AQ.') || str_starts_with($k, 'AIza')) {
            return 'gemini';
        }
        if (str_starts_with($k, 'sk-ant-')) {
            return 'anthropic';
        }
        if (str_starts_with($k, 'sk-')) {
            return 'openai';
        }
        return null;
    }

    public static function normalizeModelForProvider(string $provider, string $model): string
    {
        $p = strtolower(trim($provider));
        $m = preg_replace('/[^a-zA-Z0-9._:-]/', '', trim($model)) ?? '';
        if (str_starts_with($m, 'models/')) {
            $m = substr($m, 7);
        }
        if ($m === '') {
            return self::defaultModelForProvider($p);
        }
        $lower = strtolower($m);

        if ($p === 'gemini') {
            $isCrossProvider = str_starts_with($lower, 'gpt-')
                || str_starts_with($lower, 'o1')
                || str_starts_with($lower, 'o3')
                || str_starts_with($lower, 'o4')
                || str_starts_with($lower, 'claude-')
                || str_starts_with($lower, 'builtin');
            $isRetiredGemini = preg_match('/^gemini-(1\.|2\.0|2\.5-(flash|flash-lite)$)/', $lower) === 1;
            return ($isCrossProvider || $isRetiredGemini || (!str_starts_with($lower, 'gemini-') && !str_starts_with($lower, 'gemma-')))
                ? 'gemini-3.1-flash-lite'
                : $m;
        }
        if ($p === 'openai') {
            return (str_starts_with($lower, 'gemini-') || str_starts_with($lower, 'gemma-') || str_starts_with($lower, 'claude-') || str_starts_with($lower, 'builtin'))
                ? 'gpt-4o-mini'
                : $m;
        }
        if ($p === 'anthropic') {
            return (str_starts_with($lower, 'gpt-') || str_starts_with($lower, 'gemini-') || str_starts_with($lower, 'gemma-') || str_starts_with($lower, 'builtin'))
                ? 'claude-3-5-haiku-latest'
                : $m;
        }

        return 'builtin-rag';
    }

    public function testConnection(string $provider, string $model, string $apiKey): array
    {
        $p = strtolower(trim($provider));
        $cleanKey = trim($apiKey);
        if ($p === 'builtin_rag') {
            return [
                'ok' => true,
                'provider' => 'builtin_rag',
                'model' => 'builtin-rag',
                'latency_ms' => 1,
                'reply' => 'Built-in Database RAG active (no external API required).',
                'error' => '',
            ];
        }
        if ($cleanKey === '') {
            return ['ok' => false, 'provider' => $p, 'model' => '', 'latency_ms' => 0, 'reply' => '', 'error' => 'Please enter or save an API key first.'];
        }

        $m = self::normalizeModelForProvider($p, $model);
        $rag = $this->retrieveDatabaseContext('Featured knives', true);
        return $this->callExternalLlm(
            $p,
            $m,
            $cleanKey,
            'Confirm in one brief sentence that live chat support is connected to Woodland Blade.',
            $rag,
            'en',
            []
        );
    }

    private function getRecentConversationTurns(int $convId, int $limit = 6): array
    {
        $rows = Database::fetchAll(
            'SELECT sender_type, body FROM support_messages
             WHERE conversation_id = ? AND sender_type IN ("customer", "ai") AND message_type = "text"
             ORDER BY id DESC LIMIT ' . max(1, min(12, $limit + 1)),
            [$convId]
        );
        return array_reverse($rows);
    }

    private function buildSystemPrompt(array $rag, string $lang, bool $hasPriorTurns = false): string
    {
        $lines = [
            'VERIFIED WOODLAND BLADE DATABASE FACTS (Use ONLY these verified details; never invent prices, specs, delivery dates, or policies):',
        ];

        $formatProductLine = static function (array $p, bool $detailed): string {
            $avail = max(0, (int) $p['stock_quantity'] - (int) $p['reserved_quantity']);
            $retail = money(product_effective_price($p));
            $wholesale = (float) ($p['wholesale_price'] ?? 0) > 0 ? money((float) $p['wholesale_price']) : 'tiered trade rate';
            if ($detailed) {
                $specs = array_filter([
                    !empty($p['blade_material']) ? 'Steel: ' . $p['blade_material'] : null,
                    !empty($p['blade_length']) ? 'Blade: ' . $p['blade_length'] : null,
                    !empty($p['overall_length']) ? 'Overall: ' . $p['overall_length'] : null,
                    !empty($p['blade_thickness']) ? 'Thickness: ' . $p['blade_thickness'] : null,
                    !empty($p['handle_material']) ? 'Handle: ' . $p['handle_material'] : null,
                    !empty($p['sheath_info']) ? 'Sheath: ' . $p['sheath_info'] : null,
                ]);
                return sprintf(
                    '- Product: %s | SKU: %s | Retail: %s | Wholesale: %s | Stock: %d | %s | URL: %s',
                    $p['name'], $p['sku'], $retail, $wholesale, $avail, implode(' | ', $specs), full_url('/product/' . $p['slug'])
                );
            }
            return sprintf(
                '- [%s] %s | Retail: %s | Wholesale: %s | Stock: %d | URL: %s',
                $p['category_name'] ?? 'Damascus Blade', $p['name'], $retail, $wholesale, $avail, full_url('/product/' . $p['slug'])
            );
        };

        $seenIds = [];
        foreach (array_slice($rag['products'] ?? [], 0, 5) as $p) {
            $seenIds[(int) $p['id']] = true;
            $lines[] = $formatProductLine($p, true);
        }

        $overviewCount = 0;
        foreach ($rag['catalog_overview'] ?? [] as $p) {
            if (isset($seenIds[(int) $p['id']])) {
                continue;
            }
            $lines[] = $formatProductLine($p, false);
            if (++$overviewCount >= 14) {
                break;
            }
        }

        if (!empty($rag['categories'])) {
            $lines[] = '- Categories: ' . implode(', ', array_map(static fn ($c) => $c['name'], $rag['categories']));
        }
        foreach ($rag['shipping_zones'] ?? [] as $z) {
            $freeOver = !empty($z['free_shipping_threshold']) ? ', free over ' . money((float) $z['free_shipping_threshold']) : '';
            $lines[] = sprintf(
                '- Shipping Zone %s (Countries: %s | Carrier: %s): base %s + %s/kg%s, est %s',
                $z['zone_name'],
                $z['countries_json'] ?? 'Worldwide',
                $z['carrier_name'] ?? 'Courier',
                money((float) $z['base_rate']),
                money((float) ($z['per_kg_rate'] ?? 0)),
                $freeOver,
                $z['estimated_days'] ?? 'standard courier'
            );
        }
        foreach (array_slice($rag['policy_pages'] ?? [], 0, 5) as $pg) {
            $lines[] = '- Store Policy (' . $pg['title'] . '): ' . $pg['summary'];
        }
        foreach (array_slice($rag['faqs'] ?? [], 0, 8) as $f) {
            $lines[] = '- FAQ: ' . $f['question_en'] . ' => ' . $f['answer_en'];
        }
        foreach (array_slice($rag['docs'] ?? [], 0, 5) as $d) {
            $lines[] = '- Note (' . $d['title'] . '): ' . $d['content'];
        }
        $lines[] = '- Wholesale Minimum Order: Custom/bulk batches begin at 10 pieces; per-product wholesale prices listed above apply cleanly.';
        $lines[] = '- Payment Policy: Verified Advance Bank Transfer only (' . (int) ($rag['banks_count'] ?? 1) . ' active bank account(s) at checkout); Cash on Delivery (COD) is NOT offered.';
        $lines[] = '- Store Links: Shop ' . full_url('/shop') . ' | Wholesale ' . full_url('/wholesale') . ' | Custom Made ' . full_url('/custom-made') . ' | Track Order ' . full_url('/track-order');

        $turnRule = $hasPriorTurns
            ? 'This is an ONGOING conversation—do NOT repeat "Hello" or "Welcome to Woodland Blade". Answer directly.'
            : 'Keep any greeting very brief if appropriate, then answer directly.';

        return "You are an experienced, helpful sales assistant for Woodland Blade (handcrafted Damascus knives, swords, axes, and daggers).\n"
            . "RESPONSE RULES (STRICT):\n"
            . "1. Respond in clear, natural English in 1–3 concise sentences for normal questions. Avoid fluff, long intros, and walls of text.\n"
            . "2. {$turnRule}\n"
            . "3. Solve all normal inquiries independently (products, prices, wholesale prices/10+ pc MOQ, shipping rates/zones, payments, custom commissions, returns, tracking). Only ask 1 short clarifying question when a required detail is missing (e.g. 'Which products are you interested in?' or 'Which country should we ship to?').\n"
            . "4. Do NOT recommend, suggest, or mention 'Talk to a Human', 'live support', 'contact our team', or speaking to an agent unless the customer explicitly asks for a human OR the issue requires manual verification/order adjustment you cannot resolve.\n"
            . "5. Always quote exact currency prices (`$`) strictly from verified store facts below. Never invent prices, availability, discounts, or policies.\n\n"
            . implode("\n", $lines);
    }

    private function buildMergedChatTurns(array $history, string $userMessage, string $assistantRole): array
    {
        $turns = [];
        foreach ($history as $turn) {
            $txt = trim((string) ($turn['body'] ?? ''));
            if ($txt === '') {
                continue;
            }
            $role = ($turn['sender_type'] ?? '') === 'customer' ? 'user' : $assistantRole;
            if (empty($turns) && $role === $assistantRole) {
                continue;
            }
            $lastIdx = count($turns) - 1;
            if ($lastIdx >= 0 && $turns[$lastIdx]['role'] === $role) {
                $turns[$lastIdx]['text'] .= "\n" . $txt;
            } else {
                $turns[] = ['role' => $role, 'text' => $txt];
            }
        }
        $lastIdx = count($turns) - 1;
        if ($lastIdx >= 0 && $turns[$lastIdx]['role'] === 'user') {
            $turns[$lastIdx]['text'] .= "\n" . $userMessage;
        } else {
            $turns[] = ['role' => 'user', 'text' => $userMessage];
        }
        return $turns;
    }

    private function callExternalLlm(
        string $provider,
        string $model,
        string $apiKey,
        string $userMessage,
        array $rag,
        string $lang,
        array $history = []
    ): array {
        $canStream = function_exists('openssl_open') || extension_loaded('openssl');
        $allowFopen = filter_var((string) ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN);
        if (!function_exists('curl_init') && !($canStream && $allowFopen)) {
            return ['ok' => false, 'model' => $model, 'latency_ms' => 0, 'text' => '', 'error' => 'Neither PHP cURL nor HTTPS stream transport is enabled.'];
        }

        // Prepare prior turns without duplicating the just-posted current user message
        if (!empty($history)) {
            $last = end($history);
            if (($last['sender_type'] ?? '') === 'customer' && trim((string) ($last['body'] ?? '')) === trim($userMessage)) {
                array_pop($history);
            }
        }
        $hasPriorTurns = !empty($history);
        $sysPrompt = $this->buildSystemPrompt($rag, $lang, $hasPriorTurns);

        try {
            if ($provider === 'openai') {
                $msgs = [['role' => 'system', 'content' => $sysPrompt]];
                foreach ($this->buildMergedChatTurns($history, $userMessage, 'assistant') as $t) {
                    $msgs[] = ['role' => $t['role'], 'content' => $t['text']];
                }

                $res = $this->httpJsonPost(
                    'https://api.openai.com/v1/chat/completions',
                    ['Authorization: Bearer ' . $apiKey, 'Content-Type: application/json'],
                    [
                        'model' => $model,
                        'temperature' => 0.3,
                        'max_tokens' => 600,
                        'messages' => $msgs,
                    ],
                    static fn (array $d) => $d['choices'][0]['message']['content'] ?? null
                );
                return ['ok' => $res['ok'], 'model' => $model, 'latency_ms' => $res['latency_ms'], 'text' => $res['text'], 'reply' => $res['text'], 'error' => $res['error']];
            }

            if ($provider === 'gemini') {
                $contents = [];
                foreach ($this->buildMergedChatTurns($history, $userMessage, 'model') as $t) {
                    $contents[] = ['role' => $t['role'], 'parts' => [['text' => $t['text']]]];
                }

                $payload = [
                    'systemInstruction' => ['parts' => [['text' => $sysPrompt]]],
                    'contents' => $contents,
                    'generationConfig' => ['temperature' => 0.35, 'maxOutputTokens' => 1024],
                ];
                $extractor = static function (array $d): ?string {
                    $parts = $d['candidates'][0]['content']['parts'] ?? [];
                    $out = '';
                    foreach ($parts as $part) {
                        if (empty($part['thought']) && isset($part['text']) && is_string($part['text'])) {
                            $out .= $part['text'];
                        }
                    }
                    return trim($out) !== '' ? trim($out) : null;
                };

                $tryModels = [$model];
                $altModel = ($model === 'gemini-3.5-flash-lite') ? 'gemini-3.1-flash-lite' : 'gemini-3.5-flash-lite';
                if (!in_array($altModel, $tryModels, true)) {
                    $tryModels[] = $altModel;
                }

                $lastRes = ['ok' => false, 'http_code' => 0, 'latency_ms' => 0, 'text' => '', 'error' => 'Gemini request failed.'];
                foreach ($tryModels as $idx => $candidateModel) {
                    $res = $this->httpJsonPost(
                        "https://generativelanguage.googleapis.com/v1beta/models/{$candidateModel}:generateContent",
                        ['Content-Type: application/json', 'x-goog-api-key: ' . $apiKey],
                        $payload,
                        $extractor
                    );
                    if ($res['ok']) {
                        return ['ok' => true, 'model' => $candidateModel, 'latency_ms' => $res['latency_ms'], 'text' => $res['text'], 'reply' => $res['text'], 'error' => ''];
                    }
                    $lastRes = $res;
                    $code = (int) ($res['http_code'] ?? 0);
                    if ($idx === 0 && !in_array($code, [0, 404, 429], true) && $code < 500) {
                        break;
                    }
                }
                return ['ok' => false, 'model' => $model, 'latency_ms' => $lastRes['latency_ms'], 'text' => '', 'reply' => '', 'error' => $lastRes['error']];
            }

            if ($provider === 'anthropic') {
                $msgs = [];
                foreach ($this->buildMergedChatTurns($history, $userMessage, 'assistant') as $t) {
                    $msgs[] = ['role' => $t['role'], 'content' => $t['text']];
                }

                $res = $this->httpJsonPost(
                    'https://api.anthropic.com/v1/messages',
                    ['x-api-key: ' . $apiKey, 'anthropic-version: 2023-06-01', 'Content-Type: application/json'],
                    [
                        'model' => $model,
                        'max_tokens' => 600,
                        'system' => $sysPrompt,
                        'messages' => $msgs,
                    ],
                    static fn (array $d) => $d['content'][0]['text'] ?? null
                );
                return ['ok' => $res['ok'], 'model' => $model, 'latency_ms' => $res['latency_ms'], 'text' => $res['text'], 'reply' => $res['text'], 'error' => $res['error']];
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'model' => $model, 'latency_ms' => 0, 'text' => '', 'reply' => '', 'error' => $e->getMessage()];
        }

        return ['ok' => false, 'model' => $model, 'latency_ms' => 0, 'text' => '', 'reply' => '', 'error' => 'Unsupported provider.'];
    }

    private function httpJsonPost(string $url, array $headers, array $payload, callable $extractor): array
    {
        $t0 = microtime(true);
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $resp = false;
        $code = 0;
        $transportErr = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            $resp = curl_exec($ch);
            $transportErr = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            // Portable OpenSSL HTTPS stream fallback when Apache PHP omits php_curl.dll
            $sslOpts = [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ];
            $caPath = trim((string) ini_get('openssl.cafile'));
            if ($caPath === '' || !is_file($caPath)) {
                foreach (['C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt'] as $candidate) {
                    if (is_file($candidate)) {
                        $sslOpts['cafile'] = $candidate;
                        break;
                    }
                }
            }
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers) . "\r\nConnection: close\r\n",
                    'content' => (string) $jsonBody,
                    'timeout' => 12,
                    'ignore_errors' => true,
                ],
                'ssl' => $sslOpts,
            ]);
            $http_response_header = [];
            $streamErr = '';
            set_error_handler(static function (int $sev, string $msg) use (&$streamErr): bool {
                $streamErr = $msg;
                return true;
            });
            $resp = file_get_contents($url, false, $ctx);
            restore_error_handler();
            foreach ($http_response_header as $hdrLine) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hdrLine, $m)) {
                    $code = (int) $m[1];
                }
            }
            if ($resp === false) {
                $transportErr = $streamErr !== '' ? $streamErr : 'HTTPS stream connection failed.';
            }
        }

        $latencyMs = (int) round((microtime(true) - $t0) * 1000);
        $decoded = is_string($resp) ? json_decode($resp, true) : null;
        if ($resp === false || $code < 200 || $code >= 300) {
            $apiMsg = is_array($decoded) ? (string) ($decoded['error']['message'] ?? '') : '';
            $errText = $apiMsg !== '' ? "HTTP {$code}: {$apiMsg}" : ($transportErr !== '' ? $transportErr : "HTTP {$code}");
            return ['ok' => false, 'http_code' => $code, 'latency_ms' => $latencyMs, 'text' => '', 'error' => $errText];
        }
        if (!is_array($decoded)) {
            return ['ok' => false, 'http_code' => $code, 'latency_ms' => $latencyMs, 'text' => '', 'error' => 'Invalid JSON response from AI endpoint.'];
        }
        $out = $extractor($decoded);
        if (is_string($out) && trim($out) !== '') {
            return ['ok' => true, 'http_code' => $code, 'latency_ms' => $latencyMs, 'text' => trim($out), 'error' => ''];
        }
        return ['ok' => false, 'http_code' => $code, 'latency_ms' => $latencyMs, 'text' => '', 'error' => 'Empty AI reply returned.'];
    }
}
