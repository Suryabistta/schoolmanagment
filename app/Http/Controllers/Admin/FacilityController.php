<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FacilityRequest;
use App\Models\Facility;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    private const FILES = ['image' => ['folder' => 'facilities']];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Facility::class);
        $search = mb_substr((string) $request->query('q'), 0, 100);

        return view('admin.facilities.index', [
            'facilities' => Facility::query()
                ->withCount('images')
                ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->ordered()->get(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Facility::class);

        return view('admin.facilities.form', ['facility' => new Facility(['status' => PublishStatus::Draft])]);
    }

    public function store(FacilityRequest $request): RedirectResponse
    {
        $this->authorize('create', Facility::class);
        $facility = new Facility(['sort_order' => (Facility::max('sort_order') ?? -1) + 1]);
        $this->content->save($facility, $this->data($request), self::FILES);

        return redirect()->route('admin.facilities.edit', $facility)->with('success', 'Facility saved. You can now add more photos below.');
    }

    public function edit(Facility $facility): View
    {
        $this->authorize('update', $facility);

        return view('admin.facilities.form', ['facility' => $facility->load('images')]);
    }

    public function update(FacilityRequest $request, Facility $facility): RedirectResponse
    {
        $this->authorize('update', $facility);
        $this->content->save($facility, $this->data($request), self::FILES, $request->boolean('remove_image') ? ['image'] : []);

        return redirect()->route('admin.facilities.edit', $facility)->with('success', 'Facility saved.');
    }

    public function status(Request $request, Facility $facility): RedirectResponse
    {
        $this->authorize('update', $facility);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($facility, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Facility published.' : 'Facility moved to drafts.');
    }

    public function move(Request $request, Facility $facility): RedirectResponse
    {
        $this->authorize('update', $facility);
        $this->content->move($facility, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    /** Soft delete: the facility and its photo files are kept so it can be restored. */
    public function destroy(Facility $facility): RedirectResponse
    {
        $this->authorize('delete', $facility);
        $this->content->delete($facility);

        return redirect()->route('admin.facilities.index')->with('success', 'Facility deleted.');
    }

    private function data(FacilityRequest $request): array
    {
        $data = $request->safe()->except('remove_image');
        $data['slug'] = ($data['slug'] ?? null) ?: null;

        return $data;
    }
}
