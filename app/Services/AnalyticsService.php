<?php

namespace App\Services;

use App\Enums\ChequeStatus;
use App\Enums\VehicleExpenseCategory;
use App\Models\BouncedChequeSettlementChequeDetail;
use App\Models\CashForm;
use App\Models\ChequeDetail;
use App\Models\ClaimForm;
use App\Models\ClaimType;
use App\Models\CreditPaymentChequeDetail;
use App\Models\DistributionExpense;
use App\Models\Purchase;
use App\Models\PurchasePaymentChequeDetail;
use App\Models\Shop;
use App\Models\ShopTransaction;
use App\Models\StatutoryPayment;
use App\Models\TaxPayment;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-model aggregations for the dashboard and shop drill-down (spec §10).
 * Operational/receivables/cancellation figures read from the shop_transactions
 * ledger; the cheque pipeline reads from cheque_details.
 */
class AnalyticsService
{
    /**
     * Only forms that have been explicitly completed feed dashboards & reports.
     * Partially-entered or "ready to complete" forms are excluded until a clerk
     * clicks "Complete reconciliation".
     */
    private const FINALIZED_STATUS = 'closed';

    /**
     * @param  array{dealership_id?:int|null, route_id?:int|null, vehicle_id?:int|null, from?:string|null, to?:string|null}  $filters
     */
    public function operationalSummary(array $filters = []): array
    {
        $ledger = $this->ledgerQuery($filters);

        $billed = (float) (clone $ledger)->sum('bill_amount');
        $cash = (float) (clone $ledger)->sum('cash_amount');
        $cheque = (float) (clone $ledger)->sum('cheque_amount');
        $credit = (float) (clone $ledger)->sum('credit_amount');
        $cancelled = (float) (clone $ledger)->sum('cancelled_amount');
        $purchased = (float) (clone $ledger)->sum('purchased_amount');

        // Credit later repaid via CreditPaymentService counts against the
        // bill it was allocated to (FIFO), not the day it was paid — so a
        // payment made today can still close out last month's outstanding
        // credit for this period's figures.
        $creditCollected = (float) (clone $ledger)
            ->join('credit_payment_allocations', 'credit_payment_allocations.shop_transaction_id', '=', 'shop_transactions.id')
            ->join('credit_payments', 'credit_payments.id', '=', 'credit_payment_allocations.credit_payment_id')
            ->whereNull('credit_payments.reversed_at')
            ->sum('credit_payment_allocations.amount');

        $collected = $cash + $cheque + $creditCollected;
        $credit = round($credit - $creditCollected, 2);
        $collectionRate = $purchased > 0 ? round($collected / $purchased * 100, 1) : 0.0;

        $forms = CashForm::query()
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->where('dealership_id', $v))
            ->when($filters['route_id'] ?? null, fn ($q, $v) => $q->where('route_id', $v))
            ->when($filters['vehicle_id'] ?? null, fn ($q, $v) => $q->where('vehicle_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('form_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('form_date', '<=', $v));

        return [
            'billed' => $billed,
            'cash' => $cash,
            'cheque' => $cheque,
            'credit' => $credit,
            'cancelled' => $cancelled,
            'purchased' => $purchased,
            'collected' => $collected,
            'collection_rate' => $collectionRate,
            'forms_total' => (clone $forms)->count(),
            'forms_reconciled' => (clone $forms)->where('status', self::FINALIZED_STATUS)->count(),
        ];
    }

    /**
     * Billed/cash/cheque/credit/cancelled totals grouped by dealership, each
     * with its routes broken out underneath — the collection summary report.
     */
    public function collectionSummaryByDealership(array $filters = []): Collection
    {
        $rows = $this->ledgerQuery($filters)
            ->selectRaw('dealership_id, route_id,
                COALESCE(SUM(bill_amount),0) as billed,
                COALESCE(SUM(cash_amount),0) as cash,
                COALESCE(SUM(cheque_amount),0) as cheque,
                COALESCE(SUM(credit_amount),0) as credit,
                COALESCE(SUM(cancelled_amount),0) as cancelled,
                COALESCE(SUM(purchased_amount),0) as purchased')
            ->with(['dealership', 'route'])
            ->groupBy('dealership_id', 'route_id')
            ->get();

        return $rows->groupBy('dealership_id')
            ->map(fn ($group) => (object) [
                'dealership' => $group->first()->dealership,
                'routes' => $group->sortBy(fn ($r) => $r->route?->name)->values(),
                'billed' => round($group->sum('billed'), 2),
                'cash' => round($group->sum('cash'), 2),
                'cheque' => round($group->sum('cheque'), 2),
                'credit' => round($group->sum('credit'), 2),
                'cancelled' => round($group->sum('cancelled'), 2),
                'purchased' => round($group->sum('purchased'), 2),
            ])
            ->sortBy(fn ($d) => $d->dealership?->name)
            ->values();
    }

    /** Cheque pipeline grouped by deposit date and by status. */
    /**
     * Merges two cheque sources: ordinary bill-line cheques and
     * credit-repayment cheques (App\Models\CreditPaymentChequeDetail). Both
     * stay out of the pipeline while still "draft": a bill-line cheque until
     * its cash form is completed, a credit-repayment cheque recorded from a
     * reconcile screen until that same form is completed (one recorded
     * standalone, via the Credit Payments page, has no draft state at all).
     */
    public function chequePipeline(array $filters = []): array
    {
        $bill = ChequeDetail::query()
            ->whereHas('payment.line.cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->whereHas('payment', fn ($p) => $p->where('dealership_id', $v)));

        $credit = CreditPaymentChequeDetail::query()
            ->whereHas('creditPayment', function ($q) {
                $q->whereNull('cash_form_id')
                    ->orWhereHas('cashForm', fn ($q2) => $q2->where('status', self::FINALIZED_STATUS));
            })
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->whereHas('creditPayment', fn ($p) => $p->where('dealership_id', $v)));

        $billByStatus = (clone $bill)
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(payments.amount),0) as total')
            ->join('payments', 'payments.id', '=', 'cheque_details.payment_id')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($r) => $r->status->value);

        $creditByStatus = (clone $credit)
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(credit_payments.amount),0) as total')
            ->join('credit_payments', 'credit_payments.id', '=', 'credit_payment_cheque_details.credit_payment_id')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($r) => $r->status->value);

        $byStatus = collect(ChequeStatus::cases())->mapWithKeys(function (ChequeStatus $status) use ($billByStatus, $creditByStatus) {
            $b = $billByStatus->get($status->value);
            $c = $creditByStatus->get($status->value);

            return [$status->value => (object) [
                'status' => $status,
                'count' => ($b->count ?? 0) + ($c->count ?? 0),
                'total' => round((float) ($b->total ?? 0) + (float) ($c->total ?? 0), 2),
            ]];
        });

        $billUpcoming = (clone $bill)->outstanding()
            ->join('payments', 'payments.id', '=', 'cheque_details.payment_id')
            ->selectRaw('deposit_date, COUNT(*) as count, COALESCE(SUM(payments.amount),0) as total')
            ->groupBy('deposit_date')
            ->get();

        $creditUpcoming = (clone $credit)->outstanding()
            ->join('credit_payments', 'credit_payments.id', '=', 'credit_payment_cheque_details.credit_payment_id')
            ->selectRaw('deposit_date, COUNT(*) as count, COALESCE(SUM(credit_payments.amount),0) as total')
            ->groupBy('deposit_date')
            ->get();

        $upcoming = $billUpcoming->concat($creditUpcoming)
            ->groupBy(fn ($r) => (string) $r->deposit_date)
            ->map(fn ($group) => (object) [
                'deposit_date' => $group->first()->deposit_date,
                'count' => $group->sum('count'),
                'total' => round($group->sum('total'), 2),
            ])
            ->sortBy('deposit_date')
            ->values();

        $today = Carbon::today();
        $overdue = (clone $bill)->where('status', ChequeStatus::Pending->value)->whereDate('deposit_date', '<', $today)->count()
            + (clone $credit)->where('status', ChequeStatus::Pending->value)->whereDate('deposit_date', '<', $today)->count();

        $bounced = (clone $bill)->whereIn('status', [ChequeStatus::Bounced->value, ChequeStatus::Returned->value])->count()
            + (clone $credit)->whereIn('status', [ChequeStatus::Bounced->value, ChequeStatus::Returned->value])->count();

        return [
            'by_status' => $byStatus,
            'upcoming' => $upcoming,
            'overdue_pending' => $overdue,
            'bounced' => $bounced,
        ];
    }

    /**
     * Outgoing cheques K.M.S. has written to dealerships for credit purchases, still
     * pending and claimable within the next few days — so there's enough balance in
     * the bank before a dealership presents one. Unlike chequePipeline() (money coming
     * in), this is money about to leave the account.
     */
    public function purchaseChequesDueSoon(int $withinDays = 2): array
    {
        $today = Carbon::today();
        $cutoff = $today->copy()->addDays($withinDays);

        $rows = PurchasePaymentChequeDetail::query()
            ->where('status', ChequeStatus::Pending->value)
            ->whereDate('claim_date', '>=', $today)
            ->whereDate('claim_date', '<=', $cutoff)
            ->whereHas('purchasePayment', fn ($q) => $q->whereNull('reversed_at'))
            ->with('purchasePayment.dealership')
            ->orderBy('claim_date')
            ->get();

        return [
            'count' => $rows->count(),
            'total' => round((float) $rows->sum(fn (PurchasePaymentChequeDetail $r) => (float) $r->purchasePayment->amount), 2),
            'rows' => $rows,
        ];
    }

    /**
     * Active vehicles whose revenue licence and/or insurance is already expired
     * or due to expire within the lookahead window — flagged per-document (a
     * vehicle can need either or both renewed) so the UI can tell "Expired"
     * from "due soon" the same way creditGracePeriodExceeded() distinguishes
     * is_exceeded, in one pass rather than two separate queries.
     */
    public function vehiclesWithExpiringDocuments(int $withinDays = 30): array
    {
        $today = Carbon::today();
        $cutoff = $today->copy()->addDays($withinDays);

        $rows = Vehicle::query()
            ->active()
            ->where(function ($q) use ($cutoff) {
                $q->whereDate('revenue_licence_expiry_date', '<=', $cutoff)
                    ->orWhereDate('insurance_expiry_date', '<=', $cutoff);
            })
            ->with('dealership')
            ->orderBy('registration_no')
            ->get()
            ->map(function (Vehicle $v) use ($today, $cutoff) {
                $v->revenue_licence_due = $v->revenue_licence_expiry_date !== null && $v->revenue_licence_expiry_date->lessThanOrEqualTo($cutoff);
                $v->revenue_licence_expired = $v->revenue_licence_expiry_date !== null && $today->greaterThanOrEqualTo($v->revenue_licence_expiry_date);
                $v->insurance_due = $v->insurance_expiry_date !== null && $v->insurance_expiry_date->lessThanOrEqualTo($cutoff);
                $v->insurance_expired = $v->insurance_expiry_date !== null && $today->greaterThanOrEqualTo($v->insurance_expiry_date);

                return $v;
            });

        return [
            'count' => $rows->count(),
            'rows' => $rows,
        ];
    }

    /**
     * Stock purchased from each dealership's company, cash or on credit —
     * the mirror of collectionSummaryByDealership() but for money leaving
     * the business rather than coming in. A reversed cash payment leaves the
     * underlying purchase on the books (the goods were still bought) but no
     * longer counts as cash that actually left the till, so it's broken out
     * on its own rather than folded into "paid". A reversed credit payment
     * needs no such handling — it already flips payment_status back to
     * 'unpaid', which lands it in "outstanding" automatically. Each group
     * carries both the dealership-level subtotals and the individual
     * purchases themselves (oldest first) — the Purchasing Report lists
     * every purchase one by one under its dealership, not just totals.
     *
     * @param  array{dealership_id?:int|null, from?:string|null, to?:string|null}  $filters
     */
    public function purchasesByDealership(array $filters = []): Collection
    {
        $purchases = Purchase::query()
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->where('dealership_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('purchased_on', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('purchased_on', '<=', $v))
            ->with(['dealership', 'payment.chequeDetail', 'payment.reversedBy'])
            ->orderBy('purchased_on')
            ->orderBy('id')
            ->get();

        return $purchases->groupBy('dealership_id')
            ->map(function (Collection $group) {
                $cash = $group->where('method', 'cash');
                // Credit and cheque purchases share the same paid/unpaid lifecycle: a cheque
                // purchase starts paid but reopens to unpaid if the cheque bounces (mirroring a
                // credit purchase awaiting settlement), so both are totalled together here.
                $creditOrCheque = $group->whereIn('method', ['credit', 'cheque']);

                $cashPaid = $cash->reject(fn (Purchase $p) => $p->payment?->reversed_at !== null);
                $cashReversed = $cash->filter(fn (Purchase $p) => $p->payment?->reversed_at !== null);

                return (object) [
                    'dealership' => $group->first()->dealership,
                    'purchases' => $group->values(),
                    'purchase_count' => $group->count(),
                    'total' => round((float) $group->sum('amount'), 2),
                    'paid' => round((float) $cashPaid->sum('amount') + (float) $creditOrCheque->where('payment_status', 'paid')->sum('amount'), 2),
                    'outstanding' => round((float) $creditOrCheque->where('payment_status', 'unpaid')->sum('amount'), 2),
                    'reversed' => round((float) $cashReversed->sum('amount'), 2),
                ];
            })
            ->sortBy(fn ($row) => $row->dealership?->name)
            ->values();
    }

    /**
     * Fuel/repair/maintenance/insurance/other costs logged against each
     * vehicle, grouped by vehicle with a per-category subtotal alongside
     * the individual expense rows (oldest first) — the Vehicle Expenses
     * Report lists every expense one by one under its vehicle, the same
     * shape as purchasesByDealership().
     *
     * @param  array{vehicle_id?:int|null, from?:string|null, to?:string|null}  $filters
     */
    public function vehicleExpensesByVehicle(array $filters = []): Collection
    {
        $expenses = VehicleExpense::query()
            ->when($filters['vehicle_id'] ?? null, fn ($q, $v) => $q->where('vehicle_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->with(['vehicle', 'recordedBy'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        return $expenses->groupBy('vehicle_id')
            ->map(function (Collection $group) {
                $byCategory = collect(VehicleExpenseCategory::cases())
                    ->mapWithKeys(fn ($category) => [
                        $category->value => round((float) $group->where('category', $category)->sum('amount'), 2),
                    ]);

                return (object) [
                    'vehicle' => $group->first()->vehicle,
                    'expenses' => $group->values(),
                    'expense_count' => $group->count(),
                    'total' => round((float) $group->sum('amount'), 2),
                    'by_category' => $byCategory,
                ];
            })
            ->sortBy(fn ($row) => $row->vehicle?->registration_no)
            ->values();
    }

    /**
     * Every cheque received (bill payments, credit repayments, and bounced-cheque
     * settlements — the three tables a cheque can live in), scoped to a date range
     * on when it was actually received from the shop, not its deposit date, and
     * optionally to a set of dealerships. Powers the Cheque Report export.
     *
     * @param  array{dealership_ids?:array<int,int>, from?:string|null, to?:string|null}  $filters
     */
    public function chequesReceivedReport(array $filters = []): array
    {
        $dealershipIds = array_filter($filters['dealership_ids'] ?? []);

        $bill = ChequeDetail::query()
            ->join('payments', 'payments.id', '=', 'cheque_details.payment_id')
            ->select('cheque_details.*')
            ->with(['payment.shop', 'payment.dealership'])
            ->whereHas('payment.line.cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->when($dealershipIds, fn ($q) => $q->whereIn('payments.dealership_id', $dealershipIds))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('payments.received_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('payments.received_date', '<=', $v))
            ->get()
            ->map(fn (ChequeDetail $c) => (object) [
                'received_date' => $c->payment->received_date,
                'shop' => $c->payment->shop,
                'dealership' => $c->payment->dealership,
                'cheque_number' => $c->cheque_number,
                'bank_name' => $c->bank_name,
                'amount' => (float) $c->payment->amount,
                'deposit_date' => $c->deposit_date,
                'status' => $c->status,
                'source' => 'Bill payment',
            ]);

        $credit = CreditPaymentChequeDetail::query()
            ->join('credit_payments', 'credit_payments.id', '=', 'credit_payment_cheque_details.credit_payment_id')
            ->select('credit_payment_cheque_details.*')
            ->with(['creditPayment.shop', 'creditPayment.dealership'])
            ->whereHas('creditPayment', function ($q) {
                $q->whereNull('cash_form_id')
                    ->orWhereHas('cashForm', fn ($q2) => $q2->where('status', self::FINALIZED_STATUS));
            })
            ->when($dealershipIds, fn ($q) => $q->whereIn('credit_payments.dealership_id', $dealershipIds))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('credit_payments.paid_on', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('credit_payments.paid_on', '<=', $v))
            ->get()
            ->map(fn (CreditPaymentChequeDetail $c) => (object) [
                'received_date' => $c->creditPayment->paid_on,
                'shop' => $c->creditPayment->shop,
                'dealership' => $c->creditPayment->dealership,
                'cheque_number' => $c->cheque_number,
                'bank_name' => $c->bank_name,
                'amount' => (float) $c->creditPayment->amount,
                'deposit_date' => $c->deposit_date,
                'status' => $c->status,
                'source' => 'Credit repayment',
            ]);

        $settlement = BouncedChequeSettlementChequeDetail::query()
            ->join('bounced_cheque_settlements', 'bounced_cheque_settlements.id', '=', 'bounced_cheque_settlement_cheque_details.bounced_cheque_settlement_id')
            ->select('bounced_cheque_settlement_cheque_details.*')
            ->with(['settlement.shop', 'settlement.dealership'])
            ->when($dealershipIds, fn ($q) => $q->whereIn('bounced_cheque_settlements.dealership_id', $dealershipIds))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('bounced_cheque_settlements.paid_on', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('bounced_cheque_settlements.paid_on', '<=', $v))
            ->get()
            ->map(fn (BouncedChequeSettlementChequeDetail $c) => (object) [
                'received_date' => $c->settlement->paid_on,
                'shop' => $c->settlement->shop,
                'dealership' => $c->settlement->dealership,
                'cheque_number' => $c->cheque_number,
                'bank_name' => $c->bank_name,
                'amount' => (float) $c->settlement->amount,
                'deposit_date' => $c->deposit_date,
                'status' => $c->status,
                'source' => 'Bounce settlement',
            ]);

        $rows = $bill->concat($credit)->concat($settlement)
            ->sortBy('received_date')
            ->values();

        $byStatus = $rows->groupBy(fn ($r) => $r->status->value)
            ->map(fn ($group, $status) => (object) [
                'status' => $group->first()->status,
                'count' => $group->count(),
                'total' => round($group->sum('amount'), 2),
            ])
            ->values();

        return [
            'rows' => $rows,
            'by_status' => $byStatus,
            'count' => $rows->count(),
            'total' => round($rows->sum('amount'), 2),
        ];
    }

    /**
     * Outstanding credit (receivables) by dealership, plus ageing buckets.
     * By default ignores the from/to report range — a balance stays
     * outstanding (and ages) regardless of which reporting window is
     * currently selected, which is what the dashboard's "Credit ageing"
     * widget wants (today's true balance, always). Pass
     * $scopeToDateRange = true (the Credit Report export does) to instead
     * scope to bills whose own transaction_date falls in that range —
     * "what's still owed from bills issued in this period," a different
     * question from the live snapshot. Nets out anything already collected
     * via CreditPayment allocations either way.
     */
    public function receivables(array $filters = [], bool $scopeToDateRange = false): array
    {
        if (! $scopeToDateRange) {
            $filters = array_diff_key($filters, array_flip(['from', 'to']));
        }

        $rows = $this->outstandingCreditRows($filters);
        $today = Carbon::today();

        $bucketOf = function ($t) use ($today) {
            $age = $t->transaction_date->diffInDays($today);

            return match (true) {
                $age <= 7 => '0-7',
                $age <= 14 => '8-14',
                $age <= 21 => '15-21',
                $age <= 30 => '22-30',
                $age <= 45 => '31-45',
                $age <= 60 => '46-60',
                default => '61+',
            };
        };

        $buckets = ['0-7' => 0.0, '8-14' => 0.0, '15-21' => 0.0, '22-30' => 0.0, '31-45' => 0.0, '46-60' => 0.0, '61+' => 0.0];
        foreach ($rows as $t) {
            $buckets[$bucketOf($t)] += $t->remaining;
        }

        $byDealership = $rows->groupBy('dealership_id')
            ->map(fn ($group) => (object) [
                'dealership_id' => $group->first()->dealership_id,
                'dealership' => $group->first()->dealership,
                'total' => round($group->sum('remaining'), 2),
            ])
            ->values();

        // Which shops sit in which ageing bucket — the drill-down behind the ageing widget.
        $byShop = $rows->groupBy('shop_id')
            ->map(function ($group) use ($bucketOf) {
                $shopBuckets = ['0-7' => 0.0, '8-14' => 0.0, '15-21' => 0.0, '22-30' => 0.0, '31-45' => 0.0, '46-60' => 0.0, '61+' => 0.0];
                foreach ($group as $t) {
                    $shopBuckets[$bucketOf($t)] += $t->remaining;
                }

                return (object) [
                    'shop_id' => $group->first()->shop_id,
                    'shop' => $group->first()->shop,
                    'buckets' => $shopBuckets,
                    'total' => round(array_sum($shopBuckets), 2),
                ];
            })
            ->sortByDesc('total')
            ->values();

        return [
            'by_dealership' => $byDealership,
            'by_shop' => $byShop,
            'ageing' => $buckets,
            'total' => array_sum($buckets),
        ];
    }

    /**
     * Outstanding credit, grouped by dealership then shop, that has aged past
     * that dealership's grace period — days counted from the cash form's own
     * date (form_date, i.e. when the bill was actually issued), not when the
     * form was later reconciled/closed or the transaction was written. Still
     * only considers forms that have actually been reconciled (closed_at set)
     * — outstandingCreditRows() already restricts to closed forms, this just
     * guards the same invariant at this level too. A transaction whose grace
     * period runs out today already counts as
     * exceeded (not just strictly-in-the-past ones). Also includes balances
     * that will exceed their grace period within the next $withinDays days,
     * so the dashboard can warn before it happens, not just after — each
     * shop row is tagged is_exceeded so the two can still be told apart.
     * This powers the dashboard's grace-period table. Like receivables(),
     * ignores from/to — a balance that's exceeded its grace period stays
     * exceeded regardless of which reporting window is selected. Stripped
     * explicitly here (not just relying on outstandingCreditRows() to leave
     * them unhandled) so that stays true even if a caller other than
     * receivables() someday starts passing dated filters through it.
     */
    public function creditGracePeriodExceeded(array $filters = [], int $withinDays = 2): Collection
    {
        $filters = array_diff_key($filters, array_flip(['from', 'to']));

        $today = Carbon::today();
        $cutoff = $today->copy()->addDays($withinDays);

        $exceeded = $this->outstandingCreditRows($filters)
            ->filter(fn (ShopTransaction $t) => $t->cashForm?->closed_at !== null)
            ->map(function (ShopTransaction $t) {
                $graceDays = (int) ($t->dealership?->grace_period_days ?? 0);
                $t->exceed_date = $t->cashForm->form_date->copy()->startOfDay()->addDays($graceDays);

                return $t;
            })
            ->filter(fn (ShopTransaction $t) => $cutoff->greaterThanOrEqualTo($t->exceed_date));

        return $exceeded->groupBy('dealership_id')
            ->map(function (Collection $group) use ($today) {
                $shops = $group->groupBy('shop_id')
                    ->map(function (Collection $shopGroup) use ($today) {
                        $exceedDate = $shopGroup->min('exceed_date');

                        return (object) [
                            'shop_id' => $shopGroup->first()->shop_id,
                            'shop' => $shopGroup->first()->shop,
                            'exceeded_amount' => round($shopGroup->sum('remaining'), 2),
                            'exceed_date' => $exceedDate,
                            'is_exceeded' => $today->greaterThanOrEqualTo($exceedDate),
                        ];
                    })
                    ->sortByDesc('exceeded_amount')
                    ->sortBy(fn ($s) => $s->is_exceeded ? 0 : 1)
                    ->values();

                return (object) [
                    'dealership_id' => $group->first()->dealership_id,
                    'dealership' => $group->first()->dealership,
                    'shops' => $shops,
                    'total' => round($shops->sum('exceeded_amount'), 2),
                ];
            })
            ->sortBy(fn ($d) => $d->dealership?->name)
            ->values();
    }

    /**
     * Closed-form transactions with credit still owing (after payments),
     * each tagged with its remaining balance. from/to (when present) scope
     * to the bill's own transaction_date — only receivables() ever passes
     * them through, and only when explicitly asked to via $scopeToDateRange.
     */
    private function outstandingCreditRows(array $filters): Collection
    {
        return ShopTransaction::query()
            ->whereHas('cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->where('dealership_id', $v))
            ->when($filters['route_id'] ?? null, fn ($q, $v) => $q->where('route_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('transaction_date', '<=', $v))
            ->where('credit_amount', '>', 0)
            ->withSum(['creditPaymentAllocations as allocated'], 'amount')
            ->with(['dealership', 'cashForm', 'shop' => fn ($q) => $q->withTrashed()])
            ->get()
            ->map(function (ShopTransaction $t) {
                $t->remaining = round((float) $t->credit_amount - (float) ($t->allocated ?? 0), 2);

                return $t;
            })
            ->filter(fn (ShopTransaction $t) => $t->remaining > 0.001)
            ->values();
    }

    /** Full vs partial cancellation counts and value. */
    public function cancellations(array $filters = []): array
    {
        $rows = $this->ledgerQuery($filters)
            ->selectRaw("outcome, COUNT(*) as count, COALESCE(SUM(cancelled_amount),0) as total")
            ->whereIn('outcome', ['cancelled', 'partially_cancelled'])
            ->groupBy('outcome')
            ->get()
            ->keyBy(fn ($r) => $r->outcome->value);

        return [
            'full' => $rows->get('cancelled'),
            'partial' => $rows->get('partially_cancelled'),
        ];
    }

    /** Payment-method split for a simple chart. */
    public function paymentSplit(array $filters = []): array
    {
        $s = $this->operationalSummary($filters);

        return [
            'cash' => $s['cash'],
            'cheque' => $s['cheque'],
            'credit' => $s['credit'],
            'cancelled' => $s['cancelled'],
        ];
    }

    // ---- Shop drill-down (consolidated view) ----

    /** Dealership × payment-method breakdown for one shop. `credit` is net of any CreditPayment allocations. */
    public function shopBreakdown(Shop $shop): Collection
    {
        return ShopTransaction::query()
            ->where('shop_id', $shop->id)
            ->whereHas('cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->withSum(['creditPaymentAllocations as credit_paid'], 'amount')
            ->with('dealership')
            ->get()
            ->groupBy('dealership_id')
            ->map(fn (Collection $group) => (object) [
                'dealership_id' => $group->first()->dealership_id,
                'dealership' => $group->first()->dealership,
                'billed' => round($group->sum('bill_amount'), 2),
                'cash' => round($group->sum('cash_amount'), 2),
                'cheque' => round($group->sum('cheque_amount'), 2),
                'credit' => round($group->sum(fn ($t) => (float) $t->credit_amount - (float) ($t->credit_paid ?? 0)), 2),
                'cancelled' => round($group->sum('cancelled_amount'), 2),
            ])
            ->values();
    }

    public function shopCheques(Shop $shop): Collection
    {
        return ChequeDetail::query()
            ->whereHas('payment', fn ($p) => $p->where('shop_id', $shop->id))
            ->whereHas('payment.line.cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->with('payment.dealership')
            ->orderBy('deposit_date')
            ->get();
    }

    public function shopTimeline(Shop $shop, int $limit = 50): Collection
    {
        return ShopTransaction::query()
            ->where('shop_id', $shop->id)
            ->whereHas('cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->with(['dealership', 'cashForm'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Company claims grouped by dealership, each with its per-type submitted
     * vs. claimed subtotals alongside the raw claim files (with their lines)
     * themselves — the same shape as purchasesByDealership() /
     * vehicleExpensesByVehicle(). Scoped to claim files whose own date range
     * overlaps the requested window, matching the filter semantics already
     * used on the Claims list page.
     *
     * @param  array{dealership_id?:int|null, from?:string|null, to?:string|null}  $filters
     */
    public function claimsByDealership(array $filters = []): Collection
    {
        $forms = ClaimForm::query()
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->where('dealership_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('date_from', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('date_to', '<=', $v))
            ->with(['dealership', 'lines.claimType'])
            ->orderBy('date_from')
            ->orderBy('id')
            ->get();

        $types = ClaimType::query()->orderBy('name')->get();

        return $forms->groupBy('dealership_id')
            ->map(function (Collection $group) use ($types) {
                $lines = $group->flatMap->lines;

                $byType = $types->map(fn (ClaimType $type) => (object) [
                    'claim_type' => $type,
                    'amount' => round((float) $lines->where('claim_type_id', $type->id)->sum('amount'), 2),
                    'claimed_amount' => round((float) $lines->where('claim_type_id', $type->id)->sum('claimed_amount'), 2),
                ]);

                return (object) [
                    'dealership' => $group->first()->dealership,
                    'forms' => $group->values(),
                    'form_count' => $group->count(),
                    'total_amount' => round((float) $lines->sum('amount'), 2),
                    'total_claimed' => round((float) $lines->sum('claimed_amount'), 2),
                    'total_variance' => round((float) $lines->sum('amount') - (float) $lines->sum('claimed_amount'), 2),
                    'by_type' => $byType,
                ];
            })
            ->sortBy(fn ($row) => $row->dealership?->name)
            ->values();
    }

    /**
     * Every EPF/ETF payment in the window, plus a subtotal per type — a flat
     * transactional log rather than a dealership-grouped report, since
     * statutory payments aren't tied to a dealership.
     *
     * @param  array{type?:string|null, from?:string|null, to?:string|null}  $filters
     */
    public function statutoryPaymentsReport(array $filters = []): array
    {
        $rows = StatutoryPayment::query()
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('payment_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('payment_date', '<=', $v))
            ->with('recordedBy')
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $byType = $rows->groupBy(fn (StatutoryPayment $r) => $r->type->value)
            ->map(fn ($group) => (object) [
                'type' => $group->first()->type,
                'count' => $group->count(),
                'total' => round((float) $group->sum('amount'), 2),
            ])
            ->values();

        return [
            'rows' => $rows,
            'by_type' => $byType,
            'count' => $rows->count(),
            'total' => round((float) $rows->sum('amount'), 2),
        ];
    }

    /**
     * Every tax payment in the window, plus a subtotal per tax type — the
     * same flat shape as statutoryPaymentsReport(), since tax payments
     * likewise aren't tied to a dealership.
     *
     * @param  array{tax_type_id?:int|null, from?:string|null, to?:string|null}  $filters
     */
    public function taxPaymentsReport(array $filters = []): array
    {
        $rows = TaxPayment::query()
            ->when($filters['tax_type_id'] ?? null, fn ($q, $v) => $q->where('tax_type_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('payment_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('payment_date', '<=', $v))
            ->with(['taxType', 'recordedBy'])
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $byTaxType = $rows->groupBy('tax_type_id')
            ->map(fn ($group) => (object) [
                'tax_type' => $group->first()->taxType,
                'count' => $group->count(),
                'total' => round((float) $group->sum('amount'), 2),
            ])
            ->sortBy(fn ($row) => $row->tax_type?->name)
            ->values();

        return [
            'rows' => $rows,
            'by_tax_type' => $byTaxType,
            'count' => $rows->count(),
            'total' => round((float) $rows->sum('amount'), 2),
        ];
    }

    /**
     * Every distribution expense in the window, plus a subtotal per expense
     * type and per dealership. When a single dealership is selected the
     * by_dealership breakdown will just be that one row.
     *
     * @param  array{dealership_id?:int|null, distribution_expense_type_id?:int|null, from?:string|null, to?:string|null}  $filters
     */
    public function distributionExpensesReport(array $filters = []): array
    {
        $rows = DistributionExpense::query()
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->where('dealership_id', $v))
            ->when($filters['distribution_expense_type_id'] ?? null, fn ($q, $v) => $q->where('distribution_expense_type_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('expense_date', '<=', $v))
            ->with(['dealership', 'distributionExpenseType', 'recordedBy'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $byType = $rows->groupBy('distribution_expense_type_id')
            ->map(fn ($group) => (object) [
                'expense_type' => $group->first()->distributionExpenseType,
                'count' => $group->count(),
                'total' => round((float) $group->sum('amount'), 2),
            ])
            ->sortBy(fn ($row) => $row->expense_type?->name)
            ->values();

        $byDealership = $rows->groupBy('dealership_id')
            ->map(fn ($group) => (object) [
                'dealership' => $group->first()->dealership,
                'count' => $group->count(),
                'total' => round((float) $group->sum('amount'), 2),
            ])
            ->sortBy(fn ($row) => $row->dealership?->name)
            ->values();

        return [
            'rows' => $rows,
            'by_type' => $byType,
            'by_dealership' => $byDealership,
            'count' => $rows->count(),
            'total' => round((float) $rows->sum('amount'), 2),
        ];
    }

    private function ledgerQuery(array $filters)
    {
        return ShopTransaction::query()
            // Only completed forms appear in dashboards & reports.
            ->whereHas('cashForm', fn ($q) => $q->where('status', self::FINALIZED_STATUS))
            ->when($filters['dealership_id'] ?? null, fn ($q, $v) => $q->where('shop_transactions.dealership_id', $v))
            ->when($filters['route_id'] ?? null, fn ($q, $v) => $q->where('shop_transactions.route_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('shop_transactions.transaction_date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('shop_transactions.transaction_date', '<=', $v));
    }
}
