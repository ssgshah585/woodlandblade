<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Helpers\Uploader;
use App\Helpers\Validator;
use App\Models\Product;

class ReviewController
{
    public function submit(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $product = Product::findBySlug($slug);
        if (!$product) {
            Response::notFound();
            return;
        }

        $input = $request->all();
        $errors = Validator::validate($input, [
            'reviewer_name' => 'required|min:2|max:120',
            'reviewer_email' => 'required|email|max:160',
            'rating' => 'required|numeric',
            'body' => 'required|min:10|max:2500',
        ]);

        $rating = max(1, min(5, (int) ($input['rating'] ?? 5)));
        if (!empty($errors)) {
            Session::flash('error', 'Please complete your name, valid email, rating (1-5), and review text.');
            Response::redirect('/product/' . $slug . '#reviews');
            return;
        }

        $photoPath = null;
        $photoFile = $request->file('photo');
        if ($photoFile && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $up = Uploader::uploadPublicImage($photoFile, 'media', false);
                $photoPath = $up['file_path'];
            } catch (\Throwable $e) {
                Session::flash('error', 'Review photo skipped: ' . $e->getMessage());
                Response::redirect('/product/' . $slug . '#reviews');
                return;
            }
        }

        // Authentic verified-purchase check against real paid orders
        $customerId = Session::get('customer_id') ? (int) Session::get('customer_id') : null;
        $email = strtolower(trim((string) $input['reviewer_email']));
        $verifiedOrderId = Database::fetchColumn(
            "SELECT o.id FROM orders o
             JOIN order_items oi ON oi.order_id = o.id
             WHERE oi.product_id = ?
               AND o.payment_status IN ('payment_verified','fully_paid','partially_paid')
               AND (o.customer_id = ? OR LOWER(o.guest_email) = ?)
             LIMIT 1",
            [(int) $product['id'], $customerId ?: 0, $email]
        );

        Database::insert(
            'INSERT INTO product_reviews (product_id, customer_id, order_id, reviewer_name, reviewer_email, rating, title, body, photo_path, is_verified_purchase, is_demo, status, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, "pending", ?)',
            [
                (int) $product['id'],
                $customerId,
                $verifiedOrderId ? (int) $verifiedOrderId : null,
                trim((string) $input['reviewer_name']),
                $email,
                $rating,
                trim((string) ($input['title'] ?? '')),
                trim((string) $input['body']),
                $photoPath,
                $verifiedOrderId ? 1 : 0,
                gmdate('Y-m-d H:i:s'),
            ]
        );

        Session::flash('success', 'Thank you! Your review has been submitted and awaits moderation before appearing publicly.');
        Response::redirect('/product/' . $slug . '#reviews');
    }
}

