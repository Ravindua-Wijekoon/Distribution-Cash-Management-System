<?php

namespace App\Services;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Enums\PaymentMethod;
use App\Enums\TransactionOutcome;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phase 3 reconciliation (spec §4.3, §7, §9). Records how a bill line was
 * settled, enforces the line-balance rule, refreshes the line + payments +
 * cheque details, rewrites the shop ledger row, and recomputes form totals.
 *
 *   cash + cheque_total + credit + cancelled = bill_amount
 */
class PaymentReconciler
{
    /**
     * @param  array{
     *   cancellation?: string, cancelled_amount?: float|string,
     *   cash_amount?: float|string, credit_amount?: float|string,
     *   cheques?: array<int, array{amount: float|string, cheque_number?: string, bank_name?: string, branch?: ?string, deposit_date?: string}>,
     *   note?: ?string, received_date?: ?string
     * }  $data
     */
    public function reconcileLine(CashFormLine $line, array $data): CashFormLine
    {
        $bill = Money::round($line->bill_amount);
        $cancellation = $data['cancellation'] ?? 'none';

        $cash = Money::round($data['cash_amount'] ?? 0);
        $credit = Money::round($data['credit_amount'] ?? 0);
        $cheques = array_values(array_filter(
            $data['cheques'] ?? [],
            fn ($c) => Money::round($c['amount'] ?? 0) > 0
        ));
        $chequeTotal = Money::round(collect($cheques)->sum(fn ($c) => Money::round($c['amount'])));

        // Derive cancellation/purchased figures.
        [$cancelled, $purchased, $status] = $this->resolveCancellation($bill, $cancellation, $data);

        if ($cancellation === 'full') {
            $cash = $credit = $chequeTotal = 0.0;
            $cheques = [];
        }

        $this->guardBalance($bill, $cash, $chequeTotal, $credit, $cancelled);
        $this->guardCheques($cheques);

        $receivedDate = $data['received_date'] ?? optional($line->cashForm)->form_date?->toDateString() ?? now()->toDateString();

        return DB::transaction(function () use ($line, $cash, $credit, $cheques, $chequeTotal, $cancelled, $purchased, $status, $receivedDate, $data) {
            // Rebuild payments + cheque details for this line.
            $line->payments()->each(function (Payment $p) {
                $p->chequeDetail()->delete();
                $p->delete();
            });

            $shopId = $line->shop_id;
            $dealershipId = $line->cashForm->dealership_id;

            if ($cash > 0) {
                Payment::create([
                    'cash_form_line_id' => $line->id, 'shop_id' => $shopId, 'dealership_id' => $dealershipId,
                    'method' => PaymentMethod::Cash, 'amount' => $cash, 'received_date' => $receivedDate,
                ]);
            }

            foreach ($cheques as $cheque) {
                $payment = Payment::create([
                    'cash_form_line_id' => $line->id, 'shop_id' => $shopId, 'dealership_id' => $dealershipId,
                    'method' => PaymentMethod::Cheque, 'amount' => Money::round($cheque['amount']), 'received_date' => $receivedDate,
                ]);
                $payment->chequeDetail()->create([
                    'cheque_number' => $cheque['cheque_number'],
                    'bank_name' => $cheque['bank_name'],
                    'branch' => $cheque['branch'] ?? null,
                    'deposit_date' => $cheque['deposit_date'],
                ]);
            }

            if ($credit > 0) {
                Payment::create([
                    'cash_form_line_id' => $line->id, 'shop_id' => $shopId, 'dealership_id' => $dealershipId,
                    'method' => PaymentMethod::Credit, 'amount' => $credit, 'received_date' => $receivedDate,
                ]);
            }

            $line->update([
                'cancelled_amount' => $cancelled,
                'purchased_amount' => $purchased,
                'cash_amount' => $cash,
                'cheque_amount' => $chequeTotal,
                'credit_amount' => $credit,
                'status' => $status,
                'note' => $data['note'] ?? $line->note,
                'reconciled_at' => now(),
            ]);

            $this->writeLedger($line, $receivedDate, $status);
            $this->recomputeForm($line->cashForm);

            return $line->fresh();
        });
    }

    private function resolveCancellation(float $bill, string $cancellation, array $data): array
    {
        return match ($cancellation) {
            'full' => [$bill, 0.0, LineStatus::Cancelled],
            'partial' => (function () use ($bill, $data) {
                $cancelled = Money::round($data['cancelled_amount'] ?? 0);
                if ($cancelled <= 0 || $cancelled >= $bill) {
                    throw ValidationException::withMessages([
                        'cancelled_amount' => 'Partial cancellation must be greater than 0 and less than the bill amount.',
                    ]);
                }

                return [$cancelled, Money::round($bill - $cancelled), LineStatus::PartiallyCancelled];
            })(),
            default => [0.0, $bill, LineStatus::Completed],
        };
    }

    private function guardBalance(float $bill, float $cash, float $chequeTotal, float $credit, float $cancelled): void
    {
        $sum = Money::round($cash + $chequeTotal + $credit + $cancelled);
        if (abs($sum - $bill) > 0.001) {
            throw ValidationException::withMessages([
                'balance' => "Line does not balance: cash + cheque + credit + cancelled (".number_format($sum, 2).") must equal the bill (".number_format($bill, 2).").",
            ]);
        }
    }

    private function guardCheques(array $cheques): void
    {
        foreach ($cheques as $i => $cheque) {
            foreach (['cheque_number', 'bank_name', 'deposit_date'] as $field) {
                if (blank($cheque[$field] ?? null)) {
                    throw ValidationException::withMessages([
                        "cheques.$i.$field" => "Cheque #".($i + 1)." requires a $field.",
                    ]);
                }
            }

            if (! preg_match('/^\d{6}$/', (string) $cheque['cheque_number'])) {
                throw ValidationException::withMessages([
                    "cheques.$i.cheque_number" => "Cheque #".($i + 1)." number must be exactly 6 digits.",
                ]);
            }
        }
    }

    /** One ledger row per line, kept in sync with the current outcome. */
    private function writeLedger(CashFormLine $line, string $receivedDate, LineStatus $status): void
    {
        $line->transactions()->delete();

        $line->transactions()->create([
            'shop_id' => $line->shop_id,
            'dealership_id' => $line->cashForm->dealership_id,
            'route_id' => $line->cashForm->route_id,
            'cash_form_id' => $line->cash_form_id,
            'transaction_date' => $receivedDate,
            'bill_amount' => $line->bill_amount,
            'purchased_amount' => $line->purchased_amount,
            'cancelled_amount' => $line->cancelled_amount,
            'cash_amount' => $line->cash_amount,
            'cheque_amount' => $line->cheque_amount,
            'credit_amount' => $line->credit_amount,
            'outcome' => match ($status) {
                LineStatus::Cancelled => TransactionOutcome::Cancelled,
                LineStatus::PartiallyCancelled => TransactionOutcome::PartiallyCancelled,
                default => TransactionOutcome::Completed,
            },
        ]);
    }

    public function recomputeForm(CashForm $form): void
    {
        $lines = $form->lines()->get();

        $form->update([
            'total_billed' => Money::round($lines->sum('bill_amount')),
            'total_cash' => Money::round($lines->sum('cash_amount')),
            'total_cheque' => Money::round($lines->sum('cheque_amount')),
            'total_credit' => Money::round($lines->sum('credit_amount')),
            'total_cancelled' => Money::round($lines->sum('cancelled_amount')),
            'status' => $this->formStatus($lines),
        ]);
    }

    /**
     * Same totals as recomputeForm(), but never touches status. formStatus()
     * can only derive Issued/PartiallyReconciled/Reconciled — never Closed —
     * so running the normal recompute against an already-closed form would
     * silently un-close it. Used after a line is transferred off a form that
     * may already be locked.
     */
    public function recomputeTotalsOnly(CashForm $form): void
    {
        $lines = $form->lines()->get();

        $form->update([
            'total_billed' => Money::round($lines->sum('bill_amount')),
            'total_cash' => Money::round($lines->sum('cash_amount')),
            'total_cheque' => Money::round($lines->sum('cheque_amount')),
            'total_credit' => Money::round($lines->sum('credit_amount')),
            'total_cancelled' => Money::round($lines->sum('cancelled_amount')),
        ]);
    }

    private function formStatus($lines): CashFormStatus
    {
        $total = $lines->count();
        $reconciled = $lines->where('status', '!=', LineStatus::Pending)->count();

        return match (true) {
            $total === 0 || $reconciled === 0 => CashFormStatus::Issued,
            $reconciled < $total => CashFormStatus::PartiallyReconciled,
            default => CashFormStatus::Reconciled,
        };
    }
}
