<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SmsLog;
use App\Models\StaffMember;
use App\Services\SchoolManagement\Roster;
use App\Services\Sms\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessagingController extends Controller
{
    public function __construct(
        protected SmsService $smsService,
        protected Roster $roster,
    ) {}

    public function index(): View
    {
        $todayCount = SmsLog::whereDate('created_at', today())->count();
        $sentCount = SmsLog::sent()->count();
        $failedCount = SmsLog::failed()->count();
        $recentLogs = SmsLog::latest('id')->limit(10)->get();

        $activeGateway = setting('sms_gateway', 'mock');

        return view('admin.messaging.index', [
            'todayCount' => $todayCount,
            'sentCount' => $sentCount,
            'failedCount' => $failedCount,
            'recentLogs' => $recentLogs,
            'activeGateway' => $activeGateway,
        ]);
    }

    public function compose(Request $request): View
    {
        $classes = SchoolClass::with('sections')->orderBy('sort_order')->get();
        $staffCount = StaffMember::active()->whereNotNull('phone')->count();

        $defaultMessage = $request->query('template') === 'emergency'
            ? 'Urgent Notice: Due to unexpected circumstances, the school will remain closed tomorrow. Regular classes will resume thereafter. - '.current_school()?->name
            : '';

        return view('admin.messaging.compose', [
            'classes' => $classes,
            'staffCount' => $staffCount,
            'defaultMessage' => $defaultMessage,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'in:all_guardians,section,all_staff,custom'],
            'section_id' => ['required_if:target,section', 'nullable', 'exists:sections,id'],
            'custom_numbers' => ['required_if:target,custom', 'nullable', 'string'],
            'message' => ['required', 'string', 'max:500'],
            'purpose' => ['required', 'in:emergency,announcement,fee_due,custom'],
        ]);

        $recipients = [];
        $target = $validated['target'];

        if ($target === 'all_guardians') {
            $year = $this->roster->currentYear();
            $classes = SchoolClass::with('sections')->get();
            foreach ($classes as $class) {
                foreach ($class->sections as $section) {
                    $students = $this->roster->studentsIn($section, $year);
                    $students->load('guardians');
                    foreach ($students as $student) {
                        $guardian = $student->primaryGuardian();
                        if ($guardian && $guardian->phone) {
                            $recipients[] = [
                                'phone' => $guardian->phone,
                                'name' => $guardian->name,
                                'type' => 'guardian',
                            ];
                        }
                    }
                }
            }
        } elseif ($target === 'section') {
            $section = Section::findOrFail($validated['section_id']);
            $year = $this->roster->currentYear();
            $students = $this->roster->studentsIn($section, $year);
            $students->load('guardians');
            foreach ($students as $student) {
                $guardian = $student->primaryGuardian();
                if ($guardian && $guardian->phone) {
                    $recipients[] = [
                        'phone' => $guardian->phone,
                        'name' => $guardian->name,
                        'type' => 'guardian',
                    ];
                }
            }
        } elseif ($target === 'all_staff') {
            $staffList = StaffMember::active()->whereNotNull('phone')->get();
            foreach ($staffList as $staff) {
                $recipients[] = [
                    'phone' => $staff->phone,
                    'name' => $staff->name,
                    'type' => 'staff',
                ];
            }
        } elseif ($target === 'custom') {
            $numbers = preg_split('/[\r\n,]+/', (string) $validated['custom_numbers']);
            foreach ($numbers as $num) {
                $clean = trim($num);
                if (! empty($clean)) {
                    $recipients[] = [
                        'phone' => $clean,
                        'name' => null,
                        'type' => 'custom',
                    ];
                }
            }
        }

        if (empty($recipients)) {
            return back()->withErrors(['target' => 'No valid mobile numbers found for the selected recipient group.'])->withInput();
        }

        $res = $this->smsService->broadcast(
            recipients: $recipients,
            message: $validated['message'],
            purpose: $validated['purpose'],
        );

        return redirect()
            ->route('admin.messaging.logs')
            ->with('status', "Broadcast completed: {$res['sent']} sent, {$res['failed']} failed (Total: {$res['total']}).");
    }

    public function logs(Request $request): View
    {
        $query = SmsLog::query()->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('purpose')) {
            $query->where('purpose', $request->string('purpose'));
        }

        if ($request->filled('search')) {
            $search = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->where('recipient_phone', 'like', $search)->orWhere('recipient_name', 'like', $search)->orWhere('message', 'like', $search));
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.messaging.logs', [
            'logs' => $logs,
        ]);
    }

    public function settings(): View
    {
        return view('admin.messaging.settings', [
            'activeGateway' => setting('sms_gateway', 'mock'),
            'sparrowToken' => setting('sparrow_token', ''),
            'sparrowIdentity' => setting('sparrow_identity', 'TheAlert'),
            'aakashAuthToken' => setting('aakash_auth_token', ''),
            'absenceAlertEnabled' => (bool) setting('sms_absence_enabled', true),
            'feeDueAlertEnabled' => (bool) setting('sms_fee_due_enabled', true),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sms_gateway' => ['required', 'in:mock,sparrow,aakash'],
            'sparrow_token' => ['nullable', 'string', 'max:100'],
            'sparrow_identity' => ['nullable', 'string', 'max:50'],
            'aakash_auth_token' => ['nullable', 'string', 'max:100'],
            'sms_absence_enabled' => ['nullable', 'boolean'],
            'sms_fee_due_enabled' => ['nullable', 'boolean'],
        ]);

        app(\App\Services\SettingsService::class)->set([
            'sms_gateway' => $validated['sms_gateway'],
            'sparrow_token' => $validated['sparrow_token'] ?? '',
            'sparrow_identity' => $validated['sparrow_identity'] ?? 'TheAlert',
            'aakash_auth_token' => $validated['aakash_auth_token'] ?? '',
            'sms_absence_enabled' => ! empty($validated['sms_absence_enabled']) ? '1' : '0',
            'sms_fee_due_enabled' => ! empty($validated['sms_fee_due_enabled']) ? '1' : '0',
        ]);

        return redirect()->route('admin.messaging.settings')->with('status', 'SMS Gateway settings updated successfully.');
    }
}
