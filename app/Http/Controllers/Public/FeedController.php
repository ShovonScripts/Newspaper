<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\FeedService;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function __construct(
        private readonly FeedService $feedService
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
}
