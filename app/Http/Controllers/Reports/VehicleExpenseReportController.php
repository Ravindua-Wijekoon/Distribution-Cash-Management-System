<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class VehicleExpenseReportController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics)
    {
        $vehicle = $request->filled('vehicle_id') ? Vehicle::find($request->integer('vehicle_id')) : null;

        $filters = array_filter([
            'vehicle_id' => $vehicle?->id,
            'from' => $request->input('from') ?: null,
            'to' => $request->input('to') ?: null,
        ]);

        $subtitleParts = array_filter([
            'Vehicle: '.($vehicle?->registration_no ?? 'All'),
            ($filters['from'] ?? null) || ($filters['to'] ?? null)
                ? 'Period: '.($filters['from'] ?? '…').' to '.($filters['to'] ?? '…')
                : 'Period: all time',
        ]);

        $pdf = Pdf::loadView('pdf.reports.vehicle-expenses', [
            'summary' => $analytics->vehicleExpensesByVehicle($filters),
            'subtitleText' => implode('  ·  ', $subtitleParts),
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('vehicle-expenses-'.now()->format('Ymd-His').'.pdf');
    }
}
