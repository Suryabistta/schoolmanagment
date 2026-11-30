<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FacilityImageRequest;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Services\AuditLogger;
use App\Services\ContentService;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Extra photos on a facility page. Routes use scoped bindings, so an image must belong to the facility in the URL. */
class FacilityImageController extends Controller
{
    public function __construct(private ContentService $content, private MediaService $media) {}

    public function store(FacilityImageRequest $request, Facility $facility, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $facility);

        $stored = [];
        try {
            foreach ($request->file('images') as $file) {
                $stored[] = $this->media->storeImage($file, 'facilities');
            }

            DB::transaction(function () use ($facility, $stored) {
                $next = ($facility->images()->max('sort_order') ?? -1) + 1;
                foreach ($stored as $i => $path) {
                    $facility->images()->create(['path' => $path, 'sort_order' => $next + $i]);
                }
            });
        } catch (\Throwable $e) {
            array_map($this->media->delete(...), $stored);

            throw $e;
        }

        $audit->log('facility.images_added', $facility, ['count' => count($stored)]);

        return back()->with('success', trans_choice(':count photo added.|:count photos added.', count($stored)));
    }

    public function update(Request $request, Facility $facility, FacilityImage $image): RedirectResponse
    {
        $this->authorize('update', $facility);
        $this->content->save($image, $request->validate(['caption' => ['nullable', 'string', 'max:255']]));

        return back()->with('success', 'Caption saved.');
    }

    public function move(Request $request, Facility $facility, FacilityImage $image): RedirectResponse
    {
        $this->authorize('update', $facility);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $this->content->move($image, $direction, fn ($q) => $q->where('facility_id', $facility->id));

        return back();
    }

    /** Photos are hard-deleted, so their files are removed too. */
    public function destroy(Facility $facility, FacilityImage $image): RedirectResponse
    {
        $this->authorize('update', $facility);
        $this->content->delete($image, ['path']);

        return back()->with('success', 'Photo deleted.');
    }
}
