<?php

namespace App\Livewire\Cheques;

use App\Enums\ChequeStatus;
use App\Livewire\Concerns\ConfirmsAction;
use App\Models\BouncedChequeSettlementChequeDetail;
use App\Models\ChequeDetail;
use App\Models\CreditPaymentChequeDetail;
use App\Services\BouncedChequeSettlementService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Cheques')]
class Index extends Component
{
    use WithPagination, ConfirmsAction;

    public string $search = '';
    public string $status = '';
    public string $due = ''; // '', 'overdue', 'week'

    public string $sortField = 'deposit_date';
    public string $sortDir = 'asc';

    private const SORT_FIELDS = ['cheque_number', 'bank_name', 'shop', 'dealership', 'amount', 'deposit_date', 'status', 'remark'];
    private const FINALIZED_STATUS = 'closed';

    public function updated(): void
    {
        $this->resetPage();
    }

    /** Toggle direction when the same column is clicked again, otherwise switch column with a sensible default direction. */
    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORT_FIELDS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDir = $field === 'amount' ? 'desc' : 'asc';
        }

        $this->resetPage();
    }

    /**
     * Advance a cheque through its lifecycle. $rowKey is "bill-<id>" for an
     * ordinary bill-line cheque, "credit-<id>" for a credit-repayment one, or
     * "settlement-<id>" for a cheque used to settle a previously bounced one
     * — each lives in its own table, so the row key picks which to update.
     */
    public function markDeposited(string $rowKey, BouncedChequeSettlementService $service): void
    {
        $this->updateChequeStatus($rowKey, ChequeStatus::Deposited, $service);
        $this->flash('Cheque marked deposited.');
    }

    public function markCleared(string $rowKey, BouncedChequeSettlementService $service): void
    {
        $this->updateChequeStatus($rowKey, ChequeStatus::Cleared, $service, now());
        $this->flash('Cheque cleared.');
    }

    public function markBounced(string $rowKey, BouncedChequeSettlementService $service): void
    {
        $this->updateChequeStatus($rowKey, ChequeStatus::Bounced, $service);
        $this->flash('Cheque marked bounced.');
    }

    public function markReturned(string $rowKey, BouncedChequeSettlementService $service): void
    {
        $this->updateChequeStatus($rowKey, ChequeStatus::Returned, $service);
        $this->flash('Cheque marked returned.');
    }

    private function updateChequeStatus(string $rowKey, ChequeStatus $status, BouncedChequeSettlementService $service, ?Carbon $clearedDate = null): void
    {
        [$source, $id] = explode('-', $rowKey, 2);

        // A settlement cheque's status also decides whether the original
        // bounced cheque it's paying off counts as settled — route through
        // the service so that recompute stays in one place.
        if ($source === 'settlement') {
            $service->markSettlementChequeStatus((int) $id, $status);

            return;
        }

        $model = $source === 'credit' ? CreditPaymentChequeDetail::class : ChequeDetail::class;

        $data = ['status' => $status];
        if ($clearedDate) {
            $data['cleared_date'] = $clearedDate;
        }

        $model::whereKey($id)->update($data);
    }

    private function flash(string $msg): void
    {
        session()->flash('status', $msg);
    }

    /**
     * Ordinary bill-line cheques, normalized to the same shape as
     * credit-repayment ones. Only cheques on a completed (closed) cash form
     * appear here — while a form is still a draft, its details (including
     * which shop a line belongs to) can still change, so its cheques stay
     * out of the pipeline until reconciliation is confirmed.
     */
    private function billCheques(): Collection
    {
        return ChequeDetail::query()
            ->join('payments', 'payments.id', '=', 'cheque_details.payment_id')
            ->join('shops', 'shops.id', '=', 'payments.shop_id')
            ->select('cheque_details.*')
            ->with(['payment.shop', 'payment.dealership'])
            ->whereHas('payment.line.cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('cheque_details.cheque_number', 'like', "%{$this->search}%")
                    ->orWhere('cheque_details.bank_name', 'like', "%{$this->search}%")
                    ->orWhere('shops.name', 'like', "%{$this->search}%");
            }))
            ->when($this->status, fn ($q) => $q->where('cheque_details.status', $this->status))
            ->when($this->due === 'overdue', fn ($q) => $q->where('cheque_details.status', ChequeStatus::Pending->value)->whereDate('cheque_details.deposit_date', '<', Carbon::today()))
            ->when($this->due === 'week', fn ($q) => $q->whereBetween('cheque_details.deposit_date', [Carbon::today(), Carbon::today()->addWeek()]))
            ->get()
            ->map(fn (ChequeDetail $c) => (object) [
                'row_key' => 'bill-'.$c->id,
                'source' => 'bill',
                'cheque_number' => $c->cheque_number,
                'bank_name' => $c->bank_name,
                'branch' => $c->branch,
                'deposit_date' => $c->deposit_date,
                'status' => $c->status,
                'cleared_date' => $c->cleared_date,
                'amount' => (float) $c->payment->amount,
                'shop' => $c->payment->shop,
                'dealership' => $c->payment->dealership,
                'remark' => 'Cash form',
            ]);
    }

    /**
     * Credit-repayment cheques, normalized to the same shape as bill-line
     * ones. A credit payment recorded standalone (no cash_form_id) has no
     * draft state, so it shows immediately; one recorded from a reconcile
     * screen waits for that form to be completed, same as bill-line cheques.
     */
    private function creditCheques(): Collection
    {
        return CreditPaymentChequeDetail::query()
            ->join('credit_payments', 'credit_payments.id', '=', 'credit_payment_cheque_details.credit_payment_id')
            ->join('shops', 'shops.id', '=', 'credit_payments.shop_id')
            ->select('credit_payment_cheque_details.*')
            ->with(['creditPayment.shop', 'creditPayment.dealership'])
            ->whereHas('creditPayment', function ($q) {
                $q->whereNull('cash_form_id')
                    ->orWhereHas('cashForm', fn ($q2) => $q2->where('status', self::FINALIZED_STATUS));
            })
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('credit_payment_cheque_details.cheque_number', 'like', "%{$this->search}%")
                    ->orWhere('credit_payment_cheque_details.bank_name', 'like', "%{$this->search}%")
                    ->orWhere('shops.name', 'like', "%{$this->search}%");
            }))
            ->when($this->status, fn ($q) => $q->where('credit_payment_cheque_details.status', $this->status))
            ->when($this->due === 'overdue', fn ($q) => $q->where('credit_payment_cheque_details.status', ChequeStatus::Pending->value)->whereDate('credit_payment_cheque_details.deposit_date', '<', Carbon::today()))
            ->when($this->due === 'week', fn ($q) => $q->whereBetween('credit_payment_cheque_details.deposit_date', [Carbon::today(), Carbon::today()->addWeek()]))
            ->get()
            ->map(fn (CreditPaymentChequeDetail $c) => (object) [
                'row_key' => 'credit-'.$c->id,
                'source' => 'credit',
                'cheque_number' => $c->cheque_number,
                'bank_name' => $c->bank_name,
                'branch' => $c->branch,
                'deposit_date' => $c->deposit_date,
                'status' => $c->status,
                'cleared_date' => $c->cleared_date,
                'amount' => (float) $c->creditPayment->amount,
                'shop' => $c->creditPayment->shop,
                'dealership' => $c->creditPayment->dealership,
                'remark' => 'Credit repayment',
            ]);
    }

    /**
     * Cheques used to settle a previously bounced cheque, normalized to the
     * same shape as the other two sources. These aren't tied to a cash form
     * at all, so there's no draft state to wait out — they show immediately.
     */
    private function settlementCheques(): Collection
    {
        return BouncedChequeSettlementChequeDetail::query()
            ->join('bounced_cheque_settlements', 'bounced_cheque_settlements.id', '=', 'bounced_cheque_settlement_cheque_details.bounced_cheque_settlement_id')
            ->join('shops', 'shops.id', '=', 'bounced_cheque_settlements.shop_id')
            ->select('bounced_cheque_settlement_cheque_details.*')
            ->with(['settlement.shop', 'settlement.dealership'])
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('bounced_cheque_settlement_cheque_details.cheque_number', 'like', "%{$this->search}%")
                    ->orWhere('bounced_cheque_settlement_cheque_details.bank_name', 'like', "%{$this->search}%")
                    ->orWhere('shops.name', 'like', "%{$this->search}%");
            }))
            ->when($this->status, fn ($q) => $q->where('bounced_cheque_settlement_cheque_details.status', $this->status))
            ->when($this->due === 'overdue', fn ($q) => $q->where('bounced_cheque_settlement_cheque_details.status', ChequeStatus::Pending->value)->whereDate('bounced_cheque_settlement_cheque_details.deposit_date', '<', Carbon::today()))
            ->when($this->due === 'week', fn ($q) => $q->whereBetween('bounced_cheque_settlement_cheque_details.deposit_date', [Carbon::today(), Carbon::today()->addWeek()]))
            ->get()
            ->map(fn (BouncedChequeSettlementChequeDetail $c) => (object) [
                'row_key' => 'settlement-'.$c->id,
                'source' => 'settlement',
                'cheque_number' => $c->cheque_number,
                'bank_name' => $c->bank_name,
                'branch' => $c->branch,
                'deposit_date' => $c->deposit_date,
                'status' => $c->status,
                'cleared_date' => $c->cleared_date,
                'amount' => (float) $c->settlement->amount,
                'shop' => $c->settlement->shop,
                'dealership' => $c->settlement->dealership,
                'remark' => 'Bounce settlement',
            ]);
    }

    private function sortAccessor(object $row): mixed
    {
        return match ($this->sortField) {
            'shop' => $row->shop?->name ?? '',
            'dealership' => $row->dealership?->name ?? '',
            'amount' => $row->amount,
            'status' => $row->status->value,
            'bank_name' => $row->bank_name,
            'cheque_number' => $row->cheque_number,
            'remark' => $row->remark ?? '',
            default => $row->deposit_date,
        };
    }

    public function render()
    {
        $merged = $this->billCheques()->concat($this->creditCheques())->concat($this->settlementCheques())
            ->sortBy(fn ($row) => $this->sortAccessor($row), SORT_REGULAR, $this->sortDir === 'desc')
            ->values();

        $page = $this->getPage();
        $perPage = 20;

        $cheques = new LengthAwarePaginator(
            $merged->forPage($page, $perPage)->values(),
            $merged->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.cheques.index', compact('cheques'));
    }
}
