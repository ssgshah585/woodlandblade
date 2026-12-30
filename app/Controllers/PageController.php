<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Validator;
use App\Models\Article;
use App\Models\ContentPage;
use App\Services\MailService;

class PageController
{
    public function showPage(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $page = ContentPage::findBySlug($slug);
        if (!$page && in_array($slug, ['terms-conditions', 'terms'], true)) {
            $page = ContentPage::findBySlug('terms-and-conditions');
        }
        if (!$page && in_array($slug, ['refund', 'refunds'], true)) {
            $page = ContentPage::findBySlug('refund-policy');
        }
        if (!$page && in_array($slug, ['return-exchange', 'returns'], true)) {
            $page = ContentPage::findBySlug('return-exchange-policy');
        }
        if (!$page) {
            Response::notFound();
            return;
        }
        Response::html(View::render('storefront/pages/cms_page', [
            'pageTitle' => ($page['seo_title'] ?: $page['title']) . ' | Woodland Blade',
            'metaDescription' => $page['seo_description'] ?: str_limit(strip_tags($page['body_html']), 155),
            'canonicalUrl' => full_url('/page/' . $page['slug']),
            'page' => $page,
        ], 'layouts/storefront'));
    }

    public function about(Request $request): void
    {
        $page = ContentPage::findBySlug('about-us');
        $sections = ContentPage::getHomepageSections();
        Response::html(View::render('storefront/pages/about', [
            'pageTitle' => ($page['seo_title'] ?? 'Our Craft & Heritage') . ' | Woodland Blade',
            'metaDescription' => $page['seo_description'] ?? 'Learn about Woodland Blade Damascus forging traditions, handle craftsmanship, and inspection standards.',
            'canonicalUrl' => full_url('/about'),
            'page' => $page,
            'sections' => $sections,
        ], 'layouts/storefront'));
    }

    public function wholesale(Request $request): void
    {
        $page = ContentPage::findBySlug('wholesale');
        Response::html(View::render('storefront/pages/wholesale', [
            'pageTitle' => 'Wholesale & Custom Commissions | Woodland Blade',
            'metaDescription' => 'Partner with Woodland Blade for boutique retail stockists, bespoke collector sets, and wholesale Damascus blades.',
            'canonicalUrl' => full_url('/wholesale'),
            'page' => $page,
        ], 'layouts/storefront'));
    }

    public function contact(Request $request): void
    {
        Response::html(View::render('storefront/pages/contact', [
            'pageTitle' => 'Contact Us | Woodland Blade',
            'metaDescription' => 'Contact Woodland Blade customer support, order assistance, or custom bladesmithing desk.',
            'canonicalUrl' => full_url('/contact'),
        ], 'layouts/storefront'));
    }

    public function article(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $article = Article::findBySlug($slug);
        if (!$article) {
            Response::notFound();
            return;
        }
        Response::html(View::render('storefront/pages/article', [
            'pageTitle' => $article['title'] . ' | Forge Journal | Woodland Blade',
            'metaDescription' => str_limit($article['excerpt'], 155),
            'canonicalUrl' => full_url('/article/' . $article['slug']),
            'ogImage' => full_url($article['image_path'] ?: 'assets/images/craft/craft-forge.jpg'),
            'article' => $article,
        ], 'layouts/storefront'));
    }

    public function submitInquiry(Request $request): void
    {
        $input = $request->all();
        $errors = Validator::validate($input, [
            'full_name' => 'required|min:2|max:120',
            'email' => 'required|email|max:160',
            'subject' => 'required|min:3|max:200',
            'message' => 'required|min:10|max:4000',
        ]);

        if (!empty($errors)) {
            Session::flashOld($input);
            Session::flash('form_errors', Validator::firstErrors($errors));
            Session::flash('error', 'Please fill out all required inquiry fields.');
            Response::redirect($request->referer() ?: '/contact');
            return;
        }

        $type = in_array($input['inquiry_type'] ?? 'contact', ['contact', 'product', 'wholesale', 'custom_order'], true)
            ? $input['inquiry_type']
            : 'contact';
        $productId = !empty($input['product_id']) ? (int) $input['product_id'] : null;

        $id = (int) Database::insert(
            'INSERT INTO contact_inquiries (inquiry_type, product_id, full_name, email, phone, company, country, subject, message, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "new", ?, ?)',
            [
                $type,
                $productId,
                trim((string) $input['full_name']),
                trim((string) $input['email']),
                trim((string) ($input['phone'] ?? '')),
                trim((string) ($input['company'] ?? '')),
                trim((string) ($input['country'] ?? '')),
                trim((string) $input['subject']),
                trim((string) $input['message']),
                gmdate('Y-m-d H:i:s'),
                gmdate('Y-m-d H:i:s'),
            ]
        );

        try {
            $adminEmail = (string) (App::settings()['contact_email'] ?? config('mail.admin_notify_email', 'admin@woodlandblade.com'));
            $inq = Database::fetchOne('SELECT * FROM contact_inquiries WHERE id = ?', [$id]);
            (new MailService())->sendTemplate(
                $adminEmail,
                'Woodland Blade Desk',
                "New {$type} inquiry: {$inq['subject']}",
                'inquiry_notification',
                ['inquiry' => $inq],
                'inquiry',
                $id
            );
        } catch (\Throwable) {
        }

        Session::flash('success', 'Thank you for reaching out. Your inquiry has been received by our specialist team.');
        Response::redirect($request->referer() ?: '/contact');
    }

    public function faq(Request $request): void
    {
        $faqs = Database::fetchAll('SELECT * FROM support_faqs WHERE is_active = 1 ORDER BY display_order ASC, id ASC');
        Response::html(View::render('storefront/pages/faq', [
            'pageTitle' => 'Frequently Asked Questions (FAQ) | Woodland Blade',
            'metaDescription' => 'Find answers to common questions about Woodland Blade orders, advance bank payments, $10 USD courier shipping, delivery times, and 14-day returns.',
            'canonicalUrl' => full_url('/faq'),
            'faqs' => $faqs,
        ], 'layouts/storefront'));
    }

    public function complaint(Request $request): void
    {
        Response::html(View::render('storefront/pages/complaint', [
            'pageTitle' => 'Customer Complaint & Dispute Facility | Woodland Blade',
            'metaDescription' => 'Submit a formal customer complaint, report damaged shipments, or request executive dispute resolution with Woodland Blade.',
            'canonicalUrl' => full_url('/complaint'),
        ], 'layouts/storefront'));
    }

    public function submitComplaint(Request $request): void
    {
        $input = $request->all();
        $errors = Validator::validate($input, [
            'full_name' => 'required|min:2|max:120',
            'email' => 'required|email|max:160',
            'subject' => 'required|min:3|max:200',
            'message' => 'required|min:10|max:4000',
        ]);

        if (!empty($errors)) {
            Session::flashOld($input);
            Session::flash('form_errors', Validator::firstErrors($errors));
            Session::flash('error', 'Please fill out all required complaint fields.');
            Response::redirect('/complaint');
            return;
        }

        $ref = 'CMP-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $cat = trim((string) ($input['category'] ?? 'General Complaint'));
        $orderNum = trim((string) ($input['order_number'] ?? ''));
        $orderId = null;
        if ($orderNum !== '') {
            $orderRow = Database::fetchOne('SELECT id FROM orders WHERE order_number = ? LIMIT 1', [$orderNum]);
            if ($orderRow) {
                $orderId = (int) $orderRow['id'];
            }
        }
        $cid = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
        $now = gmdate('Y-m-d H:i:s');

        $fullSubject = "[{$cat}] " . trim((string) $input['subject']);
        if ($orderNum !== '') {
            $fullSubject .= " (Order: {$orderNum})";
        }

        Database::insert(
            'INSERT INTO contact_inquiries (inquiry_type, product_id, customer_id, order_id, complaint_ref, full_name, email, phone, company, country, subject, message, status, created_at, updated_at)
             VALUES ("complaint", NULL, ?, ?, ?, ?, ?, ?, "", "", ?, ?, "new", ?, ?)',
            [
                $cid,
                $orderId,
                $ref,
                trim((string) $input['full_name']),
                trim((string) $input['email']),
                trim((string) ($input['phone'] ?? '')),
                $fullSubject,
                trim((string) $input['message']),
                $now,
                $now,
            ]
        );

        Session::flash('success', "Your complaint has been registered with reference {$ref}. Our client resolution desk will investigate and respond within 24–48 hours.");
        Response::redirect('/complaint');
    }
}

