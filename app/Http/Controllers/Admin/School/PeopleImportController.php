<?php

namespace App\Http\Controllers\Admin\School;

use App\Http\Controllers\Controller;
use App\Services\SchoolManagement\PeopleImporter;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bulk import of staff and of guardians (school admins). */
class PeopleImportController extends Controller
{
    private const FILE_RULES = ['required', 'file', 'max:2048', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel'];

    public function staffForm(Request $request): View|StreamedResponse
    {
        if ($request->boolean('template')) {
            return Csv::download('staff-import-template.csv', PeopleImporter::STAFF_COLUMNS,
                fn (callable $write) => $write(['Gita Sharma', 'Mathematics Teacher', 'Science', '9841000000', 'gita@example.com', '', '2080-04-01', 'active', '', '']));
        }

        return view('admin.school.import-people', ['type' => 'staff', 'columns' => PeopleImporter::STAFF_COLUMNS]);
    }

    public function staffStore(Request $request, PeopleImporter $importer): RedirectResponse
    {
        $request->validate(['file' => self::FILE_RULES], ['file.mimes' => __('Upload a .csv file (in Excel: File → Save As → CSV UTF-8).')]);
        $result = $importer->importStaff($request->file('file')->getRealPath());

        if ($result['errors']) {
            return back()->with('error', __('Nothing was imported. Fix the rows below and upload the file again.'))->with('import_errors', $result['errors']);
        }

        $message = __('Imported :count staff.', ['count' => $result['imported']]);
        if ($result['logins']) {
            $message .= ' '.trans_choice(':count sign-in account was made and sent its sign-in link.|:count sign-in accounts were made and sent their sign-in links.', $result['logins'], ['count' => $result['logins']]);
        }
        if ($result['not_sent']) {
            $message .= ' '.__('For :count of them no link could be sent: open Users and send it again.', ['count' => $result['not_sent']]);
        }

        return redirect()->route('admin.staff.index')->with('success', $message);
    }

    public function guardiansForm(Request $request): View|StreamedResponse
    {
        if ($request->boolean('template')) {
            return Csv::download('guardians-import-template.csv', PeopleImporter::GUARDIAN_COLUMNS,
                fn (callable $write) => $write(['2083-0001', 'Ram Bahadur Sharma', 'father', '9801234567', '', 'Farmer', 'yes']));
        }

        return view('admin.school.import-people', ['type' => 'guardians', 'columns' => PeopleImporter::GUARDIAN_COLUMNS]);
    }

    public function guardiansStore(Request $request, PeopleImporter $importer): RedirectResponse|StreamedResponse
    {
        $request->validate(['file' => self::FILE_RULES, 'give_app_access' => ['boolean']], ['file.mimes' => __('Upload a .csv file (in Excel: File → Save As → CSV UTF-8).')]);
        $result = $importer->importGuardians($request->file('file')->getRealPath(), $request->boolean('give_app_access'));

        if ($result['errors']) {
            return back()->with('error', __('Nothing was imported. Fix the rows below and upload the file again.'))->with('import_errors', $result['errors']);
        }
        if ($result['pins'] !== []) {
            // The only time these PINs exist in readable form: hand them straight to the admin.
            return Csv::download('parent-app-pins-'.now()->format('Ymd-His').'.csv', ['name', 'phone', 'pin'],
                fn (callable $write) => collect($result['pins'])->each(fn ($p) => $write([$p['name'], $p['phone'], $p['pin']])));
        }

        return redirect()->route('admin.students.index')->with('success', __('Imported :count guardian links.', ['count' => $result['imported']]));
    }
}
