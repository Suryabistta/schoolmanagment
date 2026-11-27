<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SmsLog;
use App\Models\StaffMember;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use App\Services\Sms\SmsService;
use App\Services\Sms\SmsSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MessagingController extends Controller
{
    public function __construct(
        protected SmsService $smsService,
        protected Roster $roster,
        protected SmsSettings $smsSettings,
        protected AuditLogger $audit,
    ) {}

    public function index(): View
    {
        $todayCount = SmsLog::whereDate('created_at', today())->count();
        $sentCount = SmsLog::sent()->count();
        $failedCount = SmsLog::failed()->count();
        $recentLogs = SmsLog::latest('id')->limit(10)->get();

        return view('admin.messaging.index', [
            'todayCount' => $todayCount,
            'sentCount' => $sentCount,
            'failedCount' => $failedCount,
            'recentLogs' => $recentLogs,
            'activeGateway' => $this->smsSettings->gateway(),
            'gatewayReady' => $this->smsService->isConfigured(),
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
            'gatewayReady' => $this->smsService->isConfigured(),
            'testMode' => $this->smsService->isTestMode(),
            'broadcastsLeft' => $this->smsService->broadcastsLeftToday(),
            'dailyLimit' => $this->smsService->dailyBroadcastLimit(),
        ]);
    }

    /** Queues the broadcast and returns straight away; the queue worker sends it (see App\Jobs\SendQueuedSms). */
    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'in:all_guardians,section,all_staff,custom'],
            'section_id' => ['required_if:target,section', 'nullable', 'exists:sections,id'],
            'custom_numbers' => ['required_if:target,custom', 'nullable', 'string'],
            'message' => ['required', 'string', 'max:500'],
            'purpose' => ['required', 'in:emergency,announcement,fee_due,custom'],
        ]);

        $recipients = $this->recipients($validated);

        if (empty($recipients)) {
            return back()->withErrors(['target' => 'No valid mobile numbers found for the selected recipient group.'])->withInput();
        }

        $result = $this->smsService->queueBroadcast(
            recipients: $recipients,
            message: $validated['message'],
            purpose: $validated['purpose'],
        );

        $this->audit->log('sms.broadcast_queued', null, [
            'batch_id' => $result['batch_id'],
            'target' => $validated['target'],
            'queued' => $result['queued'],
        ]);

        $status = 'Queued '.number_format($result['queued']).' '.Str::plural('message', $result['queued']).'.';
        if ($result['duplicates'] > 0) {
            $status .= ' '.number_format($result['duplicates']).' repeated '.Str::plural('number', $result['duplicates']).' will get only one copy.';
        }
        if ($result['invalid'] > 0) {
            $status .= ' '.number_format($result['invalid']).' invalid '.Str::plural('number', $result['invalid']).' skipped.';
        }

        return redirect()
            ->route('admin.messaging.logs', ['batch' => $result['batch_id']])
            ->with('status', $status.' Each message\'s status below updates as it is sent.');
    }

    public function logs(Request $request): View
    {
        $query = SmsLog::query()->latest('id');

        if ($request->filled('batch')) {
            $query->where('batch_id', $request->string('batch'));
        }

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

        $batchCounts = $request->filled('batch')
            ? SmsLog::where('batch_id', $request->string('batch'))->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status')
            : null;

        return view('admin.messaging.logs', [
            'logs' => $logs,
            'batchCounts' => $batchCounts,
        ]);
    }

    public function settings(): View
    {
        return view('admin.messaging.settings', [
            'activeGateway' => $this->smsSettings->gateway(),
            'hasSparrowToken' => $this->smsSettings->hasSecret('sparrow_token'),
            'sparrowIdentity' => $this->smsSettings->get('sparrow_identity', 'TheAlert'),
            'hasAakashToken' => $this->smsSettings->hasSecret('aakash_auth_token'),
            // Same defaults as the senders (AbsenceAlerts, fees:send-reminders): off until switched on.
            'absenceAlertEnabled' => (bool) $this->smsSettings->get('sms_absence_enabled', false),
            'feeDueAlertEnabled' => (bool) $this->smsSettings->get('sms_fee_due_enabled', false),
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

        // Tokens: blank keeps the saved one; new ones are stored encrypted and never shown again.
        $changed = $this->smsSettings->save([
            'sms_gateway' => $validated['sms_gateway'],
            'sparrow_token' => $validated['sparrow_token'] ?? null,
            'sparrow_identity' => $validated['sparrow_identity'] ?? 'TheAlert',
            'aakash_auth_token' => $validated['aakash_auth_token'] ?? null,
            'sms_absence_enabled' => ! empty($validated['sms_absence_enabled']) ? '1' : '0',
            'sms_fee_due_enabled' => ! empty($validated['sms_fee_due_enabled']) ? '1' : '0',
        ]);

        // Names the settings that changed, never their values.
        $this->audit->log('sms.settings_updated', current_school(), ['changed' => $changed]);

        return redirect()->route('admin.messaging.settings')->with('status', 'SMS Gateway settings updated successfully.');
    }

    /**
     * Phone numbers for the chosen group. Broadcasts reach each student's primary guardian
     * (or first guardian when none is marked primary); SmsService removes repeated numbers.
     *
     * @param  array<string, mixed>  $validated
     * @return list<array{phone: string, name: ?string, type: string}>
     */
    private function recipients(array $validated): array
    {
        return match ($validated['target']) {
            'all_guardians' => $this->guardianRecipients(),
            'section' => $this->guardianRecipients(Section::findOrFail($validated['section_id'])),
            'all_staff' => StaffMember::active()->whereNotNull('phone')->get()
                ->map(fn (StaffMember $staff) => ['phone' => $staff->phone, 'name' => $staff->name, 'type' => 'staff'])
                ->all(),
            'custom' => collect(preg_split('/[\r\n,]+/', (string) $validated['custom_numbers']))
                ->map(fn (string $number) => trim($number))
                ->filter()
                ->map(fn (string $number) => ['phone' => $number, 'name' => null, 'type' => 'custom'])
                ->values()
                ->all(),
        };
    }

    /**
     * @return list<array{phone: string, name: ?string, type: string}>
     */
    private function guardianRecipients(?Section $section = null): array
    {
        $year = $this->roster->currentYear();
        if (! $year) {
            return [];
        }

        return Enrollment::inYear($year)
            ->when($section, fn ($query) => $query->where('section_id', $section->id))
            ->whereHas('student', fn ($query) => $query->active())
            ->with('student.guardians') // ordered primary guardian first
            ->get()
            ->map(fn (Enrollment $enrollment) => $enrollment->student->guardians->first())
            ->filter(fn (?Guardian $guardian) => $guardian !== null && filled($guardian->phone))
            ->map(fn (Guardian $guardian) => ['phone' => $guardian->phone, 'name' => $guardian->name, 'type' => 'guardian'])
            ->values()
            ->all();
    }
}
