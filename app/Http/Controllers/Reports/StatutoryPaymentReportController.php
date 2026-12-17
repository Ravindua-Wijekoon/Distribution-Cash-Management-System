<?php

namespace App\Http\Controllers\Reports;

use App\Enums\StatutoryPaymentType;
use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class StatutoryPaymentReportController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics)
    {
        $type = $request->filled('type') ? StatutoryPaymentType::tryFrom($request->input('type')) : null;

        $filters = array_filter([
            'type' => $type?->value,
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ]);

        $subtitleParts = array_filter([
            'Type: '.($type?->label() ?? 'All'),
            ($filters['from'] ?? null) || ($filters['to'] ?? null)
                ? 'Period: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…')
                : 'Period: all time',
        ]);

        $pdf = Pdf::loadView('pdf.reports.statutory-payments', [
            'report' => $analytics->statutoryPaymentsReport($filters),
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('epf-etf-report-'.now()->format('Ymd-His').'.pdf');
    }
}
