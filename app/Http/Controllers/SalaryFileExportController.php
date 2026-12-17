<?php

namespace App\Http\Controllers;

use App\Models\SalaryFile;
use Barryvdh\DomPDF\Facade\Pdf;

class SalaryFileExportController extends Controller
{
    public function __invoke(SalaryFile $salaryFile)
    {
        $salaryFile->load('lines.employee');

        $totals = [
            'wage' => (float) $salaryFile->lines->sum('wage'),
            'bonus' => (float) $salaryFile->lines->sum('bonus'),
            'loan' => (float) $salaryFile->lines->sum('loan_amount'),
            'net' => (float) $salaryFile->lines->sum('net_pay'),
        ];

        $subtitleText = implode('  ·  ', [
            $salaryFile->label,
            'Status: '.$salaryFile->status->label(),
        ]);

        $pdf = Pdf::loadView('pdf.salary-file', [
            'salaryFile' => $salaryFile,
            'totals' => $totals,
            'subtitleText' => $subtitleText,
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download(sprintf('salary-%d-%02d.pdf', $salaryFile->year, $salaryFile->month));
    }
}
