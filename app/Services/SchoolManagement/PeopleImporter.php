<?php

namespace App\Services\SchoolManagement;

use App\Enums\GuardianRelation;
use App\Enums\StaffStatus;
use App\Http\Controllers\Admin\School\GuardianAppPinController;
use App\Models\Guardian;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\User;
use App\Rules\NepalPhone;
use App\Services\AuditLogger;
use App\Support\Csv;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Bulk import of staff records and of guardians (linked to existing students by admission number).
 * All-or-nothing like StudentImporter: every row is checked first; nothing is saved if any row fails.
 */
class PeopleImporter
{
    public const MAX_ROWS = 2000;

    public const STAFF_COLUMNS = ['name', 'designation', 'department', 'phone', 'email', 'joined_on', 'joined_on_bs', 'status', 'login_email'];

    public const GUARDIAN_COLUMNS = ['admission_no', 'guardian_name', 'relation', 'phone', 'email', 'occupation', 'is_primary'];

    public function __construct(private AuditLogger $audit) {}

    /** @return array{imported: int, errors: list<string>} */
    public function importStaff(string $path): array
    {
        [$rows, $error] = $this->rows($path, ['name']);
        if ($error) {
            return ['imported' => 0, 'errors' => [$error]];
        }
        $users = User::whereNotNull('email')->get(['id', 'email'])->keyBy(fn ($u) => mb_strtolower($u->email));
        $linked = StaffMember::whereNotNull('user_id')->pluck('user_id')->flip();
        $errors = $prepared = [];

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $name = trim($row['name'] ?? '');
            $phone = trim($row['phone'] ?? '');
            $status = trim($row['status'] ?? '') ?: StaffStatus::Active->value;
            $joined = $this->date($row, 'joined_on');
            $userId = null;

            $problems = array_filter([
                $name === '' ? 'name is required.' : null,
                mb_strlen($name) > 150 ? 'name is too long.' : null,
                $phone !== '' && NepalPhone::normalize($phone) === null ? "phone \"{$phone}\" is not a valid Nepali number." : null,
                filled($row['email'] ?? null) && ! filter_var(trim($row['email']), FILTER_VALIDATE_EMAIL) ? 'email is not valid.' : null,
                StaffStatus::tryFrom($status) === null ? 'status must be one of: '.implode(', ', array_column(StaffStatus::cases(), 'value')).'.' : null,
                $joined === false ? 'joined_on / joined_on_bs is not a valid date.' : null,
            ]);
            if ($login = mb_strtolower(trim($row['login_email'] ?? ''))) {
                $userId = $users->get($login)?->id;
                if (! $userId) {
                    $problems[] = "no user account with login_email {$login} in this school.";
                } elseif ($linked->has($userId)) {
                    $problems[] = "{$login} is already linked to a staff record.";
                } else {
                    $linked[$userId] = true;
                }
            }
            foreach ($problems as $p) {
                $errors[] = "Row {$line}: {$p}";
            }
            $prepared[] = [
                'name' => $name, 'designation' => $this->opt($row, 'designation'), 'department' => $this->opt($row, 'department'),
                'phone' => $phone !== '' ? NepalPhone::normalize($phone) : null, 'email' => $this->opt($row, 'email'),
                'joined_on' => $joined ?: null, 'status' => $status, 'user_id' => $userId,
            ];
            if (count($errors) >= 50) {
                $errors[] = 'Stopped after 50 errors.';
                break;
            }
        }
        if ($errors) {
            return ['imported' => 0, 'errors' => $errors];
        }

        DB::transaction(fn () => collect($prepared)->each(fn ($data) => StaffMember::create($data)));
        $this->audit->log('staff.imported', null, ['count' => count($prepared)]);

        return ['imported' => count($prepared), 'errors' => []];
    }

    /**
     * @return array{imported: int, errors: list<string>, pins: list<array{name: string, phone: string, pin: string}>}
     *                                                                                                                 pins: only when $giveAppAccess, for guardians that had no PIN yet (shown once)
     */
    public function importGuardians(string $path, bool $giveAppAccess): array
    {
        [$rows, $error] = $this->rows($path, ['admission_no', 'guardian_name', 'phone']);
        if ($error) {
            return ['imported' => 0, 'errors' => [$error], 'pins' => []];
        }
        $students = Student::whereIn('admission_no', collect($rows)->pluck('admission_no')->map(fn ($v) => trim((string) $v))->filter())->get()->keyBy('admission_no');
        $relations = array_keys(GuardianRelation::options());
        $errors = $prepared = [];

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $admission = trim($row['admission_no'] ?? '');
            $relation = mb_strtolower(trim($row['relation'] ?? '')) ?: 'guardian';
            $phone = NepalPhone::normalize(trim($row['phone'] ?? ''));
            $problems = array_filter([
                ! $students->has($admission) ? "no student with admission_no \"{$admission}\"." : null,
                trim($row['guardian_name'] ?? '') === '' ? 'guardian_name is required.' : null,
                $phone === null ? 'phone is missing or not a valid Nepali number.' : null,
                ! in_array($relation, $relations, true) ? 'relation must be one of: '.implode(', ', $relations).'.' : null,
                filled($row['email'] ?? null) && ! filter_var(trim($row['email']), FILTER_VALIDATE_EMAIL) ? 'email is not valid.' : null,
            ]);
            foreach ($problems as $p) {
                $errors[] = "Row {$line}: {$p}";
            }
            $prepared[] = [
                'student' => $students->get($admission), 'name' => trim($row['guardian_name'] ?? ''), 'phone' => $phone, 'relation' => $relation,
                'email' => $this->opt($row, 'email'), 'occupation' => $this->opt($row, 'occupation'),
                'primary' => in_array(mb_strtolower(trim($row['is_primary'] ?? '')), ['1', 'yes', 'y', 'true'], true),
            ];
            if (count($errors) >= 50) {
                $errors[] = 'Stopped after 50 errors.';
                break;
            }
        }
        if ($errors) {
            return ['imported' => 0, 'errors' => $errors, 'pins' => []];
        }

        $pins = [];
        DB::transaction(function () use ($prepared, $giveAppAccess, &$pins) {
            foreach ($prepared as $p) {
                // Same phone in the school = same person (siblings share a guardian).
                $guardian = Guardian::firstOrCreate(['phone' => $p['phone']], ['name' => $p['name'], 'email' => $p['email'], 'occupation' => $p['occupation']]);
                if ($p['primary']) {
                    DB::table('guardian_student')->where('student_id', $p['student']->id)->update(['is_primary' => false]);
                }
                $p['student']->guardians()->syncWithoutDetaching([$guardian->id => [
                    'relation' => $p['relation'], 'is_primary' => $p['primary'], 'school_id' => $p['student']->school_id,
                ]]);
                if ($giveAppAccess && ! $guardian->hasAppAccess() && ! isset($pins[$guardian->id])) {
                    $pin = str_pad((string) random_int(0, 999999), GuardianAppPinController::PIN_LENGTH, '0', STR_PAD_LEFT);
                    $guardian->forceFill(['app_pin' => Hash::make($pin), 'app_pin_set_at' => now()])->save();
                    $pins[$guardian->id] = ['name' => $guardian->name, 'phone' => $guardian->phone, 'pin' => $pin];
                }
            }
        });
        $this->audit->log('guardians.imported', null, ['count' => count($prepared), 'pins_issued' => count($pins)]);

        return ['imported' => count($prepared), 'errors' => [], 'pins' => array_values($pins)];
    }

    /** @return array{0: list<array<string, string>>, 1: ?string} */
    private function rows(string $path, array $required): array
    {
        $rows = Csv::read($path, self::MAX_ROWS);
        if ($rows === null || $rows === []) {
            return [[], 'The file is empty or is not a CSV file.'];
        }
        if (count($rows) > self::MAX_ROWS) {
            return [[], 'Import at most '.self::MAX_ROWS.' rows at a time.'];
        }
        $missing = array_diff($required, array_keys($rows[0]));

        return [$rows, $missing ? 'Missing column(s): '.implode(', ', $missing).'. Download the template to see the expected columns.' : null];
    }

    private function opt(array $row, string $key): ?string
    {
        $v = trim((string) ($row[$key] ?? ''));

        return $v === '' ? null : $v;
    }

    /** Carbon, null (empty) or false (invalid). AD column, or BS in "{key}_bs" which wins. */
    private function date(array $row, string $key): Carbon|false|null
    {
        $bs = trim((string) ($row[$key.'_bs'] ?? ''));
        if ($bs !== '') {
            return NepaliDate::toAd($bs) ?? false;
        }
        $ad = trim((string) ($row[$key] ?? ''));
        if ($ad === '') {
            return null;
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $ad) && strtotime($ad) ? Carbon::parse($ad) : false;
    }
}
