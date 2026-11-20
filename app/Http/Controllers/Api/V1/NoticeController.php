<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\NoticeResource;
use App\Models\Notice;
use App\Models\NoticeCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoticeController extends ApiController
{
    /** ?category=slug &q=search &archived=1 (expired notices) &per_page */
    public function index(Request $request): AnonymousResourceCollection
    {
        $category = NoticeCategory::firstWhere('slug', (string) $request->query('category'));

        $notices = Notice::forListing()
            ->with('category')
            ->search(mb_substr((string) $request->query('q'), 0, 100))
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($request->boolean('archived'), fn ($q) => $q->expired(), fn ($q) => $q->current())
            ->paginate($this->perPage($request))
            ->withQueryString();

        return NoticeResource::collection($notices)->additional([
            'categories' => NoticeCategory::orderBy('sort_order')->get(['slug', 'name']),
        ]);
    }

    public function show(string $slug): NoticeResource
    {
        return new NoticeResource(Notice::published()->with('category')->where('slug', $slug)->firstOrFail());
    }
}
