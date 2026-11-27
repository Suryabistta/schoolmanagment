<?php

namespace App\Services\Exams;

use App\Enums\SubjectKind;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\AuditLogger;
use App\Support\Csv;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Faster subject setup (docs/07-EXAMS.md): CDC presets per grade band, many subjects in one
 * submit, copying a class's subjects to other classes, and CSV import (all-or-nothing).
 * Never duplicates: a subject whose code or name the class already has is skipped.
 */
class SubjectSetup
{
    public const MAX_ROWS = 1000;

    /** CSV columns, in template order (also the export format). */
    public const COLUMNS = [
        'class', 'name', 'name_np', 'code', 'kind', 'elective_group', 'elective_picks', 'credit_hours',
        'theory_full_marks', 'theory_pass_marks', 'practical_full_marks', 'practical_pass_marks', 'sort_order',
    ];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Validation rules for one subject row (presets table and CSV import).
     *
     * @return array<string, list<mixed>>
     */
    public static function rowRules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => ['required', 'string', 'max:100'],
            $prefix.'name_np' => ['nullable', 'string', 'max:100'],
            $prefix.'code' => ['nullable', 'string', 'max:20'],
            $prefix.'kind' => ['nullable', Rule::enum(SubjectKind::class)],
            $prefix.'elective_group' => ['nullable', 'string', 'max:50'],
            $prefix.'elective_picks' => ['nullable', 'integer', 'min:1', 'max:10'],
            $prefix.'credit_hours' => ['required', 'numeric', 'min:0.5', 'max:20'],
            $prefix.'theory_full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            $prefix.'theory_pass_marks' => ['nullable', 'numeric', 'min:0', 'lte:'.$prefix.'theory_full_marks'],
            $prefix.'practical_full_marks' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            $prefix.'practical_pass_marks' => ['nullable', 'numeric', 'min:0', 'lte:'.$prefix.'practical_full_marks'],
            $prefix.'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, array{label: string, grades: list<int>, stream?: string, subjects: list<array<string, mixed>>}> */
    public function presets(): array
    {
        return (array) config('exams.subject_presets', []);
    }

    /** The preset that fits a class ("Grade 9" → Grades 9–10, "Grade 11 (Science)" → Science), if any. */
    public function suggestedPreset(SchoolClass $class): ?string
    {
        $grade = preg_match('/\d{1,2}/', $class->name, $m) ? (int) $m[0]
            : (preg_match('/nursery|lkg|ukg|kg|ecd|pre|play/i', $class->name) ? 0 : null);
        if ($grade === null) {
            return null;
        }
        foreach ($this->presets() as $key => $preset) {
            if (in_array($grade, $preset['grades'] ?? [], true) && (! isset($preset['stream']) || $preset['stream'] === $class->stream?->value)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * A preset as editable form rows (pass marks at the configured pass percentage).
     *
     * @return list<array<string, mixed>>
     */
    public function presetRows(string $key): array
    {
        return collect($this->presets()[$key]['subjects'] ?? [])->values()->map(fn (array $s, int $i) => [
            'name' => $s['name'], 'name_np' => $s['name_np'] ?? null, 'code' => $s['code'] ?? null,
            'kind' => isset($s['group']) || ($s['kind'] ?? null) === SubjectKind::Elective->value ? SubjectKind::Elective->value : SubjectKind::Compulsory->value,
            'elective_group' => $s['group'] ?? null, 'elective_picks' => $s['picks'] ?? null,
            'credit_hours' => $s['credit_hours'], 'theory_full_marks' => $s['theory'], 'practical_full_marks' => $s['practical'] ?? 0,
            'sort_order' => $i + 1,
        ])->all();
    }

    /**
     * Normalised kind / group / picks for a subject of a class. A group name is matched to the
     * spelling the class already uses; picks default to the group's current picks, else 1.
     *
     * @return array{kind: string, elective_group: ?string, elective_picks: ?int}
     */
    public function electiveFields(int $classId, ?string $kind, ?string $group, int|string|null $picks, ?Subject $ignore = null): array
    {
        $kind = SubjectKind::tryFrom((string) $kind) ?? SubjectKind::Compulsory;
        $group = trim((string) $group);
        if ($kind === SubjectKind::Compulsory || $group === '') {
            return ['kind' => $kind->value, 'elective_group' => null, 'elective_picks' => null];
        }
        $existing = Subject::where('school_class_id', $classId)->whereNotNull('elective_group')
            ->when($ignore?->exists, fn ($q) => $q->whereKeyNot($ignore->id))
            ->get(['elective_group', 'elective_picks'])
            ->first(fn (Subject $s) => mb_strtolower($s->elective_group) === mb_strtolower($group));

        return [
            'kind' => $kind->value,
            'elective_group' => $existing?->elective_group ?? $group,
            'elective_picks' => filled($picks) ? (int) $picks : ($existing?->elective_picks ?? 1),
        ];
    }

    /** Every subject of the group shares the picks just saved on one of them. */
    public function syncGroupPicks(Subject $subject): void
    {
        if (! $subject->isInGroup()) {
            return;
        }
        Subject::where('school_class_id', $subject->school_class_id)->where('elective_group', $subject->elective_group)
            ->whereKeyNot($subject->id)->where(fn ($q) => $q->whereNull('elective_picks')->orWhere('elective_picks', '!=', $subject->elective_picks))
            ->update(['elective_picks' => $subject->elective_picks]);
    }

    /**
     * Add many subjects to a class at once (validated rows). Existing codes/names are skipped.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return array{created: int, skipped: list<string>}
     */
    public function createMany(SchoolClass $class, array $rows, string $source = 'bulk'): array
    {
        $result = DB::transaction(fn () => $this->insert($class, collect($rows)->values()->all()));
        if ($result['created']) {
            $this->audit->log('subjects.created_many', $class, ['source' => $source, 'created' => $result['created'], 'skipped' => count($result['skipped'])]);
        }

        return $result;
    }

    /**
     * Copy every subject of one class to other classes (kind, group and marks included).
     *
     * @param  Collection<int, SchoolClass>  $targets
     * @return array{created: int, skipped: int}
     */
    public function copy(SchoolClass $from, Collection $targets): array
    {
        $rows = Subject::where('school_class_id', $from->id)->ordered()->get()->map(fn (Subject $s) => [
            ...$s->only(['name', 'name_np', 'code', 'elective_group', 'elective_picks', 'credit_hours', 'theory_full_marks', 'theory_pass_marks', 'practical_full_marks', 'practical_pass_marks', 'sort_order']),
            'kind' => $s->kind->value,
        ])->all();

        $totals = DB::transaction(function () use ($targets, $from, $rows) {
            $totals = ['created' => 0, 'skipped' => 0];
            foreach ($targets->reject(fn (SchoolClass $c) => $c->is($from)) as $class) {
                $r = $this->insert($class, $rows);
                $totals['created'] += $r['created'];
                $totals['skipped'] += count($r['skipped']);
            }

            return $totals;
        });
        $this->audit->log('subjects.copied', $from, ['to' => $targets->map->label()->values()->all(), ...$totals]);

        return $totals;
    }

    /**
     * Import subjects from CSV. All-or-nothing: every row is checked first and nothing is saved
     * if any row has an error. Subjects the class already has (same code or name) are skipped.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(string $path): array
    {
        $rows = Csv::read($path, self::MAX_ROWS);
        if ($rows === null || $rows === []) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [__('The file is empty or is not a CSV file.')]];
        }
        if (count($rows) > self::MAX_ROWS) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [__('Import at most :max rows at a time.', ['max' => self::MAX_ROWS])]];
        }
        $missing = array_diff(['class', 'name', 'credit_hours', 'theory_full_marks'], array_keys($rows[0]));
        if ($missing) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [__('Missing column(s): :columns. Download the template to see the expected columns.', ['columns' => implode(', ', $missing)])]];
        }

        $classes = SchoolClass::all();
        $byLabel = $classes->keyBy(fn (SchoolClass $c) => mb_strtolower($c->label()));
        $byName = $classes->groupBy(fn (SchoolClass $c) => mb_strtolower($c->name));
        $errors = [];
        $prepared = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            $line = $i + 2; // header is line 1
            $row = array_map(fn ($v) => $v === '' ? null : $v, $row);
            $row['kind'] = match (mb_strtolower((string) ($row['kind'] ?? ''))) {
                '', 'compulsory' => SubjectKind::Compulsory->value,
                'elective', 'optional' => SubjectKind::Elective->value,
                default => $row['kind'],
            };
            $key = mb_strtolower((string) ($row['class'] ?? ''));
            $class = $byLabel->get($key) ?? (($byName->get($key)?->count() === 1) ? $byName->get($key)->first() : null);

            $problems = $class ? [] : [__('no class called ":class".', ['class' => $row['class'] ?? ''])];
            $validator = Validator::make($row, self::rowRules());
            foreach ($validator->errors()->all() as $message) {
                $problems[] = $message;
            }
            if ($class && filled($row['name'] ?? null)) {
                foreach (array_filter([filled($row['code'] ?? null) ? 'code:'.mb_strtolower($row['code']) : null, 'name:'.mb_strtolower(trim($row['name']))]) as $dup) {
                    if (isset($seen[$class->id][$dup])) {
                        $problems[] = __('repeats row :row.', ['row' => $seen[$class->id][$dup]]);
                        break;
                    }
                    $seen[$class->id][$dup] = $line;
                }
            }
            foreach ($problems as $p) {
                $errors[] = __('Row :line: :problem', ['line' => $line, 'problem' => $p]);
            }
            if ($class) {
                $prepared[$class->id][] = $row;
            }
            if (count($errors) >= 50) {
                $errors[] = __('Stopped after 50 errors.');
                break;
            }
        }
        if ($errors) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => $errors];
        }

        $totals = DB::transaction(function () use ($prepared, $classes) {
            $totals = ['imported' => 0, 'skipped' => 0];
            foreach ($prepared as $classId => $classRows) {
                $r = $this->insert($classes->firstWhere('id', $classId), $classRows);
                $totals['imported'] += $r['created'];
                $totals['skipped'] += count($r['skipped']);
            }

            return $totals;
        });
        $this->audit->log('subjects.imported', null, $totals);

        return [...$totals, 'errors' => []];
    }

    /**
     * Rows for the CSV export / template (same columns as the import).
     *
     * @param  Collection<int, Subject>  $subjects  with schoolClass loaded
     * @return list<list<mixed>>
     */
    public function exportRows(Collection $subjects): array
    {
        return $subjects->map(fn (Subject $s) => [
            $s->schoolClass?->label(), $s->name, $s->name_np, $s->code, $s->kind->value, $s->elective_group, $s->elective_picks,
            +$s->credit_hours, +$s->theory_full_marks, +$s->theory_pass_marks, +$s->practical_full_marks, +$s->practical_pass_marks, $s->sort_order,
        ])->values()->all();
    }

    /**
     * Create the rows a class does not have yet (matching by code, then name, case-insensitive).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, skipped: list<string>}
     */
    private function insert(SchoolClass $class, array $rows): array
    {
        $existing = Subject::where('school_class_id', $class->id)->get(['code', 'name']);
        $codes = $existing->pluck('code')->filter()->map(fn ($c) => mb_strtolower($c))->flip();
        $names = $existing->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->flip();
        $pass = (float) config('exams.pass_percentage', 35) / 100;
        $created = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $name = trim((string) $row['name']);
            $code = filled($row['code'] ?? null) ? trim((string) $row['code']) : null;
            if (($code && $codes->has(mb_strtolower($code))) || $names->has(mb_strtolower($name))) {
                $skipped[] = $name;

                continue;
            }
            $theoryFull = (float) $row['theory_full_marks'];
            $practicalFull = (float) ($row['practical_full_marks'] ?? 0);
            $subject = Subject::create([
                'school_class_id' => $class->id,
                'name' => $name,
                'name_np' => filled($row['name_np'] ?? null) ? trim((string) $row['name_np']) : null,
                'code' => $code,
                ...$this->electiveFields($class->id, $row['kind'] ?? null, $row['elective_group'] ?? null, $row['elective_picks'] ?? null),
                'credit_hours' => (float) $row['credit_hours'],
                'theory_full_marks' => $theoryFull,
                'theory_pass_marks' => filled($row['theory_pass_marks'] ?? null) ? (float) $row['theory_pass_marks'] : round($theoryFull * $pass, 2),
                'practical_full_marks' => $practicalFull,
                'practical_pass_marks' => $practicalFull > 0 ? (filled($row['practical_pass_marks'] ?? null) ? (float) $row['practical_pass_marks'] : round($practicalFull * $pass, 2)) : 0,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ]);
            $this->syncGroupPicks($subject);
            $names[mb_strtolower($name)] = true;
            if ($code) {
                $codes[mb_strtolower($code)] = true;
            }
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}
