<?php

namespace App\Livewire\Shops;

use App\Models\Shop;
use App\Services\AnalyticsService;
use App\Services\CreditPaymentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Shop')]
class Show extends Component
{
    public Shop $shop;

    public function mount(Shop $shop): void
    {
        $this->shop = $shop;
    }

    public function render(AnalyticsService $analytics, CreditPaymentService $creditPayments)
    {
        $breakdown = $analytics->shopBreakdown($this->shop);

        return view('livewire.shops.show', [
            'shop' => $this->shop->load('routes', 'aliases'),
            'breakdown' => $breakdown,
            'cheques' => $analytics->shopCheques($this->shop),
            'timeline' => $analytics->shopTimeline($this->shop),
            'outstandingBalance' => $creditPayments->outstandingBalance($this->shop),
            'creditPayments' => $this->shop->creditPayments()->finalized()->with('chequeDetail')->latest('paid_on')->latest('id')->get(),
            'totals' => [
                'billed' => $breakdown->sum('billed'),
                'cash' => $breakdown->sum('cash'),
                'cheque' => $breakdown->sum('cheque'),
                'credit' => $breakdown->sum('credit'),
                'cancelled' => $breakdown->sum('cancelled'),
            ],
        ]);
    }
}
