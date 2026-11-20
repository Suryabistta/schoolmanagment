<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $category = NewsCategory::firstWhere('slug', (string) $request->query('category'));

        $articles = NewsArticle::latestPublished()
            ->with('category')
            ->search($search)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->paginate(9)
            ->withQueryString();

        return view('site.news.index', [
            'articles' => $articles,
            'categories' => NewsCategory::whereHas('articles', fn ($q) => $q->published())->orderBy('name')->get(),
            'activeCategory' => $category,
            'search' => $search,
        ]);
    }

    public function show(NewsArticle $article): View
    {
        abort_unless($article->isPublished(), 404);

        $article->load('category', 'author:id,name');

        return view('site.news.show', [
            'article' => $article,
            'related' => NewsArticle::latestPublished()
                ->whereKeyNot($article->id)
                ->when($article->category_id, fn ($q) => $q->where('category_id', $article->category_id))
                ->limit(3)->get(),
        ]);
    }
}
