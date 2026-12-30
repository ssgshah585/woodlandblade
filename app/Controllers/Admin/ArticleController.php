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
use App\Models\Article;
use App\Models\Setting;

class ArticleController
{
    public function index(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editArticle = $editId > 0 ? Article::find($editId) : null;

        Response::html(View::render('admin/website/articles', [
            'pageTitle' => 'Running Homepage Articles & Motion | Woodland Blade Admin',
            'activeNav' => 'homepage_articles',
            'articles' => Article::allForAdmin(),
            'editArticle' => $editArticle,
            'settings' => App::settings(),
        ], 'layouts/admin'));
    }

    public function saveSettings(Request $request): void
    {
        $speed = max(15, min(220, (int) $request->input('articles_animation_speed_pps', 45)));
        $dir = $request->input('articles_animation_direction', 'left') === 'right' ? 'right' : 'left';
        Setting::setMany([
            'articles_marquee_enabled' => !empty($request->input('articles_marquee_enabled')) ? '1' : '0',
            'articles_section_title' => trim((string) $request->input('articles_section_title', 'Forge Journal & Steel Chronicles')),
            'articles_section_subtitle' => trim((string) $request->input('articles_section_subtitle', '')),
            'articles_animation_speed_pps' => (string) $speed,
            'articles_animation_direction' => $dir,
            'articles_pause_on_hover' => !empty($request->input('articles_pause_on_hover')) ? '1' : '0',
        ], 'articles');

        Security::auditLog((int) Session::get('admin_id'), 'articles.animation_updated', 'settings', null, null, ['speed_pps' => $speed, 'direction' => $dir]);
        Session::flash('success', "Homepage articles animation settings saved (Speed: {$speed} px/sec).");
        Response::redirect('/admin/website/articles');
    }

    public function store(Request $request): void
    {
        $this->saveArticle(null, $request);
        Session::flash('success', 'Homepage article added.');
        Response::redirect('/admin/website/articles');
    }

    public function update(Request $request, array $params): void
    {
        $this->saveArticle((int) ($params['id'] ?? 0), $request);
        Session::flash('success', 'Homepage article updated.');
        Response::redirect('/admin/website/articles');
    }

    public function toggle(Request $request, array $params): void
    {
        Database::execute('UPDATE homepage_articles SET is_active = 1 - is_active WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('success', 'Article visibility toggled.');
        Response::redirect('/admin/website/articles');
    }

    public function delete(Request $request, array $params): void
    {
        Database::execute('DELETE FROM homepage_articles WHERE id = ?', [(int) ($params['id'] ?? 0)]);
        Session::flash('info', 'Article removed.');
        Response::redirect('/admin/website/articles');
    }

    private function saveArticle(?int $id, Request $request): void
    {
        $title = trim((string) $request->input('title', ''));
        $excerpt = trim((string) $request->input('excerpt', ''));
        if ($title === '' || $excerpt === '') {
            Session::flash('error', 'Article title and excerpt are required.');
            Response::redirect('/admin/website/articles');
            exit;
        }

        $existing = $id ? Article::find($id) : null;
        $slug = Article::uniqueSlug(trim((string) $request->input('slug', '')) ?: $title, $id);
        $imgPath = trim((string) $request->input('existing_image_path', $existing['image_path'] ?? 'assets/images/craft/craft-forge.jpg'));

        $file = $request->file('image');
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $imgPath = Uploader::uploadPublicImage($file, 'media', false)['file_path'];
            } catch (\Throwable $e) {
                Session::flash('error', 'Image upload skipped: ' . $e->getMessage());
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        $params = [
            $title,
            $slug,
            trim((string) $request->input('category_label', 'Craftsmanship')),
            $excerpt,
            Security::sanitizeHtml((string) $request->input('body_html', '')),
            $imgPath ?: 'assets/images/craft/craft-forge.jpg',
            trim((string) $request->input('link_url', '')) ?: null,
            (int) $request->input('display_order', 0),
            !empty($request->input('is_active')) ? 1 : 0,
            $now,
        ];

        if ($id && $existing) {
            Database::execute(
                'UPDATE homepage_articles SET title=?, slug=?, category_label=?, excerpt=?, body_html=?, image_path=?, link_url=?, display_order=?, is_active=?, updated_at=? WHERE id=?',
                array_merge($params, [$id])
            );
        } else {
            Database::insert(
                'INSERT INTO homepage_articles (title, slug, category_label, excerpt, body_html, image_path, link_url, display_order, is_active, is_demo, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)',
                array_merge(array_slice($params, 0, 9), [$now, $now])
            );
        }
    }
}

