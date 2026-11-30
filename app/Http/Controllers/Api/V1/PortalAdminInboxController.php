<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InquiryStatus;
use App\Enums\PublishStatus;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ContentService;
use App\Services\Mobile\PortalAccess;
use App\Support\ClassAudience;
use App\Support\NepaliDate;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * School admins and content editors in the app (manage-content, the roles that handle these on the web): admission
 * inquiries and contact messages (same policy, validation and audit entry as Admin\InquiryController), and publishing
 * a notice (saved through ContentService, as Admin\NoticeController does). Every other portal/admin endpoint stays
 * with school admins.
 */
class PortalAdminInboxController extends ApiController
{
    /** Inquiries per page. */
    private const INQUIRIES_PER_PAGE = 25;

    /** @var array<string, class-string<Model>> inquiry type => model */
    private const INQUIRY_TYPES = ['admission' => AdmissionInquiry::class, 'contact' => ContactInquiry::class];

    public function __construct(private PortalAccess $access, private AuditLogger $audit) {}

    /**
     * Inquiries of one ?type= (admission|contact), newest first, 25 per page. ?status= open (default: everything
     * not closed), all, or one status. "counts" covers every inquiry of the type, by status.
     */
    public function inquiries(Request $request): JsonResponse
    {
        $this->contentStaff($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::INQUIRY_TYPES))],
            'status' => ['nullable', Rule::in(['open', 'all', ...array_column(InquiryStatus::cases(), 'value')])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $type = $data['type'];
        $model = $this->inquiryModel($type);
        $this->authorize('viewAny', $model);
        $status = $data['status'] ?? 'open';

        $inquiries = $model::query()
            ->when($status === 'open', fn ($q) => $q->open())
            ->when(InquiryStatus::tryFrom($status), fn ($q, InquiryStatus $one) => $q->where('status', $one))
            ->latest('id')
            ->paginate(self::INQUIRIES_PER_PAGE);
        $counts = $model::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json(['data' => [
            'items' => collect($inquiries->items())->map(fn (Model $inquiry) => $this->inquiry($type, $inquiry))->values(),
            'page' => $inquiries->currentPage(),
            'last_page' => $inquiries->lastPage(),
            'counts' => collect(InquiryStatus::cases())->mapWithKeys(fn (InquiryStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)]),
        ]]);
    }

    /** Set an inquiry's status (and notes): {status, admin_notes?}. */
    public function updateInquiry(Request $request, string $type, string $id): JsonResponse
    {
        $user = $this->contentStaff($request);
        $inquiry = $this->inquiryModel($type)::query()->findOrFail((int) $id);
        $this->authorize('update', $inquiry);

        $data = $request->validate([
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $inquiry->update([...$data, 'handled_by' => $user->id]);
        $this->audit->log($type.'_inquiry.updated', $inquiry, ['status' => $data['status']]);

        return response()->json(['data' => $this->inquiry($type, $inquiry)]);
    }

    /** Categories and audiences ("who is this for?") for the new-notice form. */
    public function noticeOptions(Request $request): JsonResponse
    {
        $this->noticeAdmin($request);

        return response()->json(['data' => [
            'categories' => NoticeCategory::orderBy('sort_order')->orderBy('id')->get(['id', 'name'])
                ->map(fn (NoticeCategory $category) => ['id' => $category->id, 'name' => $category->name])->values(),
            'audiences' => collect(ClassAudience::options())
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values(),
        ]]);
    }

    /**
     * Publish a notice now. The description is plain text: it is escaped, blank lines become paragraphs and
     * single line breaks <br>. No audience = everyone; "class:ID" or "section:ID" limits it.
     */
    public function storeNotice(Request $request, ContentService $content): JsonResponse
    {
        $this->noticeAdmin($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'category_id' => ['nullable', 'integer', Rule::exists('notice_categories', 'id')->where('school_id', current_school()->id)],
            'audience' => ['nullable', 'string', ClassAudience::RULE, $this->knownAudience()],
            'is_pinned' => ['sometimes', 'boolean'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);
        [$class, $section] = ClassAudience::resolve($data['audience'] ?? null);

        $notice = $content->save(new Notice, [
            'title' => $data['title'],
            'slug' => null,
            'description' => $this->plainTextToHtml($data['description'] ?? null),
            'category_id' => $data['category_id'] ?? null,
            'school_class_id' => $class?->id,
            'section_id' => $section?->id,
            'is_pinned' => $request->boolean('is_pinned'),
            'status' => PublishStatus::Published->value,
            'published_at' => now(),
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return response()->json(['data' => ['id' => $notice->id, 'slug' => $notice->slug, 'title' => $notice->title]], 201);
    }

    private function noticeAdmin(Request $request): void
    {
        $user = $this->contentStaff($request);
        $this->access->requireModule('notices');
        abort_unless($user->can('create', Notice::class), 403, 'Only school admins and content editors can publish notices.');
    }

    /** A school admin or content editor who may manage content; 403 for every other account. */
    private function contentStaff(Request $request): User
    {
        $user = $this->access->staff($request, ['admin', 'editor']);
        abort_unless($user->can('manage-content'), 403, 'Only school admins and content editors can see this.');

        return $user;
    }

    /**
     * The model of an inquiry type; admission inquiries need the admissions module.
     *
     * @return class-string<Model>
     */
    private function inquiryModel(string $type): string
    {
        $model = self::INQUIRY_TYPES[$type] ?? abort(404);
        if ($type === 'admission') {
            $this->access->requireModule('admissions');
        }

        return $model;
    }

    /**
     * @return array{id: int, type: string, reference: string, name: ?string, student_name: ?string, applying_grade: ?string, subject: ?string, phone: ?string, email: ?string, message: ?string, status: string, status_label: string, admin_notes: ?string, created_at: ?string, created_bs: ?string}
     */
    private function inquiry(string $type, Model $inquiry): array
    {
        $admission = $type === 'admission';

        return [
            'id' => $inquiry->id,
            'type' => $type,
            'reference' => $inquiry->reference,
            'name' => $admission ? $inquiry->guardian_name : $inquiry->name,
            'student_name' => $admission ? $inquiry->student_name : null,
            'applying_grade' => $admission ? $inquiry->applying_grade : null,
            'subject' => $admission ? null : $inquiry->subject,
            'phone' => $inquiry->phone,
            'email' => $inquiry->email,
            'message' => $inquiry->message,
            'status' => $inquiry->status->value,
            'status_label' => $inquiry->status->label(),
            'admin_notes' => $inquiry->admin_notes,
            'created_at' => $inquiry->created_at?->toIso8601String(),
            'created_bs' => $inquiry->created_at ? NepaliDate::bs($inquiry->created_at, 'Y-m-d') : null,
        ];
    }

    /** "class:ID" / "section:ID" must name one of this school's classes or sections (tenant-scoped lookups). */
    private function knownAudience(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! preg_match('/^(class|section):(\d+)$/', $value, $m)) {
                return;
            }
            $exists = $m[1] === 'section' ? Section::whereKey((int) $m[2])->exists() : SchoolClass::whereKey((int) $m[2])->exists();
            if (! $exists) {
                $fail(__('Choose a class or section from the list.'));
            }
        };
    }

    /** Plain text → safe HTML: escaped, blank lines → paragraphs, single line breaks → <br>. Null when empty. */
    private function plainTextToHtml(?string $text): ?string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
        if ($text === '') {
            return null;
        }

        return collect(preg_split('/\n\s*\n/', $text))
            ->map(fn (string $paragraph) => '<p>'.nl2br(e(trim($paragraph)), false).'</p>')
            ->implode('');
    }
}
