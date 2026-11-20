<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends ApiController
{
    /** ?show=past (default: upcoming) &per_page */
    public function index(Request $request): AnonymousResourceCollection
    {
        $events = Event::published()
            ->when($request->query('show') === 'past', fn ($q) => $q->past(), fn ($q) => $q->upcoming())
            ->paginate($this->perPage($request))
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(string $slug): EventResource
    {
        $event = Event::published()->where('slug', $slug)->firstOrFail();

        return new EventResource($event->load(['albums' => fn ($q) => $q->published()->with(['cover', 'firstImage', 'items'])]));
    }
}
