-- ==============================================================================
-- Migration 005: AI Customer Support & Real-Time Live Admin Chat System
-- Compatible with MySQL 8.0+ and MariaDB 10.6+ (Idempotent / Safe Re-run)
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS support_conversations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_uuid CHAR(36) NOT NULL UNIQUE,
    visitor_token_hash CHAR(64) NOT NULL,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(120) NULL,
    customer_email VARCHAR(180) NULL,
    customer_phone VARCHAR(60) NULL,
    language ENUM('en', 'ur') NOT NULL DEFAULT 'en',
    mode ENUM('ai', 'human_pending', 'human_active', 'offline_message') NOT NULL DEFAULT 'ai',
    ai_paused TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('open', 'pending_human', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    assigned_admin_id INT UNSIGNED NULL,
    ai_resolved TINYINT(1) NOT NULL DEFAULT 0,
    escalated_reason VARCHAR(255) NULL,
    subject VARCHAR(200) NULL,
    page_url VARCHAR(255) NULL,
    ip_address VARCHAR(45) NULL,
    customer_typing_at DATETIME NULL,
    admin_typing_at DATETIME NULL,
    customer_last_seen_at DATETIME NULL,
    admin_last_seen_at DATETIME NULL,
    first_human_reply_at DATETIME NULL,
    rating_score TINYINT UNSIGNED NULL,
    rating_comment VARCHAR(500) NULL,
    resolved_at DATETIME NULL,
    last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sc_status_msg (status, last_message_at),
    INDEX idx_sc_mode_msg (mode, last_message_at),
    INDEX idx_sc_visitor (visitor_token_hash),
    INDEX idx_sc_customer (customer_id, last_message_at),
    INDEX idx_sc_email (customer_email),
    CONSTRAINT fk_sc_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    CONSTRAINT fk_sc_admin FOREIGN KEY (assigned_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    sender_type ENUM('customer', 'ai', 'admin', 'system') NOT NULL,
    sender_admin_id INT UNSIGNED NULL,
    sender_name VARCHAR(120) NULL,
    message_type ENUM('text', 'product_card', 'image', 'handoff', 'quick_actions', 'system') NOT NULL DEFAULT 'text',
    body TEXT NOT NULL,
    metadata_json JSON NULL,
    is_read_by_customer TINYINT(1) NOT NULL DEFAULT 0,
    is_read_by_admin TINYINT(1) NOT NULL DEFAULT 0,
    read_by_customer_at DATETIME NULL,
    read_by_admin_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sm_conv_id (conversation_id, id),
    INDEX idx_sm_unread_admin (is_read_by_admin, sender_type),
    INDEX idx_sm_unread_cust (is_read_by_customer, sender_type),
    CONSTRAINT fk_sm_conv FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_sm_admin FOREIGN KEY (sender_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_internal_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NULL,
    note_body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sin_conv (conversation_id, id),
    CONSTRAINT fk_sin_conv FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE,
    CONSTRAINT fk_sin_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_faqs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question_en VARCHAR(255) NOT NULL,
    question_ur VARCHAR(255) NULL,
    keywords VARCHAR(255) NULL,
    answer_en TEXT NOT NULL,
    answer_ur TEXT NULL,
    category VARCHAR(60) NOT NULL DEFAULT 'General',
    display_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sfaq_active (is_active, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_knowledge_docs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    topic VARCHAR(80) NOT NULL DEFAULT 'Policy',
    content MEDIUMTEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_by_admin_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_skd_active (is_active, topic),
    CONSTRAINT fk_skd_admin FOREIGN KEY (updated_by_admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_quick_replies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    shortcut VARCHAR(40) NULL,
    body TEXT NOT NULL,
    category VARCHAR(60) NOT NULL DEFAULT 'Support',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sqr_active (is_active, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_rate_limits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rate_key CHAR(64) NOT NULL,
    action_type VARCHAR(30) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_srl_lookup (rate_key, action_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO admin_permissions (permission_key, module, label, description) VALUES
('support.inbox', 'support', 'Live Support Inbox', 'Reply to customer support chats, handle handoffs & manage tickets'),
('support.settings', 'support', 'AI & Support Settings', 'Configure chatbot provider, FAQs, knowledge base, appearance & hours');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 1, id FROM admin_permissions WHERE permission_key IN ('support.inbox', 'support.settings');

INSERT IGNORE INTO admin_role_permissions (role_id, permission_id)
SELECT 2, id FROM admin_permissions WHERE permission_key IN ('support.inbox');

INSERT IGNORE INTO site_settings (setting_key, setting_value, setting_group, value_type) VALUES
('support_ai_enabled', '1', 'support', 'boolean'),
('support_live_enabled', '1', 'support', 'boolean'),
('support_presence_mode', 'auto', 'support', 'string'),
('support_work_start', '08:00', 'support', 'string'),
('support_work_end', '20:00', 'support', 'string'),
('support_work_days', '1,2,3,4,5,6', 'support', 'string'),
('support_welcome_en', "Welcome to Woodland Blade! 👋\n\nLooking for a premium Damascus knife, sword, axe, or custom-made blade?\n\nI'm your virtual shopping assistant. How may I assist you today?", 'support', 'string'),
('support_welcome_ur', "وڈلینڈ بلیڈ میں خوش آمدید! 👋\n\nکیا آپ اعلیٰ معیار کی دمشقی چاقو، تلوار، کلہاڑی یا کسٹم بلیڈ تلاش کر رہے ہیں؟\n\nمیں آپ کا ورچوئل شاپنگ اسسٹنٹ ہوں۔ آج میں آپ کی کیا مدد کر سکتا ہوں؟", 'support', 'string'),
('support_handoff_message_en', "I'd be happy to connect you with our Woodland Blade support team. Let me transfer your conversation so our team can assist you personally.", 'support', 'string'),
('support_handoff_message_ur', "مجھے آپ کو وڈلینڈ بلیڈ کی سپورٹ ٹیم سے جوڑ کر خوشی ہوگی۔ میں آپ کی گفتگو منتقل کر رہا ہوں تاکہ ہماری ٹیم ذاتی طور پر آپ کی مدد کر سکے۔", 'support', 'string'),
('support_offline_message_en', 'Our craft specialists are currently away. Please leave your name, contact details, and inquiry below—our team will respond promptly.', 'support', 'string'),
('support_widget_accent', '#C4A46A', 'support', 'string'),
('support_widget_header_bg', '#121815', 'support', 'string'),
('support_email_alerts', '1', 'support', 'boolean'),
('support_retention_days', '180', 'support', 'number'),
('support_escalation_rules', 'human_request,custom_quote,wholesale_negotiation,order_issue,complaint,low_confidence', 'support', 'string'),
('support_ai_provider', 'builtin_rag', 'support', 'string'),
('support_ai_model', 'gpt-4o-mini', 'support', 'string'),
('support_ai_api_key_enc', '', 'support', 'string');

INSERT IGNORE INTO support_faqs (id, question_en, question_ur, keywords, answer_en, answer_ur, category, display_order, is_active) VALUES
(1, 'What steel do Woodland Blade Damascus knives use?', 'وڈلینڈ بلیڈ کے دمشقی چاقو کس اسٹیل سے بنے ہوتے ہیں؟', 'steel,damascus,layers,1095,15n20,carbon,hardness,hrc', 'Every Woodland Blade Damascus piece is hand-forged using alternating layers of 1095 high-carbon steel and 15N20 nickel steel, heat-treated to roughly 58–60 HRC for edge retention and permanent pattern contrast.', 'وڈلینڈ بلیڈ کے تمام دمشقی بلیڈز 1095 ہائی کاربن اسٹیل اور 15N20 نکل اسٹیل کی تہوں کو ہاتھ سے جوڑ کر بنائے جاتے ہیں اور بہترین مضبوطی کے لیے ہیٹ ٹریٹ کیے جاتے ہیں۔', 'Craftsmanship', 1, 1),
(2, 'What payment methods do you accept? Do you offer Cash on Delivery?', 'ادائیگی کے کون سے طریقے دستیاب ہیں؟ کیا کیش آن ڈیلیوری موجود ہے؟', 'payment,cod,cash on delivery,bank transfer,wire,advance,deposit', 'All Woodland Blade orders use secure Verified Advance Bank Transfer prior to dispatch (full advance or configured advance deposit depending on checkout terms). Cash on Delivery (COD) is strictly not offered.', 'وڈلینڈ بلیڈ کے تمام آرڈرز پیشگی بینک ٹرانسفر (Advance Bank Transfer) کے ذریعے تصدیق کے بعد بھیجے جاتے ہیں۔ کیش آن ڈیلیوری (COD) دستیاب نہیں ہے۔', 'Payments', 2, 1),
(3, 'How does worldwide shipping & delivery work?', 'عالمی شپنگ اور ڈیلیوری کیسے کام کرتی ہے؟', 'shipping,delivery,ups,fedex,dhl,days,country,customs,international', 'We ship internationally via tracked courier (UPS/FedEx/DHL Priority) based on your destination zone calculated live at checkout. Certain knife styles follow local destination compliance restrictions shown on each product page.', 'ہم دنیا بھر میں ٹریک شدہ کوریئر (UPS/FedEx/DHL) کے ذریعے شپنگ کرتے ہیں۔ شپنگ ریٹس چیک آؤٹ پر آپ کے ملک کے مطابق خودکار طور پر حساب کیے جاتے ہیں۔', 'Shipping', 3, 1),
(4, 'Can I commission a custom-made knife, dagger, sword, or axe?', 'کیا میں اپنی مرضی کا کسٹم بلیڈ یا تلوار بنوا سکتا ہوں؟', 'custom,bespoke,commission,quote,engrave,personalized,design', 'Yes! Through our Custom Made studio you can submit desired steel, handle material, dimensions, quantity, and reference photos to receive an itemized workshop quotation.', 'جی ہاں! ہمارے کسٹم میڈ سیکشن کے ذریعے آپ اپنا ڈیزائن، تصویر اور مطلوبہ سائز بھیج کر ورکشاپ کوٹیشن حاصل کر سکتے ہیں۔', 'Custom Orders', 4, 1),
(5, 'Do you offer wholesale and bulk trade pricing?', 'کیا ہول سیل یا بلک آرڈرز پر خصوصی قیمت ملتی ہے؟', 'wholesale,bulk,reseller,dealer,discount,trade,stockist', 'Yes — Woodland Blade partners with international outfitters, retailers, and collectors for bulk forging runs. Many products carry tiered wholesale pricing and dedicated trade quotes.', 'جی ہاں، وڈلینڈ بلیڈ ریٹیلرز اور ڈیلرز کو ہول سیل اور بلک آرڈرز پر خصوصی ٹریڈ ریٹس فراہم کرتا ہے۔', 'Wholesale', 5, 1),
(6, 'How do I care for high-carbon Damascus steel?', 'ہائی کاربن دمشقی اسٹیل کی دیکھ بھال کیسے کی جائے؟', 'care,rust,oil,maintain,cleaning,sheath,camellia', 'Hand-wash and dry thoroughly immediately after use, apply a light coat of food-safe camellia or mineral oil to the blade, and avoid prolonged humid storage inside leather sheaths.', 'استعمال کے بعد بلیڈ کو خشک کر کے ہلکا سا تیل (کیمیلیا یا منرل آئل) لگائیں اور نمی والی جگہ پر چمڑے کے میان میں لمبے عرصے تک نہ رکھیں۔', 'Blade Care', 6, 1),
(7, 'How can I track my order status or upload bank transfer proof?', 'میں اپنا آرڈر کیسے ٹریک کروں یا بینک ٹرانسفر کی رسید کیسے اپلوڈ کروں؟', 'track,order,status,receipt,proof,invoice,verification', 'You can track any order using your Order Number and Email (or Security Token) on the Track Order page, or sign into My Account to upload your advance transfer receipt for verification.', 'آپ آرڈر نمبر اور ای میل کے ذریعے ٹریک آرڈر صفحے پر اپنا آرڈر دیکھ سکتے ہیں یا اپنے اکاؤنٹ میں بینک ٹرانسفر کی رسید اپلوڈ کر سکتے ہیں۔', 'Orders', 7, 1),
(8, 'What is your return & inspection policy?', 'ریٹرن اور معائنہ کی پالیسی کیا ہے؟', 'return,refund,warranty,damage,guarantee', 'If a blade arrives damaged in transit or differs from agreed specifications, contact our support team within 7 days of delivery with photos so our team can review inspection and resolution.', 'اگر آرڈر دورانِ سفر خراب ہو جائے تو ڈلیوری کے 7 دن کے اندر تصاویر کے ساتھ ہماری سپورٹ ٹیم سے رابطہ کریں۔', 'Returns', 8, 1);

INSERT IGNORE INTO support_knowledge_docs (id, title, topic, content, is_active) VALUES
(1, 'Woodland Blade Heritage Forging Standards', 'Craftsmanship', 'Every Woodland Blade piece uses genuine pattern-welded high-carbon Damascus steel (1095/15N20 billet folds), stabilized natural woods/horn handles, full-tang or peened sword tang construction, and custom stitched leather sheaths.', 1),
(2, 'Advance Bank Transfer Verification Workflow', 'Payments', 'Orders enter awaiting_advance_payment on placement. Customers upload bank wire receipts via /account or order confirmation. Our finance team verifies funds before transitioning status to payment_verified and dispatch. Automated chat never approves payments or alters orders.', 1),
(3, 'Wholesale & Custom Batch Policy', 'Wholesale', 'Woodland Blade offers wholesale pricing on bulk orders with custom batch minimums starting at 10 pieces and optional bolster engraving. Custom commissions can be submitted directly through our Custom Made page (/custom-made), and bulk trade inquiries through /wholesale. Only escalate for manual quote negotiation.', 1);

INSERT IGNORE INTO support_quick_replies (id, title, shortcut, body, category, is_active) VALUES
(1, 'Luxury Greeting', '/hello', 'Welcome to Woodland Blade! Thank you for reaching our atelier desk directly. How can I personally assist you with your blade selection today?', 'Greeting', 1),
(2, 'Payment Proof Review', '/proof', 'Thank you! We see your advance bank transfer proof in our verification queue. Our finance desk reviews receipts promptly and will confirm your dispatch schedule shortly.', 'Payments', 1),
(3, 'Custom Quote Follow-Up', '/custom', 'We would be honored to forge this bespoke piece for you. Could you confirm your desired blade length, handle material, and shipping country so our master smith can prepare an exact quotation?', 'Custom Orders', 1),
(4, 'Wholesale Inquiry Details', '/wholesale', 'For wholesale trade pricing, please share your store name, shipping country, preferred blade categories, and estimated quantities so we can prepare tiered trade rates.', 'Wholesale', 1);

