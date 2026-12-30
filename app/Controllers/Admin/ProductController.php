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
use App\Helpers\Validator;
use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;

class ProductController
{
    public function index(Request $request): void
    {
        $q = trim((string) $request->query('q', ''));
        $catId = (int) $request->query('category_id', 0);
        $status = (string) $request->query('status', 'active');

        $where = ['1=1'];
        $params = [];
        if ($status === 'archived') {
            $where[] = 'p.is_archived = 1';
        } else {
            $where[] = 'p.is_archived = 0';
            if ($status === 'inactive') {
                $where[] = 'p.is_active = 0';
            } elseif ($status === 'low_stock') {
                $where[] = '(p.stock_quantity - p.reserved_quantity) <= p.low_stock_threshold';
            }
        }
        if ($catId > 0) {
            $where[] = '(p.category_id = ? OR p.subcategory_id = ?)';
            $params[] = $catId;
            $params[] = $catId;
        }
        if ($q !== '') {
            $like = "%{$q}%";
            $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $products = Database::fetchAll(
            'SELECT p.*, c.name AS category_name,
                    (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.display_order ASC LIMIT 1) AS primary_image
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.id DESC',
            $params
        );

        Response::html(View::render('admin/products/index', [
            'pageTitle' => 'Products Catalog | Woodland Blade Admin',
            'activeNav' => 'products',
            'products' => $products,
            'categories' => Category::allForAdmin(),
            'filters' => ['q' => $q, 'category_id' => $catId, 'status' => $status],
        ], 'layouts/admin'));
    }

    public function create(Request $request): void
    {
        Response::html(View::render('admin/products/form', [
            'pageTitle' => 'Add New Product | Woodland Blade Admin',
            'activeNav' => 'product_create',
            'product' => null,
            'categories' => Category::allForAdmin(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): void
    {
        $input = $request->all();
        $errors = Validator::validate($input, [
            'name' => 'required|min:2|max:180',
            'sku' => 'required|min:2|max:64',
            'category_id' => 'required|numeric',
            'selling_price' => 'required|numeric|min_val:0.01',
            'cost_price' => 'required|numeric|min_val:0',
            'stock_quantity' => 'required|numeric|min_val:0',
        ]);

        $sku = strtoupper(trim((string) ($input['sku'] ?? '')));
        if (Database::fetchOne('SELECT id FROM products WHERE sku = ?', [$sku])) {
            $errors['sku'][] = 'SKU already exists.';
        }

        if (!empty($errors)) {
            Session::flashOld($input);
            Session::flash('form_errors', Validator::firstErrors($errors));
            Session::flash('error', 'Please review highlighted product fields.');
            Response::redirect('/admin/products/create');
            return;
        }

        $slugInput = trim((string) ($input['slug'] ?? ''));
        $slug = Product::uniqueSlug($slugInput !== '' ? $slugInput : (string) $input['name']);
        $now = gmdate('Y-m-d H:i:s');
        $adminId = (int) Session::get('admin_id');

        $productId = Database::transaction(function () use ($input, $sku, $slug, $now, $adminId) {
            $id = (int) Database::insert(
                'INSERT INTO products (
                    category_id, subcategory_id, name, slug, sku, product_type, short_description, description,
                    selling_price, cost_price, sale_price, wholesale_price, sale_starts_at, sale_ends_at,
                    stock_quantity, low_stock_threshold, blade_material, blade_length, overall_length, blade_thickness,
                    handle_material, weight_grams, sheath_info, finish_info, care_instructions, video_url,
                    is_featured, is_best_seller, is_active, age_restricted, restricted_countries_json,
                    tags, seo_title, seo_description, is_demo, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)',
                [
                    (int) $input['category_id'],
                    !empty($input['subcategory_id']) ? (int) $input['subcategory_id'] : null,
                    trim((string) $input['name']),
                    $slug,
                    $sku,
                    trim((string) ($input['product_type'] ?? 'Damascus Blade')),
                    trim((string) ($input['short_description'] ?? '')),
                    Security::sanitizeHtml((string) ($input['description'] ?? '')),
                    (float) $input['selling_price'],
                    (float) $input['cost_price'],
                    $input['sale_price'] !== '' && $input['sale_price'] !== null ? (float) $input['sale_price'] : null,
                    $input['wholesale_price'] !== '' && $input['wholesale_price'] !== null ? (float) $input['wholesale_price'] : null,
                    !empty($input['sale_starts_at']) ? $input['sale_starts_at'] : null,
                    !empty($input['sale_ends_at']) ? $input['sale_ends_at'] : null,
                    (int) $input['stock_quantity'],
                    max(0, (int) ($input['low_stock_threshold'] ?? 5)),
                    trim((string) ($input['blade_material'] ?? '')),
                    trim((string) ($input['blade_length'] ?? '')),
                    trim((string) ($input['overall_length'] ?? '')),
                    trim((string) ($input['blade_thickness'] ?? '')),
                    trim((string) ($input['handle_material'] ?? '')),
                    max(50, (int) ($input['weight_grams'] ?? 450)),
                    trim((string) ($input['sheath_info'] ?? '')),
                    trim((string) ($input['finish_info'] ?? '')),
                    trim((string) ($input['care_instructions'] ?? '')),
                    trim((string) ($input['video_url'] ?? '')),
                    !empty($input['is_featured']) ? 1 : 0,
                    !empty($input['is_best_seller']) ? 1 : 0,
                    !empty($input['is_active']) ? 1 : 0,
                    !empty($input['age_restricted']) ? 1 : 0,
                    json_encode(array_values(array_filter(array_map('trim', explode(',', strtoupper((string) ($input['restricted_countries'] ?? ''))))))),
                    trim((string) ($input['tags'] ?? '')),
                    trim((string) ($input['seo_title'] ?? '')),
                    trim((string) ($input['seo_description'] ?? '')),
                    $now,
                    $now,
                ]
            );

            $qty = (int) $input['stock_quantity'];
            Database::insert(
                'INSERT INTO inventory_movements (product_id, admin_id, movement_type, quantity_delta, stock_before, stock_after, notes, created_at)
                 VALUES (?, ?, "initial", ?, 0, ?, "Initial stock entry", ?)',
                [$id, $adminId, $qty, $qty, $now]
            );

            $this->saveVariantsFromInput($id, $input);
            return $id;
        });

        $this->handleUploadedGallery($productId, $_FILES['images'] ?? null, true);
        $this->handleOptionalVideo($productId, $request->file('video_file'));
        Security::auditLog($adminId, 'product.created', 'product', $productId, null, ['name' => $input['name'], 'sku' => $sku]);

        Session::flash('success', 'Product created successfully.');
        Response::redirect('/admin/products/edit/' . $productId);
    }

    public function edit(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $product = Product::findWithDetails($id);
        if (!$product) {
            Response::notFound();
            return;
        }

        Response::html(View::render('admin/products/form', [
            'pageTitle' => 'Edit Product: ' . $product['name'] . ' | Woodland Blade Admin',
            'activeNav' => 'products',
            'product' => $product,
            'categories' => Category::allForAdmin(),
        ], 'layouts/admin'));
    }

    public function update(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $existing = Product::find($id);
        if (!$existing) {
            Response::notFound();
            return;
        }

        $input = $request->all();
        $sku = strtoupper(trim((string) ($input['sku'] ?? $existing['sku'])));
        if (Database::fetchOne('SELECT id FROM products WHERE sku = ? AND id != ?', [$sku, $id])) {
            Session::flash('error', 'Another product already uses SKU ' . $sku);
            Response::redirect('/admin/products/edit/' . $id);
            return;
        }

        $newSlug = Product::uniqueSlug(trim((string) ($input['slug'] ?? '')) ?: (string) $input['name'], $id);
        $now = gmdate('Y-m-d H:i:s');
        $adminId = (int) Session::get('admin_id');

        Database::transaction(function () use ($id, $existing, $input, $sku, $newSlug, $now, $adminId) {
            Database::execute(
                'UPDATE products SET
                    category_id = ?, subcategory_id = ?, name = ?, slug = ?, sku = ?, product_type = ?,
                    short_description = ?, description = ?, selling_price = ?, cost_price = ?, sale_price = ?, wholesale_price = ?,
                    sale_starts_at = ?, sale_ends_at = ?, low_stock_threshold = ?, blade_material = ?, blade_length = ?,
                    overall_length = ?, blade_thickness = ?, handle_material = ?, weight_grams = ?, sheath_info = ?, finish_info = ?,
                    care_instructions = ?, video_url = ?, is_featured = ?, is_best_seller = ?, is_active = ?, age_restricted = ?,
                    restricted_countries_json = ?, tags = ?, seo_title = ?, seo_description = ?, updated_at = ?
                 WHERE id = ?',
                [
                    (int) $input['category_id'],
                    !empty($input['subcategory_id']) ? (int) $input['subcategory_id'] : null,
                    trim((string) $input['name']),
                    $newSlug,
                    $sku,
                    trim((string) ($input['product_type'] ?? 'Damascus Blade')),
                    trim((string) ($input['short_description'] ?? '')),
                    Security::sanitizeHtml((string) ($input['description'] ?? '')),
                    (float) $input['selling_price'],
                    (float) $input['cost_price'],
                    $input['sale_price'] !== '' && $input['sale_price'] !== null ? (float) $input['sale_price'] : null,
                    $input['wholesale_price'] !== '' && $input['wholesale_price'] !== null ? (float) $input['wholesale_price'] : null,
                    !empty($input['sale_starts_at']) ? $input['sale_starts_at'] : null,
                    !empty($input['sale_ends_at']) ? $input['sale_ends_at'] : null,
                    max(0, (int) ($input['low_stock_threshold'] ?? 5)),
                    trim((string) ($input['blade_material'] ?? '')),
                    trim((string) ($input['blade_length'] ?? '')),
                    trim((string) ($input['overall_length'] ?? '')),
                    trim((string) ($input['blade_thickness'] ?? '')),
                    trim((string) ($input['handle_material'] ?? '')),
                    max(50, (int) ($input['weight_grams'] ?? 450)),
                    trim((string) ($input['sheath_info'] ?? '')),
                    trim((string) ($input['finish_info'] ?? '')),
                    trim((string) ($input['care_instructions'] ?? '')),
                    trim((string) ($input['video_url'] ?? '')),
                    !empty($input['is_featured']) ? 1 : 0,
                    !empty($input['is_best_seller']) ? 1 : 0,
                    !empty($input['is_active']) ? 1 : 0,
                    !empty($input['age_restricted']) ? 1 : 0,
                    json_encode(array_values(array_filter(array_map('trim', explode(',', strtoupper((string) ($input['restricted_countries'] ?? ''))))))),
                    trim((string) ($input['tags'] ?? '')),
                    trim((string) ($input['seo_title'] ?? '')),
                    trim((string) ($input['seo_description'] ?? '')),
                    $now,
                    $id,
                ]
            );

            if (isset($input['stock_quantity']) && (int) $input['stock_quantity'] !== (int) $existing['stock_quantity']) {
                (new InventoryService())->manualAdjust($id, (int) $input['stock_quantity'], $adminId, 'Updated via product editor');
            }

            if ($existing['slug'] !== $newSlug) {
                Database::execute(
                    'INSERT INTO url_redirects (old_path, new_path, status_code) VALUES (?, ?, 301) ON DUPLICATE KEY UPDATE new_path = VALUES(new_path)',
                    ['/product/' . $existing['slug'], '/product/' . $newSlug]
                );
            }

            if (!empty($input['variants_submitted'])) {
                $this->saveVariantsFromInput($id, $input);
            }
        });

        $this->handleUploadedGallery($id, $_FILES['images'] ?? null, false);
        $this->handleOptionalVideo($id, $request->file('video_file'));
        Security::auditLog($adminId, 'product.updated', 'product', $id);
        Session::flash('success', 'Product updated.');
        Response::redirect('/admin/products/edit/' . $id);
    }

    public function duplicate(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $src = Product::findWithDetails($id);
        if (!$src) {
            Response::notFound();
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $newSlug = Product::uniqueSlug($src['name'] . ' copy');
        $newSku = $src['sku'] . '-COPY-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $newId = (int) Database::insert(
            'INSERT INTO products (
                category_id, subcategory_id, name, slug, sku, product_type, short_description, description,
                selling_price, cost_price, sale_price, wholesale_price, stock_quantity, low_stock_threshold,
                blade_material, blade_length, overall_length, blade_thickness, handle_material, weight_grams,
                sheath_info, finish_info, care_instructions, is_featured, is_best_seller, is_active, age_restricted,
                restricted_countries_json, tags, seo_title, seo_description, is_demo, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, ?, ?, ?, ?, ?, 0, ?, ?)',
            [
                $src['category_id'], $src['subcategory_id'], $src['name'] . ' (Copy)', $newSlug, $newSku,
                $src['product_type'], $src['short_description'], $src['description'],
                $src['selling_price'], $src['cost_price'], $src['sale_price'], $src['wholesale_price'],
                $src['stock_quantity'], $src['low_stock_threshold'], $src['blade_material'], $src['blade_length'],
                $src['overall_length'], $src['blade_thickness'], $src['handle_material'], $src['weight_grams'],
                $src['sheath_info'], $src['finish_info'], $src['care_instructions'], $src['age_restricted'],
                $src['restricted_countries_json'], $src['tags'], $src['seo_title'], $src['seo_description'], $now, $now,
            ]
        );
        foreach ($src['images'] as $img) {
            Database::insert(
                'INSERT INTO product_images (product_id, image_path, thumbnail_path, alt_text, display_order, is_primary) VALUES (?, ?, ?, ?, ?, ?)',
                [$newId, $img['image_path'], $img['thumbnail_path'], $img['alt_text'], $img['display_order'], $img['is_primary']]
            );
        }
        Session::flash('success', 'Product duplicated as draft.');
        Response::redirect('/admin/products/edit/' . $newId);
    }

    public function toggleActive(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE products SET is_active = 1 - is_active WHERE id = ?', [$id]);
        Session::flash('success', 'Product visibility updated.');
        Response::redirect('/admin/products');
    }

    public function archive(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE products SET is_archived = 1, is_active = 0 WHERE id = ?', [$id]);
        Security::auditLog((int) Session::get('admin_id'), 'product.archived', 'product', $id);
        Session::flash('info', 'Product archived.');
        Response::redirect('/admin/products');
    }

    public function restore(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('UPDATE products SET is_archived = 0 WHERE id = ?', [$id]);
        Security::auditLog((int) Session::get('admin_id'), 'product.restored', 'product', $id);
        Session::flash('success', 'Product restored from archive.');
        Response::redirect('/admin/products');
    }

    public function destroy(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $product = Database::fetchOne('SELECT id, name, sku, slug, video_url FROM products WHERE id = ?', [$id]);
        if (!$product) {
            Session::flash('error', 'Product not found.');
            Response::redirect('/admin/products');
            return;
        }

        $images = Database::fetchAll('SELECT image_path, thumbnail_path FROM product_images WHERE product_id = ?', [$id]);
        $candidateFiles = [];
        foreach ($images as $img) {
            if (!empty($img['image_path'])) {
                $candidateFiles[] = (string) $img['image_path'];
            }
            if (!empty($img['thumbnail_path'])) {
                $candidateFiles[] = (string) $img['thumbnail_path'];
            }
        }
        if (!empty($product['video_url'])) {
            $candidateFiles[] = (string) $product['video_url'];
        }
        $candidateFiles = array_values(array_unique($candidateFiles));

        Database::transaction(function () use ($id, $product) {
            if (!empty($product['slug'])) {
                Database::execute('DELETE FROM url_redirects WHERE new_path = ? OR old_path = ?', ['/product/' . $product['slug'], '/product/' . $product['slug']]);
            }
            // Cascading foreign keys clean images/variants/attributes/cart/wishlists/reviews/movements;
            // order_items & contact_inquiries retain historical snapshots with product_id = NULL.
            Database::execute('DELETE FROM products WHERE id = ?', [$id]);
        });

        foreach ($candidateFiles as $relPath) {
            $norm = ltrim(str_replace('\\', '/', $relPath), '/');
            if (!str_starts_with($norm, 'uploads/')) {
                continue;
            }
            $stillUsed = (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM product_images WHERE image_path = ? OR thumbnail_path = ?',
                [$relPath, $relPath]
            ) + (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM products WHERE video_url = ?',
                [$relPath]
            );
            if ($stillUsed === 0) {
                $abs = public_path($norm);
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
        }

        Security::auditLog((int) Session::get('admin_id'), 'product.deleted', 'product', $id, [
            'name' => $product['name'],
            'sku' => $product['sku'],
        ]);
        Session::flash('success', 'Product "' . $product['name'] . '" permanently deleted.');
        Response::redirect('/admin/products');
    }

    public function setPrimaryImage(Request $request, array $params): void
    {
        $imageId = (int) ($params['imageId'] ?? 0);
        $img = Database::fetchOne('SELECT product_id FROM product_images WHERE id = ?', [$imageId]);
        if ($img) {
            Database::execute('UPDATE product_images SET is_primary = 0 WHERE product_id = ?', [$img['product_id']]);
            Database::execute('UPDATE product_images SET is_primary = 1, display_order = 0 WHERE id = ?', [$imageId]);
        }
        Response::redirect($request->referer() ?: '/admin/products');
    }

    public function deleteImage(Request $request, array $params): void
    {
        $imageId = (int) ($params['imageId'] ?? 0);
        Database::execute('DELETE FROM product_images WHERE id = ?', [$imageId]);
        Session::flash('info', 'Product image removed.');
        Response::redirect($request->referer() ?: '/admin/products');
    }

    public function moveImageOrder(Request $request, array $params): void
    {
        $imageId = (int) ($params['imageId'] ?? 0);
        $dir = $request->input('dir', 'up') === 'down' ? 1 : -1;
        $img = Database::fetchOne('SELECT id, product_id, display_order FROM product_images WHERE id = ?', [$imageId]);
        if ($img) {
            $newOrder = max(0, (int) $img['display_order'] + $dir);
            Database::execute('UPDATE product_images SET display_order = ? WHERE id = ?', [$newOrder, $imageId]);
        }
        Response::redirect($request->referer() ?: '/admin/products');
    }

    private function handleOptionalVideo(int $productId, ?array $file): void
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return;
        }
        try {
            $relPath = Uploader::uploadPublicVideo($file);
            Database::execute('UPDATE products SET video_url = ? WHERE id = ?', [$relPath, $productId]);
        } catch (\Throwable $e) {
            Session::flash('error', 'Video upload skipped: ' . $e->getMessage());
        }
    }

    public function inventory(Request $request): void
    {
        $products = Database::fetchAll(
            'SELECT p.id, p.name, p.sku, p.stock_quantity, p.reserved_quantity, p.low_stock_threshold, p.cost_price, p.selling_price, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_archived = 0
             ORDER BY (p.stock_quantity - p.reserved_quantity) ASC, p.name ASC'
        );
        $movements = Database::fetchAll(
            'SELECT im.*, p.name AS product_name, p.sku, a.full_name AS admin_name
             FROM inventory_movements im
             JOIN products p ON p.id = im.product_id
             LEFT JOIN admins a ON a.id = im.admin_id
             ORDER BY im.id DESC LIMIT 40'
        );
        Response::html(View::render('admin/inventory/index', [
            'pageTitle' => 'Inventory Control | Woodland Blade Admin',
            'activeNav' => 'inventory',
            'products' => $products,
            'movements' => $movements,
        ], 'layouts/admin'));
    }

    public function adjustInventory(Request $request): void
    {
        $productId = (int) $request->input('product_id', 0);
        $newStock = max(0, (int) $request->input('stock_quantity', 0));
        $notes = trim((string) $request->input('notes', 'Manual adjustment'));
        (new InventoryService())->manualAdjust($productId, $newStock, (int) Session::get('admin_id'), $notes);
        Session::flash('success', 'Inventory updated and logged.');
        Response::redirect('/admin/inventory');
    }

    private function handleUploadedGallery(int $productId, ?array $files, bool $makeFirstPrimary): void
    {
        if (!$files || empty($files['name'])) {
            return;
        }
        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $existingCount = (int) Database::fetchColumn('SELECT COUNT(*) FROM product_images WHERE product_id = ?', [$productId]);

        foreach ($names as $idx => $name) {
            $err = is_array($files['error']) ? $files['error'][$idx] : $files['error'];
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $single = [
                'name' => $name,
                'type' => is_array($files['type']) ? $files['type'][$idx] : $files['type'],
                'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$idx] : $files['tmp_name'],
                'error' => $err,
                'size' => is_array($files['size']) ? $files['size'][$idx] : $files['size'],
            ];
            try {
                $up = Uploader::uploadPublicImage($single, 'products', true);
                $isPrimary = ($existingCount === 0 && ($makeFirstPrimary || $idx === 0)) ? 1 : 0;
                if ($isPrimary) {
                    $existingCount++;
                }
                Database::insert(
                    'INSERT INTO product_images (product_id, image_path, thumbnail_path, alt_text, display_order, is_primary) VALUES (?, ?, ?, ?, ?, ?)',
                    [$productId, $up['file_path'], $up['thumbnail_path'], pathinfo($name, PATHINFO_FILENAME), $existingCount + $idx, $isPrimary]
                );
            } catch (\Throwable $e) {
                Session::flash('error', 'Image skipped: ' . $e->getMessage());
            }
        }
    }

    private function saveVariantsFromInput(int $productId, array $input): void
    {
        $names = (array) ($input['variant_name'] ?? []);
        $skus = (array) ($input['variant_sku'] ?? []);
        $prices = (array) ($input['variant_price_adj'] ?? []);
        $stocks = (array) ($input['variant_stock'] ?? []);

        Database::execute('DELETE FROM product_variants WHERE product_id = ?', [$productId]);
        foreach ($names as $idx => $vName) {
            $vName = trim((string) $vName);
            $vSku = strtoupper(trim((string) ($skus[$idx] ?? '')));
            if ($vName === '' || $vSku === '') {
                continue;
            }
            Database::insert(
                'INSERT INTO product_variants (product_id, variant_name, sku, price_adjustment, stock_quantity, is_active) VALUES (?, ?, ?, ?, ?, 1)',
                [$productId, $vName, $vSku, (float) ($prices[$idx] ?? 0), max(0, (int) ($stocks[$idx] ?? 0))]
            );
        }
    }
}

