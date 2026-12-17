<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\ClaimType;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Company Claims Types')]
class ClaimTypes extends Component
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
            'name' => ['required', 'string', 'max:255', Rule::unique('claim_types', 'name')->ignore($this->editingId)],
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

    public function edit(ClaimType $claimType): void
    {
        $this->editingId = $claimType->id;
        $this->name = $claimType->name;
        $this->is_active = $claimType->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New claim types save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this claim type?');
    }

    public function save(): void
    {
        $data = $this->validate();

        ClaimType::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Claim type updated.' : 'Claim type created.');
        $this->reset(['editingId', 'name', 'is_active']);
    }

    public function toggleActive(ClaimType $claimType): void
    {
        $claimType->update(['is_active' => ! $claimType->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        ClaimType::find($id)?->delete();
        session()->flash('status', 'Claim type deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $claimTypes = ClaimType::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.master-data.claim-types', compact('claimTypes'));
    }
}
