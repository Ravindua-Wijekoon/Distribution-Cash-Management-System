<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Dealership;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class DistributionExpenseReportController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics)
    {
        $dealership = $request->filled('dealership_id') ? Dealership::find($request->integer('dealership_id')) : null;

        $filters = array_filter([
            'dealership_id' => $dealership?->id,
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ]);

        $subtitleParts = array_filter([
            'Dealership: '.($dealership?->name ?? 'All'),
            ($filters['from'] ?? null) || ($filters['to'] ?? null)
                ? 'Period: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…')
                : 'Period: all time',
        ]);

        $pdf = Pdf::loadView('pdf.reports.distribution-expenses', [
            'report' => $analytics->distributionExpensesReport($filters),
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('distribution-expenses-report-'.now()->format('Ymd-His').'.pdf');
    }
}
