<?php
declare(strict_types=1);

/**
 * RBAC Permission Definitions for Woodland Blade Admin Panel.
 * Super Admin (`super_admin` role slug) implicitly holds all permissions.
 */
return [
    'overview.dashboard'    => 'View Admin Overview & Executive KPIs',
    'overview.analytics'    => 'View Storefront & Sales Analytics',
    'catalog.view'          => 'View Products, Categories & Inventory',
    'catalog.manage'        => 'Create, Edit, Duplicate & Archive Products/Categories',
    'catalog.inventory'     => 'Adjust Inventory & Stock Thresholds',
    'catalog.reviews'       => 'Moderate Customer Reviews',
    'sales.orders.view'     => 'View Orders & Customer Details',
    'sales.orders.manage'   => 'Update Order Status, Shipments & Packing Slips',
    'sales.payments.verify' => 'Verify or Reject Bank Transfer Proofs',
    'sales.refunds'         => 'Issue Refunds & Cancellations',
    'sales.customers'       => 'View & Manage Customer Accounts',
    'finance.view'          => 'View Profit & Loss, Revenue & Product Profitability',
    'finance.expenses'      => 'Create, Edit & Delete Expenses and Adjustments',
    'finance.export'        => 'Export Financial PDF & CSV Statements',
    'marketing.links'       => 'Create & Manage Sales Tracking Links',
    'marketing.coupons'     => 'Create & Manage Discount Coupons',
    'marketing.banners'     => 'Manage Animated Announcement & Sale Banners',
    'marketing.newsletter'  => 'View & Export Newsletter Subscribers',
    'website.cms'           => 'Edit Homepage Sections, CMS Pages & SEO',
    'website.media'         => 'Manage Media Library',
    'website.inquiries'     => 'View & Respond to Contact/Wholesale Inquiries',
    'settings.banking'      => 'Manage Bank Accounts & Advance Payment Modes',
    'settings.shipping'     => 'Manage Shipping Zones, Carriers & Restrictions',
    'settings.currency'     => 'Manage Currencies, Exchange Rates & Tax',
    'settings.users'        => 'Manage Admin Users & Role Permissions',
    'settings.general'      => 'Manage Store General, Security & Email Settings',
];

