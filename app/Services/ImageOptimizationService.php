<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Media;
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
