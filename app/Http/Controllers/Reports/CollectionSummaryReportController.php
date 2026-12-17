<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CollectionSummaryReportController extends Controller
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

        $subtitleParts = array_filter([
            'Dealership: '.($dealership?->name ?? 'All'),
            $route ? 'Route: '.$route->name : null,
            ($filters['from'] ?? null) || ($filters['to'] ?? null)
                ? 'Period: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…')
                : 'Period: all time',
        ]);

        $pdf = Pdf::loadView('pdf.reports.collection-summary', [
            'summary' => $analytics->collectionSummaryByDealership($filters),
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('collection-summary-'.now()->format('Ymd-His').'.pdf');
    }
}
