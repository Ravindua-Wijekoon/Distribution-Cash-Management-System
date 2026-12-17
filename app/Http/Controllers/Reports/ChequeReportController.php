<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Dealership;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ChequeReportController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics)
    {
        $dealershipIds = array_filter((array) $request->input('dealership_ids', []));
        $dealerships = $dealershipIds ? Dealership::whereIn('id', $dealershipIds)->orderBy('name')->get() : collect();

        $filters = [
            'dealership_ids' => $dealershipIds,
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ];

        $subtitleParts = array_filter([
            'Dealership: '.($dealerships->isNotEmpty() ? $dealerships->pluck('name')->implode(', ') : 'All'),
            ($filters['from'] ?? null) || ($filters['to'] ?? null)
                ? 'Received: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…')
                : 'Received: all time',
        ]);

        $report = $analytics->chequesReceivedReport($filters);

        $pdf = Pdf::loadView('pdf.reports.cheque-report', [
            'report' => $report,
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('cheque-report-'.now()->format('Ymd-His').'.pdf');
    }
}
