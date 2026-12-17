<?php

namespace App\Services;

use App\Enums\ChequeStatus;
use App\Models\BouncedChequeSettlement;
use App\Models\ChequeDetail;
use App\Models\CreditPaymentChequeDetail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * A bounced cheque (from a bill payment or a credit repayment) blocks new
 * billing for that shop/dealership until it's repaid — possibly across
 * several separate collections, by cash or by a fresh cheque. Once the sum
 * of settlements covers the original amount, the original cheque's status
 * flips to 'settled'. If a settlement's own cheque later bounces, it stops
 * counting and the original can fall back out of 'settled'.
 */
class BouncedChequeSettlementService
{
    /**
     * Bounced cheques (bill + credit-payment, normalized to one shape) that
     * still have an amount left to settle, newest bounce first.
     */
    public function outstanding(): Collection
    {
        return $this->allBounced()->filter(fn ($row) => $row->remaining > 0.001)->values();
    }

    /** Bounced cheques that have been fully repaid — kept for the audit trail. */
    public function settled(): Collection
    {
        return $this->allBounced()->filter(fn ($row) => $row->remaining <= 0.001)->values();
    }

    /** shop_id => total unsettled bounced amount, scoped to one dealership — powers the import-time warning. */
    public function unsettledAmountsByShopForDealership(int $dealershipId): Collection
    {
        return $this->outstanding()
            ->where('dealership_id', $dealershipId)
            ->groupBy('shop_id')
            ->map(fn ($rows) => round($rows->sum('remaining'), 2));
    }

    /**
     * @param  array{cheque_number?: string, bank_name?: string, branch?: ?string, deposit_date?: string}|null  $cheque
     */
    public function settle(string $rowKey, float $amount, string $paidOn, ?string $notes, string $method, ?array $cheque = null): BouncedChequeSettlement
    {
        if ($amount <= 0) {
            throw new RuntimeException('Settlement amount must be greater than zero.');
        }

        if ($method === 'cheque') {
            $this->guardCheque($cheque ?? []);
        }

        [$source, $id] = explode('-', $rowKey, 2);
        $model = $source === 'credit' ? CreditPaymentChequeDetail::class : ChequeDetail::class;
        $original = $model::with($source === 'credit' ? 'creditPayment' : 'payment')->findOrFail($id);

        if ($original->status !== ChequeStatus::Bounced) {
            throw new RuntimeException('Only a cheque currently marked bounced can be settled.');
        }

        return DB::transaction(function () use ($original, $source, $amount, $paidOn, $notes, $method, $cheque) {
            $originalAmount = (float) ($source === 'credit' ? $original->creditPayment->amount : $original->payment->amount);
            $shopId = $source === 'credit' ? $original->creditPayment->shop_id : $original->payment->shop_id;
            $dealershipId = $source === 'credit' ? $original->creditPayment->dealership_id : $original->payment->dealership_id;

            $alreadySettled = $this->settledAmount($original);
            $remaining = round($originalAmount - $alreadySettled, 2);

            if ($amount > $remaining + 0.01) {
                throw new RuntimeException(
                    'Settlement ('.number_format($amount, 2).') exceeds the remaining bounced amount ('.number_format($remaining, 2).').'
                );
            }

            $settlement = BouncedChequeSettlement::create([
                'cheque_detail_id' => $source === 'bill' ? $original->id : null,
                'credit_payment_cheque_detail_id' => $source === 'credit' ? $original->id : null,
                'shop_id' => $shopId,
                'dealership_id' => $dealershipId,
                'method' => $method,
                'amount' => $amount,
                'paid_on' => $paidOn,
                'notes' => $notes,
                'recorded_by' => auth()->id(),
            ]);

            if ($method === 'cheque') {
                $settlement->chequeDetail()->create([
                    'cheque_number' => $cheque['cheque_number'],
                    'bank_name' => $cheque['bank_name'],
                    'branch' => $cheque['branch'] ?? null,
                    'deposit_date' => $cheque['deposit_date'],
                ]);
            }

            $this->recompute($original, $originalAmount);

            return $settlement;
        });
    }

    /** Advance a settlement's own cheque through its lifecycle, then re-check whether the original is still fully settled. */
    public function markSettlementChequeStatus(int $settlementChequeDetailId, ChequeStatus $status): void
    {
        $detail = \App\Models\BouncedChequeSettlementChequeDetail::with('settlement.originalChequeDetail.payment', 'settlement.originalCreditPaymentChequeDetail.creditPayment')
            ->findOrFail($settlementChequeDetailId);

        $data = ['status' => $status];
        if ($status === ChequeStatus::Cleared) {
            $data['cleared_date'] = now();
        }
        $detail->update($data);

        $settlement = $detail->settlement;
        $original = $settlement->cheque_detail_id ? $settlement->originalChequeDetail : $settlement->originalCreditPaymentChequeDetail;

        if ($original) {
            $originalAmount = (float) ($settlement->cheque_detail_id ? $original->payment->amount : $original->creditPayment->amount);
            $this->recompute($original, $originalAmount);
        }
    }

    /** Sum of settlements that currently count toward the original amount (cash always counts; cheque counts unless its own cheque has bounced). */
    private function settledAmount(ChequeDetail|CreditPaymentChequeDetail $original): float
    {
        return round((float) $original->settlements()
            ->with('chequeDetail')
            ->get()
            ->filter(fn (BouncedChequeSettlement $s) => $s->method !== 'cheque' || $s->chequeDetail?->status !== ChequeStatus::Bounced)
            ->sum('amount'), 2);
    }

    /** Flip the original cheque between 'bounced' and 'settled' depending on whether it's currently fully covered. */
    private function recompute(ChequeDetail|CreditPaymentChequeDetail $original, float $originalAmount): void
    {
        $covered = $this->settledAmount($original) >= round($originalAmount - 0.01, 2);

        if ($covered && $original->status !== ChequeStatus::Settled) {
            $original->update(['status' => ChequeStatus::Settled]);
        } elseif (! $covered && $original->status === ChequeStatus::Settled) {
            $original->update(['status' => ChequeStatus::Bounced]);
        }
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

    private const FINALIZED_STATUS = 'closed';

    /** All bounced-or-settled cheques (bill + credit), normalized to one shape, with settled/remaining computed. */
    private function allBounced(): Collection
    {
        $bill = ChequeDetail::query()
            ->whereIn('status', [ChequeStatus::Bounced->value, ChequeStatus::Settled->value])
            ->whereHas('payment.line.cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->with(['payment.shop', 'payment.dealership', 'settlements.chequeDetail'])
            ->get()
            ->map(function (ChequeDetail $c) {
                $amount = (float) $c->payment->amount;
                $settled = $this->settledAmount($c);

                return (object) [
                    'row_key' => 'bill-'.$c->id,
                    'source' => 'bill',
                    'cheque_number' => $c->cheque_number,
                    'bank_name' => $c->bank_name,
                    'branch' => $c->branch,
                    'status' => $c->status,
                    'bounced_on' => $c->updated_at,
                    'amount' => $amount,
                    'settled_amount' => $settled,
                    'remaining' => round($amount - $settled, 2),
                    'shop_id' => $c->payment->shop_id,
                    'shop' => $c->payment->shop,
                    'dealership_id' => $c->payment->dealership_id,
                    'dealership' => $c->payment->dealership,
                    'settlements' => $c->settlements,
                ];
            });

        $credit = CreditPaymentChequeDetail::query()
            ->whereIn('status', [ChequeStatus::Bounced->value, ChequeStatus::Settled->value])
            ->whereHas('creditPayment', function ($q) {
                $q->whereNull('cash_form_id')
                    ->orWhereHas('cashForm', fn ($q2) => $q2->where('status', self::FINALIZED_STATUS));
            })
            ->with(['creditPayment.shop', 'creditPayment.dealership', 'settlements.chequeDetail'])
            ->get()
            ->map(function (CreditPaymentChequeDetail $c) {
                $amount = (float) $c->creditPayment->amount;
                $settled = $this->settledAmount($c);

                return (object) [
                    'row_key' => 'credit-'.$c->id,
                    'source' => 'credit',
                    'cheque_number' => $c->cheque_number,
                    'bank_name' => $c->bank_name,
                    'branch' => $c->branch,
                    'status' => $c->status,
                    'bounced_on' => $c->updated_at,
                    'amount' => $amount,
                    'settled_amount' => $settled,
                    'remaining' => round($amount - $settled, 2),
                    'shop_id' => $c->creditPayment->shop_id,
                    'shop' => $c->creditPayment->shop,
                    'dealership_id' => $c->creditPayment->dealership_id,
                    'dealership' => $c->creditPayment->dealership,
                    'settlements' => $c->settlements,
                ];
            });

        return $bill->concat($credit)->sortByDesc('bounced_on')->values();
    }
}
