<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Models\BankAccount;
use App\Models\CustomOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ShippingZone;

class AccountController
{
    public function index(Request $request): void
    {
        $cid = (int) Session::get('customer_id');
        $customer = Customer::find($cid);
        unset($customer['password_hash']);
        $orders = Customer::getOrders($cid);
        $customOrders = CustomOrder::forCustomer($cid, (string) ($customer['email'] ?? ''));
        $addresses = Customer::getAddresses($cid);
        $complaints = Database::fetchAll(
            'SELECT * FROM contact_inquiries WHERE (customer_id = ? OR email = ?) AND inquiry_type = "complaint" ORDER BY id DESC',
            [$cid, (string) ($customer['email'] ?? '')]
        );
        $faqs = Database::fetchAll('SELECT * FROM support_faqs WHERE is_active = 1 ORDER BY display_order ASC, id ASC');
        $cartSummary = (new \App\Services\CartService())->getCartSummary();

        $html = View::render('storefront/account/dashboard', [
            'pageTitle' => 'Collector Panel | Woodland Blade',
            'customer' => $customer,
            'orders' => $orders,
            'customOrders' => $customOrders,
            'addresses' => $addresses,
            'complaints' => $complaints,
            'faqs' => $faqs,
            'cartSummary' => $cartSummary,
            'countries' => ShippingZone::getAvailableCountries(),
        ], 'layouts/storefront');
        Response::html($html);
    }

    public function submitComplaint(Request $request): void
    {
        $cid = (int) Session::get('customer_id');
        $customer = Customer::find($cid);
        $subject = trim((string) $request->input('subject', ''));
        $message = trim((string) $request->input('message', ''));
        $orderId = !empty($request->input('order_id')) ? (int) $request->input('order_id') : null;
        $category = trim((string) $request->input('category', 'General Complaint'));

        if ($subject === '' || $message === '') {
            Session::flash('error', 'Please provide both a subject and detailed description of your complaint.');
            Response::redirect('/account#complaints');
            return;
        }

        $ref = 'CMP-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now = gmdate('Y-m-d H:i:s');
        $fullSubject = "[{$category}] {$subject}";

        if ($orderId) {
            $orderNum = Database::fetchColumn('SELECT order_number FROM orders WHERE id = ? AND customer_id = ?', [$orderId, $cid]);
            if ($orderNum) {
                $fullSubject .= " (Order: {$orderNum})";
            }
        }

        Database::insert(
            'INSERT INTO contact_inquiries (inquiry_type, customer_id, order_id, complaint_ref, full_name, email, phone, country, subject, message, status, created_at, updated_at)
             VALUES ("complaint", ?, ?, ?, ?, ?, ?, "", ?, ?, "new", ?, ?)',
            [
                $cid,
                $orderId,
                $ref,
                $customer['full_name'],
                $customer['email'],
                $customer['phone'] ?? '',
                $fullSubject,
                $message,
                $now,
                $now,
            ]
        );

        Session::flash('success', "Your complaint has been submitted successfully with reference {$ref}. Our specialist team will investigate and respond within 24–48 hours.");
        Response::redirect('/account#complaints');
    }

    public function orderDetail(Request $request, array $params): void
    {
        $cid = (int) Session::get('customer_id');
        $orderNumber = (string) ($params['orderNumber'] ?? '');
        $row = Database::fetchOne('SELECT id FROM orders WHERE order_number = ? AND customer_id = ? LIMIT 1', [$orderNumber, $cid]);
        if (!$row) {
            Response::notFound();
            return;
        }
        $order = Order::findDetailed((int) $row['id']);
        $html = View::render('storefront/order_tracking', [
            'pageTitle' => "Order {$order['order_number']} | Woodland Blade",
            'order' => $order,
            'lookupError' => null,
            'banks' => BankAccount::getActive(),
        ], 'layouts/storefront');
        Response::html($html);
    }

    public function updateProfile(Request $request): void
    {
        $cid = (int) Session::get('customer_id');
        $name = trim((string) $request->input('full_name', ''));
        $phone = trim((string) $request->input('phone', ''));
        if ($name === '') {
            Session::flash('error', 'Full name cannot be empty.');
            Response::redirect('/account');
            return;
        }
        Database::execute('UPDATE customers SET full_name = ?, phone = ?, updated_at = ? WHERE id = ?', [
            $name, $phone, gmdate('Y-m-d H:i:s'), $cid,
        ]);
        $newPass = (string) $request->input('new_password', '');
        if ($newPass !== '') {
            if (strlen($newPass) < 8) {
                Session::flash('error', 'New password must be at least 8 characters.');
                Response::redirect('/account');
                return;
            }
            Database::execute('UPDATE customers SET password_hash = ? WHERE id = ?', [Security::hashPassword($newPass), $cid]);
        }
        $fresh = Customer::find($cid);
        unset($fresh['password_hash']);
        Session::set('customer_user', $fresh);
        Session::flash('success', 'Account profile updated.');
        Response::redirect('/account');
    }

    public function saveAddress(Request $request): void
    {
        $cid = (int) Session::get('customer_id');
        $countries = ShippingZone::getAvailableCountries();
        $code = strtoupper(trim((string) $request->input('country_code', 'US')));
        $countryName = $countries[$code] ?? $code;
        $isDefault = !empty($request->input('is_default')) ? 1 : 0;

        if ($isDefault) {
            Database::execute('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?', [$cid]);
        }
        Database::insert(
            'INSERT INTO customer_addresses (customer_id, label, full_name, phone, country_code, country_name, state_province, city, postal_code, address_line1, is_default)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $cid,
                trim((string) $request->input('label', 'Shipping Address')),
                trim((string) $request->input('full_name', '')),
                trim((string) $request->input('phone', '')),
                $code,
                $countryName,
                trim((string) $request->input('state_province', '')),
                trim((string) $request->input('city', '')),
                trim((string) $request->input('postal_code', '')),
                trim((string) $request->input('address_line1', '')),
                $isDefault,
            ]
        );
        Session::flash('success', 'Address saved to your account.');
        Response::redirect('/account');
    }

    public function deleteAddress(Request $request): void
    {
        $cid = (int) Session::get('customer_id');
        $id = (int) $request->input('address_id', 0);
        Database::execute('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?', [$id, $cid]);
        Session::flash('info', 'Address removed.');
        Response::redirect('/account');
    }

    public function wishlist(Request $request): void
    {
        $cid = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
        $products = [];

        if ($cid) {
            $products = Database::fetchAll(
                'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                        (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC LIMIT 1) AS primary_image
                 FROM wishlists w
                 JOIN products p ON p.id = w.product_id
                 JOIN categories c ON c.id = p.category_id
                 WHERE w.customer_id = ? AND p.is_active = 1 AND p.is_archived = 0
                 ORDER BY w.created_at DESC',
                [$cid]
            );
        } else {
            $ids = array_values(array_filter(array_map('intval', (array) Session::get('guest_wishlist', []))));
            if (!empty($ids)) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $products = Database::fetchAll(
                    "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                            (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC LIMIT 1) AS primary_image
                     FROM products p JOIN categories c ON c.id = p.category_id
                     WHERE p.id IN ({$in}) AND p.is_active = 1 AND p.is_archived = 0",
                    $ids
                );
            }
        }

        foreach ($products as &$p) {
            $p['available_stock'] = max(0, (int) $p['stock_quantity'] - (int) $p['reserved_quantity']);
            $p['effective_price'] = product_effective_price($p);
            $p['discount_percent'] = product_discount_percent($p);
            $p['primary_image'] = $p['primary_image'] ?: 'assets/images/products/hunting-knife.jpg';
        }

        Response::html(View::render('storefront/account/wishlist', [
            'pageTitle' => 'Saved Wishlist | Woodland Blade',
            'products' => $products,
        ], 'layouts/storefront'));
    }

    public function toggleWishlist(Request $request): void
    {
        $productId = (int) $request->input('product_id', 0);
        if ($productId <= 0) {
            Response::json(['ok' => false, 'error' => 'Invalid product.'], 422);
            return;
        }
        $added = false;
        if ($cid = Session::get('customer_id')) {
            $exists = Database::fetchOne('SELECT id FROM wishlists WHERE customer_id = ? AND product_id = ?', [(int) $cid, $productId]);
            if ($exists) {
                Database::execute('DELETE FROM wishlists WHERE id = ?', [$exists['id']]);
            } else {
                Database::insert('INSERT INTO wishlists (customer_id, product_id) VALUES (?, ?)', [(int) $cid, $productId]);
                $added = true;
            }
            $count = (int) Database::fetchColumn('SELECT COUNT(*) FROM wishlists WHERE customer_id = ?', [(int) $cid]);
        } else {
            $list = array_map('intval', (array) Session::get('guest_wishlist', []));
            if (in_array($productId, $list, true)) {
                $list = array_values(array_diff($list, [$productId]));
            } else {
                $list[] = $productId;
                $added = true;
            }
            Session::set('guest_wishlist', $list);
            $count = count($list);
        }

        if ($request->isAjax()) {
            Response::json(['ok' => true, 'added' => $added, 'wishlist_count' => $count]);
            return;
        }
        Response::redirect($request->referer() ?: '/wishlist');
    }
}

