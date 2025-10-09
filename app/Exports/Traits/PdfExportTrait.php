<?php

namespace App\Exports\Traits;

use Barryvdh\DomPDF\Facade\Pdf;

trait PdfExportTrait
{
    public function exportToPdf($reportData, $reportType, $fileName)
    {
        $pdf = Pdf::loadView('exports.expense-report', [
            'reportData' => $reportData,
            'reportType' => $reportType,
            'fileName' => $fileName
        ]);

        // Set paper size and orientation
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'isPhpEnabled' => true,
            'dpi' => 150,
            'defaultFont' => 'sans-serif',
            'chroot' => public_path(),
            'fontHeightRatio' => 0.9,
            'enable_css_float' => true,
            'enable_html5_parser' => true
        ]);

        return $pdf->download($fileName . '.pdf');
    }
}