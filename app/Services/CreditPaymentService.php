<?php

namespace App\Services;

use App\Models\CreditPayment;
use App\Models\Shop;
use App\Models\ShopTransaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Records a shop's repayment of previously extended credit. A shop can carry
 * separate balances with different dealerships (each shop_transaction is
 * billed under one dealership), so every payment targets one dealership's
 * balance specifically — the amount is deducted from that dealership's
 * oldest outstanding shop_transaction first, spilling into progressively
 * newer ones once each is fully settled (spec: FIFO ageing), never touching
 * what the shop owes other dealerships.
 */
class CreditPaymentService
{
    private const FINALIZED_STATUS = 'closed';

    /** Total credit the shop still owes, net of prior payments. Pass a dealership to scope to just that one. */
    public function outstandingBalance(Shop $shop, ?int $dealershipId = null): float
    {
        return round((float) $this->outstandingRows($shop, $dealershipId)->sum('remaining'), 2);
    }

    /**
     * @param  array{cheque_number?: string, bank_name?: string, branch?: ?string, deposit_date?: string}|null  $cheque
     *         Required when $method is 'cheque'; ignored otherwise.
     * @param  int|null  $cashFormId  Set when recorded from a cash form's reconcile screen, so a cash
     *         payment can be folded into that form's "cash to hand over" total. Null for standalone payments.
     */
    public function pay(Shop $shop, int $dealershipId, float $amount, string $paidOn, ?string $notes = null, string $method = 'cash', ?array $cheque = null, ?int $cashFormId = null): CreditPayment
    {
        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        if ($method === 'cheque') {
            $this->guardCheque($cheque ?? []);
        }

        return DB::transaction(function () use ($shop, $dealershipId, $amount, $paidOn, $notes, $method, $cheque, $cashFormId) {
            // Lock the shop's transaction rows for the duration of the
            // allocation so two concurrent payments can't both read the same
            // outstanding balance and over-allocate it.
            ShopTransaction::query()->where('shop_id', $shop->id)->where('dealership_id', $dealershipId)->lockForUpdate()->get();

            $outstanding = $this->outstandingRows($shop, $dealershipId);
            $available = round((float) $outstanding->sum('remaining'), 2);

            if ($amount > $available + 0.01) {
                throw new RuntimeException(
                    'Payment ('.number_format($amount, 2).') exceeds the outstanding balance with this dealership ('.number_format($available, 2).').'
                );
            }

            $payment = CreditPayment::create([
                'shop_id' => $shop->id,
                'dealership_id' => $dealershipId,
                'cash_form_id' => $cashFormId,
                'method' => $method,
                'amount' => $amount,
                'paid_on' => $paidOn,
                'notes' => $notes,
                'recorded_by' => auth()->id(),
            ]);

            if ($method === 'cheque') {
                $payment->chequeDetail()->create([
                    'cheque_number' => $cheque['cheque_number'],
                    'bank_name' => $cheque['bank_name'],
                    'branch' => $cheque['branch'] ?? null,
                    'deposit_date' => $cheque['deposit_date'],
                ]);
            }

            $left = $amount;
            foreach ($outstanding as $row) {
                if ($left <= 0.001) {
                    break;
                }

                $chunk = round(min($row->remaining, $left), 2);
                $payment->allocations()->create([
                    'shop_transaction_id' => $row->transaction_id,
                    'amount' => $chunk,
                ]);
                $left = round($left - $chunk, 2);
            }

            return $payment;
        });
    }

    /**
     * Records one repayment split across cash and any number of cheques in a
     * single user action. The schema keeps exactly one method per
     * `CreditPayment` row (see `credit_payments.method`), so a split becomes
     * several rows sharing the same shop/dealership/date — one via pay() for
     * the cash portion, one via pay() per cheque — inside a single
     * transaction so a partial failure (e.g. the split exceeds the
     * outstanding balance) leaves nothing recorded. Mirrors how
     * PaymentReconciler::reconcileLine() splits one bill across several
     * Payment rows.
     *
     * @param  array<int, array{amount: float|string, cheque_number?: string, bank_name?: string, branch?: ?string, deposit_date?: string}>  $cheques
     * @return Collection<int, CreditPayment>
     */
    public function payMixed(Shop $shop, int $dealershipId, float $cashAmount, array $cheques, string $paidOn, ?string $notes = null, ?int $cashFormId = null): Collection
    {
        $cashAmount = round(max(0, $cashAmount), 2);
        $cheques = array_values(array_filter($cheques, fn ($c) => round((float) ($c['amount'] ?? 0), 2) > 0));

        $this->guardCheques($cheques);

        $total = round($cashAmount + collect($cheques)->sum(fn ($c) => round((float) $c['amount'], 2)), 2);
        if ($total <= 0) {
            throw ValidationException::withMessages(['cash_amount' => 'Enter a cash amount or at least one cheque.']);
        }

        return DB::transaction(function () use ($shop, $dealershipId, $cashAmount, $cheques, $total, $paidOn, $notes, $cashFormId) {
            // Same lock-then-read pattern as pay(): held for the whole split so two
            // concurrent payments can't both read the same outstanding balance.
            ShopTransaction::query()->where('shop_id', $shop->id)->where('dealership_id', $dealershipId)->lockForUpdate()->get();

            $available = $this->outstandingBalance($shop, $dealershipId);
            if ($total > $available + 0.01) {
                throw ValidationException::withMessages([
                    'cash_amount' => 'Payment ('.number_format($total, 2).') exceeds the outstanding balance with this dealership ('.number_format($available, 2).').',
                ]);
            }

            $payments = collect();

            if ($cashAmount > 0) {
                $payments->push($this->pay($shop, $dealershipId, $cashAmount, $paidOn, $notes, 'cash', null, $cashFormId));
            }

            foreach ($cheques as $cheque) {
                $payments->push($this->pay($shop, $dealershipId, round((float) $cheque['amount'], 2), $paidOn, $notes, 'cheque', $cheque, $cashFormId));
            }

            return $payments;
        });
    }

    /**
     * Undoes a credit payment without deleting it — the payment and its
     * allocation rows stay for audit, just flagged reversed so they stop
     * counting toward any outstanding balance or analytics figure (see
     * ShopTransaction::creditPaymentAllocations()). Blocked once the
     * payment's cheque has bounced-settlement history, since reversing then
     * would leave that history pointing at a payment that officially never
     * happened.
     */
    public function reverse(CreditPayment $payment, string $reason): void
    {
        if ($payment->reversed_at !== null) {
            throw new RuntimeException('This payment has already been reversed.');
        }

        if ($payment->method === 'cheque' && $payment->chequeDetail?->settlements()->exists()) {
            throw new RuntimeException('This cheque already has bounced-cheque settlement history and cannot be reversed.');
        }

        $payment->update([
            'reversed_at' => now(),
            'reversed_by' => auth()->id(),
            'reversal_reason' => $reason,
        ]);
    }

    private function guardCheque(array $cheque): void
    {
        foreach (['cheque_number', 'bank_name', 'deposit_date'] as $field) {
            if (blank($cheque[$field] ?? null)) {
                throw new RuntimeException("Cheque payment requires a $field.");
            }
        }

        if (! preg_match('/^\d{6}$/', (string) $cheque['cheque_number'])) {
            throw new RuntimeException('Cheque number must be exactly 6 digits.');
        }
    }

    /** Same checks as guardCheque(), but reports per-field, per-index errors for a repeater of cheques. */
    private function guardCheques(array $cheques): void
    {
        foreach ($cheques as $i => $cheque) {
            foreach (['cheque_number', 'bank_name', 'deposit_date'] as $field) {
                if (blank($cheque[$field] ?? null)) {
                    throw ValidationException::withMessages([
                        "cheques.$i.$field" => 'Cheque #'.($i + 1)." requires a $field.",
                    ]);
                }
            }

            if (! preg_match('/^\d{6}$/', (string) $cheque['cheque_number'])) {
                throw ValidationException::withMessages([
                    "cheques.$i.cheque_number" => 'Cheque #'.($i + 1).' number must be exactly 6 digits.',
                ]);
            }
        }
    }

    /** Shop's transactions (optionally scoped to one dealership) that still owe credit, oldest first, with remaining balance per row. */
    private function outstandingRows(Shop $shop, ?int $dealershipId = null): Collection
    {
        return ShopTransaction::query()
            ->where('shop_id', $shop->id)
            ->when($dealershipId, fn ($q, $v) => $q->where('dealership_id', $v))
            ->where('credit_amount', '>', 0)
            ->whereHas('cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->withSum(['creditPaymentAllocations as allocated'], 'amount')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get()
            ->map(fn (ShopTransaction $t) => (object) [
                'transaction_id' => $t->id,
                'remaining' => round((float) $t->credit_amount - (float) ($t->allocated ?? 0), 2),
            ])
            ->filter(fn ($row) => $row->remaining > 0.001)
            ->values();
    }
}
