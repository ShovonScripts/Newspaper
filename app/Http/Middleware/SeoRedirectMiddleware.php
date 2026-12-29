<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use App\Support\CacheKeys;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Intercepts configured 301/302/410 SEO redirects on public GET/HEAD requests
 * using a cached path map (zero Cache::tags()) and Query Builder hit counting.
 */
class SeoRedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = SeoRedirect::normalizePath($request->getPathInfo());
        if ($path === '/' || str_starts_with($path, '/admin') || str_starts_with($path, '/api/')) {
            return $next($request);
        }

        $map = $this->getRedirectMap();
        if (! isset($map[$path])) {
            return $next($request);
        }

        $rule = $map[$path];

        try {
            DB::table('seo_redirects')
                ->where('id', $rule['id'])
                ->update([
                    'hits' => DB::raw('hits + 1'),
                    'last_hit_at' => now('UTC'),
                ]);
        } catch (Throwable) {
            // Never block a redirect if stats update fails.
        }

        $statusCode = (int) ($rule['status_code'] ?? 301);
        if ($statusCode === 410 || empty($rule['to_url'])) {
            abort(410);
        }

        $target = (string) $rule['to_url'];
        if (! str_starts_with($target, '/') && ! preg_match('/^https?:\/\//i', $target)) {
            return $next($request);
        }

        return redirect($target, $statusCode === 302 ? 302 : 301);
    }

    /**
     * @return array<string, array{id: int, to_url: ?string, status_code: int}>
     */
    private function getRedirectMap(): array
    {
        try {
            return Cache::remember(
                CacheKeys::SEO_REDIRECTS,
                now()->addHours(6),
                function (): array {
                    if (! Schema::hasTable('seo_redirects')) {
                        return [];
                    }

                    $rows = SeoRedirect::query()
                        ->active()
                        ->get(['id', 'from_path', 'to_url', 'status_code']);

                    $map = [];
                    foreach ($rows as $row) {
                        $map[SeoRedirect::normalizePath($row->from_path)] = [
                            'id' => $row->id,
                            'to_url' => $row->to_url,
                            'status_code' => (int) $row->status_code,
                        ];
                    }

                    return $map;
                }
            );
        } catch (Throwable) {
            return [];
        }
    }
}
