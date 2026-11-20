<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\NoticeCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NoticeController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $category = NoticeCategory::firstWhere('slug', (string) $request->query('category'));
        $showExpired = $request->boolean('archived');

        $notices = Notice::forListing()
            ->with('category')
            ->search($search)
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($showExpired, fn ($q) => $q->expired(), fn ($q) => $q->current())
            ->paginate(12)
            ->withQueryString();

        return view('site.notices.index', [
            'notices' => $notices,
            'categories' => NoticeCategory::orderBy('sort_order')->get(),
            'activeCategory' => $category,
            'search' => $search,
            'showExpired' => $showExpired,
        ]);
    }

    public function show(Notice $notice): View
    {
        abort_unless($notice->isPublished(), 404);

        return view('site.notices.show', [
            'notice' => $notice->load('category'),
            'recent' => Notice::forListing()->current()->whereKeyNot($notice->id)->limit(5)->get(),
        ]);
    }

    public function download(Notice $notice): StreamedResponse
    {
        abort_unless($notice->isPublished() && $notice->attachment && Storage::disk('public')->exists($notice->attachment), 404);

        return Storage::disk('public')->download($notice->attachment, Str::slug($notice->title).'.pdf');
    }
}
