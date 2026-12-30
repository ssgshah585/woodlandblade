<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Helpers\Uploader;

class MediaController
{
    public function index(Request $request): void
    {
        $media = Database::fetchAll('SELECT * FROM media_library ORDER BY created_at DESC LIMIT 120');
        Response::html(View::render('admin/website/media', [
            'pageTitle' => 'Media Library | Woodland Blade Admin',
            'activeNav' => 'media_library',
            'media' => $media,
        ], 'layouts/admin'));
    }

    public function upload(Request $request): void
    {
        $file = $request->file('file');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Session::flash('error', 'Please select an image to upload.');
            Response::redirect('/admin/website/media');
            return;
        }
        try {
            $up = Uploader::uploadPublicImage($file, 'media', true);
            Database::insert(
                'INSERT INTO media_library (file_path, thumbnail_path, original_name, mime_type, file_size, width, height, alt_text, uploaded_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $up['file_path'], $up['thumbnail_path'], $up['original_name'], $up['mime_type'],
                    $up['file_size'], $up['width'], $up['height'],
                    trim((string) $request->input('alt_text', $up['original_name'])),
                    (int) Session::get('admin_id'),
                    gmdate('Y-m-d H:i:s'),
                ]
            );
            Session::flash('success', 'Asset uploaded to Media Library.');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect('/admin/website/media');
    }

    public function delete(Request $request, array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        Database::execute('DELETE FROM media_library WHERE id = ?', [$id]);
        Session::flash('info', 'Media record removed.');
        Response::redirect('/admin/website/media');
    }
}

