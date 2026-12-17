<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\TaxType;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Tax Types')]
class TaxTypes extends Component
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
            'name' => ['required', 'string', 'max:255', Rule::unique('tax_types', 'name')->ignore($this->editingId)],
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

    public function edit(TaxType $taxType): void
    {
        $this->editingId = $taxType->id;
        $this->name = $taxType->name;
        $this->is_active = $taxType->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New tax types save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this tax type?');
    }

    public function save(): void
    {
        $data = $this->validate();

        TaxType::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Tax type updated.' : 'Tax type created.');
        $this->reset(['editingId', 'name', 'is_active']);
    }

    public function toggleActive(TaxType $taxType): void
    {
        $taxType->update(['is_active' => ! $taxType->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        TaxType::find($id)?->delete();
        session()->flash('status', 'Tax type deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $taxTypes = TaxType::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.master-data.tax-types', compact('taxTypes'));
    }
}
