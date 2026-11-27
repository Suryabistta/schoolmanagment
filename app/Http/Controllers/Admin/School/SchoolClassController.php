<?php

namespace App\Http\Controllers\Admin\School;

use App\Enums\Stream;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\School\SchoolClassRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Roster $roster): View
    {
        $year = $roster->currentYear();

        return view('admin.school.classes.index', [
            'year' => $year,
            'classes' => SchoolClass::ordered()->with(['sections' => fn ($q) => $q
                ->with('classTeacher:id,name')
                ->withCount(['enrollments' => fn ($q) => $q->where('academic_year_id', $year?->id ?? 0)])])
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.school.classes.form', ['class' => new SchoolClass(['sort_order' => (SchoolClass::max('sort_order') ?? -1) + 1])]);
    }

    public function store(SchoolClassRequest $request): RedirectResponse
    {
        $class = SchoolClass::create([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);
        $class->sections()->create(['name' => 'A']);
        $this->audit->log('class.created', $class, ['name' => $class->label()]);

        return redirect()->route('admin.classes.index')->with('success', __(':class added with section A.', ['class' => $class->label()]));
    }

    public function edit(SchoolClass $schoolClass): View
    {
        return view('admin.school.classes.form', ['class' => $schoolClass]);
    }

    public function update(SchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);
        $this->audit->log('class.updated', $schoolClass, array_keys($schoolClass->getChanges()));

        return redirect()->route('admin.classes.index')->with('success', 'Class saved.');
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        if ($schoolClass->enrollments()->exists()) {
            return back()->with('error', 'This class has student enrollments and cannot be deleted.');
        }
        $schoolClass->delete();
        $this->audit->log('class.deleted', $schoolClass, ['name' => $schoolClass->label()]);

        return redirect()->route('admin.classes.index')->with('success', 'Class deleted.');
    }

    /** Adds the standard NEB classes (Nursery–Grade 10, and Grade 11–12 for chosen streams) that are missing, each with section A. */
    public function defaults(): RedirectResponse
    {
        $streams = collect((array) request()->input('streams', []))->map(fn ($s) => Stream::tryFrom((string) $s))->filter();
        $wanted = collect(SchoolClass::NEB_DEFAULTS)->map(fn ($n) => [$n, null]);
        foreach (['Grade 11', 'Grade 12'] as $grade) {
            foreach ($streams as $stream) {
                $wanted->push([$grade, $stream]);
            }
        }

        $added = 0;
        DB::transaction(function () use ($wanted, &$added) {
            foreach ($wanted->values() as $order => [$name, $stream]) {
                $exists = SchoolClass::where('name', $name)->where('stream', $stream?->value)->exists();
                if (! $exists) {
                    $class = SchoolClass::create(['name' => $name, 'stream' => $stream, 'sort_order' => $order]);
                    Section::create(['school_class_id' => $class->id, 'name' => 'A']);
                    $added++;
                }
            }
        });
        $this->audit->log('class.defaults_added', null, ['added' => $added]);

        return back()->with('success', $added ? __('Added :count classes.', ['count' => $added]) : 'All standard classes already exist.');
    }
}
