<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(): View
    {
        return view('site.facilities.index', ['facilities' => Facility::published()->ordered()->get()]);
    }

    public function show(Facility $facility): View
    {
        abort_unless($facility->isPublished(), 404);

        return view('site.facilities.show', [
            'facility' => $facility->load('images'),
            'others' => Facility::published()->ordered()->whereKeyNot($facility->id)->limit(3)->get(),
        ]);
    }
}
