<?php

namespace App\Livewire\Reports;

use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\TaxType;
use App\Models\Vehicle;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Reports')]
class Index extends Component
{
    // Collection summary filters.
    public ?int $cs_dealership_id = null;
    public ?int $cs_route_id = null;
    public string $cs_from = '';
    public string $cs_to = '';

    // Credit report filters. from/to are optional — left blank, the report
    // stays the default "total owed right now" read; set, it scopes to
    // bills issued in that window instead.
    public ?int $cr_dealership_id = null;
    public ?int $cr_route_id = null;
    public string $cr_from = '';
    public string $cr_to = '';

    // Cheque report filters.
    public ?int $chq_dealership_id = null;
    public string $chq_from = '';
    public string $chq_to = '';

    // Purchasing report filters.
    public ?int $pur_dealership_id = null;
    public string $pur_from = '';
    public string $pur_to = '';

    // Vehicle expenses report filters.
    public ?int $ve_vehicle_id = null;
    public string $ve_from = '';
    public string $ve_to = '';

    // Company claims report filters.
    public ?int $cl_dealership_id = null;
    public string $cl_from = '';
    public string $cl_to = '';

    // EPF/ETF payments report filters.
    public string $sp_type = '';
    public string $sp_from = '';
    public string $sp_to = '';

    // Tax payments report filters.
    public ?int $tp_tax_type_id = null;
    public string $tp_from = '';
    public string $tp_to = '';

    // Distribution expenses report filters.
    public ?int $de_dealership_id = null;
    public string $de_from = '';
    public string $de_to = '';

    public function mount(): void
    {
        $this->cs_from = now()->startOfMonth()->toDateString();
        $this->cs_to = now()->toDateString();
        $this->chq_from = now()->startOfMonth()->toDateString();
        $this->chq_to = now()->toDateString();
        $this->pur_from = now()->startOfMonth()->toDateString();
        $this->pur_to = now()->toDateString();
        $this->ve_from = now()->startOfMonth()->toDateString();
        $this->ve_to = now()->toDateString();
        $this->cl_from = now()->startOfMonth()->toDateString();
        $this->cl_to = now()->toDateString();
        $this->sp_from = now()->startOfMonth()->toDateString();
        $this->sp_to = now()->toDateString();
        $this->tp_from = now()->startOfMonth()->toDateString();
        $this->tp_to = now()->toDateString();
        $this->de_from = now()->startOfMonth()->toDateString();
        $this->de_to = now()->toDateString();
    }

    public function updatedCsDealershipId(): void
    {
        $this->cs_route_id = null;
    }

    public function updatedCrDealershipId(): void
    {
        $this->cr_route_id = null;
    }

    public function render()
    {
        return view('livewire.reports.index', [
            'dealerships' => Dealership::orderBy('name')->get(),
            'csRoutes' => $this->cs_dealership_id
                ? RouteModel::where('dealership_id', $this->cs_dealership_id)->orderBy('name')->get()
                : collect(),
            'crRoutes' => $this->cr_dealership_id
                ? RouteModel::where('dealership_id', $this->cr_dealership_id)->orderBy('name')->get()
                : collect(),
            'vehicles' => Vehicle::orderBy('registration_no')->get(),
            'taxTypes' => TaxType::active()->orderBy('name')->get(),
        ]);
    }
}
