<?php

namespace App\Livewire\Claims;

use App\Enums\ClaimFormStatus;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\ClaimForm;
use App\Models\Dealership;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Claims')]
class Index extends Component
{
    use WithPagination, ConfirmsDeletion;

    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $dealership_id = null;
    public string $date_from = '';
    public string $date_to = '';

    // Filters.
    public ?int $filterDealershipId = null;
    public string $filterStatus = '';
    public string $filterDateFrom = '';
    public string $filterDateTo = '';

    protected function rules(): array
    {
        return [
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }

    public function updatingFilterDealershipId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDateTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['filterDealershipId', 'filterStatus', 'filterDateFrom', 'filterDateTo']);
    }

    /** A closed file is locked — it must be reopened (admin) before its date range can change or it can be deleted. */
    private function ensureEditable(ClaimForm $claim): void
    {
        abort_unless(auth()->user()?->can('enter payments'), 403);
        abort_if($claim->status === ClaimFormStatus::Closed, 403, 'This claim file is closed and locked.');
    }

    public function create(): void
    {
        $this->reset(['editingId', 'dealership_id', 'date_from', 'date_to']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(ClaimForm $claim): void
    {
        $this->ensureEditable($claim);

        $this->editingId = $claim->id;
        $this->dealership_id = $claim->dealership_id;
        $this->date_from = $claim->date_from->toDateString();
        $this->date_to = $claim->date_to->toDateString();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId !== null) {
            $claim = ClaimForm::findOrFail($this->editingId);
            $this->ensureEditable($claim);
            $claim->update($data);
            $this->showForm = false;
            $this->reset(['editingId', 'dealership_id', 'date_from', 'date_to']);
            session()->flash('status', 'Claim file updated.');

            return;
        }

        $claim = ClaimForm::create([
            'dealership_id' => $data['dealership_id'],
            'date_from' => $data['date_from'],
            'date_to' => $data['date_to'],
            'created_by' => auth()->id(),
        ]);

        $this->redirect(route('claims.show', $claim), navigate: true);
    }

    protected function deleteModel(int $id): void
    {
        $claim = ClaimForm::findOrFail($id);
        $this->ensureEditable($claim);
        $claim->delete();
        session()->flash('status', 'Claim file deleted.');
    }

    public function render()
    {
        $claims = ClaimForm::query()
            ->with('dealership')
            ->withCount('lines')
            ->withSum('lines', 'amount')
            ->withSum('lines', 'claimed_amount')
            ->when($this->filterDealershipId, fn ($q) => $q->where('dealership_id', $this->filterDealershipId))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterDateFrom, fn ($q) => $q->whereDate('date_from', '>=', $this->filterDateFrom))
            ->when($this->filterDateTo, fn ($q) => $q->whereDate('date_to', '<=', $this->filterDateTo))
            ->orderByDesc('date_from')
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.claims.index', [
            'claims' => $claims,
            'dealerships' => Dealership::active()->orderBy('name')->get(),
        ]);
    }
}
