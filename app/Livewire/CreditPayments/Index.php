<?php

namespace App\Livewire\CreditPayments;

use App\Enums\ChequeStatus;
use App\Livewire\Concerns\ConfirmsAction;
use App\Models\CreditPayment;
use App\Models\CreditPaymentChequeDetail;
use App\Models\Dealership;
use App\Models\Shop;
use App\Services\CreditPaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Credit Payments')]
class Index extends Component
{
    use WithPagination, ConfirmsAction;

    public ?int $dealership_id = null;
    public ?int $shop_id = null;
    public string $shopSearch = '';
    public string $paid_on = '';
    public ?string $notes = null;

    // A payment can be split across cash and any number of cheques at once.
    public string $cash_amount = '';
    public array $cheques = [];

    // Reverse-payment modal (admin only).
    public ?int $reversingPaymentId = null;
    public string $reversal_reason = '';

    // Table filters — default to all dealerships/shops, all methods, all dates.
    public ?int $filter_dealership_id = null;
    public string $filter_shop = '';
    public string $filter_method = '';
    public string $filter_from = '';
    public string $filter_to = '';

    public function mount(): void
    {
        $this->paid_on = now()->toDateString();
    }

    public function updatedFilterDealershipId(): void
    {
        $this->resetPage();
    }

    public function updatedFilterShop(): void
    {
        $this->resetPage();
    }

    public function updatedFilterMethod(): void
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
        $this->reset(['filter_dealership_id', 'filter_shop', 'filter_method', 'filter_from', 'filter_to']);
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'shop_id' => ['required', 'exists:shops,id'],
            'cash_amount' => ['nullable', 'numeric', 'gte:0'],
            'paid_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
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

    #[Computed]
    public function chequeTotal(): float
    {
        return round(collect($this->cheques)->sum(fn ($c) => (float) ($c['amount'] ?? 0)), 2);
    }

    #[Computed]
    public function totalAmount(): float
    {
        return round((float) $this->cash_amount + $this->chequeTotal, 2);
    }

    /** Switching dealership invalidates the shop pick — balances don't carry across dealerships. */
    public function updatedDealershipId(): void
    {
        $this->shop_id = null;
        $this->shopSearch = '';
    }

    /** Typing away from the selected shop's name invalidates the selection so the dropdown reappears. */
    public function updatedShopSearch(): void
    {
        $this->shop_id = null;
    }

    public function selectShop(int $shopId): void
    {
        $shop = Shop::find($shopId);
        $this->shop_id = $shopId;
        $this->shopSearch = $shop?->name ?? '';
    }

    public function pay(CreditPaymentService $service): void
    {
        $data = $this->validate();
        $shop = Shop::findOrFail($data['shop_id']);

        try {
            $payments = $service->payMixed(
                $shop,
                (int) $data['dealership_id'],
                (float) ($data['cash_amount'] ?: 0),
                $this->cheques,
                $data['paid_on'],
                $data['notes'],
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        } catch (RuntimeException $e) {
            $this->addError('cash_amount', $e->getMessage());

            return;
        }

        $total = $payments->sum('amount');
        session()->flash('status', 'Payment of '.number_format($total, 2)." recorded for {$shop->name}.");
        // Keep the dealership selected — office clerks typically process several
        // payments for the same dealership's route/day in one sitting.
        $this->reset(['shop_id', 'shopSearch', 'cash_amount', 'cheques', 'notes']);
        $this->paid_on = now()->toDateString();
        $this->resetPage();
    }

    /** Advance a credit-payment cheque through its deposit lifecycle. */
    public function markChequeDeposited(int $chequeDetailId): void
    {
        CreditPaymentChequeDetail::whereKey($chequeDetailId)->update(['status' => ChequeStatus::Deposited]);
    }

    public function markChequeCleared(int $chequeDetailId): void
    {
        CreditPaymentChequeDetail::whereKey($chequeDetailId)->update(['status' => ChequeStatus::Cleared, 'cleared_date' => now()]);
    }

    public function markChequeBounced(int $chequeDetailId): void
    {
        CreditPaymentChequeDetail::whereKey($chequeDetailId)->update(['status' => ChequeStatus::Bounced]);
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

    public function submitReverse(CreditPaymentService $service): void
    {
        abort_unless(auth()->user()?->can('edit reconciled forms'), 403);

        $data = $this->validate(['reversal_reason' => ['required', 'string', 'min:3', 'max:255']]);
        $payment = CreditPayment::findOrFail($this->reversingPaymentId);

        try {
            $service->reverse($payment, $data['reversal_reason']);
        } catch (RuntimeException $e) {
            $this->addError('reversal_reason', $e->getMessage());

            return;
        }

        session()->flash('status', 'Payment reversed.');
        $this->closeReverse();
    }

    public function render(CreditPaymentService $service)
    {
        $shop = $this->shop_id ? Shop::find($this->shop_id) : null;

        $candidates = collect();
        if ($this->dealership_id && $this->shop_id === null && strlen($this->shopSearch) >= 2) {
            $candidates = Shop::active()
                ->where('name', 'like', "%{$this->shopSearch}%")
                ->whereHas('transactions', fn ($q) => $q->where('dealership_id', $this->dealership_id))
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        return view('livewire.credit-payments.index', [
            'dealerships' => Dealership::active()->orderBy('name')->get(),
            'candidates' => $candidates,
            'outstanding' => ($shop && $this->dealership_id) ? $service->outstandingBalance($shop, $this->dealership_id) : null,
            'payments' => CreditPayment::query()
                ->finalized()
                ->with(['shop', 'dealership', 'recordedBy', 'reversedBy', 'chequeDetail'])
                ->when($this->filter_dealership_id, fn ($q, $v) => $q->where('dealership_id', $v))
                ->when($this->filter_shop, fn ($q, $v) => $q->whereHas('shop', fn ($sq) => $sq->where('name', 'like', "%{$v}%")))
                ->when($this->filter_method, fn ($q, $v) => $q->where('method', $v))
                ->when($this->filter_from, fn ($q, $v) => $q->whereDate('paid_on', '>=', $v))
                ->when($this->filter_to, fn ($q, $v) => $q->whereDate('paid_on', '<=', $v))
                ->latest('paid_on')
                ->latest('id')
                ->paginate(15),
        ]);
    }
}
