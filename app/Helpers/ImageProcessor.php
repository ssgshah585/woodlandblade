<?php
declare(strict_types=1);

namespace App\Helpers;

class ImageProcessor
{
    public static function createThumbnail(string $sourcePath, string $destPath, int $maxWidth = 600, int $maxHeight = 600): bool
    {
        if (!extension_loaded('gd') || !is_file($sourcePath)) {
            return false;
        }
        $info = @getimagesize($sourcePath);
        if (!$info) {
            return false;
        }
        [$width, $height, $type] = $info;
        if ($width <= 0 || $height <= 0) {
            return false;
        }

        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => @imagecreatefrompng($sourcePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : false,
            default => false,
        };
        if (!$src) {
            return false;
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height, 1.0);
        $newW = max(1, (int) round($width * $ratio));
        $newH = max(1, (int) round($height * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        $ok = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($dst, $destPath, 84),
            IMAGETYPE_PNG => imagepng($dst, $destPath, 6),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($dst, $destPath, 84) : false,
            default => false,
        };

        imagedestroy($src);
        imagedestroy($dst);
        return $ok;
    }
}

