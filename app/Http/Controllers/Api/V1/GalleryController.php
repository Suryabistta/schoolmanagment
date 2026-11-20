<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\AlbumResource;
use App\Models\GalleryAlbum;
use App\Models\GalleryCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GalleryController extends ApiController
{
    /** ?category=slug &per_page */
    public function index(Request $request): AnonymousResourceCollection
    {
        $category = GalleryCategory::firstWhere('slug', (string) $request->query('category'));

        $albums = GalleryAlbum::published()
            ->with(['cover', 'firstImage', 'category'])
            ->withCount('items')
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->newest()
            ->paginate($this->perPage($request, 12))
            ->withQueryString();

        return AlbumResource::collection($albums)->additional([
            'categories' => GalleryCategory::whereHas('albums', fn ($q) => $q->published())->orderBy('sort_order')->get(['slug', 'name']),
        ]);
    }

    public function show(string $slug): AlbumResource
    {
        $album = GalleryAlbum::published()->where('slug', $slug)->firstOrFail();

        return new AlbumResource($album->load(['items', 'category', 'cover', 'firstImage']));
    }
}
