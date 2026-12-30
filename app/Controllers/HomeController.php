<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Article;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Product;
use App\Models\Review;
use App\Models\Showcase;
use App\Services\AttributionService;

class HomeController
{
    public function index(Request $request): void
    {
        $settings = App::settings();
        if (($settings['maintenance_mode'] ?? '0') === '1' && !Session::has('admin_id')) {
            $html = View::render('storefront/pages/maintenance', [
                'pageTitle' => ($settings['site_name'] ?? 'Woodland Blade') . ' — Scheduled Forge Maintenance',
            ], 'layouts/storefront');
            Response::html($html, 503);
            return;
        }

        $sections = ContentPage::getHomepageSections();
        $featuredCategories = Category::getFeatured();
        $featuredProducts = Product::getFeatured(8);
        $showcaseProducts = Showcase::getHeroProducts(10);
        $bestSellers = Product::getBestSellers(8);
        $newArrivals = Product::getNewArrivals(10);
        $testimonials = Review::getApprovedHomepage(6);
        $articles = Article::getActive();

        // Allow logged-in administrator to preview draft animation settings before publishing
        $animOverrides = [];
        if ($request->input('anim_draft') === '1' && Session::has('admin_id')) {
            $allowedKeys = [
                'showcase_enabled', 'showcase_style', 'showcase_speed_factor', 'showcase_auto_rotate',
                'showcase_reflection', 'showcase_float_motion', 'showcase_rotation_3d',
                'anim_entrances_enabled', 'anim_intensity', 'anim_parallax',
                'anim_card_tilt', 'anim_magnetic_buttons', 'anim_cursor_glow',
            ];
            foreach ($allowedKeys as $ak) {
                $val = $request->input($ak);
                if ($val !== null && $val !== '') {
                    $animOverrides[$ak] = (string) $val;
                }
            }
        }

        $seoTitle = $settings['homepage_seo_title'] ?? 'Woodland Blade | Handcrafted Damascus Steel Knives, Swords & Axes';
        $seoDesc = $settings['homepage_seo_description'] ?? 'Discover hand-forged Damascus steel knives, swords, daggers, and axes crafted with timeless precision at Woodland Blade.';

        $html = View::render('storefront/home', [
            'pageTitle' => $seoTitle,
            'metaDescription' => $seoDesc,
            'canonicalUrl' => full_url('/'),
            'isHomePage' => true,
            'sections' => $sections,
            'featuredCategories' => $featuredCategories,
            'featuredProducts' => $featuredProducts,
            'showcaseProducts' => $showcaseProducts,
            'bestSellers' => $bestSellers,
            'newArrivals' => $newArrivals,
            'testimonials' => $testimonials,
            'articles' => $articles,
            'animOverrides' => $animOverrides,
        ], 'layouts/storefront');

        Response::html($html);
    }

    public function trackLink(Request $request, array $params): void
    {
        $slug = trim((string) ($params['slug'] ?? ''));
        $service = new AttributionService();
        $result = $service->recordClickAndResolveDestination($slug, $request);

        if (!$result) {
            Session::flash('info', 'That promotional campaign link has ended or is unavailable. Explore our active collection below.');
            Response::redirect('/shop');
            return;
        }

        if (!empty($result['link']['coupon_code'])) {
            Session::flash('success', "Campaign offer unlocked! Coupon {$result['link']['coupon_code']} has been saved to your cart.");
        }

        Response::redirect($result['destination'], 302);
    }
}

