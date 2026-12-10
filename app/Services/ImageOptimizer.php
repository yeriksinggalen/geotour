<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizer
{
    /**
     * Store uploaded destination cover image, resizing and generating WebP + 640w variants when GD supports them.
     *
     * @return string Relative path inside public disk (e.g. "destinations/<slug>.jpg")
     */
    public function storeDestinationCover(UploadedFile $file): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('destinations');

        $baseName = Str::uuid()->toString();
        $rawBytes = file_get_contents($file->getRealPath());
        $srcImage = $rawBytes !== false ? @imagecreatefromstring($rawBytes) : false;

        if (! $srcImage || ! function_exists('imagewebp')) {
            return $file->store('destinations', 'public');
        }

        $origWidth = imagesx($srcImage);
        $origHeight = imagesy($srcImage);

        $mainPath = "destinations/{$baseName}.jpg";
        $webpPath = "destinations/{$baseName}.webp";
        $thumbJpgPath = "destinations/{$baseName}-640w.jpg";
        $thumbWebpPath = "destinations/{$baseName}-640w.webp";

        $this->saveResizedVariant($srcImage, $origWidth, $origHeight, 1280, $disk->path($mainPath), $disk->path($webpPath));
        $this->saveResizedVariant($srcImage, $origWidth, $origHeight, 640, $disk->path($thumbJpgPath), $disk->path($thumbWebpPath));

        imagedestroy($srcImage);

        return $mainPath;
    }

    public function deleteDestinationCover(?string $path): void
    {
        if (! $path || str_starts_with($path, 'images/')) {
            return;
        }

        $disk = Storage::disk('public');
        $base = preg_replace('/\.(jpg|jpeg|png|webp)$/i', '', $path);
        foreach ([$path, $base.'.webp', $base.'-640w.jpg', $base.'-640w.webp'] as $candidate) {
            if ($disk->exists($candidate)) {
                $disk->delete($candidate);
            }
        }
    }

    private function saveResizedVariant(
        \GdImage $src,
        int $origW,
        int $origH,
        int $maxW,
        string $jpgDest,
        string $webpDest
    ): void {
        $targetW = min($origW, $maxW);
        $targetH = max(1, (int) round(($origH / max(1, $origW)) * $targetW));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        imagejpeg($canvas, $jpgDest, 84);
        imagewebp($canvas, $webpDest, 82);
        imagedestroy($canvas);
    }
}
