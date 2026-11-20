<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\NewsResource;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NewsController extends ApiController
{
    /** ?category=slug &q=search &per_page */
    public function index(Request $request): AnonymousResourceCollection
    {
        $category = NewsCategory::firstWhere('slug', (string) $request->query('category'));

        $articles = NewsArticle::latestPublished()
            ->with('category')
            ->search(mb_substr((string) $request->query('q'), 0, 100))
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->paginate($this->perPage($request))
            ->withQueryString();

        return NewsResource::collection($articles)->additional([
            'categories' => NewsCategory::orderBy('name')->get(['slug', 'name']),
        ]);
    }

    public function show(string $slug): NewsResource
    {
        return new NewsResource(NewsArticle::published()->with('category')->where('slug', $slug)->firstOrFail());
    }
}
