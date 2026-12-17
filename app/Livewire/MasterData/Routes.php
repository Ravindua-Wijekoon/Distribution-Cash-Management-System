<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Routes')]
class Routes extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    public bool $showForm = false;
    public ?int $editingId = null;

    public ?int $dealership_id = null;
    public string $name = '';
    public ?string $code = null;
    public bool $is_active = true;
    public string $search = '';

    protected function rules(): array
    {
        return [
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->reset(['editingId', 'dealership_id', 'name', 'code', 'is_active']);
        $this->is_active = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(RouteModel $route): void
    {
        $this->editingId = $route->id;
        $this->dealership_id = $route->dealership_id;
        $this->name = $route->name;
        $this->code = $route->code;
        $this->is_active = $route->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New routes save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this route?');
    }

    public function save(): void
    {
        $data = $this->validate();
        RouteModel::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Route updated.' : 'Route created.');
        $this->reset(['editingId', 'dealership_id', 'name', 'code', 'is_active']);
    }

    public function toggleActive(RouteModel $route): void
    {
        $route->update(['is_active' => ! $route->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        RouteModel::find($id)?->delete();
        session()->flash('status', 'Route deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $routes = RouteModel::query()
            ->with('dealership')
            ->withCount(['shops', 'cashForms'])
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.master-data.routes', [
            'routes' => $routes,
            'dealerships' => Dealership::active()->orderBy('name')->get(),
        ]);
    }
}
