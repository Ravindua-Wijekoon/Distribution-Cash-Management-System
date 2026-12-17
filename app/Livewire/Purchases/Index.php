<?php

namespace App\Livewire\Purchases;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Dealership;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\PurchasePaymentChequeDetail;
use App\Services\PurchasePaymentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Purchases')]
class Index extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    // New-purchase form.
    public ?int $dealership_id = null;
    public ?string $invoice_number = null;
    public string $method = 'cash';
    public string $amount = '';
    public string $purchased_on = '';
    public ?string $notes = null;
    public ?string $new_cheque_number = null;
    public ?string $new_bank_name = null;
    public ?string $new_branch = null;
    public ?string $new_claim_date = null;

    // Which outstanding purchase the pay modal is open for.
    public ?int $payingId = null;

    public string $pay_amount = '';
    public string $paid_on = '';
    public ?string $pay_notes = null;
    public string $pay_method = 'cheque';
    public ?string $cheque_number = null;
    public ?string $bank_name = null;
    public ?string $branch = null;
    public ?string $claim_date = null;

    // Edit-purchase modal (only reachable when the purchase has no payment history yet).
    public ?int $editingId = null;
    public ?int $edit_dealership_id = null;
    public ?string $edit_invoice_number = null;
    public string $edit_method = 'cash';
    public string $edit_amount = '';
    public string $edit_purchased_on = '';
    public ?string $edit_notes = null;

    // Reverse-payment modal (admin only).
    public ?int $reversingPaymentId = null;
    public string $reversal_reason = '';

    // Table filters — default to all dealerships, all dates.
    public ?int $filter_dealership_id = null;
    public string $filter_from = '';
    public string $filter_to = '';

    public function mount(): void
    {
        $this->purchased_on = now()->toDateString();
        $this->filter_from = now()->startOfMonth()->toDateString();
        $this->filter_to = now()->toDateString();
    }

    public function updatedFilterDealershipId(): void
    {
        $this->resetPage();
    }

    public function updatedFilterFrom(): void
    {
        $this->resetPage();
    }

    public function updatedFilterTo(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['filter_dealership_id']);
        $this->filter_from = now()->startOfMonth()->toDateString();
        $this->filter_to = now()->toDateString();
    }

    protected function rules(): array
    {
        return [
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'method' => ['required', 'in:cash,credit,cheque'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'purchased_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'new_cheque_number' => ['required_if:method,cheque', 'nullable', 'digits:6'],
            'new_bank_name' => ['required_if:method,cheque', 'nullable', 'string', 'max:120'],
            'new_branch' => ['nullable', 'string', 'max:120'],
            'new_claim_date' => ['required_if:method,cheque', 'nullable', 'date'],
        ];
    }

    protected function payRules(): array
    {
        return [
            'pay_amount' => ['required', 'numeric', 'gt:0'],
            'paid_on' => ['required', 'date'],
            'pay_notes' => ['nullable', 'string', 'max:255'],
            'pay_method' => ['required', 'in:cash,cheque'],
            'cheque_number' => ['required_if:pay_method,cheque', 'nullable', 'digits:6'],
            'bank_name' => ['required_if:pay_method,cheque', 'nullable', 'string', 'max:120'],
            'branch' => ['nullable', 'string', 'max:120'],
            'claim_date' => ['required_if:pay_method,cheque', 'nullable', 'date'],
        ];
    }

    protected function editRules(): array
    {
        return [
            'edit_dealership_id' => ['required', 'exists:dealerships,id'],
            'edit_invoice_number' => ['nullable', 'string', 'max:100'],
            'edit_method' => ['required', 'in:cash,credit'],
            'edit_amount' => ['required', 'numeric', 'gt:0'],
            'edit_purchased_on' => ['required', 'date'],
            'edit_notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** Only a purchase that has never had a payment recorded against it (paid, bounced, or reversed) is still a plain draft. */
    private function canEditOrDelete(Purchase $purchase): bool
    {
        return $purchase->payments()->count() === 0;
    }

    public function recordPurchase(): void
    {
        $data = $this->validate($this->rules());

        $purchase = Purchase::create([
            'dealership_id' => $data['dealership_id'],
            'invoice_number' => $data['invoice_number'] ?? null,
            'method' => $data['method'],
            'amount' => $data['amount'],
            'purchased_on' => $data['purchased_on'],
            'payment_status' => $data['method'] === 'credit' ? 'unpaid' : 'paid',
            'notes' => $data['notes'] ?? null,
            'recorded_by' => auth()->id(),
        ]);

        // A cash or cheque purchase is paid on the spot — record it as a payment too (not just
        // a status flag) so it carries the same payment history as a settled credit purchase
        // and can only be undone via reverse, not silently edited or deleted.
        if ($data['method'] === 'cash') {
            PurchasePayment::create([
                'purchase_id' => $purchase->id,
                'dealership_id' => $data['dealership_id'],
                'method' => 'cash',
                'amount' => $data['amount'],
                'paid_on' => $data['purchased_on'],
                'recorded_by' => auth()->id(),
            ]);
        } elseif ($data['method'] === 'cheque') {
            $payment = PurchasePayment::create([
                'purchase_id' => $purchase->id,
                'dealership_id' => $data['dealership_id'],
                'method' => 'cheque',
                'amount' => $data['amount'],
                'paid_on' => $data['purchased_on'],
                'recorded_by' => auth()->id(),
            ]);
            $payment->chequeDetail()->create([
                'cheque_number' => $data['new_cheque_number'],
                'bank_name' => $data['new_bank_name'],
                'branch' => $data['new_branch'] ?? null,
                'claim_date' => $data['new_claim_date'],
            ]);
        }

        session()->flash('status', 'Purchase recorded.');
        $this->reset(['invoice_number', 'amount', 'notes', 'new_cheque_number', 'new_bank_name', 'new_branch', 'new_claim_date']);
        $this->method = 'cash';
        $this->purchased_on = now()->toDateString();
        $this->resetValidation();
        $this->resetPage();
    }

    public function openPay(int $purchaseId): void
    {
        $this->payingId = $purchaseId;
        $purchase = Purchase::find($purchaseId);
        $this->pay_amount = $purchase ? (string) $purchase->amount : '';
        $this->reset(['pay_notes', 'pay_method', 'cheque_number', 'bank_name', 'branch', 'claim_date']);
        $this->paid_on = now()->toDateString();
        $this->resetValidation();
    }

    public function closePay(): void
    {
        $this->payingId = null;
    }

    public function submitPay(PurchasePaymentService $service): void
    {
        $data = $this->validate($this->payRules());
        $purchase = Purchase::findOrFail($this->payingId);

        try {
            $service->pay(
                $purchase,
                (float) $data['pay_amount'],
                $data['paid_on'],
                $data['pay_notes'],
                $data['pay_method'],
                $data['pay_method'] === 'cheque' ? [
                    'cheque_number' => $data['cheque_number'],
                    'bank_name' => $data['bank_name'],
                    'branch' => $data['branch'] ?? null,
                    'claim_date' => $data['claim_date'],
                ] : null,
            );
        } catch (RuntimeException $e) {
            $this->addError('pay_amount', $e->getMessage());

            return;
        }

        session()->flash('status', 'Payment of '.number_format((float) $data['pay_amount'], 2).' recorded.');
        $this->closePay();
    }

    public function openEdit(int $purchaseId): void
    {
        $purchase = Purchase::findOrFail($purchaseId);

        if (! $this->canEditOrDelete($purchase)) {
            session()->flash('error', 'This purchase already has payment history — it can no longer be edited directly.');

            return;
        }

        $this->editingId = $purchase->id;
        $this->edit_dealership_id = $purchase->dealership_id;
        $this->edit_invoice_number = $purchase->invoice_number;
        $this->edit_method = $purchase->method;
        $this->edit_amount = (string) $purchase->amount;
        $this->edit_purchased_on = $purchase->purchased_on->toDateString();
        $this->edit_notes = $purchase->notes;
        $this->resetValidation();
    }

    public function closeEdit(): void
    {
        $this->editingId = null;
    }

    public function updatePurchase(): void
    {
        $data = $this->validate($this->editRules());
        $purchase = Purchase::findOrFail($this->editingId);

        if (! $this->canEditOrDelete($purchase)) {
            $this->closeEdit();
            session()->flash('error', 'This purchase already has payment history — it can no longer be edited directly.');

            return;
        }

        $purchase->update([
            'dealership_id' => $data['edit_dealership_id'],
            'invoice_number' => $data['edit_invoice_number'] ?? null,
            'method' => $data['edit_method'],
            'amount' => $data['edit_amount'],
            'purchased_on' => $data['edit_purchased_on'],
            'payment_status' => $data['edit_method'] === 'cash' ? 'paid' : 'unpaid',
            'notes' => $data['edit_notes'] ?? null,
        ]);

        session()->flash('status', 'Purchase updated.');
        $this->closeEdit();
    }

    /** @see \App\Livewire\Concerns\ConfirmsDeletion */
    protected function deleteModel(int $id): void
    {
        $purchase = Purchase::find($id);

        if (! $purchase || ! $this->canEditOrDelete($purchase)) {
            session()->flash('error', 'This purchase already has payment history — it can no longer be deleted.');

            return;
        }

        $purchase->delete();
        session()->flash('status', 'Purchase deleted.');
    }

    public function openReverse(int $paymentId): void
    {
        abort_unless(auth()->user()?->can('edit reconciled forms'), 403);

        $this->reversingPaymentId = $paymentId;
        $this->reversal_reason = '';
        $this->resetValidation();
    }

    public function closeReverse(): void
    {
        $this->reversingPaymentId = null;
    }

    public function submitReverse(PurchasePaymentService $service): void
    {
        abort_unless(auth()->user()?->can('edit reconciled forms'), 403);

        $data = $this->validate(['reversal_reason' => ['required', 'string', 'min:3', 'max:255']]);
        $payment = PurchasePayment::findOrFail($this->reversingPaymentId);

        try {
            $service->reverse($payment, $data['reversal_reason']);
        } catch (RuntimeException $e) {
            $this->addError('reversal_reason', $e->getMessage());

            return;
        }

        session()->flash('status', 'Payment reversed — purchase is unpaid again.');
        $this->closeReverse();
    }

    public function markChequeCleared(int $chequeDetailId): void
    {
        PurchasePaymentChequeDetail::whereKey($chequeDetailId)->update(['status' => 'cleared', 'cleared_date' => now()]);
    }

    /** A bounced outgoing cheque means the purchase is unpaid again — reissue or pay some other way. */
    public function markChequeBounced(int $chequeDetailId): void
    {
        $chequeDetail = PurchasePaymentChequeDetail::with('purchasePayment')->findOrFail($chequeDetailId);
        $chequeDetail->update(['status' => 'bounced']);
        $chequeDetail->purchasePayment->purchase->update(['payment_status' => 'unpaid']);
    }

    public function render()
    {
        return view('livewire.purchases.index', [
            'dealerships' => Dealership::active()->orderBy('name')->get(),
            'purchases' => Purchase::query()
                ->with([
                    'dealership', 'payment.chequeDetail', 'payment.reversedBy', 'recordedBy',
                    // Full attempt history (bounced-and-reissued, or reversed-and-repaid) for the expandable row.
                    'payments' => fn ($q) => $q->with(['chequeDetail', 'reversedBy'])->oldest('id'),
                ])
                ->withCount('payments')
                ->when($this->filter_dealership_id, fn ($q, $v) => $q->where('dealership_id', $v))
                ->when($this->filter_from, fn ($q, $v) => $q->whereDate('purchased_on', '>=', $v))
                ->when($this->filter_to, fn ($q, $v) => $q->whereDate('purchased_on', '<=', $v))
                ->latest('purchased_on')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
