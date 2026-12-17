<?php

namespace App\Livewire\StatutoryPayments;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\StatutoryPayment;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('EPF & ETF Payments')]
class Index extends Component
{
    use WithPagination, WithFileUploads, ConfirmsAction, ConfirmsDeletion;

    public string $type = 'epf';
    public string $amount = '';
    public string $payment_date = '';
    public ?string $notes = null;
    public $document;

    // Filters the log below.
    public string $filter_type = '';
    public string $filter_date_from = '';
    public string $filter_date_to = '';

    // Edit modal.
    public ?int $editingId = null;
    public string $edit_type = 'epf';
    public string $edit_amount = '';
    public string $edit_payment_date = '';
    public ?string $edit_notes = null;
    public $edit_document;

    public function mount(): void
    {
        $this->payment_date = now()->toDateString();
        $this->filter_date_from = now()->startOfMonth()->toDateString();
        $this->filter_date_to = now()->toDateString();
    }

    public function updatingFilterType(): void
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
            'type' => ['required', 'in:epf,etf'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function recordPayment(): void
    {
        $data = $this->validate();

        $documentPath = null;
        $documentOriginalName = null;

        if ($this->document) {
            $documentPath = $this->document->store('statutory-payments', 'uploads');
            $documentOriginalName = $this->document->getClientOriginalName();
        }

        StatutoryPayment::create([
            'type' => $data['type'],
            'amount' => Money::round((float) $data['amount']),
            'payment_date' => $data['payment_date'],
            'document_path' => $documentPath,
            'document_original_name' => $documentOriginalName,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        session()->flash('status', 'Payment recorded.');
        $this->reset(['amount', 'notes', 'document']);
        $this->type = 'epf';
        $this->payment_date = now()->toDateString();
        $this->resetValidation();
        $this->resetPage();
    }

    protected function editRules(): array
    {
        return [
            'edit_type' => ['required', 'in:epf,etf'],
            'edit_amount' => ['required', 'numeric', 'gt:0'],
            'edit_payment_date' => ['required', 'date'],
            'edit_notes' => ['nullable', 'string', 'max:255'],
            'edit_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function openEdit(int $paymentId): void
    {
        $payment = StatutoryPayment::findOrFail($paymentId);

        $this->editingId = $payment->id;
        $this->edit_type = $payment->type->value;
        $this->edit_amount = (string) $payment->amount;
        $this->edit_payment_date = $payment->payment_date->toDateString();
        $this->edit_notes = $payment->notes;
        $this->edit_document = null;
        $this->resetValidation();
    }

    public function closeEdit(): void
    {
        $this->editingId = null;
        $this->edit_document = null;
    }

    public function updatePayment(): void
    {
        $data = $this->validate($this->editRules());
        $payment = StatutoryPayment::findOrFail($this->editingId);

        $update = [
            'type' => $data['edit_type'],
            'amount' => Money::round((float) $data['edit_amount']),
            'payment_date' => $data['edit_payment_date'],
            'notes' => $data['edit_notes'] ?? null,
        ];

        if ($this->edit_document) {
            if ($payment->document_path) {
                Storage::disk('uploads')->delete($payment->document_path);
            }
            $update['document_path'] = $this->edit_document->store('statutory-payments', 'uploads');
            $update['document_original_name'] = $this->edit_document->getClientOriginalName();
        }

        $payment->update($update);

        session()->flash('status', 'Payment updated.');
        $this->closeEdit();
    }

    protected function deleteModel(int $id): void
    {
        $payment = StatutoryPayment::find($id);
        if (! $payment) {
            return;
        }

        if ($payment->document_path) {
            Storage::disk('uploads')->delete($payment->document_path);
        }

        $payment->delete();
        session()->flash('status', 'Payment deleted.');
    }

    public function render()
    {
        $query = StatutoryPayment::query()
            ->when($this->filter_type, fn ($q, $v) => $q->where('type', $v))
            ->when($this->filter_date_from, fn ($q, $v) => $q->whereDate('payment_date', '>=', $v))
            ->when($this->filter_date_to, fn ($q, $v) => $q->whereDate('payment_date', '<=', $v));

        return view('livewire.statutory-payments.index', [
            'filteredTotal' => Money::round((float) (clone $query)->sum('amount')),
            'payments' => $query->with('recordedBy')
                ->latest('payment_date')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
