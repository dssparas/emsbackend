<?php

namespace App\Exports\Traits;

use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ExpenseReportExport;

trait ExcelExportTrait
{
    public function exportToExcel($reportData, $fileName)
    {
        return Excel::download(new ExpenseReportExport($reportData), $fileName . '.xlsx');
    }
}