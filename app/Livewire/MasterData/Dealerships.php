<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Dealership;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Dealerships')]
class Dealerships extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $code = '';
    public string $grace_period_days = '0';
    public bool $is_active = true;
    public string $search = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('dealerships', 'code')->ignore($this->editingId)],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:365'],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'code', 'grace_period_days', 'is_active']);
        $this->grace_period_days = '0';
        $this->is_active = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(Dealership $dealership): void
    {
        $this->editingId = $dealership->id;
        $this->name = $dealership->name;
        $this->code = $dealership->code;
        $this->grace_period_days = (string) $dealership->grace_period_days;
        $this->is_active = $dealership->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New dealerships save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this dealership?');
    }

    public function save(): void
    {
        $data = $this->validate();

        Dealership::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Dealership updated.' : 'Dealership created.');
        $this->reset(['editingId', 'name', 'code', 'grace_period_days', 'is_active']);
    }

    public function toggleActive(Dealership $dealership): void
    {
        $dealership->update(['is_active' => ! $dealership->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        Dealership::find($id)?->delete();
        session()->flash('status', 'Dealership deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $dealerships = Dealership::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%"))
            ->withCount(['routes', 'cashForms'])
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.master-data.dealerships', compact('dealerships'));
    }
}
