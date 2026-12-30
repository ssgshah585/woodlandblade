<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Validator;
use App\Models\BankAccount;
use App\Models\CustomOrder;
use App\Models\ShippingZone;
use App\Services\CustomOrderService;

class CustomOrderController
{
    public function index(Request $request): void
    {
        $cid = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
        $customer = Session::get('customer_user') ?? null;

        Response::html(View::render('storefront/custom_made', [
            'pageTitle' => 'Custom Made Blades — Upload Picture & Request Quote | Woodland Blade',
            'metaDescription' => 'Commission a bespoke handmade Damascus sword, dagger, knife, or axe. Upload your own reference picture, receive an atelier quotation, and place your order once approved.',
            'canonicalUrl' => full_url('/custom-made'),
            'countries' => ShippingZone::getAvailableCountries(),
            'customer' => $customer,
            'myRequests' => ($cid && !empty($customer['email'])) ? CustomOrder::forCustomer($cid, $customer['email']) : [],
        ], 'layouts/storefront'));
    }

    public function submit(Request $request): void
    {
        $input = $request->all();
        $errors = Validator::validate($input, [
            'full_name' => 'required|min:2|max:140',
            'email' => 'required|email|max:160',
            'phone' => 'required|min:5|max:40',
            'blade_category' => 'required|min:2|max:100',
            'title' => 'required|min:3|max:180',
            'design_notes' => 'required|min:10|max:4000',
            'shipping_country' => 'required|min:2|max:2',
            'shipping_city' => 'required|min:2|max:100',
            'shipping_address' => 'required|min:4|max:255',
        ]);

        if (!empty($errors)) {
            Session::flashOld($input);
            Session::flash('form_errors', Validator::firstErrors($errors));
            Session::flash('error', 'Please complete all required commission details and attach your reference image.');
            Response::redirect('/custom-made');
            return;
        }

        // Normalize extra optional reference photos
        $extraFiles = [];
        $rawExtras = $_FILES['extra_images'] ?? null;
        if (is_array($rawExtras) && isset($rawExtras['name']) && is_array($rawExtras['name'])) {
            foreach ($rawExtras['name'] as $i => $n) {
                $extraFiles[] = [
                    'name' => $n,
                    'type' => $rawExtras['type'][$i] ?? '',
                    'tmp_name' => $rawExtras['tmp_name'][$i] ?? '',
                    'error' => $rawExtras['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $rawExtras['size'][$i] ?? 0,
                ];
            }
        }

        try {
            $cid = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
            $created = (new CustomOrderService())->createRequest(
                $input,
                $request->file('reference_image'),
                $extraFiles,
                $cid
            );
            Session::flash('success', "Custom request {$created['request_number']} submitted! Our master bladesmiths will review your reference picture and issue a quotation.");
            Response::redirect('/custom-made/status/' . urlencode($created['access_token']));
        } catch (\Throwable $e) {
            Session::flashOld($input);
            Session::flash('error', $e->getMessage());
            Response::redirect('/custom-made');
        }
    }

    public function status(Request $request, array $params): void
    {
        $token = trim((string) ($params['token'] ?? ''));
        $req = $token !== '' ? CustomOrder::findByToken($token) : null;
        if (!$req) {
            Response::notFound();
            return;
        }

        Response::html(View::render('storefront/custom_made_status', [
            'pageTitle' => "Custom Commission {$req['request_number']} | Woodland Blade",
            'req' => $req,
            'banks' => BankAccount::getActive(),
            'countries' => ShippingZone::getAvailableCountries(),
        ], 'layouts/storefront'));
    }

    public function lookup(Request $request): void
    {
        $num = trim((string) $request->input('request_number', ''));
        $email = trim((string) $request->input('email', ''));
        $req = ($num !== '' && $email !== '') ? CustomOrder::findByNumberAndEmail($num, $email) : null;

        if (!$req) {
            Session::flash('error', 'No custom commission matched that request number and email address.');
            Response::redirect('/custom-made');
            return;
        }

        Response::redirect('/custom-made/status/' . urlencode($req['access_token']));
    }

    public function accept(Request $request, array $params): void
    {
        $token = trim((string) ($params['token'] ?? ''));
        $input = $request->all();

        try {
            $cid = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
            $order = (new CustomOrderService())->acceptAndPlaceOrder($token, $input, $cid);
            Session::flash('success', "Quotation accepted! Custom Order {$order['order_number']} is now placed. Please complete advance bank transfer below.");
            Response::redirect('/order-confirmation/' . urlencode($order['order_number']) . '?token=' . urlencode($order['tracking_token']));
        } catch (\Throwable $e) {
            Session::flashOld($input);
            Session::flash('error', $e->getMessage());
            Response::redirect('/custom-made/status/' . urlencode($token));
        }
    }

    public function decline(Request $request, array $params): void
    {
        $token = trim((string) ($params['token'] ?? ''));
        try {
            (new CustomOrderService())->declineQuote($token, (string) $request->input('reason', ''));
            Session::flash('info', 'You have declined this quotation. You may submit a revised design request anytime.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/custom-made/status/' . urlencode($token));
    }
}

