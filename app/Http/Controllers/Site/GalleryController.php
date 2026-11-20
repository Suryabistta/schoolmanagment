<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $category = GalleryCategory::firstWhere('slug', (string) $request->query('category'));

        $albums = GalleryAlbum::published()
            ->with(['cover', 'firstImage', 'category'])
            ->withCount('items')
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->newest()
            ->paginate(12)
            ->withQueryString();

        return view('site.gallery.index', [
            'albums' => $albums,
            'categories' => GalleryCategory::whereHas('albums', fn ($q) => $q->published())->orderBy('sort_order')->get(),
            'activeCategory' => $category,
        ]);
    }

    public function show(GalleryAlbum $album): View
    {
        abort_unless($album->isPublished(), 404);

        return view('site.gallery.show', ['album' => $album->load('items', 'category', 'event')]);
    }
}
