<?php

namespace App\Livewire\TaxPayments;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\TaxPayment;
use App\Models\TaxType;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Tax Payments')]
class Index extends Component
{
    use WithPagination, WithFileUploads, ConfirmsAction, ConfirmsDeletion;

    public ?int $tax_type_id = null;
    public string $amount = '';
    public string $payment_date = '';
    public ?string $notes = null;
    public $document;

    // Filters the log below.
    public ?int $filter_tax_type_id = null;
    public string $filter_date_from = '';
    public string $filter_date_to = '';

    // Edit modal.
    public ?int $editingId = null;
    public ?int $edit_tax_type_id = null;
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

    public function updatingFilterTaxTypeId(): void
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
            'tax_type_id' => ['required', 'exists:tax_types,id'],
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
            $documentPath = $this->document->store('tax-payments', 'uploads');
            $documentOriginalName = $this->document->getClientOriginalName();
        }

        TaxPayment::create([
            'tax_type_id' => $data['tax_type_id'],
            'amount' => Money::round((float) $data['amount']),
            'payment_date' => $data['payment_date'],
            'document_path' => $documentPath,
            'document_original_name' => $documentOriginalName,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        session()->flash('status', 'Payment recorded.');
        // Keep the tax type selected — payments are often entered a few at a time for the same type.
        $this->reset(['amount', 'notes', 'document']);
        $this->payment_date = now()->toDateString();
        $this->resetValidation();
        $this->resetPage();
    }

    protected function editRules(): array
    {
        return [
            'edit_tax_type_id' => ['required', 'exists:tax_types,id'],
            'edit_amount' => ['required', 'numeric', 'gt:0'],
            'edit_payment_date' => ['required', 'date'],
            'edit_notes' => ['nullable', 'string', 'max:255'],
            'edit_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function openEdit(int $paymentId): void
    {
        $payment = TaxPayment::findOrFail($paymentId);

        $this->editingId = $payment->id;
        $this->edit_tax_type_id = $payment->tax_type_id;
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
        $payment = TaxPayment::findOrFail($this->editingId);

        $update = [
            'tax_type_id' => $data['edit_tax_type_id'],
            'amount' => Money::round((float) $data['edit_amount']),
            'payment_date' => $data['edit_payment_date'],
            'notes' => $data['edit_notes'] ?? null,
        ];

        if ($this->edit_document) {
            if ($payment->document_path) {
                Storage::disk('uploads')->delete($payment->document_path);
            }
            $update['document_path'] = $this->edit_document->store('tax-payments', 'uploads');
            $update['document_original_name'] = $this->edit_document->getClientOriginalName();
        }

        $payment->update($update);

        session()->flash('status', 'Payment updated.');
        $this->closeEdit();
    }

    protected function deleteModel(int $id): void
    {
        $payment = TaxPayment::find($id);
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
        $query = TaxPayment::query()
            ->when($this->filter_tax_type_id, fn ($q, $v) => $q->where('tax_type_id', $v))
            ->when($this->filter_date_from, fn ($q, $v) => $q->whereDate('payment_date', '>=', $v))
            ->when($this->filter_date_to, fn ($q, $v) => $q->whereDate('payment_date', '<=', $v));

        return view('livewire.tax-payments.index', [
            'taxTypes' => TaxType::active()->orderBy('name')->get(),
            'filteredTotal' => Money::round((float) (clone $query)->sum('amount')),
            'payments' => $query->with(['taxType', 'recordedBy'])
                ->latest('payment_date')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
