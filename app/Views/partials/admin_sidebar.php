<?php
use App\Helpers\Security;

$nav = $activeNav ?? '';
$link = function (string $key, string $href, string $label, string $iconName, ?string $perm = null) use ($nav): string {
    if ($perm !== null && !Security::adminHasPermission($perm)) {
        return '';
    }
    $active = $nav === $key;
    $cls = $active
        ? 'bg-forest/80 text-gold border-gold/40 font-semibold'
        : 'text-silver hover:bg-white/5 hover:text-champagne border-transparent';
    return '<a href="' . e(url($href)) . '" class="flex items-center gap-2.5 rounded-lg border px-3 py-2 text-xs transition ' . $cls . '">'
        . icon($iconName, 'w-4 h-4 shrink-0') . '<span>' . e($label) . '</span></a>';
};
?>
<aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:static lg:translate-x-0 flex flex-col border-r border-gold/20 bg-graphite transition-transform duration-200">
  <div class="flex h-16 items-center gap-3 border-b border-gold/15 px-5 shrink-0">
    <?= brand_monogram_html($siteSettings ?? [], 'h-8 w-8') ?>
    <div>
      <span class="block font-serif text-base font-semibold tracking-wider text-champagne uppercase"><?= e($siteSettings['site_name'] ?? 'Woodland Blade') ?></span>
      <span class="block text-[9px] tracking-[0.25em] text-gold uppercase">Executive Admin</span>
    </div>
  </div>

  <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Overview</p>
      <div class="space-y-0.5">
        <?= $link('dashboard', '/admin', 'Dashboard', 'chart', 'overview.dashboard') ?>
        <?= $link('analytics', '/admin/analytics', 'Analytics', 'globe', 'overview.analytics') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Catalog</p>
      <div class="space-y-0.5">
        <?= $link('products', '/admin/products', 'All Products', 'package', 'catalog.view') ?>
        <?= $link('product_create', '/admin/products/create', 'Add New Product', 'plus', 'catalog.manage') ?>
        <?= $link('categories', '/admin/categories', 'Categories', 'layers', 'catalog.view') ?>
        <?= $link('inventory', '/admin/inventory', 'Inventory', 'shield', 'catalog.inventory') ?>
        <?= $link('reviews', '/admin/reviews', 'Product Reviews', 'star', 'catalog.reviews') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Sales &amp; Advance Pay</p>
      <div class="space-y-0.5">
        <?= $link('orders', '/admin/orders', 'Orders', 'cart', 'sales.orders.view') ?>
        <?= $link('custom_orders', '/admin/custom-orders', 'Custom Made & Quotes', 'edit', 'sales.orders.view') ?>
        <?= $link('payments', '/admin/payments', 'Payments Ledger', 'bank', 'sales.orders.view') ?>
        <?= $link('payment_verification', '/admin/payments/verification', 'Payment Verification', 'check-circle', 'sales.payments.verify') ?>
        <?= $link('customers', '/admin/customers', 'Customers', 'user', 'sales.customers') ?>
        <?= $link('refunds', '/admin/refunds', 'Refunds', 'alert', 'sales.refunds') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Customer Support</p>
      <div class="space-y-0.5">
        <?= $link('support_inbox', '/admin/support', 'AI & Live Support', 'message', 'support.inbox') ?>
        <?= $link('support_settings', '/admin/support/settings', 'Chatbot Settings & FAQs', 'sparkles', 'support.settings') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Finance &amp; P&amp;L</p>
      <div class="space-y-0.5">
        <?= $link('pnl', '/admin/finance/profit-loss', 'Profit & Loss', 'dollar', 'finance.view') ?>
        <?= $link('revenue_reports', '/admin/finance/revenue', 'Revenue Reports', 'chart', 'finance.view') ?>
        <?= $link('expenses', '/admin/finance/expenses', 'Expense Management', 'tag', 'finance.expenses') ?>
        <?= $link('profitability', '/admin/finance/profitability', 'Product Profitability', 'award', 'finance.view') ?>
        <?= $link('financial_exports', '/admin/finance/exports', 'Financial Exports', 'download', 'finance.export') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Marketing</p>
      <div class="space-y-0.5">
        <?= $link('tracking_links', '/admin/marketing/tracking-links', 'Sales Tracking Links', 'link', 'marketing.links') ?>
        <?= $link('campaign_analytics', '/admin/marketing/campaign-analytics', 'Campaign Analytics', 'chart', 'marketing.links') ?>
        <?= $link('coupons', '/admin/marketing/coupons', 'Discount Coupons', 'tag', 'marketing.coupons') ?>
        <?= $link('banners', '/admin/marketing/banners', 'Sale Banners', 'megaphone', 'marketing.banners') ?>
        <?= $link('newsletter', '/admin/marketing/newsletter', 'Newsletter', 'mail', 'marketing.newsletter') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Website CMS</p>
      <div class="space-y-0.5">
        <?= $link('brand_monogram', '/admin/website/brand', 'Monogram & Brand', 'award', 'website.cms') ?>
        <?= $link('animation_showcase', '/admin/website/animations', '3D Showcase & Animations', 'sparkles', 'website.cms') ?>
        <?= $link('homepage_articles', '/admin/website/articles', 'Running Articles', 'megaphone', 'website.cms') ?>
        <?= $link('homepage_editor', '/admin/website/homepage', 'Homepage Editor', 'edit', 'website.cms') ?>
        <?= $link('content_pages', '/admin/website/pages', 'Content Pages', 'layers', 'website.cms') ?>
        <?= $link('media_library', '/admin/website/media', 'Media Library', 'upload', 'website.media') ?>
        <?= $link('seo_settings', '/admin/website/seo', 'SEO Settings', 'search', 'website.cms') ?>
        <?= $link('social_links', '/admin/website/social', 'Social, Etsy & Platforms', 'share', 'website.cms') ?>
        <?= $link('inquiries', '/admin/website/inquiries', 'Inquiries Inbox', 'mail', 'website.inquiries') ?>
      </div>
    </div>

    <div>
      <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-[0.22em] text-gold/70">Configuration</p>
      <div class="space-y-0.5">
        <?= $link('bank_accounts', '/admin/settings/bank-accounts', 'Bank Accounts', 'bank', 'settings.banking') ?>
        <?= $link('shipping_settings', '/admin/settings/shipping', 'Shipping Settings', 'truck', 'settings.shipping') ?>
        <?= $link('currency_settings', '/admin/settings/currency', 'Currency Settings', 'dollar', 'settings.currency') ?>
        <?= $link('tax_settings', '/admin/settings/tax', 'Tax Settings', 'tag', 'settings.currency') ?>
        <?= $link('admin_users', '/admin/settings/users', 'Admin Users & Roles', 'lock', 'settings.users') ?>
        <?= $link('security_settings', '/admin/settings/security', 'Security & Logs', 'shield', 'settings.general') ?>
        <?= $link('general_settings', '/admin/settings/general', 'General & SMTP', 'settings', 'settings.general') ?>
        <?= $link('data_management', '/admin/settings/data-management', 'Data Management', 'trash', 'settings.general') ?>
      </div>
    </div>
  </nav>
</aside>

