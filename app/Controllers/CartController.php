<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\CartService;

class CartController
{
    public function index(Request $request): void
    {
        $cart = (new CartService())->getCartSummary();
        $html = View::render('storefront/cart', [
            'pageTitle' => 'Shopping Cart | Woodland Blade',
            'metaDescription' => 'Review your selected Damascus steel blades, apply promotional codes, and proceed to advance-payment checkout.',
            'cart' => $cart,
        ], 'layouts/storefront');
        Response::html($html);
    }

    public function summary(Request $request): void
    {
        $cart = (new CartService())->getCartSummary();
        Response::json(['ok' => true, 'cart' => $this->formatCartForClient($cart)]);
    }

    public function add(Request $request): void
    {
        try {
            $productId = (int) $request->input('product_id', 0);
            $qty = max(1, (int) $request->input('quantity', 1));
            $variantId = $request->input('variant_id') ? (int) $request->input('variant_id') : null;

            // Handle Personalization (Custom Text / Logo Engraving +$10 fee)
            $personalization = [];
            $isPersonalized = !empty($request->input('is_personalized')) || !empty($request->input('personalization_enabled'));
            if ($isPersonalized) {
                $pType = trim((string) $request->input('personalization_type', 'text'));
                $pText = trim((string) $request->input('personalization_text', ''));
                $pFont = trim((string) $request->input('personalization_font', 'Cinzel Serif'));
                $pPosition = trim((string) $request->input('personalization_position', 'Blade Center'));
                $pLogoPath = null;

                if (!empty($_FILES['personalization_logo']['name']) && ($_FILES['personalization_logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $up = \App\Helpers\Uploader::uploadPublicImage($_FILES['personalization_logo'], 'personalization', true);
                    $pLogoPath = $up['file_path'];
                } elseif (!empty($request->input('personalization_logo_existing'))) {
                    $pLogoPath = trim((string) $request->input('personalization_logo_existing'));
                }

                if ($pText === '' && $pLogoPath === null) {
                    throw new \InvalidArgumentException('Please enter your custom engraving text or upload a logo file for personalization.');
                }

                $personalization = [
                    'is_personalized' => true,
                    'type' => $pType,
                    'text' => $pText,
                    'logo' => $pLogoPath,
                    'font' => $pFont,
                    'position' => $pPosition,
                    'fee' => 10.00,
                ];
            }

            $cart = (new CartService())->addItem($productId, $qty, $variantId, $personalization);
            if ($request->isAjax()) {
                Response::json(['ok' => true, 'message' => 'Added to your collection bag' . ($isPersonalized ? ' with custom laser engraving.' : '.'), 'cart' => $this->formatCartForClient($cart)]);
                return;
            }
            Session::flash('success', 'Item added to your shopping cart' . ($isPersonalized ? ' with custom laser engraving.' : '.'));
            if ($request->input('buy_now')) {
                Response::redirect('/checkout');
                return;
            }
            Response::redirect('/cart');
        } catch (\Throwable $e) {
            $message = 'Your bag could not be updated. Please refresh and try again.';
            if ($e instanceof \InvalidArgumentException) {
                $message = $e->getMessage();
            } else {
                error_log('[Cart] ' . $e->getMessage());
            }
            if ($request->isAjax()) {
                Response::json(['ok' => false, 'error' => $message], 422);
                return;
            }
            Session::flash('error', $message);
            Response::redirect($request->referer() ?: '/shop');
        }
    }

    public function update(Request $request): void
    {
        try {
            $cartItemId = (int) $request->input('cart_item_id', 0);
            $qty = (int) $request->input('quantity', 1);
            $cart = (new CartService())->updateItemQuantity($cartItemId, $qty);

            if ($request->isAjax()) {
                Response::json(['ok' => true, 'cart' => $this->formatCartForClient($cart)]);
                return;
            }
            Session::flash('success', 'Cart updated.');
            Response::redirect('/cart');
        } catch (\Throwable $e) {
            $message = 'Your bag could not be updated. Please refresh and try again.';
            if ($e instanceof \InvalidArgumentException) {
                $message = $e->getMessage();
            } else {
                error_log('[Cart] ' . $e->getMessage());
            }
            if ($request->isAjax()) {
                Response::json(['ok' => false, 'error' => $message], 422);
                return;
            }
            Session::flash('error', $message);
            Response::redirect('/cart');
        }
    }

    public function remove(Request $request): void
    {
        $cartItemId = (int) $request->input('cart_item_id', 0);
        $cart = (new CartService())->removeItem($cartItemId);
        if ($request->isAjax()) {
            Response::json(['ok' => true, 'cart' => $this->formatCartForClient($cart)]);
            return;
        }
        Session::flash('info', 'Item removed from cart.');
        Response::redirect('/cart');
    }

    public function applyCoupon(Request $request): void
    {
        $code = (string) $request->input('coupon_code', '');
        $res = (new CartService())->applyCoupon($code);
        if ($request->isAjax()) {
            Response::json([
                'ok' => $res['ok'],
                'message' => $res['message'],
                'cart' => $this->formatCartForClient($res['cart']),
            ], $res['ok'] ? 200 : 422);
            return;
        }
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Response::redirect($request->referer() ?: '/cart');
    }

    public function removeCoupon(Request $request): void
    {
        $cart = (new CartService())->removeCoupon();
        if ($request->isAjax()) {
            Response::json(['ok' => true, 'cart' => $this->formatCartForClient($cart)]);
            return;
        }
        Session::flash('info', 'Coupon removed.');
        Response::redirect($request->referer() ?: '/cart');
    }

    public function switchCurrency(Request $request): void
    {
        $code = strtoupper(trim((string) $request->input('currency', 'USD')));
        $exists = Database::fetchOne('SELECT currency_code FROM currency_rates WHERE currency_code = ? AND is_active = 1', [$code]);
        if ($exists) {
            Session::set('currency_code', $code);
        }
        Response::redirect($request->referer() ?: '/');
    }

    private function formatCartForClient(array $cart): array
    {
        $cur = active_currency();
        $items = [];
        foreach ($cart['items'] as $it) {
            $items[] = [
                'cart_item_id' => (int) $it['cart_item_id'],
                'product_id' => (int) $it['product_id'],
                'name' => $it['name'],
                'variant_name' => $it['variant_name'],
                'slug' => $it['slug'],
                'quantity' => (int) $it['quantity'],
                'available_stock' => (int) $it['available_stock'],
                'unit_price_formatted' => money($it['unit_price'], $cur, true),
                'line_total_formatted' => money($it['line_total'], $cur, true),
                'image_url' => asset($it['image_path']),
                'product_url' => url('/product/' . $it['slug']),
                'is_personalized' => !empty($it['is_personalized']),
                'personalization_type' => $it['personalization_type'] ?? 'none',
                'personalization_text' => $it['personalization_text'] ?? null,
                'personalization_logo' => !empty($it['personalization_logo']) ? asset($it['personalization_logo']) : null,
                'personalization_font' => $it['personalization_font'] ?? null,
                'personalization_position' => $it['personalization_position'] ?? null,
                'personalization_fee' => (float) ($it['personalization_fee'] ?? 0.0),
                'personalization_fee_formatted' => !empty($it['is_personalized']) ? money($it['personalization_fee'] ?? 10.00, $cur, true) : null,
            ];
        }
        return [
            'item_count' => (int) $cart['item_count'],
            'items' => $items,
            'coupon_code' => $cart['coupon_code'],
            'subtotal' => $cart['subtotal'],
            'shipping_amount' => $cart['shipping_amount'] ?? 0.0,
            'discount_amount' => $cart['discount_amount'],
            'grand_total' => $cart['grand_total'],
            'subtotal_formatted' => money($cart['subtotal'], $cur, true),
            'shipping_label' => $cart['shipping_country'] ? 'Est. to ' . $cart['shipping_country'] : 'At checkout',
            'shipping_formatted' => $cart['shipping']['allowed'] ? money($cart['shipping_amount'], $cur, true) : 'Unavailable',
            'discount_formatted' => money($cart['discount_amount'], $cur, true),
            'grand_total_formatted' => money($cart['grand_total'], $cur, true),
        ];
    }
}

