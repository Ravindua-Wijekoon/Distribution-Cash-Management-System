<?php

namespace App\Livewire;

use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Services\AnalyticsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public ?int $dealership_id = null;
    public ?int $route_id = null;
    public string $from = '';
    public string $to = '';

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function clearFilters(): void
    {
        $this->reset(['dealership_id', 'route_id']);
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function render(AnalyticsService $analytics)
    {
        $filters = array_filter([
            'dealership_id' => $this->dealership_id,
            'route_id' => $this->route_id,
            'from' => $this->from ?: null,
            'to' => $this->to ?: null,
        ], fn ($v) => $v !== null);

        return view('livewire.dashboard', [
            'summary' => $analytics->operationalSummary($filters),
            'split' => $analytics->paymentSplit($filters),
            'cheques' => $analytics->chequePipeline($filters),
            'purchaseChequesDueSoon' => $analytics->purchaseChequesDueSoon(),
            'vehicleExpiries' => $analytics->vehiclesWithExpiringDocuments(),
            'receivables' => $analytics->receivables($filters),
            'graceExceeded' => $analytics->creditGracePeriodExceeded($filters),
            'cancellations' => $analytics->cancellations($filters),
            'distributionExpenses' => $analytics->distributionExpensesReport($filters),
            'taxPayments' => $analytics->taxPaymentsReport($filters),
            'dealerships' => Dealership::orderBy('name')->get(),
            'routes' => RouteModel::orderBy('name')->get(),
        ]);
    }
}
