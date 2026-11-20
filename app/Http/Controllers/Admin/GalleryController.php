<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GalleryAlbumRequest;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryCategory;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GalleryAlbum::class);

        $search = mb_substr((string) $request->query('q'), 0, 100);

        $albums = GalleryAlbum::query()
            ->with(['cover', 'firstImage', 'category:id,name'])
            ->withCount('items')
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', PublishStatus::tryFrom($s) ?? PublishStatus::Draft))
            ->orderBy('sort_order')->orderByDesc('album_date')->orderByDesc('id')
            ->paginate(24)->withQueryString();

        return view('admin.gallery.index', [
            'albums' => $albums,
            'categories' => GalleryCategory::orderBy('sort_order')->pluck('name', 'id'),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', GalleryAlbum::class);

        return $this->form(new GalleryAlbum(['status' => PublishStatus::Draft]));
    }

    public function store(GalleryAlbumRequest $request): RedirectResponse
    {
        $this->authorize('create', GalleryAlbum::class);
        $album = $this->content->save(new GalleryAlbum, $this->data($request));

        return redirect()->route('admin.gallery.edit', $album)->with('success', 'Album created. Now add photos or videos.');
    }

    public function edit(GalleryAlbum $album): View
    {
        $this->authorize('update', $album);

        return $this->form($album->load('items'));
    }

    public function update(GalleryAlbumRequest $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorize('update', $album);
        $this->content->save($album, $this->data($request));

        return redirect()->route('admin.gallery.edit', $album)->with('success', 'Album saved.');
    }

    public function status(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorize('update', $album);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($album, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Album published.' : 'Album moved to drafts.');
    }

    public function move(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorize('update', $album);
        $this->content->move($album, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        $this->authorize('delete', $album);
        $this->content->delete($album); // soft delete: photos are kept for restore

        return redirect()->route('admin.gallery.index')->with('success', 'Album deleted.');
    }

    private function form(GalleryAlbum $album): View
    {
        return view('admin.gallery.form', [
            'album' => $album,
            'categories' => GalleryCategory::orderBy('sort_order')->pluck('name', 'id'),
            'events' => Event::orderByDesc('starts_at')->limit(200)->get(['id', 'title', 'starts_at'])
                ->mapWithKeys(fn ($e) => [$e->id => $e->title.' ('.$e->starts_at->format('j M Y').')']),
        ]);
    }

    private function data(GalleryAlbumRequest $request): array
    {
        $data = $request->validated();
        $data['slug'] = ($data['slug'] ?? null) ?: null;

        return $data;
    }
}
