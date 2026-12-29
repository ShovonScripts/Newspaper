<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Internal PHP GD image optimizer and branded OG banner compositor.
 *
 * Writes processed derivatives directly to public/cache/img/ so Apache/LiteSpeed
 * serves repeat hits statically without booting Laravel. See ADR-003.
 */
class ImageOptimizationService
{
    private ?ImageManager $manager = null;

    /**
     * @return array{path: string, mime: string}
     */
    public function resize(string $preset, string $relativePath): array
    {
        $presets = (array) config('news.image_presets', []);
        if (! isset($presets[$preset])) {
            throw new NotFoundHttpException("Unknown image preset: {$preset}");
        }

        $cleanRelative = $this->sanitizeRelativePath($relativePath);
        $sourcePath = $this->resolveSafeMediaPath($cleanRelative);
        $spec = $presets[$preset];
        $format = $spec['format'] ?? 'webp';
        $quality = (int) ($spec['quality'] ?? 80);

        $cachedPath = public_path("cache/img/resize/{$preset}/{$cleanRelative}");
        $mime = $format === 'webp' ? 'image/webp' : 'image/jpeg';

        if (is_file($cachedPath) && filemtime($cachedPath) >= filemtime($sourcePath)) {
            return ['path' => $cachedPath, 'mime' => $mime];
        }

        $this->ensureDirectory(dirname($cachedPath));

        $image = $this->manager()->read($sourcePath);
        $image->cover((int) $spec['width'], (int) $spec['height']);

        $encoded = $format === 'webp'
            ? $image->toWebp($quality)
            : $image->toJpeg($quality);

        $encoded->save($cachedPath);

        return ['path' => $cachedPath, 'mime' => $mime];
    }

    /**
     * @return array{path: string, mime: string}
     */
    public function generateOgBanner(Article $article): array
    {
        $ogSpec = (array) config('news.og_banner', [
            'width' => 1200,
            'height' => 625,
            'quality' => 85,
            'strip_path' => public_path('images/og-banner-strip.png'),
        ]);

        $cachedPath = public_path("cache/img/og-banner/{$article->id}.jpg");
        $sourcePath = public_path('images/placeholder-16x9.jpg');

        $article->loadMissing('featuredImage');
        if ($article->featuredImage && ! empty($article->featuredImage->path)) {
            try {
                $candidate = $this->resolveSafeMediaPath($article->featuredImage->path);
                if (is_file($candidate)) {
                    $sourcePath = $candidate;
                }
            } catch (NotFoundHttpException|InvalidArgumentException) {
                // Keep placeholder if stored media file is missing.
            }
        }

        if (is_file($cachedPath) && is_file($sourcePath) && filemtime($cachedPath) >= filemtime($sourcePath)) {
            return ['path' => $cachedPath, 'mime' => 'image/jpeg'];
        }

        $this->ensureDirectory(dirname($cachedPath));

        $image = $this->manager()->read($sourcePath);
        $image->cover((int) $ogSpec['width'], (int) $ogSpec['height']);

        $stripPath = $ogSpec['strip_path'] ?? public_path('images/og-banner-strip.png');
        if (is_string($stripPath) && is_file($stripPath)) {
            $strip = $this->manager()->read($stripPath);
            $image->place($strip, 'bottom');
        }

        $image->toJpeg((int) ($ogSpec['quality'] ?? 85))->save($cachedPath);

        return ['path' => $cachedPath, 'mime' => 'image/jpeg'];
    }

    public function preGeneratePresets(Media $media): void
    {
        foreach (['thumb_sm', 'card_md', 'lead_lg'] as $preset) {
            try {
                $this->resize($preset, $media->path);
            } catch (NotFoundHttpException|InvalidArgumentException) {
                // Ignore if source missing during batch operations.
            }
        }
    }

    public function purgeForPath(string $relativePath): void
    {
        try {
            $cleanRelative = $this->sanitizeRelativePath($relativePath);
        } catch (NotFoundHttpException|InvalidArgumentException) {
            return;
        }

        foreach (array_keys((array) config('news.image_presets', [])) as $preset) {
            $cached = public_path("cache/img/resize/{$preset}/{$cleanRelative}");
            if (is_file($cached)) {
                @unlink($cached);
            }
        }
    }

    public function purgeOgBanner(int $articleId): void
    {
        $cached = public_path("cache/img/og-banner/{$articleId}.jpg");
        if (is_file($cached)) {
            @unlink($cached);
        }
    }

    /**
     * Applies editorial crop, rotate, flip, or max-width optimization to a stored Media record using PHP GD.
     *
     * @param  array{
     *     crop?: array{x: float|int, y: float|int, w: float|int, h: float|int}|null,
     *     rotate?: int|null,
     *     flip?: string|null,
     *     optimize?: bool
     * }  $ops
     * @return array{width: int, height: int, size_bytes: int}
     */
    public function transformImage(Media $media, array $ops): array
    {
        $cleanRelative = $this->sanitizeRelativePath($media->path);
        $disk = Storage::disk($media->disk ?: 'public');
        $fullPath = $disk->path($cleanRelative);
        $mediaRoot = realpath($disk->path('media'));
        $resolved = realpath($fullPath);

        if ($mediaRoot === false || $resolved === false || ! is_file($resolved)) {
            throw new NotFoundHttpException('Source image not found.');
        }

        $rootPrefix = rtrim($mediaRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($resolved, $rootPrefix)) {
            throw new NotFoundHttpException('Access outside media root is forbidden.');
        }

        $image = $this->manager()->read($resolved);

        if (! empty($ops['rotate']) && in_array((int) $ops['rotate'], [90, 180, 270], true)) {
            // Intervention v3 rotates counter-clockwise on positive degrees; negate for clockwise UI expectation.
            $image->rotate(-((int) $ops['rotate']));
        }

        if (! empty($ops['flip'])) {
            if ($ops['flip'] === 'horizontal') {
                $image->flop();
            } elseif ($ops['flip'] === 'vertical') {
                $image->flip();
            }
        }

        if (! empty($ops['crop']) && is_array($ops['crop'])) {
            $imgW = $image->width();
            $imgH = $image->height();

            $xPct = max(0.0, min(95.0, (float) ($ops['crop']['x'] ?? 0)));
            $yPct = max(0.0, min(95.0, (float) ($ops['crop']['y'] ?? 0)));
            $wPct = max(5.0, min(100.0 - $xPct, (float) ($ops['crop']['w'] ?? 100)));
            $hPct = max(5.0, min(100.0 - $yPct, (float) ($ops['crop']['h'] ?? 100)));

            $pxX = (int) round(($xPct / 100.0) * $imgW);
            $pxY = (int) round(($yPct / 100.0) * $imgH);
            $pxW = max(32, min($imgW - $pxX, (int) round(($wPct / 100.0) * $imgW)));
            $pxH = max(32, min($imgH - $pxY, (int) round(($hPct / 100.0) * $imgH)));

            $image->crop($pxW, $pxH, $pxX, $pxY);
        }

        if (! empty($ops['optimize']) && $image->width() > 1920) {
            $image->scaleDown(width: 1920);
        }

        $encoded = match ($media->mime_type) {
            'image/png' => $image->toPng(),
            'image/webp' => $image->toWebp(84),
            default => $image->toJpeg(85),
        };
        $encoded->save($resolved);

        clearstatcache(true, $resolved);
        $newWidth = $image->width();
        $newHeight = $image->height();
        $newSize = (int) (@filesize($resolved) ?: $media->size_bytes);

        $media->update([
            'width' => $newWidth,
            'height' => $newHeight,
            'size_bytes' => $newSize,
        ]);

        // Purge cached resize variants and any related article OG banners
        $this->purgeForPath($cleanRelative);
        $articleIds = Article::query()
            ->where('featured_image_id', $media->id)
            ->pluck('id');
        foreach ($articleIds as $articleId) {
            $this->purgeOgBanner((int) $articleId);
        }

        $this->preGeneratePresets($media);

        return [
            'width' => $newWidth,
            'height' => $newHeight,
            'size_bytes' => $newSize,
        ];
    }

    private function sanitizeRelativePath(string $path): string
    {
        $decoded = rawurldecode($path);
        if (str_contains($decoded, "\0") || str_contains($decoded, '\\')) {
            throw new NotFoundHttpException('Invalid media path.');
        }

        $normalized = ltrim(str_replace(['//'], ['/'], $decoded), '/');
        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '..' || $segment === '.') {
                throw new NotFoundHttpException('Invalid media path.');
            }
        }

        if ($normalized === '' || ! str_starts_with($normalized, 'media/')) {
            throw new NotFoundHttpException('Media path outside allowed root.');
        }

        return $normalized;
    }

    private function resolveSafeMediaPath(string $relativePath): string
    {
        $mediaRoot = realpath(storage_path('app/public/media'));
        if ($mediaRoot === false) {
            throw new NotFoundHttpException('Media root directory not found.');
        }

        $candidate = realpath(storage_path('app/public/'.$relativePath));
        if ($candidate === false || ! is_file($candidate)) {
            throw new NotFoundHttpException('Source image not found.');
        }

        $rootPrefix = rtrim($mediaRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($candidate, $rootPrefix)) {
            throw new NotFoundHttpException('Access outside media root is forbidden.');
        }

        return $candidate;
    }

    private function ensureDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    private function manager(): ImageManager
    {
        if ($this->manager === null) {
            $this->manager = new ImageManager(new Driver());
        }

        return $this->manager;
    }
}
