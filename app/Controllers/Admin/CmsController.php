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
use App\Helpers\Uploader;
use App\Models\Setting;

class CmsController
{
    public function homepage(Request $request): void
    {
        $sections = Database::fetchAll('SELECT * FROM homepage_sections ORDER BY display_order ASC, id ASC');
        Response::html(View::render('admin/website/homepage', [
            'pageTitle' => 'Homepage Editor | Woodland Blade Admin',
            'activeNav' => 'homepage_editor',
            'sections' => $sections,
        ], 'layouts/admin'));
    }

    public function saveSection(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $existing = Database::fetchOne('SELECT * FROM homepage_sections WHERE id = ?', [$id]);
        if (!$existing) {
            Response::notFound();
            return;
        }
        $imgPath = $existing['image_path'];
        $file = $request->file('image');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $imgPath = Uploader::uploadPublicImage($file, 'media', false)['file_path'];
            } catch (\Throwable $e) {
                Session::flash('error', 'Image upload failed: ' . $e->getMessage());
                Response::redirect('/admin/website/homepage');
                return;
            }
        }
        Database::execute(
            'UPDATE homepage_sections SET title = ?, subtitle = ?, body_html = ?, cta_text = ?, cta_url = ?, secondary_cta_text = ?, secondary_cta_url = ?, image_path = ?, is_active = ?, updated_at = ? WHERE id = ?',
            [
                trim((string) $request->input('title', '')),
                trim((string) $request->input('subtitle', '')),
                Security::sanitizeHtml((string) $request->input('body_html', '')),
                trim((string) $request->input('cta_text', '')),
                trim((string) $request->input('cta_url', '')),
                trim((string) $request->input('secondary_cta_text', '')),
                trim((string) $request->input('secondary_cta_url', '')),
                $imgPath,
                !empty($request->input('is_active')) ? 1 : 0,
                gmdate('Y-m-d H:i:s'),
                $id,
            ]
        );
        Session::flash('success', 'Homepage section updated.');
        Response::redirect('/admin/website/homepage');
    }

    public function pages(Request $request): void
    {
        $pages = Database::fetchAll('SELECT * FROM content_pages ORDER BY is_system DESC, title ASC');
        Response::html(View::render('admin/website/pages', [
            'pageTitle' => 'Content & Policy Pages | Woodland Blade Admin',
            'activeNav' => 'content_pages',
            'pages' => $pages,
        ], 'layouts/admin'));
    }

    public function savePage(Request $request): void
    {
        $id = !empty($request->input('id')) ? (int) $request->input('id') : null;
        $title = trim((string) $request->input('title', ''));
        $slug = slugify(trim((string) $request->input('slug', '')) ?: $title);
        if ($title === '') {
            Session::flash('error', 'Page title is required.');
            Response::redirect('/admin/website/pages');
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $body = Security::sanitizeHtml((string) $request->input('body_html', ''));
        if ($id) {
            Database::execute(
                'UPDATE content_pages SET title = ?, subtitle = ?, body_html = ?, seo_title = ?, seo_description = ?, is_active = ?, updated_at = ? WHERE id = ?',
                [
                    $title,
                    trim((string) $request->input('subtitle', '')),
                    $body,
                    trim((string) $request->input('seo_title', '')),
                    trim((string) $request->input('seo_description', '')),
                    !empty($request->input('is_active')) ? 1 : 0,
                    $now,
                    $id,
                ]
            );
        } else {
            Database::insert(
                'INSERT INTO content_pages (slug, title, subtitle, body_html, seo_title, seo_description, is_system, is_active, updated_at) VALUES (?, ?, ?, ?, ?, ?, 0, 1, ?)',
                [$slug, $title, trim((string) $request->input('subtitle', '')), $body, trim((string) $request->input('seo_title', '')), trim((string) $request->input('seo_description', '')), $now]
            );
        }
        Session::flash('success', "Page \"{$title}\" saved.");
        Response::redirect('/admin/website/pages');
    }

    public function seo(Request $request): void
    {
        $redirects = Database::fetchAll('SELECT * FROM url_redirects ORDER BY id DESC');
        Response::html(View::render('admin/website/seo', [
            'pageTitle' => 'SEO & URL Redirects | Woodland Blade Admin',
            'activeNav' => 'seo_settings',
            'settings' => App::settings(),
            'redirects' => $redirects,
        ], 'layouts/admin'));
    }

    public function saveSeo(Request $request): void
    {
        $pairs = [
            'homepage_seo_title' => trim((string) $request->input('homepage_seo_title', '')),
            'homepage_seo_description' => trim((string) $request->input('homepage_seo_description', '')),
            'seo_keywords' => trim((string) $request->input('seo_keywords', '')),
            'seo_robots_index' => !empty($request->input('seo_robots_index')) ? '1' : '0',
            'seo_google_verification' => trim((string) $request->input('seo_google_verification', '')),
            'seo_og_default_image' => trim((string) $request->input('seo_og_default_image', '')),
        ];
        $ogFile = $request->file('og_image_file');
        if ($ogFile && ($ogFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $pairs['seo_og_default_image'] = Uploader::uploadPublicImage($ogFile, 'media', false)['file_path'];
            } catch (\Throwable $e) {
                Session::flash('error', $e->getMessage());
            }
        }
        Setting::setMany($pairs, 'seo');
        Session::flash('success', 'SEO defaults updated.');
        Response::redirect('/admin/website/seo');
    }

    public function addRedirect(Request $request): void
    {
        $old = '/' . ltrim(trim((string) $request->input('old_path', '')), '/');
        $new = '/' . ltrim(trim((string) $request->input('new_path', '')), '/');
        if ($old === '/' || $new === '') {
            Session::flash('error', 'Valid old and new paths are required.');
            Response::redirect('/admin/website/seo');
            return;
        }
        Database::execute(
            'INSERT INTO url_redirects (old_path, new_path, status_code) VALUES (?, ?, 301) ON DUPLICATE KEY UPDATE new_path = VALUES(new_path)',
            [$old, $new]
        );
        Session::flash('success', "301 Redirect saved: {$old} -> {$new}");
        Response::redirect('/admin/website/seo');
    }

    public function deleteRedirect(Request $request, array $params): void
    {
        Database::execute('DELETE FROM url_redirects WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Redirect removed.');
        Response::redirect('/admin/website/seo');
    }

    public function brand(Request $request): void
    {
        Response::html(View::render('admin/website/brand', [
            'pageTitle' => 'Brand Monogram & Logo | Woodland Blade Admin',
            'activeNav' => 'brand_monogram',
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function saveBrand(Request $request): void
    {
        $mode = in_array($request->input('monogram_mode'), ['svg_crest', 'initials_badge', 'uploaded_image'], true)
            ? $request->input('monogram_mode')
            : 'svg_crest';

        $pairs = [
            'site_name' => trim((string) $request->input('site_name', 'Woodland Blade')) ?: 'Woodland Blade',
            'monogram_mode' => $mode,
            'monogram_initials' => strtoupper(substr(trim((string) $request->input('monogram_initials', 'WB')), 0, 4)) ?: 'WB',
            'monogram_tagline' => trim((string) $request->input('monogram_tagline', 'Damascus Steel Atelier')),
        ];

        foreach (['monogram_image' => 'monogram_file', 'site_logo' => 'logo_file', 'site_favicon' => 'favicon_file'] as $sk => $fk) {
            $file = $request->file($fk);
            if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $up = Uploader::uploadPublicImage($file, 'media', false);
                    $pairs[$sk] = $up['file_path'];
                    if ($sk === 'monogram_image') {
                        $pairs['monogram_mode'] = 'uploaded_image';
                    }
                } catch (\Throwable $e) {
                    Session::flash('error', $e->getMessage());
                }
            }
        }

        Setting::setMany($pairs, 'brand');
        Security::auditLog((int) Session::get('admin_id'), 'brand.monogram_updated', 'settings', null, null, ['monogram_mode' => $pairs['monogram_mode'], 'initials' => $pairs['monogram_initials']]);
        Session::flash('success', 'Brand monogram & crest settings saved.');
        Response::redirect('/admin/website/brand');
    }

    public function social(Request $request): void
    {
        $platforms = Database::fetchAll('SELECT * FROM social_platforms ORDER BY display_order ASC, id ASC');
        $settings = App::settings();
        $defaultBarKeys = ['instagram', 'facebook', 'pinterest', 'etsy'];
        if (array_key_exists('social_bar_keys', $settings)) {
            $decoded = json_decode((string) $settings['social_bar_keys'], true);
            $barKeys = is_array($decoded) ? array_values(array_map('strval', $decoded)) : $defaultBarKeys;
        } else {
            $barKeys = $defaultBarKeys;
        }

        Response::html(View::render('admin/website/social', [
            'pageTitle' => 'Social Media, Etsy & Platforms | Woodland Blade Admin',
            'activeNav' => 'social_links',
            'platforms' => $platforms,
            'settings' => $settings,
            'barKeys' => $barKeys,
        ], 'layouts/admin'));
    }

    public function saveSocial(Request $request): void
    {
        $urls = (array) $request->input('urls', []);
        $names = (array) $request->input('names', []);
        $orders = (array) $request->input('orders', []);
        $enabled = array_map('intval', (array) $request->input('enabled', []));
        $barKeysInput = array_values(array_unique(array_filter(array_map('strval', (array) $request->input('bar_keys', [])))));

        foreach ($urls as $id => $urlVal) {
            $pid = (int) $id;
            $cleanUrl = trim((string) $urlVal);
            $isEn = in_array($pid, $enabled, true) ? 1 : 0;
            Database::execute(
                'UPDATE social_platforms SET name = COALESCE(NULLIF(?, ""), name), url = ?, display_order = ?, is_enabled = ?, updated_at = ? WHERE id = ?',
                [trim((string) ($names[$id] ?? '')), $cleanUrl, (int) ($orders[$id] ?? 0), $isEn, gmdate('Y-m-d H:i:s'), $pid]
            );
        }

        // Sync core legacy site_settings keys + Header Social Strip controls
        $all = Database::fetchAll('SELECT platform_key, url, is_enabled FROM social_platforms');
        $sync = [
            'social_bar_enabled' => !empty($request->input('social_bar_enabled')) ? '1' : '0',
            'social_bar_show_labels' => !empty($request->input('social_bar_show_labels')) ? '1' : '0',
            'social_bar_heading' => substr(trim((string) $request->input('social_bar_heading', 'Explore Our Stores')), 0, 80) ?: 'Explore Our Stores',
            'social_bar_keys' => json_encode($barKeysInput),
        ];
        foreach ($all as $row) {
            if (in_array($row['platform_key'], ['instagram', 'facebook', 'pinterest', 'tiktok', 'youtube'], true)) {
                $sync['social_' . $row['platform_key']] = ((int) $row['is_enabled'] === 1) ? (string) ($row['url'] ?? '') : '';
            }
        }
        Setting::setMany($sync, 'social');

        Session::flash('success', 'Social media strip, Etsy store & marketplace platforms updated.');
        Response::redirect('/admin/website/social');
    }

    public function addPlatform(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        $url = trim((string) $request->input('url', ''));
        $type = in_array($request->input('platform_type', 'marketplace'), ['social', 'marketplace', 'messaging', 'other'], true)
            ? $request->input('platform_type')
            : 'marketplace';
        if ($name === '') {
            Session::flash('error', 'Platform name is required.');
            Response::redirect('/admin/website/social');
            return;
        }
        $key = slugify($name) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $badge = trim((string) $request->input('badge_text', '')) ?: strtoupper(substr($name, 0, 4));
        Database::insert(
            'INSERT INTO social_platforms (platform_key, name, platform_type, url, badge_text, display_order, is_enabled, is_system) VALUES (?, ?, ?, ?, ?, ?, ?, 0)',
            [$key, $name, $type, $url, $badge, (int) $request->input('display_order', 10), !empty($request->input('is_enabled')) ? 1 : 0]
        );
        Session::flash('success', "Platform \"{$name}\" added.");
        Response::redirect('/admin/website/social');
    }

    public function togglePlatform(Request $request, array $params): void
    {
        Database::execute('UPDATE social_platforms SET is_enabled = 1 - is_enabled WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('success', 'Platform visibility toggled.');
        Response::redirect('/admin/website/social');
    }

    public function deletePlatform(Request $request, array $params): void
    {
        Database::execute('DELETE FROM social_platforms WHERE id = ? AND is_system = 0', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Custom platform removed.');
        Response::redirect('/admin/website/social');
    }
}

