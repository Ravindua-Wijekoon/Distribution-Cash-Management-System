<?php

namespace App\Livewire\CashForms;

use App\Models\CashForm;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Cash forms')]
class Index extends Component
{
    use WithPagination;

    public ?int $dealership_id = null;
    public ?int $route_id = null;
    public string $status = '';
    public string $date_from = '';
    public string $date_to = '';

    public function mount(): void
    {
        $this->date_from = now()->startOfMonth()->toDateString();
        $this->date_to = now()->toDateString();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['dealership_id', 'route_id', 'status']);
        $this->date_from = now()->startOfMonth()->toDateString();
        $this->date_to = now()->toDateString();
    }

    public function render()
    {
        $forms = CashForm::query()
            ->with(['dealership', 'route', 'vehicle'])
            ->withCount('lines')
            ->when($this->dealership_id, fn ($q) => $q->where('dealership_id', $this->dealership_id))
            ->when($this->route_id, fn ($q) => $q->where('route_id', $this->route_id))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->date_from, fn ($q) => $q->whereDate('form_date', '>=', $this->date_from))
            ->when($this->date_to, fn ($q) => $q->whereDate('form_date', '<=', $this->date_to))
            ->orderByDesc('form_date')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.cash-forms.index', [
            'forms' => $forms,
            'dealerships' => Dealership::orderBy('name')->get(),
            'routes' => RouteModel::orderBy('name')->get(),
        ]);
    }
}
