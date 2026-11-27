<?php

namespace App\Services\Dashboard;

use App\Models\AcademicYear;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeStructure;
use App\Models\Page;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffMember;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ModuleManager;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Route;

/**
 * "Getting started" steps for a new school's admin on the dashboard. Each step ticks itself from real
 * data, so it is never out of date; steps of modules the school does not have are left out.
 * Once every step is done the admin can hide the list for the whole school (setting onboarding_dismissed).
 */
class OnboardingChecklist
{
    public const DISMISSED_SETTING = 'onboarding_dismissed';

    public function __construct(private ModuleManager $modules, private SettingsService $settings) {}

    /**
     * @return list<array{key: string, title: string, hint: string, done: bool, url: string, action: string}>
     */
    public function steps(): array
    {
        $year = AcademicYear::current()->first();
        $steps = [];

        if ($this->modules->enabled('students')) {
            $steps[] = $this->step('year', __('Set the academic year'), __('Add this year (e.g. 2083) and mark it as the current one.'),
                $year !== null, 'admin.academic-years.index', __('Academic years'));
            $steps[] = $this->step('classes', __('Add classes and sections'), __('Nursery to Grade 10 or 12, each with its sections (A, B …).'),
                SchoolClass::exists() && Section::exists(), 'admin.classes.index', __('Classes & sections'));
        }
        if ($this->modules->enabled('exams')) {
            $steps[] = $this->step('subjects', __('Add subjects'), __('The subjects each class studies, with full and pass marks.'),
                Subject::exists(), 'admin.exams.subjects.index', __('Subjects'));
        }
        if ($this->modules->enabled('staff')) {
            $steps[] = $this->step('staff', __('Give staff their logins'), __('Add teachers and accountants under Staff and choose "Give this staff member a login".'),
                StaffMember::whereNotNull('user_id')->exists(), 'admin.staff.index', __('Staff'));
        }
        if ($this->modules->enabled('students')) {
            $steps[] = $this->step('students', __('Add students'), __('Admit them one by one, or import a CSV file of the whole school.'),
                Student::exists(), 'admin.students.import', __('Import students'));
        }
        if ($this->modules->enabled('fees')) {
            $steps[] = $this->step('fees', __('Set up fees'), __('Create fee heads (tuition, exam …), then the amounts per class for this year.'),
                FeeHead::exists() && $year !== null && FeeStructure::where('academic_year_id', $year->id)->exists(),
                FeeHead::exists() ? 'admin.fees.structures.edit' : 'admin.fees.heads.index', FeeHead::exists() ? __('Fee structures') : __('Fee heads'));
        }
        $steps[] = $this->step('website', __('Finish the website basics'), __('Add your logo, phone number and address, and publish the "Our school" page.'),
            filled($this->settings->get('logo')) && filled($this->settings->get('phone')) && filled($this->settings->get('address'))
                && Page::where('slug', Page::INTRODUCTION)->published()->exists(),
            'admin.settings.edit', __('Website settings'));

        return array_values(array_filter($steps));
    }

    public function isDismissed(): bool
    {
        return (bool) $this->settings->get(self::DISMISSED_SETTING);
    }

    public function dismiss(): void
    {
        $this->settings->set([self::DISMISSED_SETTING => '1']);
    }

    /** @return array{key: string, title: string, hint: string, done: bool, url: string, action: string}|null */
    private function step(string $key, string $title, string $hint, bool $done, string $route, string $action): ?array
    {
        if (! Route::has($route)) {
            return null;
        }

        return ['key' => $key, 'title' => $title, 'hint' => $hint, 'done' => $done, 'url' => route($route), 'action' => $action];
    }
}
