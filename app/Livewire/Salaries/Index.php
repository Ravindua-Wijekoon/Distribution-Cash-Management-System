<?php

namespace App\Livewire\Salaries;

use App\Enums\SalaryFileStatus;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\SalaryFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Salary')]
class Index extends Component
{
    use WithPagination, ConfirmsDeletion;

    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $year = null;
    public ?int $month = null;

    // Filters.
    public ?int $filterYear = null;
    public ?int $filterMonth = null;
    public string $filterStatus = '';

    protected function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => [
                'required', 'integer', 'between:1,12',
                Rule::unique('salary_files', 'month')->where(fn ($q) => $q->where('year', $this->year))->ignore($this->editingId),
            ],
        ];
    }

    public function updatingFilterYear(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMonth(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['filterYear', 'filterMonth', 'filterStatus']);
    }

    /** A closed file is locked — it must be reopened (admin) before its year/month can change or it can be deleted. */
    private function ensureEditable(SalaryFile $salary): void
    {
        abort_if($salary->status === SalaryFileStatus::Closed, 403, 'This salary file is closed and locked.');
    }

    public function create(): void
    {
        $this->reset(['editingId', 'month']);
        $this->year = now()->year;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(SalaryFile $salary): void
    {
        $this->ensureEditable($salary);
        $this->editingId = $salary->id;
        $this->year = $salary->year;
        $this->month = $salary->month;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $data = $this->validate();

        if ($this->editingId !== null) {
            $salary = SalaryFile::findOrFail($this->editingId);
            $this->ensureEditable($salary);
            $salary->update($data);
            $this->showForm = false;
            $this->reset(['editingId', 'year', 'month']);
            session()->flash('status', 'Salary file updated.');

            return;
        }

        $salary = SalaryFile::create([
            'year' => $data['year'],
            'month' => $data['month'],
            'created_by' => auth()->id(),
        ]);

        $this->redirect(route('salary.show', $salary), navigate: true);
    }

    protected function deleteModel(int $id): void
    {
        $salary = SalaryFile::findOrFail($id);
        $this->ensureEditable($salary);
        $salary->delete();
        session()->flash('status', 'Salary file deleted.');
    }

    public function render()
    {
        $salaries = SalaryFile::query()
            ->withCount('lines')
            ->withSum('lines', 'wage')
            ->withSum('lines', 'bonus')
            ->withSum('lines', 'loan_amount')
            ->when($this->filterYear, fn ($q, $v) => $q->where('year', $v))
            ->when($this->filterMonth, fn ($q, $v) => $q->where('month', $v))
            ->when($this->filterStatus, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(15);

        return view('livewire.salaries.index', [
            'salaries' => $salaries,
        ]);
    }
}
