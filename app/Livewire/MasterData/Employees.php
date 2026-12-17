<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Employee;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Employees')]
class Employees extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $eid = '';
    public string $employee_type = '';
    public bool $is_active = true;

    // Filters the list below.
    public string $filter_employee_type = '';
    public string $search = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'eid' => ['required', 'string', 'max:50', Rule::unique('employees', 'eid')->ignore($this->editingId)],
            'employee_type' => ['required', 'in:epf,non_epf'],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'eid', 'employee_type', 'is_active']);
        $this->is_active = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(Employee $employee): void
    {
        $this->editingId = $employee->id;
        $this->name = $employee->name;
        $this->eid = $employee->eid;
        $this->employee_type = $employee->employee_type->value;
        $this->is_active = $employee->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New employees save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this employee?');
    }

    public function save(): void
    {
        $data = $this->validate();

        Employee::updateOrCreate(['id' => $this->editingId], $data);

        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Employee updated.' : 'Employee created.');
        $this->reset(['editingId', 'name', 'eid', 'employee_type', 'is_active']);
    }

    public function toggleActive(Employee $employee): void
    {
        $employee->update(['is_active' => ! $employee->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        Employee::find($id)?->delete();
        session()->flash('status', 'Employee deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterEmployeeType(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $employees = Employee::query()
            ->when($this->filter_employee_type, fn ($q, $v) => $q->where('employee_type', $v))
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('eid', 'like', "%{$this->search}%");
            }))
            ->orderBy('name')
            ->paginate(12);

        return view('livewire.master-data.employees', [
            'employees' => $employees,
        ]);
    }
}
