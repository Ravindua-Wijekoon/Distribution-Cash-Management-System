<?php

namespace App\Livewire\VehicleExpenses;

use App\Livewire\Concerns\ConfirmsAction;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Vehicle Expenses')]
class Index extends Component
{
    use WithPagination, ConfirmsAction;

    public ?int $vehicle_id = null;
    public string $category = 'fuel';
    public string $amount = '';
    public string $expense_date = '';
    public ?string $notes = null;

    // Filters the log below — independent of the vehicle picked in the add-expense form above.
    public ?int $filter_vehicle_id = null;
    public string $filter_date_from = '';
    public string $filter_date_to = '';

    // Edit modal.
    public ?int $editingId = null;
    public ?int $edit_vehicle_id = null;
    public string $edit_category = 'fuel';
    public string $edit_amount = '';
    public string $edit_expense_date = '';
    public ?string $edit_notes = null;

    public function mount(): void
    {
        $this->expense_date = now()->toDateString();
        $this->filter_date_from = now()->startOfMonth()->toDateString();
        $this->filter_date_to = now()->toDateString();
    }

    public function updatingFilterVehicleId(): void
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
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'category' => ['required', 'in:fuel,repair,maintenance,insurance,other'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function recordExpense(): void
    {
        $data = $this->validate();

        VehicleExpense::create([
            'vehicle_id' => $data['vehicle_id'],
            'category' => $data['category'],
            'amount' => Money::round((float) $data['amount']),
            'expense_date' => $data['expense_date'],
            'notes' => $data['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        session()->flash('status', 'Expense recorded.');
        // Keep the vehicle selected — expenses are often entered a few at a time for the same lorry.
        $this->reset(['amount', 'notes']);
        $this->category = 'fuel';
        $this->expense_date = now()->toDateString();
        $this->resetValidation();
        $this->resetPage();
    }

    protected function editRules(): array
    {
        return [
            'edit_vehicle_id' => ['required', 'exists:vehicles,id'],
            'edit_category' => ['required', 'in:fuel,repair,maintenance,insurance,other'],
            'edit_amount' => ['required', 'numeric', 'gt:0'],
            'edit_expense_date' => ['required', 'date'],
            'edit_notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function openEdit(int $expenseId): void
    {
        $expense = VehicleExpense::findOrFail($expenseId);

        $this->editingId = $expense->id;
        $this->edit_vehicle_id = $expense->vehicle_id;
        $this->edit_category = $expense->category->value;
        $this->edit_amount = (string) $expense->amount;
        $this->edit_expense_date = $expense->expense_date->toDateString();
        $this->edit_notes = $expense->notes;
        $this->resetValidation();
    }

    public function closeEdit(): void
    {
        $this->editingId = null;
    }

    public function updateExpense(): void
    {
        $data = $this->validate($this->editRules());

        VehicleExpense::whereKey($this->editingId)->update([
            'vehicle_id' => $data['edit_vehicle_id'],
            'category' => $data['edit_category'],
            'amount' => Money::round((float) $data['edit_amount']),
            'expense_date' => $data['edit_expense_date'],
            'notes' => $data['edit_notes'] ?? null,
        ]);

        session()->flash('status', 'Expense updated.');
        $this->closeEdit();
    }

    public function render()
    {
        $query = VehicleExpense::query()
            ->when($this->filter_vehicle_id, fn ($q, $v) => $q->where('vehicle_id', $v))
            ->when($this->filter_date_from, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($this->filter_date_to, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v));

        return view('livewire.vehicle-expenses.index', [
            'vehicles' => Vehicle::active()->orderBy('registration_no')->get(),
            'filteredTotal' => Money::round((float) (clone $query)->sum('amount')),
            'expenses' => $query->with(['vehicle', 'recordedBy'])
                ->latest('expense_date')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
