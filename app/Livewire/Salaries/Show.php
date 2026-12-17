<?php

namespace App\Livewire\Salaries;

use App\Enums\SalaryFileStatus;
use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Employee;
use App\Models\SalaryFile;
use App\Support\Money;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Salary file')]
class Show extends Component
{
    use ConfirmsDeletion, ConfirmsAction;

    public SalaryFile $salaryFile;

    /** [$lineId => ['wage' => '0.00', 'bonus' => '0.00', 'loan_amount' => '0.00']] — edited live, saved on blur. */
    public array $editableLines = [];

    public ?int $new_employee_id = null;
    public string $new_wage = '';
    public string $new_bonus = '';
    public string $new_loan_amount = '';

    public function mount(SalaryFile $salaryFile): void
    {
        $this->salaryFile = $salaryFile;
        $this->syncEditableLines();
    }

    private function syncEditableLines(): void
    {
        $this->editableLines = $this->salaryFile->lines()->get()->mapWithKeys(fn ($line) => [
            $line->id => [
                'wage' => (string) $line->wage,
                'bonus' => (string) $line->bonus,
                'loan_amount' => (string) $line->loan_amount,
            ],
        ])->all();
    }

    #[Computed]
    public function locked(): bool
    {
        return $this->salaryFile->status === SalaryFileStatus::Closed;
    }

    /** Guard every edit action: a closed salary file is read-only until reopened. */
    private function ensureEditable(): void
    {
        abort_if($this->salaryFile->status === SalaryFileStatus::Closed, 403, 'This salary file is closed and locked.');
    }

    #[Computed]
    public function availableEmployees()
    {
        $usedIds = $this->salaryFile->lines()->pluck('employee_id');

        return Employee::active()->whereNotIn('id', $usedIds)->orderBy('name')->get();
    }

    public function addLine(): void
    {
        $this->ensureEditable();

        $data = $this->validate([
            'new_employee_id' => ['required', 'exists:employees,id'],
            'new_wage' => ['required', 'numeric', 'min:0'],
            'new_bonus' => ['nullable', 'numeric', 'min:0'],
            'new_loan_amount' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'new_employee_id' => 'employee',
            'new_wage' => 'wage',
            'new_bonus' => 'bonus',
            'new_loan_amount' => 'loan amount',
        ]);

        if ($this->salaryFile->lines()->where('employee_id', $data['new_employee_id'])->exists()) {
            $this->addError('new_employee_id', 'This employee has already been added to this salary file.');

            return;
        }

        $this->salaryFile->lines()->create([
            'employee_id' => $data['new_employee_id'],
            'wage' => Money::round((float) $data['new_wage']),
            'bonus' => Money::round((float) ($data['new_bonus'] ?: 0)),
            'loan_amount' => Money::round((float) ($data['new_loan_amount'] ?: 0)),
        ]);

        $this->salaryFile->refresh();
        $this->syncEditableLines();
        $this->reset(['new_employee_id', 'new_wage', 'new_bonus', 'new_loan_amount']);
        unset($this->availableEmployees);
        session()->flash('status', 'Employee added.');
    }

    /** Fires when a row's Wage/Bonus/Loan input loses focus — saves that row instantly. */
    public function updated(string $name): void
    {
        if (str_starts_with($name, 'editableLines.')) {
            [, $lineId] = explode('.', $name);
            $this->saveLine((int) $lineId);
        }
    }

    private function saveLine(int $lineId): void
    {
        $this->ensureEditable();

        $line = $this->salaryFile->lines()->find($lineId);
        if (! $line) {
            return;
        }

        $wage = Money::round((float) ($this->editableLines[$lineId]['wage'] ?? 0));
        $bonus = Money::round((float) ($this->editableLines[$lineId]['bonus'] ?? 0));
        $loanAmount = Money::round((float) ($this->editableLines[$lineId]['loan_amount'] ?? 0));

        $line->update([
            'wage' => $wage,
            'bonus' => $bonus,
            'loan_amount' => $loanAmount,
        ]);

        $this->editableLines[$lineId] = [
            'wage' => (string) $wage,
            'bonus' => (string) $bonus,
            'loan_amount' => (string) $loanAmount,
        ];
    }

    protected function deleteModel(int $id): void
    {
        $this->ensureEditable();
        $this->salaryFile->lines()->whereKey($id)->delete();
        $this->salaryFile->refresh();
        $this->syncEditableLines();
        unset($this->availableEmployees);
        session()->flash('status', 'Employee removed from this salary file.');
    }

    #[Computed]
    public function totalWage(): float
    {
        return Money::round($this->salaryFile->lines->sum('wage'));
    }

    #[Computed]
    public function totalBonus(): float
    {
        return Money::round($this->salaryFile->lines->sum('bonus'));
    }

    #[Computed]
    public function totalLoan(): float
    {
        return Money::round($this->salaryFile->lines->sum('loan_amount'));
    }

    #[Computed]
    public function totalNet(): float
    {
        return Money::round($this->totalWage + $this->totalBonus - $this->totalLoan);
    }

    /** Step 1: confirm before closing (needs at least one employee row). */
    public function confirmClose(): void
    {
        $this->ensureEditable();

        if ($this->salaryFile->lines()->doesntExist()) {
            session()->flash('error', 'Add at least one employee before closing.');

            return;
        }

        $this->confirmAction('closeSalaryFile', [], 'Close this salary file? It will be locked from further edits.');
    }

    /** Step 2: lock the file. */
    public function closeSalaryFile(): void
    {
        $this->ensureEditable();

        if ($this->salaryFile->lines()->doesntExist()) {
            session()->flash('error', 'Add at least one employee before closing.');

            return;
        }

        $this->salaryFile->update(['status' => SalaryFileStatus::Closed, 'closed_at' => now()]);
        $this->salaryFile->refresh();
        unset($this->locked);
        session()->flash('status', 'Salary file closed and locked.');
    }

    /** Reopen a closed salary file for edits — admins only. */
    public function reopen(): void
    {
        abort_unless(auth()->user()?->can('edit reconciled forms'), 403);

        if ($this->salaryFile->status === SalaryFileStatus::Closed) {
            $this->salaryFile->update(['status' => SalaryFileStatus::Open, 'closed_at' => null]);
            $this->salaryFile->refresh();
            unset($this->locked);
            session()->flash('status', 'Salary file reopened.');
        }
    }

    public function render()
    {
        $lines = $this->salaryFile->lines()->with('employee')->orderBy('id')->get();

        return view('livewire.salaries.show', ['lines' => $lines]);
    }
}
