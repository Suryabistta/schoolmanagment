<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\SmsLog;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SchoolManagement\Roster;
use App\Services\Sms\SmsRecipients;
use App\Services\Sms\SmsSegments;
use App\Services\Sms\SmsService;
use App\Services\Sms\SmsSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * SMS broadcasts (docs/13-SMS.md). School admins reach any group; class teachers (gate send-sms) reach
 * the guardians of their own sections only. Compose -> review (recipients after removing repeated numbers,
 * SMS parts and credits) -> send; the queue worker delivers.
 */
class MessagingController extends Controller
{
    public const PURPOSES = ['emergency', 'announcement', 'fee_due', 'custom'];

    /** Recipient groups for school admins; class teachers only get "sections". */
    public const TARGETS = ['all_guardians', 'class', 'sections', 'all_staff', 'custom'];

    public function __construct(
        protected SmsService $smsService,
        protected Roster $roster,
        protected SmsSettings $smsSettings,
        protected AuditLogger $audit,
        protected SmsRecipients $smsRecipients,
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
        $fullAccess = $this->hasFullAccess($request->user());

        $defaultMessage = $fullAccess && $request->query('template') === 'emergency'
            ? 'Urgent Notice: Due to unexpected circumstances, the school will remain closed tomorrow. Regular classes will resume thereafter. - '.current_school()?->name
            : '';

        return view('admin.messaging.compose', [
            'fullAccess' => $fullAccess,
            'classes' => $fullAccess ? SchoolClass::with('sections')->ordered()->get() : collect(),
            'ownSections' => $fullAccess ? collect() : $this->ownSections($request->user()),
            'staffCount' => $fullAccess ? StaffMember::active()->whereNotNull('phone')->count() : 0,
            'defaultMessage' => $defaultMessage,
            'gatewayReady' => $this->smsService->isConfigured(),
            'testMode' => $this->smsService->isTestMode(),
            ...$this->allowance($request->user()),
            'gsm7Basic' => SmsSegments::GSM7_BASIC,
            'gsm7Extended' => SmsSegments::GSM7_EXTENDED,
        ]);
    }

    /** The review step: who will get the message and what it costs, before anything is queued. */
    public function preview(Request $request): View|RedirectResponse
    {
        $validated = $this->validated($request);
        $recipients = $this->recipients($validated);

        if (empty($recipients)) {
            return redirect()->route('admin.messaging.compose')
                ->withErrors(['target' => __('No valid mobile numbers found for the selected recipient group.')])
                ->withInput();
        }

        // "Back and edit" on the review page returns to the composer with everything filled in.
        $request->flash();

        return view('admin.messaging.confirm', [
            'input' => $validated,
            'estimate' => $this->smsService->estimate($recipients, $validated['message']),
            'targetLabel' => $this->targetLabel($validated),
            ...$this->allowance($request->user()),
            'gatewayReady' => $this->smsService->isConfigured(),
            'testMode' => $this->smsService->isTestMode(),
        ]);
    }

    /** Queues the broadcast and returns straight away; the queue worker sends it (see App\Jobs\SendQueuedSms). */
    public function send(Request $request): RedirectResponse
    {
        $validated = $this->validated($request, [
            'expected_recipients' => ['nullable', 'integer', 'min:0'],
            'expected_credits' => ['nullable', 'integer', 'min:0'],
        ]);

        $recipients = $this->recipients($validated);

        if (empty($recipients)) {
            return redirect()->route('admin.messaging.compose')
                ->withErrors(['target' => __('No valid mobile numbers found for the selected recipient group.')])
                ->withInput();
        }

        // The review page stated a number of recipients and credits; if the group changed since, review again.
        $estimate = $this->smsService->estimate($recipients, $validated['message']);
        if (isset($validated['expected_recipients'], $validated['expected_credits'])
            && ((int) $validated['expected_recipients'] !== $estimate['recipients'] || (int) $validated['expected_credits'] !== $estimate['credits'])) {
            return redirect()->route('admin.messaging.compose')->withInput()->withErrors(['target' => __(
                'The recipients changed after you reviewed them: it is now :recipients SMS using :credits credits. Review the message again before sending.',
                ['recipients' => number_format($estimate['recipients']), 'credits' => number_format($estimate['credits'])],
            )]);
        }

        $result = $this->smsService->queueBroadcast(
            recipients: $recipients,
            message: $validated['message'],
            purpose: $validated['purpose'],
            sender: $request->user(),
        );

        $this->audit->log('sms.broadcast_queued', null, [
            'batch_id' => $result['batch_id'],
            'target' => $validated['target'],
            'class_id' => $validated['class_id'] ?? null,
            'section_ids' => $validated['section_ids'] ?? null,
            'queued' => $result['queued'],
            'segments' => $estimate['segments'],
            'credits' => $result['credits'],
        ]);

        $status = trans_choice('Queued :count message.|Queued :count messages.', $result['queued'], ['count' => number_format($result['queued'])]);
        if ($result['duplicates'] > 0) {
            $status .= ' '.trans_choice(':count repeated number will get only one copy.|:count repeated numbers will get only one copy.', $result['duplicates'], ['count' => number_format($result['duplicates'])]);
        }
        if ($result['invalid'] > 0) {
            $status .= ' '.trans_choice(':count invalid number skipped.|:count invalid numbers skipped.', $result['invalid'], ['count' => number_format($result['invalid'])]);
        }

        // Class teachers cannot open the delivery log (it lists every broadcast), so they go back to the composer.
        if (! $this->hasFullAccess($request->user())) {
            return redirect()->route('admin.messaging.compose')
                ->with('status', $status.' '.__('SMS credits: :credits. They are sent in the background.', ['credits' => number_format($result['credits'])]));
        }

        return redirect()
            ->route('admin.messaging.logs', ['batch' => $result['batch_id']])
            ->with('status', $status.' '.__('Each message\'s status below updates as it is sent.'));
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
     * Validates a broadcast. Line breaks are normalised to "\n" first, so the length and SMS parts counted
     * here match the live count in the browser.
     *
     * @param  array<string, list<mixed>>  $extraRules
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $extraRules = []): array
    {
        $request->merge(['message' => str_replace(["\r\n", "\r"], "\n", (string) $request->input('message'))]);

        $fullAccess = $this->hasFullAccess($request->user());
        $schoolId = current_school()->id;

        return $request->validate([
            'target' => ['required', Rule::in($fullAccess ? self::TARGETS : ['sections'])],
            'class_id' => ['exclude_unless:target,class', 'required', 'integer', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'section_ids' => ['exclude_unless:target,sections', 'required', 'array', 'max:200'],
            'section_ids.*' => ['integer', 'distinct', $fullAccess
                ? Rule::exists('sections', 'id')->where('school_id', $schoolId)
                : Rule::in($this->smsRecipients->classTeacherSectionIds($request->user()))],
            'custom_numbers' => ['exclude_unless:target,custom', 'required', 'string', 'max:20000'],
            'message' => ['required', 'string', 'max:500'],
            'purpose' => ['required', Rule::in(self::PURPOSES)],
            ...$extraRules,
        ], [
            'section_ids.required' => __('Choose at least one section.'),
            'section_ids.*.in' => __('You can only message the guardians of sections where you are the class teacher.'),
        ]);
    }

    /**
     * Phone numbers for the chosen group; SmsService removes repeated numbers.
     *
     * @param  array<string, mixed>  $validated
     * @return list<array{phone: string, name: ?string, type: string}>
     */
    private function recipients(array $validated): array
    {
        return match ($validated['target']) {
            'all_guardians' => $this->smsRecipients->guardians(),
            'class' => $this->smsRecipients->guardians(classId: (int) $validated['class_id']),
            'sections' => $this->smsRecipients->guardians(sectionIds: array_map('intval', $validated['section_ids'])),
            'all_staff' => $this->smsRecipients->staff(),
            'custom' => $this->smsRecipients->custom((string) $validated['custom_numbers']),
        };
    }

    /** @param  array<string, mixed>  $validated */
    private function targetLabel(array $validated): string
    {
        return match ($validated['target']) {
            'all_guardians' => __('All parents / guardians'),
            'class' => __('Guardians of :class (all sections)', ['class' => SchoolClass::find($validated['class_id'])?->label()]),
            'sections' => __('Guardians of :sections', ['sections' => Section::with('schoolClass')->whereIn('id', $validated['section_ids'])->get()
                ->map(fn (Section $section) => $section->label())->sort()->implode(', ')]),
            'all_staff' => __('Faculty & staff'),
            'custom' => __('Custom numbers'),
        };
    }

    /**
     * Broadcast SMS left today and the limit they come from, as the composer and review page show them:
     * the school's for admins, the class teacher's own for class teachers (SmsService::allowanceFor()).
     *
     * @return array{broadcastsLeft: int, dailyLimit: int}
     */
    private function allowance(User $user): array
    {
        ['left' => $left, 'limit' => $limit] = $this->smsService->allowanceFor($user);

        return ['broadcastsLeft' => $left, 'dailyLimit' => $limit];
    }

    /** School admins reach every group; everyone else allowed in (class teachers) only their own sections. */
    private function hasFullAccess(User $user): bool
    {
        return $user->can('manage-settings');
    }

    /** @return Collection<int, Section> */
    private function ownSections(User $user): Collection
    {
        $ids = $this->smsRecipients->classTeacherSectionIds($user);

        return $this->roster->sectionsFor($user)->whereIn('id', $ids)->values();
    }
}
