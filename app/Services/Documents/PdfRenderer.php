<?php

namespace App\Services\Documents;

use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blade view → PDF download. mPDF shapes Devanagari correctly (names in Nepali, नेपाली subjects),
 * which simpler HTML-to-PDF libraries cannot.
 */
class PdfRenderer
{
    public function download(string $view, array $data, string $filename): Response
    {
        $dir = storage_path('framework/cache/mpdf');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdf = new Mpdf([
            'tempDir' => $dir,
            'format' => 'A4',
            'margin_top' => 12,
            'margin_bottom' => 14,
            'margin_left' => 12,
            'margin_right' => 12,
            'default_font' => 'freesans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $pdf->SetTitle($filename);
        $pdf->WriteHTML(view($view, $data)->render());

        return response($pdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
