<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventRequest;
use App\Models\Event;
use App\Models\EventReply;
use App\Services\ContentService;
use App\Services\SchoolFeatures;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    private const FILES = ['image' => ['folder' => 'events']];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Event::class);

        $search = mb_substr((string) $request->query('q'), 0, 100);
        $show = $request->query('show');

        $events = Event::query()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($show, fn ($q) => match ($show) {
                'upcoming' => $q->upcoming(),
                'past' => $q->past(),
                'draft' => $q->where('status', PublishStatus::Draft)->orderByDesc('starts_at'),
                default => $q->orderByDesc('starts_at'),
            }, fn ($q) => $q->orderByDesc('starts_at'))
            ->paginate(20)->withQueryString();

        return view('admin.events.index', ['events' => $events, 'search' => $search]);
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('admin.events.form', ['event' => new Event(['status' => PublishStatus::Draft])]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $this->authorize('create', Event::class);
        $event = $this->content->save(new Event, $this->data($request), self::FILES);

        return redirect()->route('admin.events.edit', $event)->with('success', $event->status === PublishStatus::Published ? 'Event published.' : 'Draft saved.');
    }

    public function edit(Event $event, SchoolFeatures $features): View
    {
        $this->authorize('update', $event);

        // Parents' replies from the app (Going / Maybe / Not going). With replies switched off in Settings only
        // replies already given are shown; an event without any shows no panel.
        $replies = EventReply::countsFor([$event->id])[$event->id];
        $repliesOpen = $features->enabled(SchoolFeatures::EVENT_REPLIES);

        return view('admin.events.form', [
            'event' => $event,
            'replies' => $repliesOpen || $replies['replies'] > 0 ? $replies : null,
            'repliesOpen' => $repliesOpen,
        ]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        $this->content->save($event, $this->data($request), self::FILES, $request->boolean('remove_image') ? ['image'] : []);

        return redirect()->route('admin.events.edit', $event)->with('success', 'Event saved.');
    }

    public function status(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($event, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Event published.' : 'Event moved to drafts.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $this->authorize('delete', $event);
        $this->content->delete($event);

        return redirect()->route('admin.events.index')->with('success', 'Event deleted.');
    }

    private function data(EventRequest $request): array
    {
        $data = $request->safe()->except('remove_image');
        $data['is_cancelled'] = $request->boolean('is_cancelled');
        $data['slug'] = ($data['slug'] ?? null) ?: null;

        return $data;
    }
}
