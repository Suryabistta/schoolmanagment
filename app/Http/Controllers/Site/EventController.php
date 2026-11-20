<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $past = $request->query('show') === 'past';

        $events = Event::published()
            ->when($past, fn ($q) => $q->past(), fn ($q) => $q->upcoming())
            ->paginate(9)
            ->withQueryString();

        return view('site.events.index', ['events' => $events, 'past' => $past]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->isPublished(), 404);

        $event->load(['albums' => fn ($q) => $q->published()->with('items')]);

        return view('site.events.show', [
            'event' => $event,
            'upcoming' => Event::published()->upcoming()->whereKeyNot($event->id)->limit(3)->get(),
        ]);
    }
}
