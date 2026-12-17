<?php

namespace App\Livewire\DistributionExpenses;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Dealership;
use App\Models\DistributionExpense;
use App\Models\DistributionExpenseType;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Distribution Expenses')]
class Index extends Component
{
    use WithPagination, WithFileUploads, ConfirmsAction, ConfirmsDeletion;

    public ?int $dealership_id = null;
    public ?int $distribution_expense_type_id = null;
    public string $amount = '';
    public string $expense_date = '';
    public ?string $notes = null;
    public $document;

    // Filters the log below.
    public ?int $filter_dealership_id = null;
    public ?int $filter_distribution_expense_type_id = null;
    public string $filter_date_from = '';
    public string $filter_date_to = '';

    // Edit modal.
    public ?int $editingId = null;
    public ?int $edit_dealership_id = null;
    public ?int $edit_distribution_expense_type_id = null;
    public string $edit_amount = '';
    public string $edit_expense_date = '';
    public ?string $edit_notes = null;
    public $edit_document;

    public function mount(): void
    {
        $this->expense_date = now()->toDateString();
        $this->filter_date_from = now()->startOfMonth()->toDateString();
        $this->filter_date_to = now()->toDateString();
    }

    public function updatingFilterDealershipId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDistributionExpenseTypeId(): void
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

    protected function rules(): array
    {
        return [
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'distribution_expense_type_id' => ['required', 'exists:distribution_expense_types,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function recordExpense(): void
    {
        $data = $this->validate();

        $documentPath = null;
        $documentOriginalName = null;

        if ($this->document) {
            $documentPath = $this->document->store('distribution-expenses', 'uploads');
            $documentOriginalName = $this->document->getClientOriginalName();
        }

        DistributionExpense::create([
            'dealership_id' => $data['dealership_id'],
            'distribution_expense_type_id' => $data['distribution_expense_type_id'],
            'amount' => Money::round((float) $data['amount']),
            'expense_date' => $data['expense_date'],
            'document_path' => $documentPath,
            'document_original_name' => $documentOriginalName,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        session()->flash('status', 'Expense recorded.');
        // Keep the dealership and expense type selected — expenses are often entered a few at a time for the same dealership/type.
        $this->reset(['amount', 'notes', 'document']);
        $this->expense_date = now()->toDateString();
        $this->resetValidation();
        $this->resetPage();
    }

    protected function editRules(): array
    {
        return [
            'edit_dealership_id' => ['required', 'exists:dealerships,id'],
            'edit_distribution_expense_type_id' => ['required', 'exists:distribution_expense_types,id'],
            'edit_amount' => ['required', 'numeric', 'gt:0'],
            'edit_expense_date' => ['required', 'date'],
            'edit_notes' => ['nullable', 'string', 'max:255'],
            'edit_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function openEdit(int $expenseId): void
    {
        $expense = DistributionExpense::findOrFail($expenseId);

        $this->editingId = $expense->id;
        $this->edit_dealership_id = $expense->dealership_id;
        $this->edit_distribution_expense_type_id = $expense->distribution_expense_type_id;
        $this->edit_amount = (string) $expense->amount;
        $this->edit_expense_date = $expense->expense_date->toDateString();
        $this->edit_notes = $expense->notes;
        $this->edit_document = null;
        $this->resetValidation();
    }

    public function closeEdit(): void
    {
        $this->editingId = null;
        $this->edit_document = null;
    }

    public function updateExpense(): void
    {
        $data = $this->validate($this->editRules());
        $expense = DistributionExpense::findOrFail($this->editingId);

        $update = [
            'dealership_id' => $data['edit_dealership_id'],
            'distribution_expense_type_id' => $data['edit_distribution_expense_type_id'],
            'amount' => Money::round((float) $data['edit_amount']),
            'expense_date' => $data['edit_expense_date'],
            'notes' => $data['edit_notes'] ?? null,
        ];

        if ($this->edit_document) {
            if ($expense->document_path) {
                Storage::disk('uploads')->delete($expense->document_path);
            }
            $update['document_path'] = $this->edit_document->store('distribution-expenses', 'uploads');
            $update['document_original_name'] = $this->edit_document->getClientOriginalName();
        }

        $expense->update($update);

        session()->flash('status', 'Expense updated.');
        $this->closeEdit();
    }

    protected function deleteModel(int $id): void
    {
        $expense = DistributionExpense::find($id);
        if (! $expense) {
            return;
        }

        if ($expense->document_path) {
            Storage::disk('uploads')->delete($expense->document_path);
        }

        $expense->delete();
        session()->flash('status', 'Expense deleted.');
    }

    public function render()
    {
        $query = DistributionExpense::query()
            ->when($this->filter_dealership_id, fn ($q, $v) => $q->where('dealership_id', $v))
            ->when($this->filter_distribution_expense_type_id, fn ($q, $v) => $q->where('distribution_expense_type_id', $v))
            ->when($this->filter_date_from, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($this->filter_date_to, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v));

        return view('livewire.distribution-expenses.index', [
            'dealerships' => Dealership::active()->orderBy('name')->get(),
            'expenseTypes' => DistributionExpenseType::active()->orderBy('name')->get(),
            // Filter dropdown includes deleted types too, so old expenses recorded
            // against a since-removed type can still be filtered/found.
            'filterExpenseTypes' => DistributionExpenseType::withTrashed()->orderBy('name')->get(),
            'filteredTotal' => Money::round((float) (clone $query)->sum('amount')),
            'expenses' => $query->with(['dealership', 'distributionExpenseType', 'recordedBy'])
                ->latest('expense_date')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
