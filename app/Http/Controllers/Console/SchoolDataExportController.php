<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\Privacy\SchoolDataExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform staff: export all of a school's data (App\Services\Privacy\SchoolDataExporter). The archive is
 * built by the queue worker; only the platform user who asked may download it, through a short-lived
 * signed link from the school's page. Requests and downloads go to the platform audit log.
 */
class SchoolDataExportController extends Controller
{
    public function __construct(private SchoolDataExporter $exporter) {}

    public function store(Request $request, School $school): RedirectResponse
    {
        if ($school->dataExports()->inProgress()->exists()) {
            return back()->with('error', __('An export of this school is already being prepared.'));
        }

        $this->exporter->request($school, $request->user());

        return redirect()->to(route('console.schools.show', $school).'#data-export')
            ->with('success', __('The export is being prepared. You will get an email when it is ready to download.'));
    }

    public function download(Request $request, School $school, int $export): Response
    {
        $dataExport = $school->dataExports()->findOrFail($export);
        abort_unless($dataExport->isRequestedBy($request->user()), 403, __('Only the person who asked for this export can download it.'));

        return $this->exporter->download($dataExport, $school);
    }
}
