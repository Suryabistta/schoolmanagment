<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TestimonialRequest;
use App\Models\Testimonial;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    private const FILES = ['photo' => ['folder' => 'testimonials', 'width' => 400]];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Testimonial::class);
        $search = mb_substr((string) $request->query('q'), 0, 100);

        return view('admin.testimonials.index', [
            'testimonials' => Testimonial::query()
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('body', 'like', '%'.addcslashes($search, '%_\\').'%')))
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', PublishStatus::tryFrom($s) ?? PublishStatus::Draft))
                ->ordered()->get(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Testimonial::class);

        return view('admin.testimonials.form', ['testimonial' => new Testimonial(['status' => PublishStatus::Draft])]);
    }

    public function store(TestimonialRequest $request): RedirectResponse
    {
        $this->authorize('create', Testimonial::class);
        $testimonial = new Testimonial(['sort_order' => (Testimonial::max('sort_order') ?? -1) + 1]);
        $this->content->save($testimonial, $request->safe()->except('remove_photo'), self::FILES);

        return redirect()->route('admin.testimonials.edit', $testimonial)->with('success', 'Testimonial saved.');
    }

    public function edit(Testimonial $testimonial): View
    {
        $this->authorize('update', $testimonial);

        return view('admin.testimonials.form', ['testimonial' => $testimonial]);
    }

    public function update(TestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('update', $testimonial);
        $this->content->save($testimonial, $request->safe()->except('remove_photo'), self::FILES, $request->boolean('remove_photo') ? ['photo'] : []);

        return redirect()->route('admin.testimonials.edit', $testimonial)->with('success', 'Testimonial saved.');
    }

    public function status(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('update', $testimonial);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($testimonial, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Testimonial approved and shown on the website.' : 'Testimonial hidden from the website.');
    }

    public function move(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('update', $testimonial);
        $this->content->move($testimonial, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    /** Testimonials are not soft-deleted, so the photo file is removed too. */
    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('delete', $testimonial);
        $this->content->delete($testimonial, ['photo']);

        return redirect()->route('admin.testimonials.index')->with('success', 'Testimonial deleted.');
    }
}
