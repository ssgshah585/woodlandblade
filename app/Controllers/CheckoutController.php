<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Validator;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\CheckoutService;

class CheckoutController
{
    public function index(Request $request): void
    {
        $cartService = new CartService();
        $defaultCountry = 'US';
        $addresses = [];
        if ($cid = Session::get('customer_id')) {
            $addresses = Customer::getAddresses((int) $cid);
            if (!empty($addresses[0]['country_code'])) {
                $defaultCountry = $addresses[0]['country_code'];
            }
        }

        $cart = $cartService->getCartSummary($defaultCountry);
        if (empty($cart['items'])) {
            Session::flash('info', 'Your shopping cart is empty. Add a handcrafted blade before checking out.');
            Response::redirect('/shop');
            return;
        }

        $banks = BankAccount::getActive();
        $countries = ShippingZone::getAvailableCountries();

        $html = View::render('storefront/checkout', [
            'pageTitle' => 'Advance-Payment Checkout | Woodland Blade',
            'metaDescription' => 'Complete your Woodland Blade order securely via verified advance bank transfer.',
            'cart' => $cart,
            'banks' => $banks,
            'countries' => $countries,
            'addresses' => $addresses,
            'selectedCountry' => $defaultCountry,
        ], 'layouts/storefront');

        Response::html($html);
    }

    public function quoteShipping(Request $request): void
    {
        $country = strtoupper(trim((string) $request->query('country', 'US')));
        $cart = (new CartService())->getCartSummary($country);
        $cur = active_currency();

        Response::json([
            'allowed' => $cart['shipping']['allowed'],
            'reason' => $cart['shipping']['reason'],
            'carrier' => $cart['shipping']['carrier'],
            'estimated_days' => $cart['shipping']['estimated_days'],
            'shipping_amount' => $cart['shipping_amount'],
            'tax_amount' => $cart['tax_amount'],
            'grand_total' => $cart['grand_total'],
            'required_advance' => $cart['advance']['required_amount'],
            'shipping_formatted' => money($cart['shipping_amount'], $cur, true),
            'tax_formatted' => money($cart['tax_amount'], $cur, true),
            'grand_total_formatted' => money($cart['grand_total'], $cur, true),
            'required_advance_formatted' => money($cart['advance']['required_amount'], $cur, true),
        ]);
    }

    public function placeOrder(Request $request): void
    {
        $activeBanks = BankAccount::getActive();
        if (empty($activeBanks)) {
            Session::flashOld($request->all());
            Session::flash('error', 'Checkout is temporarily unavailable because no active receiving bank account is configured. Please add a bank account in Admin -> Bank Accounts.');
            Response::redirect('/checkout');
            return;
        }

        $input = $request->all();
        if (isset($input['shipping_country'])) {
            $input['shipping_country'] = strtoupper(trim((string) $input['shipping_country']));
        }
        $errors = Validator::validate($input, [
            'full_name' => 'required|min:2|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|min:5|max:40',
            'shipping_country' => 'required|min:2|max:2',
            'shipping_state' => 'max:100',
            'shipping_postal_code' => 'max:30',
            'shipping_city' => 'required|min:2|max:100',
            'shipping_address' => 'required|min:3|max:255',
            'order_notes' => 'max:5000',
            'bank_account_id' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $firstErrors = Validator::firstErrors($errors);
            Session::flashOld($input);
            Session::flash('form_errors', $firstErrors);
            Session::flash('error', 'Please verify the highlighted field(s): ' . implode(' · ', array_values($firstErrors)));
            Response::redirect('/checkout');
            return;
        }

        try {
            $order = (new CheckoutService())->placeOrder($input);
            Session::flash('success', "Order {$order['order_number']} confirmed. Please complete advance bank transfer and submit your transaction reference below.");
            Response::redirect('/order-confirmation/' . urlencode($order['order_number']) . '?token=' . urlencode($order['tracking_token']));
        } catch (\Throwable $e) {
            Session::flashOld($input);
            if ($e instanceof \InvalidArgumentException || get_class($e) === \RuntimeException::class) {
                Session::flash('error', $e->getMessage());
            } else {
                error_log('[Checkout] ' . $e->getMessage());
                Session::flash('error', 'We could not confirm your order. Please check your email or contact support before trying again.');
            }
            Response::redirect('/checkout');
        }
    }

    public function confirmation(Request $request, array $params): void
    {
        $orderNumber = (string) ($params['orderNumber'] ?? '');
        $token = (string) $request->query('token', '');
        $order = null;

        if ($token !== '') {
            $order = Order::findByNumberAndToken($orderNumber, $token);
        } elseif ($cid = Session::get('customer_id')) {
            $found = Order::findDetailed((int) (\App\Core\Database::fetchColumn('SELECT id FROM orders WHERE order_number = ? AND customer_id = ?', [$orderNumber, $cid]) ?: 0));
            $order = $found;
        }

        if (!$order) {
            Response::forbidden('Invalid or expired order confirmation access token.');
            return;
        }

        $banks = BankAccount::getActive();
        $html = View::render('storefront/order_confirmation', [
            'pageTitle' => "Order {$order['order_number']} — Payment Instructions | Woodland Blade",
            'order' => $order,
            'banks' => $banks,
        ], 'layouts/storefront');

        Response::html($html);
    }
}

