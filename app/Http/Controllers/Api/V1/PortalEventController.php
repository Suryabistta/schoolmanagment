<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RsvpResponse;
use App\Models\Event;
use App\Models\EventReply;
use App\Models\Guardian;
use App\Models\Student;
use App\Services\Mobile\PortalAccess;
use App\Services\SchoolFeatures;
use App\Support\NepaliDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Replies to the school's published events (the website/calendar events): parents answer Going, Maybe
 * or Not going, once per parent account (it covers all their children), with how many people come.
 * School admins see the counts and who replied. Needs the "events" module (route middleware) and the school's
 * "event replies" switch (SchoolFeatures::EVENT_REPLIES): with it off every endpoint here is a 404, so the
 * app's reply controls hide; replies already given stay on the event's admin page.
 */
class PortalEventController extends ApiController
{
    /** Admins keep seeing replies to an event this many days after it. */
    private const RECENT_DAYS = 30;

    public function __construct(private PortalAccess $access, private SchoolFeatures $features) {}

    /** Parents: upcoming events with their reply. Admins: upcoming and recent events with reply counts. */
    public function index(Request $request): JsonResponse
    {
        $role = $this->replyRole($request);
        $since = now()->subDays(self::RECENT_DAYS);
        $events = Event::published()
            ->when(
                $role === 'guardian',
                fn ($q) => $q->upcoming(),
                fn ($q) => $q->where(fn ($q) => $q->where('starts_at', '>=', $since)->orWhere('ends_at', '>=', $since))->orderBy('starts_at'),
            )
            ->limit(50)->get();

        return response()->json(['data' => ['events' => $this->items($events, $request->user(), $role)]]);
    }

    /** One event; admins also get who replied. */
    public function show(Request $request, string $slug): JsonResponse
    {
        $role = $this->replyRole($request);
        $event = Event::published()->where('slug', $slug)->firstOrFail();
        $item = $this->items(collect([$event]), $request->user(), $role)[0];

        if ($role === 'admin') {
            $item['replies'] = EventReply::with(['guardian.students' => fn ($q) => $q->active()])
                ->where('event_id', $event->id)->latest('updated_at')->limit(500)->get()
                ->map(fn (EventReply $r) => [
                    'guardian' => $r->guardian?->name,
                    'children' => $r->guardian?->students->map(fn (Student $s) => $s->first_name)->join(', '),
                    'response' => $r->response->value,
                    'attending' => $r->attending,
                    'replied_bs' => NepaliDate::bs($r->updated_at, 'Y-m-d'),
                ])->values();
        }

        return response()->json(['data' => $item]);
    }

    /** Parents: {response: going|maybe|not_going, attending?: 1–10}. Changing a reply replaces it. */
    public function reply(Request $request, string $slug): JsonResponse
    {
        abort_unless($this->access->role($request) === 'guardian', 403, 'Only parents reply to events.');
        $this->features->require(SchoolFeatures::EVENT_REPLIES);
        $guardian = $request->user();
        $event = Event::published()->where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'response' => ['required', Rule::enum(RsvpResponse::class)],
            'attending' => ['nullable', 'integer', 'min:1', 'max:'.EventReply::MAX_ATTENDING],
        ]);
        if ($event->is_cancelled) {
            throw ValidationException::withMessages(['response' => 'This event has been cancelled.']);
        }
        if (! $event->isUpcoming()) {
            throw ValidationException::withMessages(['response' => 'This event is over.']);
        }

        $response = RsvpResponse::from($data['response']);
        EventReply::updateOrCreate(
            ['event_id' => $event->id, 'guardian_id' => $guardian->id],
            ['response' => $response, 'attending' => $response->countsPeople() ? ($data['attending'] ?? 1) : null],
        );

        return response()->json(['data' => $this->items(collect([$event]), $guardian, 'guardian')[0]]);
    }

    /** Parents and school admins only (teachers, accountants and students have no replies to see). */
    private function replyRole(Request $request): string
    {
        $role = $this->access->role($request);
        abort_unless(in_array($role, ['guardian', 'admin'], true), 403, 'Only parents and school admins see event replies.');
        $this->features->require(SchoolFeatures::EVENT_REPLIES);

        return $role;
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return list<array{slug: string, title: string, starts_at: string, ends_at: ?string, date_bs: ?string, time: string, location: ?string, is_cancelled: bool, can_reply: bool, my_reply: ?array{response: string, attending: ?int}, counts: ?array{going: int, maybe: int, not_going: int, attending: int, replies: int}}>
     */
    private function items(Collection $events, mixed $account, string $role): array
    {
        $ids = $events->pluck('id');
        $mine = $account instanceof Guardian
            ? EventReply::where('guardian_id', $account->id)->whereIn('event_id', $ids)->get()->keyBy('event_id')
            : collect();
        $counts = $role === 'admin' ? EventReply::countsFor($ids) : [];

        return $events->map(function (Event $e) use ($mine, $counts, $role) {
            $reply = $mine->get($e->id);

            return [
                'slug' => $e->slug,
                'title' => $e->title,
                'starts_at' => $e->starts_at->toIso8601String(),
                'ends_at' => $e->ends_at?->toIso8601String(),
                'date_bs' => NepaliDate::bs($e->starts_at, 'Y-m-d'),
                'time' => $e->starts_at->format('H:i'),
                'location' => $e->location,
                'is_cancelled' => (bool) $e->is_cancelled,
                'can_reply' => $role === 'guardian' && ! $e->is_cancelled && $e->isUpcoming(),
                'my_reply' => $reply ? ['response' => $reply->response->value, 'attending' => $reply->attending] : null,
                'counts' => $counts[$e->id] ?? null,
            ];
        })->values()->all();
    }
}
