<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Dealership;
use App\Models\Vehicle;
use App\Services\AnalyticsService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Vehicles')]
class Vehicles extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    public bool $showForm = false;
    public ?int $editingId = null;

    public ?int $dealership_id = null;
    public string $registration_no = '';
    public ?string $name = null;
    public bool $is_active = true;
    public ?string $revenue_licence_expiry_date = null;
    public ?string $insurance_expiry_date = null;
    public ?int $last_service_mileage_km = null;
    public ?int $next_service_due_mileage_km = null;
    public string $search = '';

    protected function rules(): array
    {
        return [
            'dealership_id' => ['nullable', 'exists:dealerships,id'],
            'registration_no' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'registration_no')->ignore($this->editingId)],
            'name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'revenue_licence_expiry_date' => ['nullable', 'date'],
            'insurance_expiry_date' => ['nullable', 'date'],
            'last_service_mileage_km' => ['nullable', 'integer', 'min:0'],
            'next_service_due_mileage_km' => ['nullable', 'integer', 'min:0', 'gte:last_service_mileage_km'],
        ];
    }

    public function create(): void
    {
        $this->reset(['editingId', 'dealership_id', 'registration_no', 'name', 'is_active', 'revenue_licence_expiry_date', 'insurance_expiry_date', 'last_service_mileage_km', 'next_service_due_mileage_km']);
        $this->is_active = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(Vehicle $vehicle): void
    {
        $this->editingId = $vehicle->id;
        $this->dealership_id = $vehicle->dealership_id;
        $this->registration_no = $vehicle->registration_no;
        $this->name = $vehicle->name;
        $this->is_active = $vehicle->is_active;
        $this->revenue_licence_expiry_date = $vehicle->revenue_licence_expiry_date?->toDateString();
        $this->insurance_expiry_date = $vehicle->insurance_expiry_date?->toDateString();
        $this->last_service_mileage_km = $vehicle->last_service_mileage_km;
        $this->next_service_due_mileage_km = $vehicle->next_service_due_mileage_km;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New vehicles save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this vehicle?');
    }

    public function save(): void
    {
        $data = $this->validate();
        Vehicle::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Vehicle updated.' : 'Vehicle created.');
        $this->reset(['editingId', 'dealership_id', 'registration_no', 'name', 'is_active', 'revenue_licence_expiry_date', 'insurance_expiry_date', 'last_service_mileage_km', 'next_service_due_mileage_km']);
    }

    public function toggleActive(Vehicle $vehicle): void
    {
        $vehicle->update(['is_active' => ! $vehicle->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        Vehicle::find($id)?->delete();
        session()->flash('status', 'Vehicle deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render(AnalyticsService $analytics)
    {
        $vehicles = Vehicle::query()
            ->with('dealership')
            ->when($this->search, fn ($q) => $q->where('registration_no', 'like', "%{$this->search}%")
                ->orWhere('name', 'like', "%{$this->search}%"))
            ->orderBy('registration_no')
            ->paginate(12);

        return view('livewire.master-data.vehicles', [
            'vehicles' => $vehicles,
            'dealerships' => Dealership::active()->orderBy('name')->get(),
            'expiring' => $analytics->vehiclesWithExpiringDocuments(),
        ]);
    }
}
