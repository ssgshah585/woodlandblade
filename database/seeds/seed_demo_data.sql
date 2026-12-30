-- ==============================================================================
-- WOODLAND BLADE — Demonstration Seed Dataset
-- All sample products, orders, reviews, bank accounts, expenses, and tracking
-- links are clearly tagged `is_demo = 1` for safe removal before live launch.
-- ==============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------------------------
-- 1. SITE SETTINGS, HOMEPAGE SECTIONS & POLICY CONTENT PAGES
-- ------------------------------------------------------------------------------

INSERT INTO site_settings (setting_key, setting_value, setting_group, value_type) VALUES
('site_name', 'Woodland Blade', 'general', 'string'),
('contact_email', 'concierge@woodlandblade.com', 'general', 'string'),
('contact_phone', '+1 (555) 014-8920', 'general', 'string'),
('whatsapp_number', '+1 (555) 014-8920', 'general', 'string'),
('business_address', 'Woodland Blade Forge Studio, 412 Timberline Way, Bozeman, MT 59715', 'general', 'string'),
('timezone', 'America/New_York', 'general', 'string'),
('default_currency', 'USD', 'currency', 'string'),
('footer_text', 'Hand-forged Damascus steel knives, swords, daggers, and axes crafted for discerning collectors, chefs, and outdoorsmen.', 'general', 'string'),
('maintenance_mode', '0', 'general', 'boolean'),
('payment_mode', 'full_advance', 'payment', 'string'),
('deposit_type', 'percentage', 'payment', 'string'),
('deposit_value', '50', 'payment', 'number'),
('deposit_min_amount', '50', 'payment', 'number'),
('deposit_full_before_dispatch', '1', 'payment', 'boolean'),
('tax_enabled', '0', 'tax', 'boolean'),
('tax_label', 'Sales Tax', 'tax', 'string'),
('tax_rate_percent', '0', 'tax', 'number'),
('homepage_seo_title', 'Woodland Blade | Handcrafted Damascus Steel Knives, Swords & Axes', 'seo', 'string'),
('homepage_seo_description', 'Discover hand-forged Damascus steel hunting knives, swords, daggers, bearded axes, and artisan culinary blades crafted with timeless precision.', 'seo', 'string'),
('seo_og_default_image', 'assets/images/hero/hero-damascus.jpg', 'seo', 'string'),
('social_instagram', 'https://instagram.com/woodlandblade', 'social', 'string'),
('social_facebook', 'https://facebook.com/woodlandblade', 'social', 'string'),
('social_pinterest', 'https://pinterest.com/woodlandblade', 'social', 'string'),
('social_tiktok', 'https://tiktok.com/@woodlandblade', 'social', 'string'),
('social_youtube', 'https://youtube.com/@woodlandblade', 'social', 'string'),
('smtp_enabled', '0', 'mail', 'boolean'),
('smtp_host', '', 'mail', 'string'),
('smtp_port', '587', 'mail', 'string'),
('smtp_encryption', 'tls', 'mail', 'string'),
('smtp_from_email', 'no-reply@woodlandblade.com', 'mail', 'string'),
('smtp_from_name', 'Woodland Blade', 'mail', 'string'),
('monogram_mode', 'svg_crest', 'brand', 'string'),
('monogram_initials', 'WB', 'brand', 'string'),
('monogram_tagline', 'Damascus Steel Atelier', 'brand', 'string'),
('monogram_image', 'assets/images/brand/logo-mark.svg', 'brand', 'string'),
('articles_marquee_enabled', '1', 'articles', 'boolean'),
('articles_section_title', 'Forge Journal & Steel Chronicles', 'articles', 'string'),
('articles_section_subtitle', 'Field notes, pattern-welding metallurgy, and heritage blade care from the Woodland Blade bench.', 'articles', 'string'),
('articles_animation_speed_pps', '45', 'articles', 'number'),
('articles_animation_direction', 'left', 'articles', 'string'),
('articles_pause_on_hover', '1', 'articles', 'boolean'),
('seo_keywords', 'Damascus steel knives, handmade Damascus sword, Damascus dagger, bearded camp axe, luxury hunting knife, Woodland Blade', 'seo', 'string'),
('seo_robots_index', '1', 'seo', 'boolean'),
('seo_google_verification', '', 'seo', 'string')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO homepage_sections (id, section_key, title, subtitle, cta_text, cta_url, secondary_cta_text, secondary_cta_url, image_path, is_active, display_order) VALUES
(1, 'hero', 'WOODLAND BLADE', 'Discover premium Damascus steel knives, swords, daggers, axes, and handcrafted blades inspired by timeless craftsmanship.', 'Explore Collection', '/shop', 'Discover Our Craft', '/about', 'assets/images/hero/hero-damascus.jpg', 1, 1),
(2, 'craftsmanship', 'Steel Folded by Fire. Finished by Hand.', 'Every Woodland Blade begins as alternating billets of 1095 high-carbon and 15N20 nickel steel, forge-welded and hand-etched to expose unmistakable wave ripples.', 'Read Our Story', '/about', NULL, NULL, 'assets/images/craft/craft-forge.jpg', 1, 2),
(3, 'promo_banner', 'THE ART OF DAMASCUS STEEL', 'Explore our signature handcrafted collection — collector broadswords, field hunting blades, and heirloom presentation chests.', 'Shop the Collection', '/shop', NULL, NULL, 'assets/images/promo/promo-collection.jpg', 1, 3)
ON DUPLICATE KEY UPDATE title = VALUES(title), subtitle = VALUES(subtitle), image_path = VALUES(image_path);

INSERT INTO content_pages (slug, title, subtitle, body_html, seo_title, seo_description, is_system, is_active) VALUES
('about-us', 'Craftsmanship & Heritage', 'From glowing billet to balanced heirloom steel', '<p>Woodland Blade unites traditional pattern-welded bladesmithing with disciplined quality control. Each billet of alternating 1095 and 15N20 carbon steels is heated, drawn, and folded over 256 layers to create organic wave grain throughout the entire blade cross-section.</p><p>Handles are shaped from kiln-stabilized Turkish walnut, crown stag antler, ebony, and micarta, fitted to solid brass bolsters and individually balanced before receiving a hand-stitched full-grain leather sheath.</p>', 'About Woodland Blade Craftsmanship', 'Learn how Woodland Blade forges Damascus steel knives, swords, and axes.', 1, 1),
('wholesale', 'Wholesale & Custom Forge Commissions', 'Direct studio partnerships for outfitters and collectors', '<p>Woodland Blade collaborates with specialty outfitters, culinary ateliers, and corporate collectors worldwide. Custom batch minimums begin at 10 pieces with optional bolster engraving and walnut presentation chests.</p>', 'Wholesale & Custom Damascus Blades', 'Partner with Woodland Blade for wholesale Damascus knives and custom commissions.', 1, 1),
('terms-and-conditions', 'Terms and Conditions', 'Legal purchase terms and age compliance', '<p>By placing an order on Woodland Blade, you confirm you are at least 18 years of age (or the applicable age of majority in your jurisdiction) and legally permitted to purchase, import, and possess bladed instruments.</p><p>All orders are subject to advance bank payment verification and export compliance screening before dispatch.</p>', 'Terms & Conditions | Woodland Blade', 'Woodland Blade terms of purchase and age compliance.', 1, 1),
('privacy-policy', 'Privacy Policy', 'Respectful handling of client records and attribution data', '<p>Woodland Blade collects only information required to fulfill orders, verify bank transfer receipts, and maintain customer accounts. Payment proofs are stored outside publicly accessible web directories and accessible only to authorized administrators.</p><p>Campaign links use first-party session attribution with a 30-day window without invasive device fingerprinting.</p>', 'Privacy Policy | Woodland Blade', 'How Woodland Blade safeguards customer and payment information.', 1, 1),
('shipping-policy', 'Shipping & Export Compliance Policy', 'Tracked international courier dispatch where permitted', '<p>Orders ship within 2–4 business days after advance payment is independently verified. Because bladed items are regulated in certain territories, shipping destinations are screened at checkout against active restrictions.</p>', 'Shipping Policy | Woodland Blade', 'International courier rates, transit times, and blade shipping compliance.', 1, 1),
('return-refund-policy', 'Return & Refund Policy', 'Transparent inspection and bank reversal standards', '<p>Unused blades in original oiled condition with intact sheath and presentation packaging may be returned within 14 days of delivery following written authorization. Verified refunds are returned via bank transfer reversal.</p>', 'Return & Refund Policy | Woodland Blade', 'Return eligibility and bank refund process at Woodland Blade.', 1, 1),
('payment-policy', 'Advance Payment Policy', 'Verified Bank Transfer & Direct Deposit Checkout', '<p>Woodland Blade exclusively accepts advance payment via Bank Transfer / Direct Deposit. Cash on Delivery (COD) is not offered. Inventory is reserved upon checkout; fulfillment begins once our finance desk independently confirms cleared funds.</p>', 'Advance Payment Policy | Woodland Blade', 'Information on advance bank transfer verification at Woodland Blade.', 1, 1)
ON DUPLICATE KEY UPDATE body_html = VALUES(body_html);

-- ------------------------------------------------------------------------------
-- 2. CATEGORIES & SUBCATEGORIES (All 10 Major Categories)
-- ------------------------------------------------------------------------------

INSERT INTO categories (id, parent_id, name, slug, description, thumbnail_path, display_order, is_featured, is_active, is_archived) VALUES
(1,  NULL, 'Damascus Daggers', 'damascus-daggers', 'Symmetrical double-edged collector daggers forged with crisp central ridges and bronze guards.', 'assets/images/products/dagger.jpg', 1, 1, 1, 0),
(2,  NULL, 'Damascus Swords', 'damascus-swords', 'Full-tang pattern-welded arming swords, longswords, and ceremonial blades.', 'assets/images/products/sword.jpg', 2, 1, 1, 0),
(3,  NULL, 'Damascus Axes', 'damascus-axes', 'Hand-forged bearded camp axes, Viking hatchets, and hardwood splitters.', 'assets/images/products/axe.svg', 3, 1, 1, 0),
(4,  NULL, 'Pocket Knives', 'pocket-knives', 'Refined everyday folding pocket knives with brass liner locks and exotic burl scales.', 'assets/images/products/pocket-knife.jpg', 4, 1, 1, 0),
(5,  NULL, 'Hunting Knives', 'hunting-knives', 'Balanced drop-point, Bowie, and skinner field knives built for rugged outdoor performance.', 'assets/images/products/hunting-knife.jpg', 5, 1, 1, 0),
(6,  NULL, 'Fillet Knives', 'fillet-knives', 'Flexible narrow-profile Damascus fillet blades crafted for coastal anglers.', 'assets/images/products/fillet-knife.jpg', 6, 1, 1, 0),
(7,  NULL, 'Kitchen Knives', 'kitchen-knives', 'Precision culinary chef gyutos, nakiri, cleavers, and matched kitchen sets.', 'assets/images/products/chef-knife.jpg', 7, 1, 1, 0),
(8,  NULL, 'Handmade Accessories', 'handmade-accessories', 'Full-grain saddle-stitched leather rolls, paddle strops, and mineral blade oils.', 'assets/images/products/leather-sheath.jpg', 8, 1, 1, 0),
(9,  NULL, 'Custom Blade Collection', 'custom-blade-collection', 'Limited-run collector presentation sets and exhibition Damascus steel pieces.', 'assets/images/products/blade-set.jpg', 9, 1, 1, 0),
(10, NULL, 'Other Products', 'other-products', 'Everyday utility blades, survival tools, and workshop gift editions.', 'assets/images/products/utility-knife.jpg', 10, 1, 1, 0),
(11, 5, 'Bowie & Camp Knives', 'bowie-camp-knives', 'Heavy full-tang Bowie and frontier blades.', 'assets/images/products/bowie-knife.jpg', 11, 0, 1, 0),
(12, 7, 'Chef & Utility Culinary', 'chef-culinary', 'Masterwork Damascus kitchen blades.', 'assets/images/products/chef-knife.jpg', 12, 0, 1, 0)
ON DUPLICATE KEY UPDATE name = VALUES(name), thumbnail_path = VALUES(thumbnail_path);

-- ------------------------------------------------------------------------------
-- 3. 32 REALISTIC DEMONSTRATION PRODUCTS (`is_demo = 1`)
-- ------------------------------------------------------------------------------

INSERT INTO products (id, category_id, subcategory_id, name, slug, sku, product_type, short_description, description, selling_price, cost_price, sale_price, wholesale_price, stock_quantity, reserved_quantity, low_stock_threshold, blade_material, blade_length, overall_length, blade_thickness, handle_material, weight_grams, sheath_info, finish_info, is_featured, is_best_seller, is_active, is_demo) VALUES
(1, 5, NULL, 'Woodland Classic Damascus Hunting Knife', 'woodland-classic-damascus-hunting-knife', 'WB-HNT-101', 'Hunting Knife', 'Drop-point 256-layer Damascus field knife with stabilized Turkish walnut scales and brass bolster.', '<p>Hand-forged for dependable field dressing and wilderness craft. Features a full tang core, deep raindrop acid etch, and custom saddle-stitched leather sheath.</p>', 195.00, 72.00, 165.00, 115.00, 24, 0, 5, '1095 / 15N20 Damascus (256 Layers)', '4.75 in', '9.25 in', '4.2 mm', 'Stabilized Turkish Walnut', 310, 'Full-Grain Saddle Leather Sheath', 'Raindrop Etched Damascus', 1, 1, 1, 1),
(2, 1, NULL, 'Heritage Damascus Fixed Blade Dagger', 'heritage-damascus-fixed-blade-dagger', 'WB-DAG-102', 'Collector Dagger', 'Symmetrical double-edged ladder Damascus collector dagger with sculpted antique bronze crossguard.', '<p>Precision ground central ridge with balanced weight distribution at the bolster. Housed in a brass-tipped fitted scabbard.</p>', 265.00, 98.00, NULL, 155.00, 16, 0, 4, 'Ladder Pattern Damascus Steel', '6.5 in', '11.4 in', '4.8 mm', 'African Ebony & Bronze', 390, 'Stitched Leather & Brass Scabbard', 'Deep Contrast Ladder Etch', 1, 1, 1, 1),
(3, 2, NULL, 'Royal Pattern Damascus Sword', 'royal-pattern-damascus-sword', 'WB-SWD-103', 'Broad Sword', 'Heirloom full-tang medieval arming sword forged from 320 layers of folded high-carbon Damascus.', '<p>Balanced one-handed royal arming sword featuring a peened brass scent-stopper pommel and ribbed cord-under-leather grip.</p>', 680.00, 260.00, 595.00, 410.00, 8, 0, 2, '320-Layer Twist Damascus', '29.0 in', '36.5 in', '5.5 mm', 'Oxblood Leather Over Hardwood', 1380, 'Wooden Core Leather Scabbard', 'Twist Pattern Mirror Etch', 1, 1, 1, 1),
(4, 3, NULL, 'Forest Edge Damascus Axe', 'forest-edge-damascus-axe', 'WB-AXE-104', 'Bearded Axe', 'Hand-forged bearded camp & bushcraft axe with flame-charred American hickory haft.', '<p>Deeply bearded cutting bit clears brush and splits seasoned kindling with effortless momentum. Includes heavy snap-button leather edge mask.</p>', 290.00, 110.00, NULL, 175.00, 14, 0, 3, 'Folded 1095 / 15N20 Damascus', '5.2 in edge', '19.5 in', '14.0 mm poll', 'Charred American Hickory', 1120, 'Fitted Harness Leather Mask', 'Forge-Scaled Hammer & Etch', 1, 0, 1, 1),
(5, 4, NULL, 'Handmade Walnut Handle Pocket Knife', 'handmade-walnut-handle-pocket-knife', 'WB-PKT-105', 'Folding Pocket Knife', 'Compact liner-lock gentleman folder with feather Damascus blade and figured walnut burl scales.', '<p>Phosphor-bronze washers deliver glass-smooth one-hand thumb-stud deployment with brass file-worked backspacer.</p>', 145.00, 52.00, 125.00, 88.00, 32, 0, 6, 'Feather Pattern Damascus', '3.1 in', '7.2 in', '3.0 mm', 'Figured Walnut Burl & Brass', 145, 'Belt Pouch Included', 'Satin Acid Etch', 1, 1, 1, 1),
(6, 6, NULL, 'Damascus Fillet Knife', 'damascus-fillet-knife', 'WB-FIL-106', 'Fillet Blade', 'Flexible curved angler fillet blade with stabilized forest-green & maple burl grip.', '<p>Tapered spine flexes cleanly along coastal catch contours while holding an effortless razor edge.</p>', 160.00, 58.00, NULL, 96.00, 18, 0, 4, 'Wave Damascus Stainless Core', '7.5 in', '12.5 in', '2.1 mm', 'Forest Maple Burl', 210, 'Waterproofed Leather Sheath', 'Wave Etched High Satin', 1, 0, 1, 1),
(7, 7, 12, 'Damascus Kitchen Chef Knife', 'damascus-kitchen-chef-knife', 'WB-KIT-107', '8-Inch Gyuto Chef', 'Artisan 8-inch culinary gyuto chef blade with octagonal ebony handle and antique gold ferrule.', '<p>Thin behind the edge for paper-thin vegetable prep and clean protein slicing in fine kitchens.</p>', 245.00, 88.00, 210.00, 145.00, 20, 0, 5, '67-Layer VG10 Core Damascus', '8.0 in', '13.2 in', '2.4 mm', 'Octagonal Ebony & Brass', 255, 'Felt-Lined Magnetic Saya Cover', 'Micro-Wave Culinary Polish', 1, 1, 1, 1),
(8, 5, NULL, 'Antler Handle Damascus Knife', 'antler-handle-damascus-knife', 'WB-HNT-108', 'Stag Hunter', 'Genuine shed stag antler handle fixed-blade hunter with mosaic pin and brass bolster.', '<p>Each antler crown provides organic one-of-a-kind grip ergonomics suited to cold-weather field dressing.</p>', 215.00, 80.00, NULL, 128.00, 12, 0, 3, 'Raindrop Damascus Steel', '4.5 in', '9.0 in', '4.0 mm', 'Genuine Crown Stag Antler', 340, 'Tooled Brown Leather Sheath', 'Deep Charcoal Etch', 1, 0, 1, 1),
(9, 5, 11, 'Damascus Bowie Knife', 'damascus-bowie-knife', 'WB-BOW-109', 'Frontier Bowie', 'Commanding 9.5-inch clip-point Bowie knife with brass S-guard and crown stag grip.', '<p>Full heavy clip-point profile crafted for collectors and backcountry expeditions alike.</p>', 340.00, 130.00, 295.00, 205.00, 9, 0, 3, '280-Layer Twist Damascus', '9.5 in', '14.8 in', '5.8 mm', 'Crown Stag & Solid Brass', 620, 'Heavy Frontier Belt Scabbard', 'Antique Twist Contrast', 0, 1, 1, 1),
(10, 4, NULL, 'Premium Damascus Folding Knife', 'premium-damascus-folding-knife', 'WB-PKT-110', 'Backlock Folder', 'Heavy-duty Damascus folding pocket knife with file-worked brass spine and desert ironwood.', '<p>Rock-solid backlock mechanism paired with intricate ladder Damascus steel and lanyard tube.</p>', 175.00, 64.00, NULL, 105.00, 22, 0, 5, 'Ladder Damascus Steel', '3.5 in', '8.0 in', '3.2 mm', 'Desert Ironwood & Brass', 180, 'Hand-Stitched Leather Slip', 'Hand-Buffed Damascus', 0, 0, 1, 1),
(11, 10, NULL, 'Traditional Damascus Utility Knife', 'traditional-damascus-utility-knife', 'WB-UTL-111', 'EDC Utility', 'Compact everyday carry fixed utility knife with rugged green micarta scales and mosaic pins.', '<p>Built for workshop carving, cordage cutting, and camp chores without excess bulk.</p>', 128.00, 45.00, 109.00, 76.00, 35, 0, 6, '1095 / 15N20 Damascus', '3.6 in', '7.8 in', '3.4 mm', 'Canvas Micarta & Brass Pins', 195, 'Horizontal Scout Leather Sheath', 'Dark Acid Wash', 0, 1, 1, 1),
(12, 1, NULL, 'Damascus Collector''s Dagger', 'damascus-collectors-dagger', 'WB-DAG-112', 'Exhibition Dagger', 'Exhibition-grade twisted-star Damascus stiletto dagger with fluted rosewood handle.', '<p>An unmistakable centerpiece for private blade cabinets, finished with hand-engraved bronze fittings.</p>', 310.00, 118.00, NULL, 185.00, 7, 0, 2, 'Twisted Star Damascus', '7.2 in', '12.2 in', '5.0 mm', 'Fluted Rosewood & Bronze', 410, 'Velvet Display Box & Sheath', 'Exhibition Contrast Etch', 0, 0, 1, 1),
(13, 5, NULL, 'Heritage Leather Sheath Knife', 'heritage-leather-sheath-knife', 'WB-HNT-113', 'Bushcraft Skinner', 'Deep-belly skinning knife paired with an heirloom hand-tooled walnut leather sheath.', '<p>Ergonomic finger choil allows fine detail control during skinning and wood feathering.</p>', 185.00, 68.00, NULL, 112.00, 19, 0, 4, 'Random Wave Damascus', '4.2 in', '8.7 in', '3.8 mm', 'Walnut & Brass Spacer', 295, 'Heirloom Tooled Leather Sheath', 'Satin Wave Etch', 0, 0, 1, 1),
(14, 3, NULL, 'Damascus Camp Axe', 'damascus-camp-axe', 'WB-AXE-114', 'Camp Hatchet', 'Compact packable Damascus camp hatchet with oiled hickory handle and brass collar.', '<p>Ideal weight for trail packs and overland kits, balanced for both splitting and carving.</p>', 235.00, 88.00, 205.00, 140.00, 15, 0, 3, '1095 / 15N20 Damascus', '4.4 in edge', '15.0 in', '12.0 mm poll', 'Oiled Hickory & Brass Collar', 860, 'Snap Leather Blade Guard', 'Forge Etched', 0, 0, 1, 1),
(15, 9, NULL, 'Premium Walnut Handle Blade Set', 'premium-walnut-handle-blade-set', 'WB-SET-115', '3-Piece Presentation Set', 'Matched trio of hunting, utility, and paring Damascus blades in a velvet-lined walnut chest.', '<p>Three forged Damascus blades featuring identical walnut burl grain and numbered brass bolsters inside an heirloom chest.</p>', 540.00, 205.00, 480.00, 330.00, 6, 0, 2, '256-Layer Feather Damascus', '3.5 - 6.0 in', 'Matched Set', '3.5 mm', 'Matched Turkish Walnut Burl', 1450, 'Walnut & Forest Velvet Chest', 'Collector Mirror Etch', 0, 1, 1, 1),
(16, 1, NULL, 'Highland Dirk Damascus Dagger', 'highland-dirk-damascus-dagger', 'WB-DAG-116', 'Scottish Dirk', 'Traditional single-edged Highland dirk forged in raindrop Damascus with carved bog-oak hilt.', '<p>Celebrates northern Celtic craftsmanship with scalloped spine filework and brass pommel cap.</p>', 280.00, 106.00, NULL, 170.00, 10, 0, 3, 'Raindrop Damascus Steel', '8.0 in', '13.1 in', '4.5 mm', 'Carved Bog Oak & Brass', 440, 'Brass-Mounted Leather Scabbard', 'Deep Raindrop', 0, 0, 1, 1),
(17, 1, NULL, 'Shadow Boot Damascus Dagger', 'shadow-boot-damascus-dagger', 'WB-DAG-117', 'Boot Dagger', 'Slim low-profile symmetrical Damascus boot dagger with micarta grip and clip sheath.', '<p>Compact yet commanding balance with needle-point spear tip and integrated stainless belt clip.</p>', 165.00, 60.00, NULL, 98.00, 21, 0, 5, 'Twist Damascus Steel', '4.0 in', '7.9 in', '3.6 mm', 'Black Linen Micarta', 215, 'Clip-On Leather Boot Sheath', 'Obsidian Acid Wash', 0, 0, 1, 1),
(18, 2, NULL, 'Templar Crusader Damascus Broadsword', 'templar-crusader-damascus-broadsword', 'WB-SWD-118', 'Longsword', 'Two-handed hand-and-a-half Damascus bastard sword with wheel pommel and broad fuller.', '<p>Hand-ground twin fullers shave distal weight for nimble balance despite substantial reach.</p>', 820.00, 320.00, NULL, 510.00, 4, 0, 2, '350-Layer Ladder Damascus', '33.5 in', '43.0 in', '6.0 mm', 'Espresso Leather & Steel', 1640, 'Full-Length Leather Scabbard', 'Hand-Etched Fullers', 0, 0, 1, 1),
(19, 2, NULL, 'Woodland Ranger Damascus Wakizashi', 'woodland-ranger-damascus-wakizashi', 'WB-SWD-119', 'Wakizashi', 'Curved companion short sword forged in folded Damascus with walnut saya and brass tsuba.', '<p>Blends eastern geometry with Western walnut cabinet joinery.</p>', 590.00, 225.00, 520.00, 360.00, 5, 0, 2, 'Folded Clay-Tempered Damascus', '20.5 in', '29.0 in', '5.2 mm', 'Cord-Wrapped Stingray & Walnut', 980, 'Hand-Fitted Walnut Saya', 'Clay-Hardened Hamon Etch', 0, 0, 1, 1),
(20, 3, NULL, 'Nordic Tomahawk Damascus Axe', 'nordic-tomahawk-damascus-axe', 'WB-AXE-120', 'Throwing & Camp Axe', 'Lightweight bearded Nordic tomahawk forged from folded Damascus billet.', '<p>Sleek tapered cheek geometry designed for carving, limbing, and frontier pack carry.</p>', 260.00, 96.00, NULL, 158.00, 11, 0, 3, 'Ladder Damascus Steel', '4.8 in edge', '17.5 in', '11.0 mm', 'Ash Wood Straight Haft', 780, 'Saddle Leather Edge Cover', 'Deep Contrast Etch', 0, 0, 1, 1),
(21, 3, NULL, 'Timberwolf Double-Bit Damascus Axe', 'timberwolf-double-bit-damascus-axe', 'WB-AXE-121', 'Double-Bit Axe', 'Twin-edged presentation & expedition splitting axe with burned walnut-stained ash haft.', '<p>Balanced symmetry across dual Damascus bevels.</p>', 375.00, 145.00, NULL, 230.00, 6, 0, 2, '256-Layer Wave Damascus', '4.5 in dual', '24.0 in', '16.0 mm', 'Stained Ash Wood', 1520, 'Dual-Mask Leather Harness', 'Forge Etched', 0, 0, 1, 1),
(22, 4, NULL, 'Executive Brass Bolster Damascus Folder', 'executive-brass-bolster-damascus-folder', 'WB-PKT-122', 'Slipjoint Folder', 'Traditional non-locking slipjoint pocket knife with hand-engraved brass bolsters.', '<p>Compliant carry profile in many jurisdictions, crafted with rosewood scales and crisp half-stop.</p>', 135.00, 48.00, NULL, 82.00, 28, 0, 5, 'Raindrop Damascus Steel', '2.8 in', '6.6 in', '2.6 mm', 'East Indian Rosewood', 130, 'Velvet Slip Pouch', 'Mirror Acid Etch', 0, 0, 1, 1),
(23, 4, NULL, 'Tactical Stag Damascus Folding Knife', 'tactical-stag-damascus-folding-knife', 'WB-PKT-123', 'Liner Lock Folder', 'Rugged everyday folding knife combining genuine antler scales with solid brass liners.', '<p>Smooth flipper tab deployment with deep-carry pocket clip.</p>', 168.00, 61.00, 149.00, 102.00, 19, 0, 4, 'Twist Pattern Damascus', '3.4 in', '7.9 in', '3.2 mm', 'Stag Horn & Brass', 170, 'Belt Pouch Included', 'Dark Etch', 0, 0, 1, 1),
(24, 5, 11, 'Timberline Gut-Hook Damascus Skinner', 'timberline-gut-hook-damascus-skinner', 'WB-HNT-124', 'Field Skinner', 'Purpose-built hunting skinner featuring integrated gut hook and non-slip walnut grooves.', '<p>Designed alongside mountain guides for clean big-game field work.</p>', 198.00, 73.00, NULL, 120.00, 15, 0, 4, '1095 / 15N20 Damascus', '4.3 in', '8.8 in', '4.0 mm', 'Grooved Walnut & Brass', 305, 'Vertical Carry Leather Sheath', 'Wave Damascus', 0, 0, 1, 1),
(25, 6, NULL, 'Fjord Flex Damascus Boning & Fillet Knife', 'fjord-flex-damascus-boning-fillet-knife', 'WB-FIL-125', 'Boning / Fillet', 'Ultra-slim long-reach Damascus boning and coastal fillet knife with stabilized burl grip.', '<p>Corrosion-resistant oiled handle resists damp dockside conditions.</p>', 172.00, 63.00, NULL, 104.00, 14, 0, 4, 'High-Carbon Stainless Damascus', '8.2 in', '13.4 in', '2.0 mm', 'Stabilized Blue-Green Burl', 225, 'Fitted Leather Edge Sheath', 'Satin Wave', 0, 0, 1, 1),
(26, 7, 12, 'Artisan Damascus Nakiri Vegetable Cleaver', 'artisan-damascus-nakiri-vegetable-cleaver', 'WB-KIT-126', 'Nakiri Blade', 'Flat-profile culinary nakiri designed for effortless push-cuts and julienne prep.', '<p>Tall knuckle clearance and balanced pinch-grip spine.</p>', 210.00, 76.00, NULL, 125.00, 13, 0, 4, '67-Layer Culinary Damascus', '6.8 in', '12.0 in', '2.2 mm', 'Ebony & Gold Ferrule', 240, 'Wooden Saya Pin Cover', 'High Contrast Etch', 0, 0, 1, 1),
(27, 7, 12, 'Master Butcher Damascus Serb Cleaver', 'master-butcher-damascus-serb-cleaver', 'WB-KIT-127', 'Camp & Kitchen Cleaver', 'Heavy hammered-spine Damascus outdoor and culinary cleaver with full-tang walnut handle.', '<p>Equally at home at an open-fire chuckwagon or butcher block.</p>', 230.00, 84.00, 199.00, 138.00, 17, 0, 4, 'Hammer-Forged Damascus', '7.2 in', '12.3 in', '4.0 mm', 'Riveted Walnut & Brass', 490, 'Full-Grain Leather Belt Sheath', 'Hammered Spine & Etch', 0, 0, 1, 1),
(28, 8, NULL, 'Saddle-Stitched 6-Slot Leather Knife Roll', 'saddle-stitched-6-slot-leather-knife-roll', 'WB-ACC-128', 'Leather Storage Roll', 'Thick vegetable-tanned full-grain espresso leather roll accommodating up to 6 blades.', '<p>Solid antique brass buckles and suede interior pockets protect fine etched finishes during travel.</p>', 140.00, 48.00, NULL, 85.00, 26, 0, 5, 'Full-Grain Vegetable Tanned Leather', 'N/A', '21 x 16 in open', '3.5 mm leather', 'Solid Brass Buckles', 680, 'Self-Rolling Buckle Closure', 'Hand-Burnished Espresso', 0, 0, 1, 1),
(29, 8, NULL, 'Heirloom Blade Care Strop & Camellia Oil Kit', 'heirloom-blade-care-strop-camellia-oil-kit', 'WB-ACC-129', 'Maintenance Kit', 'Double-sided leather paddle strop, honing compound, and pure brass camellia oil dropper.', '<p>Essential routine maintenance kit for preserving carbon Damascus steel luster and edge micro-bevel.</p>', 78.00, 24.00, NULL, 45.00, 42, 0, 8, 'Cowhide Strop & Pure Camellia Oil', 'N/A', '11.5 in paddle', 'N/A', 'Walnut Paddle & Brass Oil Flask', 390, 'Canvas Travel Pouch', 'Oiled Walnut', 0, 0, 1, 1),
(30, 9, NULL, 'Kingmaker Damascus Kukri Expedition Blade', 'kingmaker-damascus-kukri-expedition-blade', 'WB-CUS-130', 'Custom Kukri', 'Forward-weighted curved Damascus kukri forged for jungle, trail, and collector display.', '<p>Thick spine tapers gracefully to a sweeping chopping belly with brass bolster and rosewood handle.</p>', 325.00, 122.00, NULL, 198.00, 8, 0, 2, '256-Layer Twist Damascus', '11.0 in', '16.5 in', '6.5 mm', 'Carved Rosewood & Brass', 760, 'Wood-Reinforced Leather Frog Sheath', 'Deep Charcoal Contrast', 0, 0, 1, 1),
(31, 9, NULL, '2-Piece Sovereign Hunting & Utility Boxed Set', '2-piece-sovereign-hunting-utility-boxed-set', 'WB-CUS-131', 'Gift Presentation Set', 'Matched Damascus hunter and paring utility blade nestled in a fitted walnut presentation box.', '<p>Ready for milestone gifting with matching mosaic bolster pins.</p>', 395.00, 148.00, 355.00, 240.00, 10, 0, 3, 'Raindrop Damascus Steel', '5.0 in & 3.5 in', 'Boxed Pair', '3.8 mm', 'Stabilized Walnut Burl', 980, 'Dual Leather Sheaths + Walnut Box', 'Collector Etch', 0, 0, 1, 1),
(32, 10, NULL, 'Outfitter Damascus Neck & Camp Companion', 'outfitter-damascus-neck-camp-companion', 'WB-UTL-132', 'Compact Fixed Blade', 'Featherweight skeletonized tang Damascus companion blade with micarta scales and lanyard.', '<p>Agile backup knife for backcountry trekking, rope work, and camp fire-craft.</p>', 118.00, 41.00, NULL, 70.00, 30, 0, 6, '1095 / 15N20 Damascus', '3.0 in', '6.7 in', '3.2 mm', 'Olive Canvas Micarta', 165, 'Molded Leather Neck/Belt Sheath', 'Satin Etch', 0, 0, 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Map crisp studio photographs to every single one of the 32 products
INSERT IGNORE INTO product_images (product_id, image_path, thumbnail_path, alt_text, display_order, is_primary) VALUES
(1,  'assets/images/products/hunting-knife.jpg', 'assets/images/products/hunting-knife.jpg', 'Woodland Classic Damascus Hunting Knife', 0, 1),
(1,  'assets/images/craft/craft-forge.jpg',      'assets/images/craft/craft-forge.jpg',      'Damascus Forging Detail', 1, 0),
(2,  'assets/images/products/dagger.jpg',        'assets/images/products/dagger.jpg',        'Heritage Damascus Fixed Blade Dagger', 0, 1),
(3,  'assets/images/products/sword.jpg',         'assets/images/products/sword.jpg',         'Royal Pattern Damascus Sword', 0, 1),
(4,  'assets/images/products/axe.svg',           'assets/images/products/axe.svg',           'Forest Edge Damascus Axe', 0, 1),
(5,  'assets/images/products/pocket-knife.jpg',  'assets/images/products/pocket-knife.jpg',  'Handmade Walnut Handle Pocket Knife', 0, 1),
(6,  'assets/images/products/fillet-knife.jpg',  'assets/images/products/fillet-knife.jpg',  'Damascus Fillet Knife', 0, 1),
(7,  'assets/images/products/chef-knife.jpg',    'assets/images/products/chef-knife.jpg',    'Damascus Kitchen Chef Knife', 0, 1),
(8,  'assets/images/products/bowie-knife.jpg',   'assets/images/products/bowie-knife.jpg',   'Antler Handle Damascus Knife', 0, 1),
(9,  'assets/images/products/bowie-knife.jpg',   'assets/images/products/bowie-knife.jpg',   'Damascus Bowie Knife', 0, 1),
(10, 'assets/images/products/pocket-knife.jpg',  'assets/images/products/pocket-knife.jpg',  'Premium Damascus Folding Knife', 0, 1),
(11, 'assets/images/products/utility-knife.jpg', 'assets/images/products/utility-knife.jpg', 'Traditional Damascus Utility Knife', 0, 1),
(12, 'assets/images/products/dagger.jpg',        'assets/images/products/dagger.jpg',        'Damascus Collector Dagger', 0, 1),
(13, 'assets/images/products/hunting-knife.jpg', 'assets/images/products/hunting-knife.jpg', 'Heritage Leather Sheath Knife', 0, 1),
(14, 'assets/images/products/axe.svg',           'assets/images/products/axe.svg',           'Damascus Camp Axe', 0, 1),
(15, 'assets/images/products/blade-set.jpg',     'assets/images/products/blade-set.jpg',     'Premium Walnut Handle Blade Set', 0, 1),
(16, 'assets/images/products/dagger.jpg',        'assets/images/products/dagger.jpg',        'Highland Dirk Damascus Dagger', 0, 1),
(17, 'assets/images/products/dagger.jpg',        'assets/images/products/dagger.jpg',        'Shadow Boot Damascus Dagger', 0, 1),
(18, 'assets/images/products/sword.jpg',         'assets/images/products/sword.jpg',         'Templar Crusader Damascus Broadsword', 0, 1),
(19, 'assets/images/products/sword.jpg',         'assets/images/products/sword.jpg',         'Woodland Ranger Damascus Wakizashi', 0, 1),
(20, 'assets/images/products/axe.svg',           'assets/images/products/axe.svg',           'Nordic Tomahawk Damascus Axe', 0, 1),
(21, 'assets/images/products/axe.svg',           'assets/images/products/axe.svg',           'Timberwolf Double-Bit Damascus Axe', 0, 1),
(22, 'assets/images/products/pocket-knife.jpg',  'assets/images/products/pocket-knife.jpg',  'Executive Brass Bolster Damascus Folder', 0, 1),
(23, 'assets/images/products/pocket-knife.jpg',  'assets/images/products/pocket-knife.jpg',  'Tactical Stag Damascus Folding Knife', 0, 1),
(24, 'assets/images/products/hunting-knife.jpg', 'assets/images/products/hunting-knife.jpg', 'Timberline Gut-Hook Damascus Skinner', 0, 1),
(25, 'assets/images/products/fillet-knife.jpg',  'assets/images/products/fillet-knife.jpg',  'Fjord Flex Damascus Boning & Fillet Knife', 0, 1),
(26, 'assets/images/products/chef-knife.jpg',    'assets/images/products/chef-knife.jpg',    'Artisan Damascus Nakiri Vegetable Cleaver', 0, 1),
(27, 'assets/images/products/chef-knife.jpg',    'assets/images/products/chef-knife.jpg',    'Master Butcher Damascus Serb Cleaver', 0, 1),
(28, 'assets/images/products/leather-sheath.jpg','assets/images/products/leather-sheath.jpg','Saddle-Stitched 6-Slot Leather Knife Roll', 0, 1),
(29, 'assets/images/products/leather-sheath.jpg','assets/images/products/leather-sheath.jpg','Heirloom Blade Care Strop & Camellia Oil Kit', 0, 1),
(30, 'assets/images/products/bowie-knife.jpg',   'assets/images/products/bowie-knife.jpg',   'Kingmaker Damascus Kukri Expedition Blade', 0, 1),
(31, 'assets/images/products/blade-set.jpg',     'assets/images/products/blade-set.jpg',     '2-Piece Sovereign Hunting & Utility Boxed Set', 0, 1),
(32, 'assets/images/products/utility-knife.jpg', 'assets/images/products/utility-knife.jpg', 'Outfitter Damascus Neck & Camp Companion', 0, 1);

-- ------------------------------------------------------------------------------
-- 4. DEMO BANK ACCOUNTS (Clearly Fictitious — Replace Before Launch!)
-- ------------------------------------------------------------------------------

INSERT INTO bank_accounts (id, bank_name, account_holder_name, account_number, iban, swift_bic, branch_name, currency_code, instructions, is_active, is_demo, display_order) VALUES
(1, 'Demo Meridian Heritage Bank (SAMPLE ONLY)', 'Woodland Blade Atelier LLC (DEMO)', '0000-1234-5678-DEMO', 'US00DEMO000012345678', 'DEMOUS33XXX', 'Bozeman Main Demo Branch', 'USD', 'DEMONSTRATION BANK ACCOUNT ONLY — Do not send real funds. Replace with your business bank details in Admin -> Configuration -> Bank Accounts before launch.', 1, 1, 1),
(2, 'Demo Continental Commercial Bank (SAMPLE ONLY)', 'Woodland Blade Europe Desk (DEMO)', '0000-9876-5432-DEMO', 'DE00DEMO000098765432', 'DEMODEFFXXX', 'Frankfurt Demo Trade Desk', 'USD', 'DEMONSTRATION INTERNATIONAL WIRE ACCOUNT — Include your Order Number as payment reference.', 1, 1, 2)
ON DUPLICATE KEY UPDATE bank_name = VALUES(bank_name);

-- ------------------------------------------------------------------------------
-- 5. SHIPPING ZONES & COMPLIANCE RULES
-- ------------------------------------------------------------------------------

INSERT INTO shipping_zones (id, name, countries_json, excluded_countries_json, is_excluded_zone, base_rate, per_kg_rate, free_shipping_threshold, estimated_days, carrier_name, is_active) VALUES
(1, 'North America Priority', '["US","CA"]', '[]', 0, 18.00, 8.00, 350.00, '3-5 business days', 'UPS / FedEx Priority', 1),
(2, 'Europe & UK Insured Courier', '["DE","FR","NL","SE","NO","CH","IT","ES","GB"]', '[]', 0, 32.00, 14.00, 500.00, '5-8 business days', 'DHL Express Worldwide', 1),
(3, 'Asia-Pacific & Middle East', '["AU","NZ","AE","SA","JP","PK","SG"]', '[]', 0, 38.00, 16.00, 600.00, '6-10 business days', 'DHL Express Worldwide', 1),
(4, 'Worldwide Standard Fallback', '["*"]', '[]', 0, 45.00, 18.00, NULL, '7-14 business days', 'DHL Express', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ------------------------------------------------------------------------------
-- 6. PROMOTIONAL COUPONS & ANIMATED SALE BANNER
-- ------------------------------------------------------------------------------

INSERT INTO coupons (id, code, name, discount_type, discount_value, min_order_amount, max_discount_amount, applies_to, usage_limit, usage_count, is_active) VALUES
(1, 'FORGE10', 'Studio Welcome 10% Off', 'percentage', 10.00, 100.00, 150.00, 'all', 500, 1, 1),
(2, 'WOODLAND25', 'Collector $25 Off', 'fixed', 25.00, 180.00, NULL, 'all', 250, 0, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO announcement_banners (id, title, messages_json, separator_symbol, text_color, bg_color, font_size_px, font_weight, scroll_speed_pps, scroll_direction, pause_on_hover, position, link_type, is_active, display_order) VALUES
(1, 'Primary Header Ticker', '["PREMIUM DAMASCUS STEEL COLLECTION","WORLDWIDE SHIPPING WHERE PERMITTED","VERIFIED ADVANCE BANK TRANSFER CHECKOUT","WHOLESALE INQUIRIES WELCOME","NEW DAMASCUS SWORD COLLECTION NOW AVAILABLE"]', '•', '#F2EDE4', '#183A2C', 12, '600', 65, 'left', 1, 'above_header', 'shop', 1, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), position = VALUES(position);

-- ------------------------------------------------------------------------------
-- 7. DEMO MARKETING CAMPAIGNS, TRACKING LINKS & VISITS
-- ------------------------------------------------------------------------------

INSERT INTO marketing_campaigns (id, name, platform, description, budget_amount, is_active) VALUES
(1, 'Instagram November Showcase', 'Instagram', 'Reels & carousel push for Damascus daggers and hunting knives.', 180.00, 1),
(2, 'Facebook Winter Collectors Sale', 'Facebook', 'Retargeting and catalog ads for Damascus swords and sets.', 140.00, 1),
(3, 'WhatsApp VIP Broadcast', 'WhatsApp', 'Direct collector broadcast list for limited releases.', 0.00, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO tracking_links (id, campaign_id, name, slug, platform, destination_type, destination_id, coupon_id, is_active, is_demo) VALUES
(1, 1, 'Instagram November', 'instagram-november', 'Instagram', 'shop', NULL, 1, 1, 1),
(2, 2, 'Facebook Promotion', 'facebook-sale', 'Facebook', 'product', 3, NULL, 1, 1),
(3, 3, 'WhatsApp VIP Broadcast', 'whatsapp-vip', 'WhatsApp', 'product', 1, 2, 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO tracking_visits (tracking_link_id, visitor_hash, session_id, referrer, is_bot, landed_at) VALUES
(1, SHA2('demo-ig-1',256), 'sess_ig_1', 'https://instagram.com', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY)),
(1, SHA2('demo-ig-2',256), 'sess_ig_2', 'https://instagram.com', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(1, SHA2('demo-ig-3',256), 'sess_ig_3', 'https://instagram.com', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 DAY)),
(1, SHA2('demo-ig-4',256), 'sess_ig_4', 'https://instagram.com', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(2, SHA2('demo-fb-1',256), 'sess_fb_1', 'https://facebook.com', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(2, SHA2('demo-fb-2',256), 'sess_fb_2', 'https://facebook.com', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(3, SHA2('demo-wa-1',256), 'sess_wa_1', 'https://wa.me', 0, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY));

-- ------------------------------------------------------------------------------
-- 8. DEMO ORDERS, PAYMENTS, SHIPMENTS & P&L EXPENSES (`is_demo = 1`)
--    Demonstrates:
--    - Paid Orders counted in Revenue, Best Sellers, P&L & Campaign Confirmed Sales
--    - Unpaid / Proof-Submitted Orders excluded from Confirmed Revenue & P&L
-- ------------------------------------------------------------------------------

INSERT INTO orders (id, order_number, tracking_token, customer_id, guest_email, customer_name, customer_phone, shipping_country, shipping_country_name, shipping_state, shipping_city, shipping_postal_code, shipping_address, age_confirmed, currency_code, exchange_rate_to_base, subtotal, discount_amount, shipping_amount, shipping_cost_actual, tax_amount, grand_total, payment_mode, required_advance_amount, amount_paid, balance_due, payment_status, order_status, stock_reserved, is_demo, placed_at, paid_at) VALUES
(1, 'WB-DEMO-1001', 'demotoken1001abcdef0123456789abcdef0123456789ab', NULL, 'collector1@example.com', 'Arthur Pendelton (Demo)', '+1-555-201-8811', 'US', 'United States', 'Colorado', 'Denver', '80202', '742 Pine Ridge Ave', 1, 'USD', 1.000000, 430.00, 0.00, 0.00, 24.00, 0.00, 430.00, 'full_advance', 430.00, 430.00, 0.00, 'fully_paid', 'delivered', 0, 1, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(2, 'WB-DEMO-1002', 'demotoken1002abcdef0123456789abcdef0123456789ab', NULL, 'collector2@example.com', 'Marcus Lindqvist (Demo)', '+46-70-555-0192', 'SE', 'Sweden', 'Stockholm', 'Stockholm', '11122', 'Kungsgatan 18', 1, 'USD', 1.000000, 595.00, 0.00, 0.00, 42.00, 0.00, 595.00, 'full_advance', 595.00, 595.00, 0.00, 'fully_paid', 'shipped', 0, 1, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 DAY), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(3, 'WB-DEMO-1003', 'demotoken1003abcdef0123456789abcdef0123456789ab', NULL, 'collector3@example.com', 'Elena Vance (Demo)', '+1-555-390-4410', 'US', 'United States', 'Texas', 'Austin', '78701', '310 Oakwood Blvd', 1, 'USD', 1.000000, 335.00, 33.50, 18.00, 16.00, 0.00, 319.50, 'full_advance', 319.50, 319.50, 0.00, 'fully_paid', 'processing', 0, 1, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY), DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(4, 'WB-DEMO-1004', 'demotoken1004abcdef0123456789abcdef0123456789ab', NULL, 'pending@example.com', 'Julian Mercer (Demo)', '+1-555-812-0049', 'US', 'United States', 'Oregon', 'Portland', '97204', '905 Timber Lane', 1, 'USD', 1.000000, 295.00, 0.00, 24.00, 0.00, 0.00, 319.00, 'full_advance', 319.00, 0.00, 319.00, 'verification_pending', 'payment_under_review', 1, 1, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY), NULL)
ON DUPLICATE KEY UPDATE order_number = VALUES(order_number);

INSERT INTO order_items (id, order_id, product_id, product_name_snapshot, sku_snapshot, quantity, unit_price_snapshot, unit_cost_snapshot, line_total, line_cost_total, weight_grams_snapshot) VALUES
(1, 1, 1, 'Woodland Classic Damascus Hunting Knife', 'WB-HNT-101', 1, 165.00, 72.00, 165.00, 72.00, 310),
(2, 1, 2, 'Heritage Damascus Fixed Blade Dagger', 'WB-DAG-102', 1, 265.00, 98.00, 265.00, 98.00, 390),
(3, 2, 3, 'Royal Pattern Damascus Sword', 'WB-SWD-103', 1, 595.00, 260.00, 595.00, 260.00, 1380),
(4, 3, 5, 'Handmade Walnut Handle Pocket Knife', 'WB-PKT-105', 1, 125.00, 52.00, 125.00, 52.00, 145),
(5, 3, 7, 'Damascus Kitchen Chef Knife', 'WB-KIT-107', 1, 210.00, 88.00, 210.00, 88.00, 255),
(6, 4, 9, 'Damascus Bowie Knife', 'WB-BOW-109', 1, 295.00, 130.00, 295.00, 130.00, 620)
ON DUPLICATE KEY UPDATE line_total = VALUES(line_total);

INSERT INTO payments (id, order_id, bank_account_id, payment_method, amount_payable, amount_received, currency_code, transaction_reference, payment_date, sender_name, verification_status, verified_at) VALUES
(1, 1, 1, 'bank_transfer', 430.00, 430.00, 'USD', 'DEMO-WIRE-8821', DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Arthur Pendelton', 'verified', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(2, 2, 2, 'bank_transfer', 595.00, 595.00, 'USD', 'DEMO-SEPA-4410', DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Marcus Lindqvist', 'verified', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(3, 3, 1, 'bank_transfer', 319.50, 319.50, 'USD', 'DEMO-ACH-9032', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Elena Vance', 'verified', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(4, 4, 1, 'bank_transfer', 319.00, 0.00, 'USD', 'DEMO-PEND-7712', CURDATE(), 'Julian Mercer', 'verification_pending', NULL)
ON DUPLICATE KEY UPDATE transaction_reference = VALUES(transaction_reference);

INSERT INTO shipments (id, order_id, carrier, tracking_number, shipping_cost_actual, shipped_at, delivery_status) VALUES
(1, 1, 'UPS Priority', '1ZDEMO999000111', 24.00, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 DAY), 'delivered'),
(2, 2, 'DHL Express Worldwide', 'DHLDEMO555444333', 42.00, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY), 'in_transit')
ON DUPLICATE KEY UPDATE tracking_number = VALUES(tracking_number);

-- Campaign attribution: Orders 1 & 4 came from Instagram (1 paid, 1 unpaid!), Order 2 from Facebook
INSERT INTO order_attributions (order_id, tracking_link_id, campaign_id, platform, link_slug_snapshot, campaign_name_snapshot, attribution_model, click_timestamp) VALUES
(1, 1, 1, 'Instagram', 'instagram-november', 'Instagram November Showcase', 'last_eligible_click_30d', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY)),
(2, 2, 2, 'Facebook', 'facebook-sale', 'Facebook Winter Collectors Sale', 'last_eligible_click_30d', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(3, 3, 3, 'WhatsApp', 'whatsapp-vip', 'WhatsApp VIP Broadcast', 'last_eligible_click_30d', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(4, 1, 1, 'Instagram', 'instagram-november', 'Instagram November Showcase', 'last_eligible_click_30d', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY))
ON DUPLICATE KEY UPDATE platform = VALUES(platform);

INSERT INTO expenses (id, expense_category_id, title, amount, currency_code, exchange_rate_to_base, expense_date, payment_method, vendor_name, marketing_campaign_id, is_demo) VALUES
(1, 1, 'Instagram Reels Sponsored Boost (Demo)', 120.00, 'USD', 1.000000, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Business Card', 'Meta Platforms', 1, 1),
(2, 3, 'Walnut Velvet Presentation Boxes Batch (Demo)', 85.00, 'USD', 1.000000, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Bank Transfer', 'Timber Box Craft', NULL, 1),
(3, 6, 'Monthly cPanel Cloud Hosting (Demo)', 29.00, 'USD', 1.000000, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Business Card', 'Cloud Host', NULL, 1),
(4, 4, '1095 / 15N20 Raw Steel Billet Restock (Demo - Excluded from OpEx)', 650.00, 'USD', 1.000000, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'Bank Transfer', 'Sheffield Steel Supply', NULL, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- ------------------------------------------------------------------------------
-- 9. DEMONSTRATION CUSTOMER REVIEWS (Clearly marked `is_demo = 1`)
-- ------------------------------------------------------------------------------

INSERT INTO product_reviews (id, product_id, reviewer_name, rating, title, body, is_verified_purchase, is_demo, status) VALUES
(1, 1, 'Daniel R. (Demo Reviewer)', 5, 'Extraordinary Raindrop Pattern & Grip', 'The balance right behind the brass bolster feels natural in the hand, and the leather sheath stitching is built like an heirloom.', 0, 1, 'approved'),
(2, 3, 'Henrik V. (Demo Reviewer)', 5, 'A Museum-Quality Damascus Arming Sword', 'The twist Damascus wave pattern runs cleanly from guard to tip. Bank transfer verification was straightforward and tracking arrived promptly.', 0, 1, 'approved'),
(3, 7, 'Chef Mireille K. (Demo Reviewer)', 5, 'Effortless Kitchen Precision', 'Glides cleanly through dense root vegetables with an octagonal ebony grip that remains comfortable through long prep sessions.', 0, 1, 'approved')
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- ------------------------------------------------------------------------------
-- 10. RUNNING HOMEPAGE ARTICLES & SOCIAL / ETSY / MARKETPLACE PLATFORMS
-- ------------------------------------------------------------------------------

INSERT IGNORE INTO homepage_articles (id, title, slug, category_label, excerpt, body_html, image_path, link_url, display_order, is_active, is_demo) VALUES
(1, 'Inside 256-Layer Pattern Welding', 'inside-256-layer-pattern-welding', 'Metallurgy', 'How alternating billets of 1095 high-carbon steel and 15N20 nickel steel fuse at 1,100°C to reveal permanent organic wave grain.', '<p>True pattern-welded Damascus steel is never surface laser-etched. At Woodland Blade, alternating bars of 1095 carbon steel and 15N20 nickel-alloy steel are stacked, fluxed, forge-welded, drawn, cut, and re-stacked until exceeding 256 alternating layers.</p><p>After precision grinding and differential heat treatment, ferric chloride etching darkens the 1095 layers while leaving nickel-rich 15N20 ridges gleaming silver.</p>', 'assets/images/craft/craft-forge.jpg', '/about', 1, 1, 1),
(2, 'Why Stabilized Turkish Walnut Outlasts Ordinary Timber', 'stabilized-turkish-walnut-handles', 'Handle Craft', 'Vacuum-resin stabilization protects heirloom burl wood against backcountry moisture, sweat, and seasonal cracking.', '<p>Natural burl wood carries mesmerizing figure, yet untreated hardwood expands in wet forests and shrinks in arid climates. We vacuum-cure kiln-dried Turkish walnut and maple burl scales so every bolster seam remains flush across decades of field work.</p>', 'assets/images/products/hunting-knife.jpg', '/category/hunting-knives', 2, 1, 1),
(3, 'Balancing a Royal Damascus Arming Sword', 'balancing-royal-damascus-arming-sword', 'Swordsmithing', 'Distal taper and pommel mass transform a 36-inch steel blade into an agile, responsive extension of the wrist.', '<p>A decorative wall-hanger feels tip-heavy and sluggish. By forging progressive distal taper from guard to point and tuning a solid brass scent-stopper pommel, our arming swords center balance within inches of the crossguard.</p>', 'assets/images/products/sword.jpg', '/category/damascus-swords', 3, 1, 1),
(4, 'Protecting Carbon Damascus Steel From Coastal Humidity', 'protecting-carbon-damascus-steel', 'Blade Care', 'Three minutes with warm water, dry linen, and pure camellia oil preserves deep contrast etching for generations.', '<p>High-carbon steel rewards attentive care. Rinse acidic fruit or salt moisture immediately, dry thoroughly, apply two drops of food-safe camellia or mineral oil, and store fixed blades beside—rather than inside—leather sheaths during off-season months.</p>', 'assets/images/products/leather-sheath.jpg', '/category/handmade-accessories', 4, 1, 1),
(5, 'Choosing Between Drop-Point & Bowie Field Profiles', 'drop-point-vs-bowie-profiles', 'Field Guide', 'Comparing controlled tip geometry for precision skinning against clip-point chopping reach in deep timber.', '<p>A compact 4.75-inch drop-point hunter keeps the tip controlled during game dressing, whereas a 9.5-inch full-tang Bowie offers sweeping camp clearing power and unmistakable heritage presence.</p>', 'assets/images/products/bowie-knife.jpg', '/category/hunting-knives', 5, 1, 1),
(6, 'Bearded Axe Geometry for Trail & Timber Craft', 'bearded-axe-geometry', 'Axes & Timber', 'Why the swept lower beard lets your hand choke up beneath the bit for delicate carving and feather-sticking.', '<p>Unlike generic hardware hatchets, a traditional bearded Damascus bit lightens head swing weight while allowing safe finger placement directly behind the cutting edge for fine woodwork around camp.</p>', 'assets/images/products/axe.svg', '/category/damascus-axes', 6, 1, 1);

INSERT IGNORE INTO social_platforms (platform_key, name, platform_type, url, badge_text, display_order, is_enabled, is_system) VALUES
('instagram', 'Instagram', 'social', 'https://instagram.com/woodlandblade', 'IG', 1, 1, 1),
('facebook', 'Facebook', 'social', 'https://facebook.com/woodlandblade', 'FB', 2, 1, 1),
('etsy', 'Etsy Store', 'marketplace', 'https://www.etsy.com/shop/woodlandblade', 'Etsy', 3, 1, 1),
('tiktok', 'TikTok', 'social', 'https://tiktok.com/@woodlandblade', 'TT', 4, 1, 1),
('pinterest', 'Pinterest', 'social', 'https://pinterest.com/woodlandblade', 'Pin', 5, 1, 1),
('youtube', 'YouTube', 'social', 'https://youtube.com/@woodlandblade', 'YT', 6, 1, 1),
('amazon_handmade', 'Amazon Handmade', 'marketplace', '', 'AMZ', 7, 0, 0),
('ebay', 'eBay Store', 'marketplace', '', 'eBay', 8, 0, 0);

INSERT IGNORE INTO hero_showcase_items (product_id, custom_label, display_order, is_active) VALUES
(3, 'Damascus Sword', 1, 1),
(2, 'Damascus Dagger', 2, 1),
(1, 'Hunting Knife', 3, 1),
(4, 'Damascus Axe', 4, 1),
(10, 'Pocket Knife', 5, 1),
(9, 'Bowie Masterwork', 6, 1);

SET FOREIGN_KEY_CHECKS = 1;

