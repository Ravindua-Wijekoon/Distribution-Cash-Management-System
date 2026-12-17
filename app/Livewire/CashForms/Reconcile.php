<?php

namespace App\Livewire\CashForms;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Enums\PaymentMethod;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\CreditPayment;
use App\Models\Shop;
use App\Services\BillTransferService;
use App\Services\CreditPaymentService;
use App\Services\PaymentReconciler;
use App\Support\Money;
use App\Support\NameNormalizer;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Reconcile cash form')]
class Reconcile extends Component
{
    public CashForm $form;

    public ?int $editingLineId = null;
    public float $editBill = 0;

    // Editor fields.
    public string $cancellation = 'none';
    public ?string $cancelled_amount = null;
    public ?string $cash_amount = null;
    public ?string $credit_amount = null;
    public array $cheques = [];
    public ?string $note = null;

    // Bulk line selection — mark several rows as fully cash or fully credit at once.
    public array $selectedLines = [];

    // Cash settlement (lorry return): pre-deposits and expenses, entered via modals.
    public bool $showDepositModal = false;
    public array $depositForm = ['amount' => null, 'bank' => '', 'reference' => ''];

    public bool $showExpenseModal = false;
    public array $expenseForm = ['description' => '', 'amount' => null];

    public bool $confirmingComplete = false;

    // Per-line shop correction.
    public ?int $shopEditingLineId = null;
    public string $shopQuery = '';
    public ?int $creatingShopForLine = null;

    // Credit payment (a shop settling an older balance while the rep is here).
    // Can be split across cash and any number of cheques at once.
    public bool $showCreditPayModal = false;
    public ?int $creditPayShopId = null;
    public string $creditPayShopSearch = '';
    public string $creditPayCashAmount = '';
    public array $creditPayCheques = [];
    public ?string $creditPayNotes = null;

    // Transfer a held line to a different cash form (same dealership + route).
    public ?int $transferLineId = null;

    // Manually add a new bill line to this form (e.g. a shop missed during import).
    public bool $showAddLineModal = false;
    public ?int $addLineShopId = null;
    public string $addLineShopSearch = '';
    public string $addLineBillAmount = '';

    public function mount(CashForm $form): void
    {
        $this->form = $form;
    }

    /** Whether the form is completed (locked from edits). */
    #[Computed]
    public function locked(): bool
    {
        return $this->form->status === CashFormStatus::Closed;
    }

    /** Guard every edit action: a completed form is read-only until reopened. */
    private function ensureEditable(): void
    {
        abort_unless(auth()->user()?->can('enter payments'), 403);
        abort_if($this->form->status === CashFormStatus::Closed, 403, 'This form is completed and locked.');
    }

    // ---- Deposits ----

    public function openDepositModal(): void
    {
        $this->ensureEditable();
        $this->depositForm = ['amount' => null, 'bank' => '', 'reference' => ''];
        $this->resetValidation();
        $this->showDepositModal = true;
    }

    public function saveDeposit(): void
    {
        $this->ensureEditable();

        $this->validate([
            'depositForm.amount' => ['required', 'numeric', 'gt:0'],
            'depositForm.bank' => ['required', 'string', 'max:120'],
            'depositForm.reference' => ['nullable', 'string', 'max:80'],
        ], [], [
            'depositForm.amount' => 'amount',
            'depositForm.bank' => 'bank',
            'depositForm.reference' => 'reference',
        ]);

        $this->form->deposits()->create([
            'amount' => Money::round($this->depositForm['amount']),
            'bank' => $this->depositForm['bank'],
            'reference' => $this->depositForm['reference'] ?: null,
        ]);

        $this->form->refresh();
        $this->showDepositModal = false;
        session()->flash('status', 'Deposit added.');
    }

    public function removeDeposit(int $id): void
    {
        $this->ensureEditable();
        $this->form->deposits()->whereKey($id)->delete();
        $this->form->refresh();
    }

    // ---- Expenses ----

    public function openExpenseModal(): void
    {
        $this->ensureEditable();
        $this->expenseForm = ['description' => '', 'amount' => null];
        $this->resetValidation();
        $this->showExpenseModal = true;
    }

    public function saveExpense(): void
    {
        $this->ensureEditable();

        $this->validate([
            'expenseForm.description' => ['required', 'string', 'max:160'],
            'expenseForm.amount' => ['required', 'numeric', 'gt:0'],
        ], [], [
            'expenseForm.description' => 'expense type',
            'expenseForm.amount' => 'amount',
        ]);

        $this->form->expenses()->create([
            'description' => $this->expenseForm['description'],
            'amount' => Money::round($this->expenseForm['amount']),
        ]);

        $this->form->refresh();
        $this->showExpenseModal = false;
        session()->flash('status', 'Expense added.');
    }

    public function removeExpense(int $id): void
    {
        $this->ensureEditable();
        $this->form->expenses()->whereKey($id)->delete();
        $this->form->refresh();
    }

    // ---- Settlement totals ----

    #[Computed]
    public function deposits()
    {
        return $this->form->deposits()->latest('id')->get();
    }

    #[Computed]
    public function expenses()
    {
        return $this->form->expenses()->latest('id')->get();
    }

    #[Computed]
    public function depositsTotal(): float
    {
        return Money::round($this->deposits->sum('amount'));
    }

    #[Computed]
    public function expensesTotal(): float
    {
        return Money::round($this->expenses->sum('amount'));
    }

    /** Cash physically collected on the route (sum of cash line outcomes). */
    #[Computed]
    public function cashCollected(): float
    {
        return Money::round($this->form->total_cash);
    }

    /** What the rep must hand over at the office after deposits & expenses. */
    #[Computed]
    public function cashToHandOver(): float
    {
        return Money::round($this->cashCollected + $this->creditPaymentsCashTotal - $this->depositsTotal - $this->expensesTotal);
    }

    #[Computed]
    public function allLinesReconciled(): bool
    {
        return $this->form->lines()->where('status', LineStatus::Pending)->doesntExist()
            && $this->form->lines()->exists();
    }

    /** Step 1: open the confirmation popup (if the form is ready). */
    public function confirmComplete(): void
    {
        $this->ensureEditable();
        $this->form->refresh();

        if (! $this->allLinesReconciled()) {
            session()->flash('error', 'Enter a payment outcome for every line before completing.');

            return;
        }

        $this->confirmingComplete = true;
    }

    public function cancelComplete(): void
    {
        $this->confirmingComplete = false;
    }

    /** Step 2: finalise & lock the form so it appears on dashboards & reports. */
    public function completeConfirmed(): void
    {
        $this->ensureEditable();
        $this->form->refresh();

        if (! $this->allLinesReconciled()) {
            $this->confirmingComplete = false;
            session()->flash('error', 'Enter a payment outcome for every line before completing.');

            return;
        }

        $this->form->update(['status' => CashFormStatus::Closed, 'closed_at' => now()]);
        $this->form->refresh();
        unset($this->allLinesReconciled, $this->locked);
        $this->confirmingComplete = false;
        session()->flash('status', 'Cash form completed and locked — it now appears on the dashboard and reports.');
    }

    /** Reopen a completed form for edits (admins only). */
    public function reopen()
    {
        abort_unless(auth()->user()?->can('edit reconciled forms'), 403);

        if ($this->form->status === CashFormStatus::Closed) {
            $this->form->update(['status' => CashFormStatus::Reconciled, 'closed_at' => null]);
            $this->form->refresh();
            session()->flash('status', 'Cash form reopened — it is hidden from reports until completed again.');
        }
    }

    public function openLine(int $lineId): void
    {
        $this->ensureEditable();
        $line = $this->form->lines()->findOrFail($lineId);
        $this->editingLineId = $line->id;
        $this->editBill = (float) $line->bill_amount;

        $this->resetValidation();

        // Pre-fill from existing state (re-edit) or defaults.
        $this->cancellation = match ($line->status->value) {
            'cancelled' => 'full',
            'partially_cancelled' => 'partial',
            default => 'none',
        };
        $this->cancelled_amount = $line->cancelled_amount > 0 ? (string) $line->cancelled_amount : null;
        $this->cash_amount = $line->cash_amount > 0 ? (string) $line->cash_amount : null;
        $this->credit_amount = $line->credit_amount > 0 ? (string) $line->credit_amount : null;
        $this->note = $line->note;

        $this->cheques = $line->chequePayments()->with('chequeDetail')->get()->map(fn ($p) => [
            'amount' => (string) $p->amount,
            'cheque_number' => $p->chequeDetail?->cheque_number,
            'bank_name' => $p->chequeDetail?->bank_name,
            'branch' => $p->chequeDetail?->branch,
            'deposit_date' => $p->chequeDetail?->deposit_date?->toDateString(),
        ])->toArray();
    }

    public function closeLine(): void
    {
        $this->editingLineId = null;
        $this->reset(['cancellation', 'cancelled_amount', 'cash_amount', 'credit_amount', 'cheques', 'note', 'editBill']);
        $this->resetValidation();
    }

    // ---- Clear (undo a line's payment entry back to pending) ----

    public ?int $confirmingClearLineId = null;

    public function confirmClearLine(int $lineId): void
    {
        $this->ensureEditable();
        $this->confirmingClearLineId = $lineId;
        // Swap the edit modal for the confirm modal rather than stacking both.
        $this->editingLineId = null;
    }

    public function cancelClearLine(): void
    {
        $this->confirmingClearLineId = null;
    }

    /** Wipes out whatever was entered for a line, back to pending — as if it had never been reconciled. */
    public function clearLine(PaymentReconciler $reconciler): void
    {
        $this->ensureEditable();
        if ($this->confirmingClearLineId === null) {
            return;
        }

        $line = $this->form->lines()->findOrFail($this->confirmingClearLineId);

        // A shop credit payment may already have been allocated against this line's ledger
        // row — clearing it would orphan that allocation (the FK restricts the delete anyway).
        if ($line->transactions()->whereHas('creditPaymentAllocations')->exists()) {
            $this->confirmingClearLineId = null;
            session()->flash('error', "Line #{$line->line_no} can't be cleared — a credit payment has already been allocated against it.");

            return;
        }

        $line->payments()->each(function ($p) {
            $p->chequeDetail()->delete();
            $p->delete();
        });
        $line->transactions()->delete();

        $line->update([
            'cash_amount' => 0, 'cheque_amount' => 0, 'credit_amount' => 0,
            'cancelled_amount' => 0, 'purchased_amount' => 0,
            'status' => LineStatus::Pending, 'reconciled_at' => null, 'note' => null,
        ]);

        $reconciler->recomputeForm($this->form);
        $this->form->refresh();
        unset($this->allLinesReconciled);
        $this->confirmingClearLineId = null;
        $this->closeLine();
        session()->flash('status', "Line #{$line->line_no} cleared back to pending.");
    }

    // ---- Hold (shop was closed on the visit) & transfer to a later cash form ----

    public ?int $confirmingHoldLineId = null;

    public function confirmHoldLine(int $lineId): void
    {
        $this->ensureEditable();
        $this->confirmingHoldLineId = $lineId;
    }

    public function cancelHoldLine(): void
    {
        $this->confirmingHoldLineId = null;
    }

    /** Put a line on hold: nothing was collected this trip, and it no longer blocks completing the form. */
    public function holdLine(): void
    {
        $this->ensureEditable();
        if ($this->confirmingHoldLineId === null) {
            return;
        }

        $line = $this->form->lines()->findOrFail($this->confirmingHoldLineId);

        // Clear out any prior reconciliation for this line before holding it.
        $line->payments()->each(function ($p) {
            $p->chequeDetail()->delete();
            $p->delete();
        });
        $line->transactions()->delete();

        $line->update([
            'cash_amount' => 0, 'cheque_amount' => 0, 'credit_amount' => 0,
            'cancelled_amount' => 0, 'purchased_amount' => 0,
            'status' => LineStatus::Held, 'reconciled_at' => null,
        ]);

        $this->form->refresh();
        unset($this->allLinesReconciled);
        $this->confirmingHoldLineId = null;
        session()->flash('status', "Line #{$line->line_no} put on hold.");
    }

    /** Reverts a held line back to pending, e.g. if it was held by mistake. */
    public function unholdLine(int $lineId): void
    {
        $this->ensureEditable();
        $line = $this->form->lines()->findOrFail($lineId);

        if ($line->status !== LineStatus::Held) {
            return;
        }

        $line->update(['status' => LineStatus::Pending]);
        $this->form->refresh();
        unset($this->allLinesReconciled);
    }

    /**
     * Opens the transfer modal. Deliberately does not call ensureEditable():
     * a held line is transferred *after* the form is completed and locked,
     * so only the permission check applies here, not the closed-form guard.
     */
    public function openTransferModal(int $lineId): void
    {
        abort_unless(auth()->user()?->can('enter payments'), 403);
        $this->transferLineId = $lineId;
    }

    public function closeTransferModal(): void
    {
        $this->transferLineId = null;
    }

    #[Computed]
    public function transferCandidates()
    {
        if ($this->transferLineId === null) {
            return collect();
        }

        return CashForm::query()
            ->where('id', '!=', $this->form->id)
            ->where('dealership_id', $this->form->dealership_id)
            ->where('route_id', $this->form->route_id)
            ->where('status', '!=', CashFormStatus::Closed)
            // A held bill only ever moves forward in time — a later trip
            // where the shop can actually be collected from.
            ->whereDate('form_date', '>', $this->form->form_date)
            ->orderBy('form_date')
            ->get();
    }

    public function transferLine(int $destinationFormId, BillTransferService $service): void
    {
        abort_unless(auth()->user()?->can('enter payments'), 403);

        $line = $this->form->lines()->findOrFail($this->transferLineId);
        $destination = CashForm::findOrFail($destinationFormId);

        try {
            $service->transfer($line, $destination);
        } catch (RuntimeException $e) {
            $this->addError('transfer', $e->getMessage());

            return;
        }

        $this->form->refresh();
        unset($this->allLinesReconciled);
        $this->transferLineId = null;
        session()->flash('status', "Line #{$line->line_no} transferred to {$destination->form_date->format('Y-m-d')}'s cash form.");
    }

    // ---- Per-line shop correction (a parsed name can be matched wrong) ----

    public function openShopEditor(int $lineId): void
    {
        $this->ensureEditable();
        $this->shopEditingLineId = $lineId;
        $this->shopQuery = '';
    }

    public function closeShopEditor(): void
    {
        $this->shopEditingLineId = null;
        $this->shopQuery = '';
    }

    #[Computed]
    public function shopSearchResults()
    {
        if ($this->shopEditingLineId === null || strlen(trim($this->shopQuery)) < 2) {
            return collect();
        }

        return Shop::active()
            ->where('name', 'like', '%'.trim($this->shopQuery).'%')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'city']);
    }

    /** Reassign the line to an existing shop, correcting any ledger rows already written for it. */
    public function assignLineShop(int $shopId): void
    {
        $this->ensureEditable();
        if ($this->shopEditingLineId === null) {
            return;
        }

        $line = $this->form->lines()->findOrFail($this->shopEditingLineId);
        $line->update(['shop_id' => $shopId]);
        $line->payments()->update(['shop_id' => $shopId]);
        $line->transactions()->update(['shop_id' => $shopId]);

        $this->closeShopEditor();
        $this->form->refresh();
        session()->flash('status', "Line #{$line->line_no} reassigned.");
    }

    /** Opens a plain confirmation before adding a brand-new shop to the shared master. */
    public function promptCreateShop(): void
    {
        if (strlen(trim($this->shopQuery)) < 2) {
            return;
        }
        $this->creatingShopForLine = $this->shopEditingLineId;
    }

    public function cancelCreateShop(): void
    {
        $this->creatingShopForLine = null;
    }

    public function createShopForLine(): void
    {
        $this->ensureEditable();
        $name = NameNormalizer::displayName($this->shopQuery);
        if ($name === '' || $this->creatingShopForLine === null) {
            return;
        }

        $shop = Shop::create(['name' => $name, 'is_active' => true]);
        $this->shopEditingLineId = $this->creatingShopForLine;
        $this->creatingShopForLine = null;
        $this->assignLineShop($shop->id);
    }

    // ---- Credit payment (a shop settling an older balance while the rep is here) ----

    public function openCreditPayModal(): void
    {
        $this->ensureEditable();
        $this->reset(['creditPayShopId', 'creditPayShopSearch', 'creditPayCashAmount', 'creditPayCheques', 'creditPayNotes']);
        $this->resetValidation();
        $this->showCreditPayModal = true;
    }

    public function addCreditPayCheque(): void
    {
        $this->creditPayCheques[] = ['amount' => null, 'cheque_number' => '', 'bank_name' => '', 'branch' => '', 'deposit_date' => ''];
    }

    public function removeCreditPayCheque(int $index): void
    {
        unset($this->creditPayCheques[$index]);
        $this->creditPayCheques = array_values($this->creditPayCheques);
    }

    #[Computed]
    public function creditPayChequeTotal(): float
    {
        return round(collect($this->creditPayCheques)->sum(fn ($c) => (float) ($c['amount'] ?? 0)), 2);
    }

    #[Computed]
    public function creditPayTotal(): float
    {
        return round((float) $this->creditPayCashAmount + $this->creditPayChequeTotal, 2);
    }

    public function closeCreditPayModal(): void
    {
        $this->showCreditPayModal = false;
    }

    /** Typing away from the selected shop's name invalidates the selection so the dropdown reappears. */
    public function updatedCreditPayShopSearch(): void
    {
        $this->creditPayShopId = null;
    }

    public function selectCreditPayShop(int $shopId): void
    {
        $shop = Shop::find($shopId);
        $this->creditPayShopId = $shopId;
        $this->creditPayShopSearch = $shop?->name ?? '';
    }

    #[Computed]
    public function creditPayShopCandidates()
    {
        if ($this->creditPayShopId !== null || strlen(trim($this->creditPayShopSearch)) < 2) {
            return collect();
        }

        return Shop::active()
            ->where('name', 'like', '%'.trim($this->creditPayShopSearch).'%')
            ->whereHas('transactions', fn ($q) => $q->where('dealership_id', $this->form->dealership_id))
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'city']);
    }

    #[Computed]
    public function creditPayOutstanding(): ?float
    {
        if (! $this->creditPayShopId) {
            return null;
        }

        $shop = Shop::find($this->creditPayShopId);

        return $shop ? app(CreditPaymentService::class)->outstandingBalance($shop, $this->form->dealership_id) : null;
    }

    public function payCredit(CreditPaymentService $service): void
    {
        $this->ensureEditable();

        $data = $this->validate([
            'creditPayShopId' => ['required', 'exists:shops,id'],
            'creditPayCashAmount' => ['nullable', 'numeric', 'gte:0'],
            'creditPayNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $shop = Shop::findOrFail($data['creditPayShopId']);

        try {
            $payments = $service->payMixed(
                $shop,
                $this->form->dealership_id,
                (float) ($data['creditPayCashAmount'] ?: 0),
                $this->creditPayCheques,
                now()->toDateString(),
                $data['creditPayNotes'],
                $this->form->id,
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        } catch (RuntimeException $e) {
            $this->addError('creditPayCashAmount', $e->getMessage());

            return;
        }

        $total = $payments->sum('amount');
        unset($this->creditPayments, $this->creditPaymentsCashTotal);
        $this->showCreditPayModal = false;
        session()->flash('status', 'Credit payment of '.number_format($total, 2)." recorded for {$shop->name}.");
    }

    #[Computed]
    public function creditPayments()
    {
        return CreditPayment::query()
            ->where('cash_form_id', $this->form->id)
            ->with(['shop', 'chequeDetail'])
            ->latest('id')
            ->get();
    }

    /** Cash-method credit payments collected during this trip — real cash the rep is holding, on top of today's bills. */
    #[Computed]
    public function creditPaymentsCashTotal(): float
    {
        return Money::round($this->creditPayments->where('method', 'cash')->sum('amount'));
    }

    // ---- Manually add a new bill line (e.g. a shop missed during import) ----

    public function openAddLineModal(): void
    {
        $this->ensureEditable();
        $this->reset(['addLineShopId', 'addLineShopSearch', 'addLineBillAmount']);
        $this->resetValidation();
        $this->showAddLineModal = true;
    }

    public function closeAddLineModal(): void
    {
        $this->showAddLineModal = false;
    }

    /** Typing away from the selected shop's name invalidates the selection so the dropdown reappears. */
    public function updatedAddLineShopSearch(): void
    {
        $this->addLineShopId = null;
    }

    public function selectAddLineShop(int $shopId): void
    {
        $shop = Shop::find($shopId);
        $this->addLineShopId = $shopId;
        $this->addLineShopSearch = $shop?->name ?? '';
    }

    #[Computed]
    public function addLineShopCandidates()
    {
        if ($this->addLineShopId !== null || strlen(trim($this->addLineShopSearch)) < 2) {
            return collect();
        }

        return Shop::active()
            ->where('name', 'like', '%'.trim($this->addLineShopSearch).'%')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'city']);
    }

    public function saveNewLine(): void
    {
        $this->ensureEditable();

        $data = $this->validate([
            'addLineShopId' => ['required', 'exists:shops,id'],
            'addLineBillAmount' => ['required', 'numeric', 'gt:0'],
        ], [], [
            'addLineShopId' => 'shop',
            'addLineBillAmount' => 'bill amount',
        ]);

        $nextLineNo = ((int) $this->form->lines()->max('line_no')) + 1;

        $line = $this->form->lines()->create([
            'shop_id' => $data['addLineShopId'],
            'line_no' => $nextLineNo,
            'bill_amount' => Money::round((float) $data['addLineBillAmount']),
            'status' => LineStatus::Pending,
        ]);

        $this->form->refresh();
        unset($this->allLinesReconciled);
        $this->showAddLineModal = false;
        session()->flash('status', "Line #{$line->line_no} added for {$line->shop->name}.");
    }

    public function addCheque(): void
    {
        $this->cheques[] = ['amount' => null, 'cheque_number' => '', 'bank_name' => '', 'branch' => '', 'deposit_date' => ''];
    }

    public function removeCheque(int $index): void
    {
        unset($this->cheques[$index]);
        $this->cheques = array_values($this->cheques);
    }

    /** Fill credit with whatever balance remains after cash + cheque + cancelled. */
    public function fillCredit(): void
    {
        $this->credit_amount = (string) max(0, Money::round($this->remaining + (float) $this->credit_amount));
    }

    #[Computed]
    public function chequeTotal(): float
    {
        return Money::round(collect($this->cheques)->sum(fn ($c) => (float) ($c['amount'] ?? 0)));
    }

    #[Computed]
    public function cancelledForCalc(): float
    {
        return match ($this->cancellation) {
            'full' => $this->editBill,
            'partial' => Money::round((float) $this->cancelled_amount),
            default => 0.0,
        };
    }

    #[Computed]
    public function remaining(): float
    {
        return Money::round(
            $this->editBill
            - (float) $this->cash_amount
            - $this->chequeTotal
            - (float) $this->credit_amount
            - $this->cancelledForCalc
        );
    }

    public function saveLine(PaymentReconciler $reconciler): void
    {
        $this->ensureEditable();
        $line = $this->form->lines()->findOrFail($this->editingLineId);

        try {
            $reconciler->reconcileLine($line, [
                'cancellation' => $this->cancellation,
                'cancelled_amount' => $this->cancelled_amount,
                'cash_amount' => $this->cash_amount,
                'credit_amount' => $this->credit_amount,
                'cheques' => $this->cheques,
                'note' => $this->note,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        }

        $this->form->refresh();
        session()->flash('status', "Line #{$line->line_no} saved.");
        $this->closeLine();
    }

    // ---- Bulk selection: quick-mark several rows as fully cash or fully credit ----

    public function toggleSelectAll(): void
    {
        $ids = $this->form->lines()->pluck('id')->all();

        $this->selectedLines = count(array_intersect($ids, $this->selectedLines)) === count($ids) && count($ids) > 0
            ? []
            : $ids;
    }

    public function clearSelection(): void
    {
        $this->selectedLines = [];
    }

    public function bulkMarkCash(PaymentReconciler $reconciler): void
    {
        $this->bulkMark($reconciler, 'cash_amount');
    }

    public function bulkMarkCredit(PaymentReconciler $reconciler): void
    {
        $this->bulkMark($reconciler, 'credit_amount');
    }

    /** Reconciles every selected line as fully settled by one method — the full bill amount goes to $field. */
    private function bulkMark(PaymentReconciler $reconciler, string $field): void
    {
        $this->ensureEditable();

        if (empty($this->selectedLines)) {
            return;
        }

        $lines = $this->form->lines()->whereIn('id', $this->selectedLines)->get();

        foreach ($lines as $line) {
            $reconciler->reconcileLine($line, [
                'cancellation' => 'none',
                'cash_amount' => $field === 'cash_amount' ? (string) $line->bill_amount : '0',
                'credit_amount' => $field === 'credit_amount' ? (string) $line->bill_amount : '0',
                'cheques' => [],
            ]);
        }

        $count = $lines->count();
        $this->selectedLines = [];
        $this->form->refresh();
        unset($this->allLinesReconciled);
        session()->flash('status', "{$count} line(s) marked as ".($field === 'cash_amount' ? 'cash' : 'credit').'.');
    }

    public function render()
    {
        // withTrashed: a line can point to a since-deleted shop; without this
        // the relation resolves to null and route(shops.show, ...) below blows up.
        $lines = $this->form->lines()->with(['shop' => fn ($q) => $q->withTrashed(), 'transferredFrom'])->get();

        return view('livewire.cash-forms.reconcile', [
            'lines' => $lines,
        ]);
    }
}
