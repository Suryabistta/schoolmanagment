<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademicProgramRequest;
use App\Models\AcademicProgram;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicProgramController extends Controller
{
    private const FILES = ['image' => ['folder' => 'academics']];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', AcademicProgram::class);
        $search = mb_substr((string) $request->query('q'), 0, 100);

        return view('admin.academic-programs.index', [
            'programs' => AcademicProgram::query()
                ->when($search !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->ordered()->get(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AcademicProgram::class);

        return view('admin.academic-programs.form', ['program' => new AcademicProgram(['status' => PublishStatus::Draft])]);
    }

    public function store(AcademicProgramRequest $request): RedirectResponse
    {
        $this->authorize('create', AcademicProgram::class);
        $program = new AcademicProgram(['sort_order' => (AcademicProgram::max('sort_order') ?? -1) + 1]);
        $this->content->save($program, $this->data($request), self::FILES);

        return redirect()->route('admin.academic-programs.edit', $program)->with('success', 'Program saved.');
    }

    public function edit(AcademicProgram $academicProgram): View
    {
        $this->authorize('update', $academicProgram);

        return view('admin.academic-programs.form', ['program' => $academicProgram]);
    }

    public function update(AcademicProgramRequest $request, AcademicProgram $academicProgram): RedirectResponse
    {
        $this->authorize('update', $academicProgram);
        $this->content->save($academicProgram, $this->data($request), self::FILES, $request->boolean('remove_image') ? ['image'] : []);

        return redirect()->route('admin.academic-programs.edit', $academicProgram)->with('success', 'Program saved.');
    }

    public function status(Request $request, AcademicProgram $academicProgram): RedirectResponse
    {
        $this->authorize('update', $academicProgram);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($academicProgram, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Program published.' : 'Program moved to drafts.');
    }

    public function move(Request $request, AcademicProgram $academicProgram): RedirectResponse
    {
        $this->authorize('update', $academicProgram);
        $this->content->move($academicProgram, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(AcademicProgram $academicProgram): RedirectResponse
    {
        $this->authorize('delete', $academicProgram);
        $this->content->delete($academicProgram);

        return redirect()->route('admin.academic-programs.index')->with('success', 'Program deleted.');
    }

    private function data(AcademicProgramRequest $request): array
    {
        $data = $request->safe()->except('remove_image');
        $data['slug'] = ($data['slug'] ?? null) ?: null;

        return $data;
    }
}
