<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CreditReportController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics)
    {
        $dealership = $request->filled('dealership_id') ? Dealership::find($request->integer('dealership_id')) : null;
        $route = $request->filled('route_id') ? RouteModel::find($request->integer('route_id')) : null;

        $filters = array_filter([
            'dealership_id' => $dealership?->id,
            'route_id' => $route?->id,
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ]);

        // Scoping by date range means "what's still owed from bills issued in
        // this period" rather than the report's default "total owed right
        // now" — only opt into that read when a range was actually picked.
        $scopeToDateRange = ($filters['from'] ?? null) || ($filters['to'] ?? null);

        $subtitleParts = array_filter([
            'Dealership: '.($dealership?->name ?? 'All'),
            $route ? 'Route: '.$route->name : null,
            $scopeToDateRange
                ? 'Bills dated: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…').'  ·  balance as of '.now()->format('Y-m-d')
                : 'as of '.now()->format('Y-m-d'),
        ]);

        $pdf = Pdf::loadView('pdf.reports.credit-report', [
            'receivables' => $analytics->receivables($filters, $scopeToDateRange),
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('credit-report-'.now()->format('Ymd-His').'.pdf');
    }
}
