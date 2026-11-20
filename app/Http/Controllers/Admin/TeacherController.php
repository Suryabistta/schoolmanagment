<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TeamGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TeacherRequest;
use App\Models\TeacherProfile;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    private const FILES = ['photo' => ['folder' => 'teachers', 'width' => 800]];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', TeacherProfile::class);
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $group = TeamGroup::tryFrom((string) $request->query('group'));

        $people = TeacherProfile::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('designation', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->when($group, fn ($q) => $q->where('group', $group))
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->groupBy(fn ($p) => $p->group->value);

        return view('admin.teachers.index', ['people' => $people, 'search' => $search, 'group' => $group]);
    }

    public function create(): View
    {
        $this->authorize('create', TeacherProfile::class);

        return view('admin.teachers.form', ['teacher' => new TeacherProfile(['group' => TeamGroup::Teaching, 'is_active' => true])]);
    }

    public function store(TeacherRequest $request): RedirectResponse
    {
        $this->authorize('create', TeacherProfile::class);
        $data = $this->data($request);
        $teacher = new TeacherProfile(['sort_order' => (TeacherProfile::where('group', $data['group'])->max('sort_order') ?? -1) + 1]);
        $this->content->save($teacher, $data, self::FILES);

        return redirect()->route('admin.teachers.edit', $teacher)->with('success', 'Profile saved.');
    }

    public function edit(TeacherProfile $teacher): View
    {
        $this->authorize('update', $teacher);

        return view('admin.teachers.form', ['teacher' => $teacher]);
    }

    public function update(TeacherRequest $request, TeacherProfile $teacher): RedirectResponse
    {
        $this->authorize('update', $teacher);
        $this->content->save($teacher, $this->data($request), self::FILES, $request->boolean('remove_photo') ? ['photo'] : []);

        return redirect()->route('admin.teachers.edit', $teacher)->with('success', 'Profile saved.');
    }

    public function active(Request $request, TeacherProfile $teacher): RedirectResponse
    {
        $this->authorize('update', $teacher);
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $this->content->save($teacher, ['is_active' => $active]);

        return back()->with('success', $active ? 'Profile is now shown on the website.' : 'Profile hidden from the website.');
    }

    /** Reorders within the person's own group (leadership, teaching, administration). */
    public function move(Request $request, TeacherProfile $teacher): RedirectResponse
    {
        $this->authorize('update', $teacher);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $this->content->move($teacher, $direction, fn ($q) => $q->where('group', $teacher->group));

        return back();
    }

    public function destroy(TeacherProfile $teacher): RedirectResponse
    {
        $this->authorize('delete', $teacher);
        $this->content->delete($teacher);

        return redirect()->route('admin.teachers.index')->with('success', 'Profile deleted.');
    }

    private function data(TeacherRequest $request): array
    {
        $data = $request->safe()->except('remove_photo');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
