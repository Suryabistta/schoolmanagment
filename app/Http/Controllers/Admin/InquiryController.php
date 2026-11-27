<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\AdmissionInquiry;
use App\Models\ContactInquiry;
use App\Services\AuditLogger;
use App\Services\InquiryService;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admission inquiries and contact messages share one screen set; $type picks which.
 * Routes: admin.admission-inquiries.* and admin.contact-inquiries.* (routes/admin/inquiries.php).
 */
class InquiryController extends Controller
{
    private const TYPES = [
        'admission' => [
            'model' => AdmissionInquiry::class, 'route' => 'admin.admission-inquiries', 'title' => 'Admission inquiries',
            'singular' => 'admission inquiry', 'search' => ['reference', 'guardian_name', 'student_name', 'phone', 'email'],
        ],
        'contact' => [
            'model' => ContactInquiry::class, 'route' => 'admin.contact-inquiries', 'title' => 'Contact messages',
            'singular' => 'message', 'search' => ['reference', 'name', 'subject', 'phone', 'email'],
        ],
    ];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        [$type, $config] = $this->resolveType($request);
        $this->authorize('viewAny', $config['model']);

        $search = mb_substr((string) $request->query('q'), 0, 100);
        $status = InquiryStatus::tryFrom((string) $request->query('status'));

        $inquiries = $config['model']::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => collect($config['search'])
                ->each(fn ($column) => $q->orWhere($column, 'like', '%'.addcslashes($search, '%_\\').'%'))))
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $request->query('status') === 'all' ? $q : $q->open())
            ->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.inquiries.index', [
            'config' => $config, 'type' => $type, 'inquiries' => $inquiries, 'search' => $search, 'status' => $status,
            'counts' => $config['model']::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Request $request): View
    {
        [$type, $config, $inquiry] = $this->resolveInquiry($request);
        $this->authorize('view', $inquiry);

        return view('admin.inquiries.show', ['config' => $config, 'type' => $type, 'inquiry' => $inquiry->load('handler:id,name')]);
    }

    public function update(Request $request): RedirectResponse
    {
        [$type, $config, $inquiry] = $this->resolveInquiry($request);
        $this->authorize('update', $inquiry);

        $data = $request->validate([
            'status' => ['required', Rule::enum(InquiryStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $inquiry->update([...$data, 'handled_by' => $request->user()->id]);
        $this->audit->log($type.'_inquiry.updated', $inquiry, ['status' => $data['status']]);

        return back()->with('success', __('Saved. Status: :status.', ['status' => $inquiry->status->label()]));
    }

    public function resend(Request $request, InquiryService $service): RedirectResponse
    {
        [, , $inquiry] = $this->resolveInquiry($request);
        $this->authorize('update', $inquiry);

        return back()->with(...($service->notify($inquiry)
            ? ['success', 'Notification email sent.']
            : ['error', 'The email could not be sent. Check the notification email in Website settings and the mail server settings.']));
    }

    public function destroy(Request $request): RedirectResponse
    {
        [$type, $config, $inquiry] = $this->resolveInquiry($request);
        $this->authorize('delete', $inquiry);

        $inquiry->delete();
        $this->audit->log($type.'_inquiry.deleted', $inquiry, ['reference' => $inquiry->reference]);

        return redirect()->route($config['route'].'.index')->with('success', __(':reference deleted permanently.', ['reference' => $inquiry->reference]));
    }

    /** CSV for follow-up in a spreadsheet. School admins only (personal data). */
    public function export(Request $request): StreamedResponse
    {
        [$type, $config] = $this->resolveType($request);
        $this->authorize('export', $config['model']);
        $this->audit->log($type.'_inquiry.exported');

        $columns = $type === 'admission'
            ? ['reference', 'created_at', 'status', 'guardian_name', 'student_name', 'phone', 'email', 'applying_grade', 'previous_school', 'message', 'admin_notes']
            : ['reference', 'created_at', 'status', 'name', 'phone', 'email', 'subject', 'message', 'admin_notes'];

        return response()->streamDownload(function () use ($config, $columns) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Nepali text correctly
            fputcsv($out, $columns);
            $config['model']::query()->latest('id')->chunk(500, function ($rows) use ($out, $columns) {
                foreach ($rows as $row) {
                    fputcsv($out, array_map(fn ($c) => $this->csvSafe($row->{$c} instanceof \BackedEnum ? $row->{$c}->value : (string) $row->{$c}), $columns));
                }
            });
            fclose($out);
        }, $type.'-inquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @ at the start of a cell). */
    private function csvSafe(string $value): string
    {
        return Csv::safe($value);
    }

    /**
     * Route parameters are read by name: positional injection would mix up the
     * "type" route default with the {reference} segment.
     *
     * @return array{0: string, 1: array}
     */
    private function resolveType(Request $request): array
    {
        $type = (string) $request->route('type');

        return [$type, self::TYPES[$type] ?? abort(404)];
    }

    /** @return array{0: string, 1: array, 2: Model} */
    private function resolveInquiry(Request $request): array
    {
        [$type, $config] = $this->resolveType($request);

        return [$type, $config, $config['model']::where('reference', (string) $request->route('reference'))->firstOrFail()];
    }
}
