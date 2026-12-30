<?php
declare(strict_types=1);

namespace App\Helpers;

class Uploader
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const PROOF_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const VIDEO_MIMES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
    ];

    public static function uploadPublicVideo(array $file): string
    {
        $maxBytes = 25 * 1024 * 1024;
        $validated = self::validateUpload($file, self::VIDEO_MIMES, $maxBytes, false);
        $relDir = 'uploads/videos/' . gmdate('Y/m');
        $absDir = public_path($relDir);
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }
        $fileName = bin2hex(random_bytes(12)) . '.' . $validated['ext'];
        $destPath = $absDir . DIRECTORY_SEPARATOR . $fileName;
        if (!self::moveFile($validated['tmp_name'], $destPath)) {
            throw new \RuntimeException('Failed to store uploaded video.');
        }
        return $relDir . '/' . $fileName;
    }

    public static function uploadPublicImage(array $file, string $subDir = 'products', bool $generateThumb = true): array
    {
        $maxBytes = (int) config('app.upload_max_bytes', 5 * 1024 * 1024);
        $validated = self::validateUpload($file, self::IMAGE_MIMES, $maxBytes, true);

        $subDir = trim($subDir, '/\\');
        $relDir = 'uploads/' . $subDir . '/' . gmdate('Y/m');
        $absDir = public_path($relDir);
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }

        $baseName = bin2hex(random_bytes(12));
        $fileName = $baseName . '.' . $validated['ext'];
        $destPath = $absDir . DIRECTORY_SEPARATOR . $fileName;

        if (!self::moveFile($validated['tmp_name'], $destPath)) {
            throw new \RuntimeException('Failed to store uploaded image.');
        }

        $relPath = $relDir . '/' . $fileName;
        $thumbRel = $relPath;
        $dims = @getimagesize($destPath);

        if ($generateThumb) {
            $thumbName = $baseName . '_thumb.' . $validated['ext'];
            $thumbAbs = $absDir . DIRECTORY_SEPARATOR . $thumbName;
            if (ImageProcessor::createThumbnail($destPath, $thumbAbs, 600, 600)) {
                $thumbRel = $relDir . '/' . $thumbName;
            }
        }

        return [
            'file_path' => $relPath,
            'thumbnail_path' => $thumbRel,
            'original_name' => basename((string) ($file['name'] ?? $fileName)),
            'mime_type' => $validated['mime'],
            'file_size' => (int) ($file['size'] ?? filesize($destPath)),
            'width' => $dims ? (int) $dims[0] : null,
            'height' => $dims ? (int) $dims[1] : null,
        ];
    }

    public static function uploadProtectedDocument(array $file, string $bucket = 'payment_proofs'): array
    {
        $maxBytes = (int) config('app.proof_max_bytes', 8 * 1024 * 1024);
        $validated = self::validateUpload($file, self::PROOF_MIMES, $maxBytes, false);

        $bucket = preg_replace('/[^a-z0-9_-]/i', '', $bucket) ?: 'payment_proofs';
        $relDir = 'protected_uploads/' . $bucket . '/' . gmdate('Y/m');
        $absDir = storage_path($relDir);
        if (!is_dir($absDir)) {
            mkdir($absDir, 0750, true);
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $validated['ext'];
        $destPath = $absDir . DIRECTORY_SEPARATOR . $fileName;

        if (!self::moveFile($validated['tmp_name'], $destPath)) {
            throw new \RuntimeException('Failed to store protected file securely.');
        }

        return [
            'file_path' => $relDir . '/' . $fileName,
            'original_filename' => substr(preg_replace('/[^a-zA-Z0-9._ -]/', '', basename((string) ($file['name'] ?? 'proof'))), 0, 180) ?: ('proof.' . $validated['ext']),
            'mime_type' => $validated['mime'],
            'file_size' => (int) ($file['size'] ?? filesize($destPath)),
        ];
    }

    private static function validateUpload(array $file, array $allowedMimes, int $maxBytes, bool $mustBeImage): array
    {
        if (empty($file) || !isset($file['error'])) {
            throw new \InvalidArgumentException('No file provided.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('File upload failed (code ' . (int) $file['error'] . ').');
        }
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            throw new \InvalidArgumentException("Uploaded file must be between 1 byte and {$mb} MB.");
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName)) {
            throw new \InvalidArgumentException('Invalid temporary upload.');
        }

        $mime = self::detectMimeType($tmpName);

        if (!isset($allowedMimes[$mime])) {
            throw new \InvalidArgumentException('Unsupported file type. Allowed formats: ' . implode(', ', array_unique(array_values($allowedMimes))));
        }

        if ($mustBeImage || str_starts_with($mime, 'image/')) {
            $imgInfo = @getimagesize($tmpName);
            if ($imgInfo === false) {
                throw new \InvalidArgumentException('Uploaded file is not a valid image.');
            }
        }

        // Verify PDF magic header when application/pdf
        if ($mime === 'application/pdf') {
            $fh = fopen($tmpName, 'rb');
            $head = $fh ? fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($head !== '%PDF-') {
                throw new \InvalidArgumentException('Uploaded PDF file header is invalid.');
            }
        }

        return [
            'tmp_name' => $tmpName,
            'mime' => $mime,
            'ext' => $allowedMimes[$mime],
        ];
    }

    /**
     * Detect actual file MIME type cleanly even on hosting environments
     * where PHP's fileinfo extension (\finfo) is disabled.
     */
    public static function detectMimeType(string $filePath): string
    {
        if ($filePath === '' || !is_file($filePath)) {
            return '';
        }

        if (class_exists('\finfo')) {
            try {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = trim((string) @$finfo->file($filePath));
                if ($mime !== '' && $mime !== 'application/octet-stream') {
                    return $mime;
                }
            } catch (\Throwable) {
                // Fall through to portable detection
            }
        }

        if (function_exists('mime_content_type')) {
            $mime = trim((string) @mime_content_type($filePath));
            if ($mime !== '' && $mime !== 'application/octet-stream') {
                return $mime;
            }
        }

        $imgInfo = @getimagesize($filePath);
        if (is_array($imgInfo) && !empty($imgInfo['mime'])) {
            return (string) $imgInfo['mime'];
        }

        // Portable binary magic-bytes inspection fallback
        $fh = @fopen($filePath, 'rb');
        if (!$fh) {
            return '';
        }
        $bytes = (string) @fread($fh, 16);
        @fclose($fh);

        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bytes, "\x89PNG\r\n\x1A\n")) {
            return 'image/png';
        }
        if (strlen($bytes) >= 12 && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP') {
            return 'image/webp';
        }
        if (str_starts_with($bytes, '%PDF-')) {
            return 'application/pdf';
        }
        if (strlen($bytes) >= 8 && substr($bytes, 4, 4) === 'ftyp') {
            return 'video/mp4';
        }
        if (str_starts_with($bytes, "\x1A\x45\xDF\xA3")) {
            return 'video/webm';
        }

        return '';
    }

    private static function moveFile(string $tmpName, string $destPath): bool
    {
        if (is_uploaded_file($tmpName)) {
            return move_uploaded_file($tmpName, $destPath);
        }
        // Fallback for CLI automated upload tests
        if (PHP_SAPI === 'cli') {
            return copy($tmpName, $destPath);
        }
        return false;
    }
}

