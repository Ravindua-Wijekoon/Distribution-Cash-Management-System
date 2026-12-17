<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\TaxType;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TaxPaymentReportController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics)
    {
        $taxType = $request->filled('tax_type_id') ? TaxType::find($request->integer('tax_type_id')) : null;

        $filters = array_filter([
            'tax_type_id' => $taxType?->id,
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ]);

        $subtitleParts = array_filter([
            'Tax type: '.($taxType?->name ?? 'All'),
            ($filters['from'] ?? null) || ($filters['to'] ?? null)
                ? 'Period: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…')
                : 'Period: all time',
        ]);

        $pdf = Pdf::loadView('pdf.reports.tax-payments', [
            'report' => $analytics->taxPaymentsReport($filters),
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('tax-payments-report-'.now()->format('Ymd-His').'.pdf');
    }
}
