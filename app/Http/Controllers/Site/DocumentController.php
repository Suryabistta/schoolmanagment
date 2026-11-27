<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Admin\Payroll\PayrollController;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\ExamSchedule;
use App\Models\ExamTerm;
use App\Models\Fees\FeePayment;
use App\Models\Payroll;
use App\Models\SalaryStructure;
use App\Models\Section;
use App\Services\Documents\PdfRenderer;
use App\Services\Exams\ExamRoutine;
use App\Services\Exams\ResultService;
use App\Services\IdCards\StudentIdLink;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF downloads behind short-lived signed links (made by the portal API for a signed-in parent),
 * so the phone's browser or PDF viewer can open them without the app's token.
 */
class DocumentController extends Controller
{
    public function receipt(FeePayment $payment, PdfRenderer $pdf): Response
    {
        abort_if($payment->isCancelled(), 404);
        $payment->load(['allocations.invoice', 'student.currentEnrollment.section.schoolClass']);
        $student = $payment->student;
        $section = $student->currentEnrollment?->section;

        return $pdf->download('pdf.receipt', [
            'payment' => $payment,
            'student' => $student,
            'class' => $section ? $section->schoolClass?->name.' – '.$section->name : '–',
        ], 'receipt-'.$payment->receipt_no);
    }

    public function reportCard(Enrollment $enrollment, ExamTerm $term, ResultService $results, PdfRenderer $pdf): Response
    {
        abort_unless($term->isPublished() && $term->academic_year_id === $enrollment->academic_year_id, 404);
        $enrollment->load(['student', 'academicYear', 'section.schoolClass']);
        $result = $results->forEnrollment($enrollment, $term) ?? abort(404);

        return $pdf->download('pdf.report-card', [
            'student' => $enrollment->student,
            'enrollment' => $enrollment,
            'term' => $term,
            'result' => $result,
            'subjects' => $results->subjectsFor(Section::findOrFail($enrollment->section_id)),
        ], 'report-card-'.$enrollment->student->admission_no.'-'.str($term->name)->slug());
    }

    public function payslip(Payroll $payroll, PdfRenderer $pdf): Response
    {
        $payroll->load('staff');
        $month = PayrollController::MONTHS_BS[$payroll->month_bs] ?? "Month {$payroll->month_bs}";

        return $pdf->download('pdf.payslip', [
            'payroll' => $payroll,
            'structure' => SalaryStructure::where('staff_id', $payroll->staff_id)->first(),
            'monthName' => $month,
        ], 'payslip-'.str($payroll->staff->name)->slug().'-'.$payroll->year_bs.'-'.str_pad((string) $payroll->month_bs, 2, '0', STR_PAD_LEFT));
    }

    public function admitCard(Enrollment $enrollment, ExamTerm $term, PdfRenderer $pdf, StudentIdLink $link, ExamRoutine $routine): Response
    {
        abort_unless($term->routinePublished() && $term->academic_year_id === $enrollment->academic_year_id, 404);
        $enrollment->load(['student', 'section.schoolClass']);

        return $pdf->download('pdf.admit-card', [
            'term' => $term,
            'cards' => collect([['enrollment' => $enrollment, 'qr' => $link->url($enrollment)]]),
            // Only the papers of subjects the student takes (electives they did not choose are left out).
            'schedule' => $routine->onlyTaken(ExamSchedule::with('subject')->where('exam_term_id', $term->id)->where('school_class_id', $enrollment->school_class_id)
                ->orderBy('exam_date')->orderBy('starts_at')->get(), $enrollment),
        ], 'admit-card-'.$enrollment->student->admission_no.'-'.str($term->name)->slug());
    }
}
