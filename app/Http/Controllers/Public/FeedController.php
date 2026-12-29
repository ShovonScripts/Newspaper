<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\FeedService;
use App\Services\IndexNowService;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function __construct(
        private readonly FeedService $feedService,
        private readonly IndexNowService $indexNowService
    ) {}

    public function rss(): Response
    {
        return response($this->feedService->buildRss(), 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
        ]);
    }

    public function sitemap(): Response
    {
        return response($this->feedService->buildSitemapIndex(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function newsSitemap(): Response
    {
        return response($this->feedService->buildNewsSitemap(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function imageSitemap(): Response
    {
        return response($this->feedService->buildImageSitemap(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function videoSitemap(): Response
    {
        return response($this->feedService->buildVideoSitemap(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        return response($this->feedService->buildRobotsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function indexNowKey(string $key): Response
    {
        $configured = $this->indexNowService->getKey();
        if (! $configured || ! hash_equals($configured, strtolower($key))) {
            abort(404);
        }

        return response($configured, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
