<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataExport;
use App\Services\Platform\SupportSession;
use App\Services\Privacy\SchoolDataExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Settings → Your school's data: a school admin asks for an export of all the school's data (after typing
 * their password again), then downloads it once the queue worker has built it. Only the admin who asked may
 * download it, through a short-lived signed link; a platform support session cannot. All of it is audit-logged.
 */
class DataExportController extends Controller
{
    public function __construct(private SchoolDataExporter $exporter) {}

    public function index(Request $request): View
    {
        $exports = DataExport::with('requester:id,name')->latest('id')->limit(10)->get();

        return view('admin.settings.data-export', [
            'exports' => $exports,
            'downloadUrls' => $exports->filter(fn (DataExport $export) => $export->isReady() && $export->isRequestedBy($request->user()))
                ->mapWithKeys(fn (DataExport $export) => [$export->id => $this->exporter->downloadUrl($export, console: false)]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']], [
            'password.required' => __('Type your password to confirm.'),
            'password.current_password' => __('That is not your current password.'),
        ]);
        if (DataExport::inProgress()->exists()) {
            throw ValidationException::withMessages(['password' => __('An export is already being prepared. You will get an email when it is ready.')]);
        }

        $this->exporter->request(current_school(), $request->user());

        return redirect()->route('admin.data-export.index')
            ->with('success', __('Your export is being prepared. This can take a few minutes for a big school; you will get an email when it is ready.'));
    }

    public function download(Request $request, DataExport $export, SupportSession $support): Response
    {
        abort_if($support->current($request) !== null, 403, __('Support sessions cannot download a school\'s data.'));
        abort_unless($export->isRequestedBy($request->user()), 403, __('Only the person who asked for this export can download it.'));

        return $this->exporter->download($export, current_school());
    }
}
