<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\School\SectionRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function create(SchoolClass $schoolClass): View
    {
        $next = chr(ord((string) ($schoolClass->sections()->max('name') ?: '@')) + 1);

        return $this->form(new Section(['name' => strlen($next) === 1 && ctype_upper($next) ? $next : null]), $schoolClass);
    }

    public function store(SectionRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $section = $schoolClass->sections()->create($request->validated());
        $this->audit->log('section.created', $section, ['class' => $schoolClass->label(), 'name' => $section->name]);

        return redirect()->route('admin.classes.index')->with('success', __('Section :section added to :class.', ['section' => $section->name, 'class' => $schoolClass->label()]));
    }

    public function edit(Section $section): View
    {
        return $this->form($section, $section->schoolClass);
    }

    public function update(SectionRequest $request, Section $section): RedirectResponse
    {
        $section->update($request->validated());
        $this->audit->log('section.updated', $section, array_keys($section->getChanges()));

        return redirect()->route('admin.classes.index')->with('success', 'Section saved.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        if ($section->enrollments()->exists()) {
            return back()->with('error', 'This section has student enrollments and cannot be deleted.');
        }
        $section->delete();
        $this->audit->log('section.deleted', $section, ['name' => $section->name]);

        return redirect()->route('admin.classes.index')->with('success', 'Section deleted.');
    }

    private function form(Section $section, SchoolClass $class): View
    {
        return view('admin.school.sections.form', [
            'section' => $section,
            'class' => $class,
            'staff' => module_enabled('staff') ? StaffMember::active()->orderBy('name')->pluck('name', 'id')->all() : [],
        ]);
    }
}
