<?php

namespace App\Http\Controllers\Site;

use App\Enums\TeamGroup;
use App\Http\Controllers\Controller;
use App\Models\TeacherProfile;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function __invoke(): View
    {
        $members = TeacherProfile::active()->get()->groupBy(fn ($m) => $m->group->value);

        return view('site.team', [
            'groups' => collect(TeamGroup::cases())
                ->map(fn (TeamGroup $g) => ['group' => $g, 'members' => $members->get($g->value, collect())])
                ->filter(fn ($g) => $g['members']->isNotEmpty()),
        ]);
    }
}
