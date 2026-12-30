<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Models\Setting;
use App\Models\Showcase;

class AnimationController
{
    public function index(Request $request): void
    {
        Response::html(View::render('admin/website/animations', [
            'pageTitle' => '3D Showcase & Animation Studio | Woodland Blade Admin',
            'activeNav' => 'animation_showcase',
            'settings' => App::settings(),
            'showcaseItems' => Showcase::allForAdmin(),
            'candidates' => Showcase::candidateProducts(),
            'featuredList' => Showcase::featuredList(),
            'previewProducts' => Showcase::getHeroProducts(10),
        ], 'layouts/admin'));
    }

    public function saveSettings(Request $request): void
    {
        $style = in_array($request->input('showcase_style'), ['orbital_mirror', 'floating_arc', 'royal_pedestal'], true)
            ? (string) $request->input('showcase_style')
            : 'orbital_mirror';
        $intensity = in_array($request->input('anim_intensity'), ['subtle', 'luxury', 'dramatic'], true)
            ? (string) $request->input('anim_intensity')
            : 'luxury';
        $speed = max(10, min(100, (int) $request->input('showcase_speed_factor', 48)));

        $pairs = [
            'showcase_enabled' => !empty($request->input('showcase_enabled')) ? '1' : '0',
            'showcase_style' => $style,
            'showcase_speed_factor' => (string) $speed,
            'showcase_auto_rotate' => !empty($request->input('showcase_auto_rotate')) ? '1' : '0',
            'showcase_reflection' => !empty($request->input('showcase_reflection')) ? '1' : '0',
            'showcase_float_motion' => !empty($request->input('showcase_float_motion')) ? '1' : '0',
            'showcase_rotation_3d' => !empty($request->input('showcase_rotation_3d')) ? '1' : '0',
            'anim_entrances_enabled' => !empty($request->input('anim_entrances_enabled')) ? '1' : '0',
            'anim_intensity' => $intensity,
            'anim_parallax' => !empty($request->input('anim_parallax')) ? '1' : '0',
            'anim_card_tilt' => !empty($request->input('anim_card_tilt')) ? '1' : '0',
            'anim_magnetic_buttons' => !empty($request->input('anim_magnetic_buttons')) ? '1' : '0',
            'anim_cursor_glow' => !empty($request->input('anim_cursor_glow')) ? '1' : '0',
        ];

        Setting::setMany($pairs, 'animation');
        Security::auditLog((int) Session::get('admin_id'), 'website.animations_updated', 'settings', null, null, $pairs);
        Session::flash('success', '3D Mirror Showcase & website animation settings published.');
        Response::redirect('/admin/website/animations');
    }

    public function addShowcaseProduct(Request $request): void
    {
        $productId = (int) $request->input('product_id', 0);
        if ($productId <= 0) {
            Session::flash('error', 'Select a valid product to add.');
            Response::redirect('/admin/website/animations');
            return;
        }
        $label = trim((string) $request->input('custom_label', ''));
        $order = (int) $request->input('display_order', 0);
        if ($order <= 0) {
            $maxOrder = (int) Database::fetchColumn('SELECT COALESCE(MAX(display_order), 0) FROM hero_showcase_items');
            $order = $maxOrder + 1;
        }

        Database::execute(
            'INSERT INTO hero_showcase_items (product_id, custom_label, display_order, is_active)
             VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE custom_label = VALUES(custom_label), display_order = VALUES(display_order), is_active = 1',
            [$productId, $label !== '' ? mb_substr($label, 0, 80) : null, $order]
        );
        Session::flash('success', 'Product added to the Hero 3D Mirror Showcase.');
        Response::redirect('/admin/website/animations');
    }

    public function updateShowcaseOrder(Request $request): void
    {
        $orders = (array) $request->input('orders', []);
        $labels = (array) $request->input('labels', []);
        $activeIds = array_map('intval', (array) $request->input('active_ids', []));

        foreach ($orders as $id => $ord) {
            $sid = (int) $id;
            $lbl = trim((string) ($labels[$id] ?? ''));
            $isAct = in_array($sid, $activeIds, true) ? 1 : 0;
            Database::execute(
                'UPDATE hero_showcase_items SET display_order = ?, custom_label = ?, is_active = ?, updated_at = ? WHERE id = ?',
                [(int) $ord, $lbl !== '' ? mb_substr($lbl, 0, 80) : null, $isAct, gmdate('Y-m-d H:i:s'), $sid]
            );
        }

        Session::flash('success', 'Hero 3D Mirror Showcase order and visibility updated.');
        Response::redirect('/admin/website/animations');
    }

    public function removeShowcaseItem(Request $request, array $params): void
    {
        Database::execute('DELETE FROM hero_showcase_items WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Product removed from Hero 3D Showcase.');
        Response::redirect('/admin/website/animations');
    }

    public function saveFeaturedOrdering(Request $request): void
    {
        $featuredIds = array_map('intval', (array) $request->input('featured_ids', []));
        $featuredOrders = (array) $request->input('featured_orders', []);

        foreach ($featuredOrders as $prodId => $ord) {
            $pid = (int) $prodId;
            $isFeat = in_array($pid, $featuredIds, true) ? 1 : 0;
            Database::execute(
                'UPDATE products SET is_featured = ?, featured_order = ?, updated_at = ? WHERE id = ? AND is_archived = 0',
                [$isFeat, max(0, (int) $ord), gmdate('Y-m-d H:i:s'), $pid]
            );
        }

        Session::flash('success', 'Homepage featured product selection & ordering updated.');
        Response::redirect('/admin/website/animations');
    }
}

