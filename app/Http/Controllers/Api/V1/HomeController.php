<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\EventResource;
use App\Http\Resources\V1\NewsResource;
use App\Http\Resources\V1\NoticeResource;
use App\Models\Event;
use App\Models\NewsArticle;
use App\Models\Notice;
use Illuminate\Http\JsonResponse;

/** The app's home screen in one request: latest notices, news and upcoming events of enabled modules. */
class HomeController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'notices' => module_enabled('notices')
                ? NoticeResource::collection(Notice::forListing()->current()->with('category')->limit(5)->get()) : [],
            'news' => module_enabled('news')
                ? NewsResource::collection(NewsArticle::latestPublished()->with('category')->limit(5)->get()) : [],
            'events' => module_enabled('events')
                ? EventResource::collection(Event::published()->upcoming()->limit(3)->get()) : [],
        ]]);
    }
}
