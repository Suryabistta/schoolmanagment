<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Services\SchoolManagement\Roster;
use App\Services\SchoolManagement\StudentImporter;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bulk admission from a CSV file (school admins only, via the "manage-students" route gate). */
class StudentImportController extends Controller
{
    public function create(Request $request, Roster $roster): View|StreamedResponse
    {
        if ($request->boolean('template')) {
            return Csv::download('students-import-template.csv', StudentImporter::COLUMNS, fn (callable $write) => $write(StudentImporter::templateRow()));
        }

        return view('admin.school.students.import', [
            'years' => AcademicYear::latestFirst()->pluck('name', 'id')->all(),
            'currentYearId' => $roster->currentYear()?->id,
            'columns' => StudentImporter::COLUMNS,
        ]);
    }

    public function store(Request $request, StudentImporter $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel'],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', current_school()->id)],
        ], ['file.mimes' => __('Upload a .csv file (in Excel: File → Save As → CSV UTF-8).')]);

        $year = $request->filled('academic_year_id') ? AcademicYear::findOrFail($request->integer('academic_year_id')) : null;
        $result = $importer->import($request->file('file')->getRealPath(), $year);

        if ($result['errors']) {
            return back()->withInput()->with('error', __('Nothing was imported. Fix the rows below and upload the file again.'))
                ->with('import_errors', $result['errors']);
        }

        return redirect()->route('admin.students.index', $year ? ['year' => $year->id] : [])
            ->with('success', __('Imported :count students.', ['count' => $result['imported']]));
    }
}
