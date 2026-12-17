<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\PurchasePayment;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Settles one outstanding purchase with a single payment (cash or cheque) —
 * no FIFO allocation across invoices, unlike CreditPaymentService, since a
 * purchase payment always targets exactly one invoice. A purchase reaches
 * here either because it was recorded on credit, or because it was recorded
 * paid by cheque and that cheque later bounced (reopening it as unpaid).
 * Recording the payment marks the purchase paid immediately, regardless of
 * whether a cheque has cleared yet; if that cheque later bounces,
 * PurchasePaymentChequeDetail's bounced transition reopens the purchase so
 * it can be paid again.
 */
class PurchasePaymentService
{
    /**
     * @param  array{cheque_number?: string, bank_name?: string, branch?: ?string, claim_date?: string}|null  $cheque
     *         Required when $method is 'cheque'; ignored otherwise. claim_date is the date written on
     *         the (post-dated) cheque, when the dealership can present it — not when it was handed over.
     */
    public function pay(Purchase $purchase, float $amount, string $paidOn, ?string $notes = null, string $method = 'cash', ?array $cheque = null): PurchasePayment
    {
        if ($purchase->method === 'cash') {
            throw new RuntimeException('A cash purchase is already paid in full.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('Payment amount must be greater than zero.');
        }

        if ($method === 'cheque') {
            $this->guardCheque($cheque ?? []);
        }

        return DB::transaction(function () use ($purchase, $amount, $paidOn, $notes, $method, $cheque) {
            // Lock the purchase row so two concurrent payments can't both see it as unpaid.
            $purchase = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($purchase->payment_status !== 'unpaid') {
                throw new RuntimeException('This purchase has already been paid.');
            }

            $payment = PurchasePayment::create([
                'purchase_id' => $purchase->id,
                'dealership_id' => $purchase->dealership_id,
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
                    'claim_date' => $cheque['claim_date'],
                ]);
            }

            $purchase->update(['payment_status' => 'paid']);

            return $payment;
        });
    }

    /**
     * Undoes a paid purchase payment without deleting it — kept for audit.
     * For a credit purchase, or a purchase originally paid by cheque, this
     * reopens it (payment_status back to 'unpaid') so it can be paid again —
     * the same transition a bounced outgoing cheque already causes (see
     * Purchases/Index.php::markChequeBounced()). A cash purchase has no
     * "unpaid" state to return to — it's paid on the spot at recording time
     * — so reversing it just voids that payment and leaves payment_status as
     * 'paid'; the reversed_at flag is what the UI checks to show it as
     * reversed instead.
     */
    public function reverse(PurchasePayment $payment, string $reason): void
    {
        if ($payment->reversed_at !== null) {
            throw new RuntimeException('This payment has already been reversed.');
        }

        if ($payment->purchase->payment_status !== 'paid') {
            throw new RuntimeException('Only a paid purchase\'s payment can be reversed.');
        }

        DB::transaction(function () use ($payment, $reason) {
            $payment->update([
                'reversed_at' => now(),
                'reversed_by' => auth()->id(),
                'reversal_reason' => $reason,
            ]);

            if ($payment->purchase->method !== 'cash') {
                $payment->purchase->update(['payment_status' => 'unpaid']);
            }
        });
    }

    private function guardCheque(array $cheque): void
    {
        foreach (['cheque_number', 'bank_name', 'claim_date'] as $field) {
            if (blank($cheque[$field] ?? null)) {
                throw new RuntimeException("Cheque payment requires a $field.");
            }
        }

        if (! preg_match('/^\d{6}$/', (string) $cheque['cheque_number'])) {
            throw new RuntimeException('Cheque number must be exactly 6 digits.');
        }
    }
}
