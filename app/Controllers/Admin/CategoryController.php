<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Security;
use App\Helpers\Uploader;
use App\Models\Category;

class CategoryController
{
    public function index(Request $request): void
    {
        $editId = (int) $request->query('edit', 0);
        $editCategory = $editId > 0 ? Category::find($editId) : null;
        Response::html(View::render('admin/categories/index', [
            'pageTitle' => 'Category Management | Woodland Blade Admin',
            'activeNav' => 'categories',
            'categories' => Category::allForAdmin(true),
            'editCategory' => $editCategory,
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $name = trim((string) $request->input('name', ''));
        if ($name === '') {
            Session::flash('error', 'Category name is required.');
            Response::redirect('/admin/categories');
            return;
        }
        $slug = Category::uniqueSlug(trim((string) $request->input('slug', '')) ?: $name);
        $thumb = $this->uploadCatImg($request->file('thumbnail'));
        $banner = $this->uploadCatImg($request->file('banner'));

        $id = (int) Database::insert(
            'INSERT INTO categories (parent_id, name, slug, description, thumbnail_path, banner_path, display_order, is_featured, is_active, seo_title, seo_description, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                !empty($request->input('parent_id')) ? (int) $request->input('parent_id') : null,
                $name,
                $slug,
                trim((string) $request->input('description', '')),
                $thumb,
                $banner,
                (int) $request->input('display_order', 0),
                !empty($request->input('is_featured')) ? 1 : 0,
                !empty($request->input('is_active')) ? 1 : 0,
                trim((string) $request->input('seo_title', '')),
                trim((string) $request->input('seo_description', '')),
                gmdate('Y-m-d H:i:s'),
                gmdate('Y-m-d H:i:s'),
            ]
        );
        Security::auditLog((int) Session::get('admin_id'), 'category.created', 'category', $id);
        Session::flash('success', "Category \"{$name}\" created.");
        Response::redirect('/admin/categories');
    }

    public function update(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $existing = Category::find($id);
        if (!$existing) {
            Response::notFound();
            return;
        }
        $name = trim((string) $request->input('name', $existing['name']));
        $slug = Category::uniqueSlug(trim((string) $request->input('slug', '')) ?: $name, $id);
        $thumb = $this->uploadCatImg($request->file('thumbnail')) ?? $existing['thumbnail_path'];
        $banner = $this->uploadCatImg($request->file('banner')) ?? $existing['banner_path'];

        Database::execute(
            'UPDATE categories SET parent_id = ?, name = ?, slug = ?, description = ?, thumbnail_path = ?, banner_path = ?, display_order = ?, is_featured = ?, is_active = ?, seo_title = ?, seo_description = ?, updated_at = ? WHERE id = ?',
            [
                !empty($request->input('parent_id')) && (int) $request->input('parent_id') !== $id ? (int) $request->input('parent_id') : null,
                $name, $slug, trim((string) $request->input('description', '')),
                $thumb, $banner, (int) $request->input('display_order', 0),
                !empty($request->input('is_featured')) ? 1 : 0,
                !empty($request->input('is_active')) ? 1 : 0,
                trim((string) $request->input('seo_title', '')),
                trim((string) $request->input('seo_description', '')),
                gmdate('Y-m-d H:i:s'),
                $id,
            ]
        );
        if ($existing['slug'] !== $slug) {
            Database::execute(
                'INSERT INTO url_redirects (old_path, new_path, status_code) VALUES (?, ?, 301) ON DUPLICATE KEY UPDATE new_path = VALUES(new_path)',
                ['/category/' . $existing['slug'], '/category/' . $slug]
            );
        }
        Session::flash('success', "Category \"{$name}\" updated.");
        Response::redirect('/admin/categories');
    }

    public function toggle(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE categories SET is_active = 1 - is_active WHERE id = ?', [$id]);
        Session::flash('success', 'Category visibility updated.');
        Response::redirect('/admin/categories');
    }

    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $linked = (int) Database::fetchColumn('SELECT COUNT(*) FROM products WHERE (category_id = ? OR subcategory_id = ?) AND is_archived = 0', [$id, $id]);
        if ($linked > 0) {
            // Safe archive instead of breaking foreign keys
            Database::execute('UPDATE categories SET is_archived = 1, is_active = 0 WHERE id = ?', [$id]);
            Session::flash('info', "Category has {$linked} linked product(s), so it was safely archived instead of permanently deleted.");
            Response::redirect('/admin/categories');
            return;
        }
        Database::execute('DELETE FROM categories WHERE id = ?', [$id]);
        Session::flash('success', 'Category deleted.');
        Response::redirect('/admin/categories');
    }

    private function uploadCatImg(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        try {
            return Uploader::uploadPublicImage($file, 'categories', false)['file_path'];
        } catch (\Throwable $e) {
            Session::flash('error', 'Category image skipped: ' . $e->getMessage());
            return null;
        }
    }
}

