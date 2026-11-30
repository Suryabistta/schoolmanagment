<?php

namespace App\Http\Controllers\Admin\Exams;

use App\Enums\SubjectKind;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\Exams\SubjectSetup;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Faster subject setup: CDC presets reviewed in one table, copying a class's subjects to
 * other classes, and CSV import/export. Subjects a class already has are never duplicated.
 */
class SubjectSetupController extends Controller
{
    /** Blank rows offered under a preset for the school's own extra subjects. */
    private const EXTRA_ROWS = 3;

    public function __construct(private SubjectSetup $setup) {}

    public function presets(Request $request): View
    {
        $classes = SchoolClass::ordered()->get();
        $class = $classes->firstWhere('id', $request->integer('class'));
        $presets = $this->setup->presets();
        $key = $request->query('preset');
        $key = is_string($key) && isset($presets[$key]) ? $key : ($class ? $this->setup->suggestedPreset($class) : null);

        $existing = $class ? Subject::where('school_class_id', $class->id)->get(['name', 'code']) : collect();
        $rows = $key ? $this->setup->presetRows($key) : [];
        $rows = array_map(fn (array $row) => [...$row, 'exists' => $existing->contains(fn (Subject $s) => mb_strtolower($s->name) === mb_strtolower($row['name']) || ($row['code'] && $s->code && mb_strtolower($s->code) === mb_strtolower($row['code'])))], $rows);
        for ($i = 0; $i < self::EXTRA_ROWS; $i++) {
            $rows[] = ['name' => null, 'name_np' => null, 'code' => null, 'kind' => SubjectKind::Compulsory->value, 'elective_group' => null, 'elective_picks' => null,
                'credit_hours' => null, 'theory_full_marks' => 100, 'practical_full_marks' => 0, 'sort_order' => count($rows) + 1, 'exists' => false, 'blank' => true];
        }

        return view('admin.exams.subjects.presets', [
            'classes' => $classes->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all(),
            'class' => $class,
            'presetOptions' => collect($presets)->map(fn ($p) => __($p['label']))->all(),
            'presetKey' => $key,
            'rows' => $class ? $rows : [],
            'existingCount' => $existing->count(),
            'kinds' => SubjectKind::options(),
            'passPercentage' => (float) config('exams.pass_percentage', 35),
        ]);
    }

    public function storePresets(Request $request): RedirectResponse
    {
        // Only ticked rows with a name are saved; keys are kept so errors point at the right row.
        $request->merge(['rows' => collect((array) $request->input('rows', []))
            ->filter(fn ($row) => is_array($row) && ! empty($row['include']) && filled($row['name'] ?? null))->all()]);
        $data = $request->validate([
            'school_class_id' => ['required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', current_school()->id)],
            'rows' => ['required', 'array', 'max:60'],
            ...SubjectSetup::rowRules('rows.*.'),
        ], ['rows.required' => __('Tick at least one subject to add.')]);

        $class = SchoolClass::findOrFail($data['school_class_id']);
        $result = $this->setup->createMany($class, $data['rows'], 'presets');

        return redirect()->route('admin.exams.subjects.index', ['class' => $class->id])->with('success', $this->summary($result['created'], count($result['skipped']), $class));
    }

    public function copyForm(Request $request): View
    {
        $classes = SchoolClass::ordered()->withCount('subjects')->get();

        return view('admin.exams.subjects.copy', [
            'classes' => $classes,
            'fromId' => $request->integer('from') ?: null,
        ]);
    }

    public function copy(Request $request): RedirectResponse
    {
        $exists = Rule::exists('school_classes', 'id')->where('school_id', current_school()->id);
        $data = $request->validate([
            'from_class_id' => ['required', 'integer', $exists],
            'to_class_ids' => ['required', 'array', 'min:1'],
            'to_class_ids.*' => ['integer', $exists],
        ], ['to_class_ids.required' => __('Choose at least one class to copy to.')]);

        $from = SchoolClass::findOrFail($data['from_class_id']);
        $result = $this->setup->copy($from, SchoolClass::whereIn('id', $data['to_class_ids'])->get());

        return redirect()->route('admin.exams.subjects.index')->with('success', __('Copied :created subjects from :class. :skipped already existed and were left as they are.', [
            'created' => $result['created'], 'class' => $from->label(), 'skipped' => $result['skipped'],
        ]));
    }

    public function importForm(Request $request): View|StreamedResponse
    {
        if ($request->boolean('template')) {
            return Csv::download('subjects-import-template.csv', SubjectSetup::COLUMNS, function (callable $write) {
                $write(['Grade 9', 'Science and Technology', 'विज्ञान तथा प्रविधि', '', 'compulsory', '', '', 5, 75, 26.25, 25, 8.75, 4]);
                $write(['Grade 9', 'Optional Mathematics', 'ऐच्छिक गणित', '', 'elective', 'Optional I', 1, 4, 75, '', 25, '', 6]);
            });
        }
        if ($request->boolean('export')) {
            $subjects = Subject::query()->join('school_classes', 'school_classes.id', '=', 'subjects.school_class_id')
                ->orderBy('school_classes.sort_order')->orderBy('school_classes.name')->orderBy('subjects.sort_order')->orderBy('subjects.name')
                ->select('subjects.*')->with('schoolClass')->get();

            return Csv::download('subjects.csv', SubjectSetup::COLUMNS, fn (callable $write) => collect($this->setup->exportRows($subjects))->each(fn ($row) => $write($row)));
        }

        return view('admin.exams.subjects.import', ['columns' => SubjectSetup::COLUMNS, 'maxRows' => SubjectSetup::MAX_ROWS]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel']],
            ['file.mimes' => __('Upload a .csv file (in Excel: File → Save As → CSV UTF-8).')],
        );
        $result = $this->setup->import($request->file('file')->getRealPath());

        if ($result['errors']) {
            return back()->with('error', __('Nothing was imported. Fix the rows below and upload the file again.'))->with('import_errors', $result['errors']);
        }

        return redirect()->route('admin.exams.subjects.index')->with('success', __('Imported :created subjects. :skipped already existed and were skipped.', ['created' => $result['imported'], 'skipped' => $result['skipped']]));
    }

    private function summary(int $created, int $skipped, SchoolClass $class): string
    {
        return $skipped
            ? __('Added :created subjects to :class. :skipped were already there and were skipped.', ['created' => $created, 'class' => $class->label(), 'skipped' => $skipped])
            : __('Added :created subjects to :class.', ['created' => $created, 'class' => $class->label()]);
    }
}
