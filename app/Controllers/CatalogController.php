<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;

class CatalogController
{
    public function shop(Request $request): void
    {
        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'q' => $request->query('q', ''),
            'category_id' => $request->query('category', ''),
            'min_price' => $request->query('min_price', ''),
            'max_price' => $request->query('max_price', ''),
            'availability' => $request->query('availability', ''),
            'blade_type' => $request->query('blade_type', ''),
            'handle_material' => $request->query('handle_material', ''),
            'sort' => $request->query('sort', 'newest'),
            'featured' => $request->query('featured') ? true : false,
            'bestseller' => $request->query('bestseller') ? true : false,
            'on_sale' => $request->query('on_sale') ? true : false,
        ];

        $result = Product::catalogFilter($filters, $page, 12);
        $categories = Category::getActiveTree();
        $filterOptions = Product::getFilterOptions();

        if ($request->isAjax()) {
            $cardsHtml = '';
            foreach ($result['items'] as $product) {
                $cardsHtml .= View::partial('partials/product_card', ['product' => $product]);
            }
            Response::json([
                'html' => $cardsHtml,
                'total' => $result['total'],
                'page' => $result['page'],
                'total_pages' => $result['total_pages'],
            ]);
            return;
        }

        $html = View::render('storefront/catalog', [
            'pageTitle' => 'Shop Damascus Collection | Woodland Blade',
            'metaDescription' => 'Browse handmade Damascus steel hunting knives, swords, daggers, axes, chef blades, and bespoke leather accessories.',
            'canonicalUrl' => full_url('/shop'),
            'catalog' => $result,
            'filters' => $filters,
            'categories' => $categories,
            'filterOptions' => $filterOptions,
            'activeCategory' => null,
        ], 'layouts/storefront');

        Response::html($html);
    }

    public function category(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $category = Category::findBySlug($slug);
        if (!$category) {
            Response::notFound();
            return;
        }

        $page = max(1, (int) $request->query('page', 1));
        $filters = [
            'q' => $request->query('q', ''),
            'category_id' => (int) $category['id'],
            'min_price' => $request->query('min_price', ''),
            'max_price' => $request->query('max_price', ''),
            'availability' => $request->query('availability', ''),
            'blade_type' => $request->query('blade_type', ''),
            'handle_material' => $request->query('handle_material', ''),
            'sort' => $request->query('sort', 'newest'),
        ];

        $result = Product::catalogFilter($filters, $page, 12);
        $categories = Category::getActiveTree();
        $filterOptions = Product::getFilterOptions();

        $html = View::render('storefront/catalog', [
            'pageTitle' => ($category['seo_title'] ?: $category['name']) . ' | Woodland Blade',
            'metaDescription' => $category['seo_description'] ?: str_limit($category['description'], 155),
            'canonicalUrl' => full_url('/category/' . $category['slug']),
            'catalog' => $result,
            'filters' => $filters,
            'categories' => $categories,
            'filterOptions' => $filterOptions,
            'activeCategory' => $category,
        ], 'layouts/storefront');

        Response::html($html);
    }

    public function product(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $product = Product::findBySlug($slug);
        if (!$product) {
            Response::notFound();
            return;
        }

        Database::execute('UPDATE products SET view_count = view_count + 1 WHERE id = ?', [(int) $product['id']]);

        $reviews = Review::getApprovedForProduct((int) $product['id']);
        $related = Product::getRelated((int) $product['category_id'], (int) $product['id'], 4);
        $faqs = json_decode((string) ($product['faq_json'] ?? '[]'), true);
        if (!is_array($faqs) || empty($faqs)) {
            $faqs = [
                ['q' => 'Is every blade individually hand-forged?', 'a' => 'Yes. Each Damascus billet is forge-welded, heat-treated, acid-etched to reveal authentic pattern ripples, and hand-finished in small studio batches.'],
                ['q' => 'How should I care for high-carbon Damascus steel?', 'a' => 'Wipe dry immediately after use, apply a light coat of food-safe mineral or camellia oil, and store outside the leather sheath for long-term storage.'],
                ['q' => 'Are there shipping restrictions on bladed items?', 'a' => 'International deliveries are subject to destination laws and carrier compliance. Restricted countries are automatically checked during checkout.'],
            ];
        }

        $reviewCount = count($reviews);
        $avgRating = $reviewCount > 0 ? round(array_sum(array_column($reviews, 'rating')) / $reviewCount, 1) : null;

        $html = View::render('storefront/product_detail', [
            'pageTitle' => ($product['seo_title'] ?: $product['name']) . ' | Woodland Blade',
            'metaDescription' => $product['seo_description'] ?: str_limit($product['short_description'] ?: $product['description'], 155),
            'canonicalUrl' => full_url('/product/' . $product['slug']),
            'ogImage' => full_url($product['primary_image']),
            'product' => $product,
            'reviews' => $reviews,
            'reviewCount' => $reviewCount,
            'avgRating' => $avgRating,
            'relatedProducts' => $related,
            'faqs' => $faqs,
        ], 'layouts/storefront');

        Response::html($html);
    }

    public function quickView(Request $request, array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $product = Product::findBySlug($slug);
        if (!$product) {
            Response::json(['error' => 'Product not found.'], 404);
            return;
        }
        Response::json([
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'slug' => $product['slug'],
            'sku' => $product['sku'],
            'category_name' => $product['category_name'],
            'short_description' => $product['short_description'],
            'selling_price' => (float) $product['selling_price'],
            'effective_price' => (float) $product['effective_price'],
            'discount_percent' => (int) $product['discount_percent'],
            'formatted_price' => money($product['effective_price']),
            'formatted_original' => $product['discount_percent'] > 0 ? money($product['selling_price']) : null,
            'available_stock' => (int) $product['available_stock'],
            'blade_material' => $product['blade_material'],
            'blade_length' => $product['blade_length'],
            'handle_material' => $product['handle_material'],
            'sheath_info' => $product['sheath_info'],
            'image_url' => asset($product['primary_image']),
            'product_url' => url('/product/' . $product['slug']),
            'variants' => $product['variants'],
        ]);
    }
}

