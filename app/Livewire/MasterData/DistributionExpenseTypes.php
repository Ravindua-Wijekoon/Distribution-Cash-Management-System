<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\DistributionExpenseType;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Expense Types')]
class DistributionExpenseTypes extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public bool $is_active = true;
    public string $search = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('distribution_expense_types', 'name')->ignore($this->editingId)],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'is_active']);
        $this->is_active = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(DistributionExpenseType $distributionExpenseType): void
    {
        $this->editingId = $distributionExpenseType->id;
        $this->name = $distributionExpenseType->name;
        $this->is_active = $distributionExpenseType->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New expense types save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this expense type?');
    }

    public function save(): void
    {
        $data = $this->validate();

        DistributionExpenseType::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Expense type updated.' : 'Expense type created.');
        $this->reset(['editingId', 'name', 'is_active']);
    }

    public function toggleActive(DistributionExpenseType $distributionExpenseType): void
    {
        $distributionExpenseType->update(['is_active' => ! $distributionExpenseType->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        DistributionExpenseType::find($id)?->delete();
        session()->flash('status', 'Expense type deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $distributionExpenseTypes = DistributionExpenseType::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.master-data.distribution-expense-types', compact('distributionExpenseTypes'));
    }
}
