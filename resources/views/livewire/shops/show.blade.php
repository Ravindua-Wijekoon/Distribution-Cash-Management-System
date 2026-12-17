<div class="space-y-6">
    <a href="{{ route('shops.index') }}" wire:navigate class="text-sm text-primary-600 dark:text-primary-400 hover:underline">&larr; Shops</a>
    <h1 class="text-2xl font-semibold text-gray-900 dark:text-white mt-1">
        {{ $shop->name }}
        @if ($shop->trashed())
            <span class="text-base font-normal text-gray-400 dark:text-gray-500">(deleted)</span>
        @endif
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ collect([$shop->address, $shop->city, $shop->phone])->filter()->join(' · ') ?: 'No contact details' }}</p>

    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($shop->routes as $r)
            <x-badge color="gray">{{ $r->name }}</x-badge>
        @endforeach
        @foreach ($breakdown as $b)
            <x-badge color="blue">{{ $b->dealership?->name }}</x-badge>
        @endforeach
    </div>

    <div class="mt-4 inline-flex items-center gap-3 rounded-2xl border border-line-light bg-surface-light px-5 py-4 shadow-card dark:border-line-dark dark:bg-surface-dark">
        <div>
            <div class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Outstanding balance</div>
            <div class="text-lg font-semibold tabular-nums {{ $outstandingBalance > 0 ? 'text-orange-600 dark:text-orange-400' : 'text-gray-900 dark:text-white' }}">
                {{ number_format($outstandingBalance, 2) }}
            </div>
        </div>
        <a href="{{ route('credit-payments.index') }}" wire:navigate class="text-sm text-primary-600 dark:text-primary-400 hover:underline">Record payment &rarr;</a>
    </div>

    {{-- Dealership × payment-method breakdown --}}
    <div class="mt-6 rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark overflow-x-auto">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Dealership (brand)</th>
                    <th class="px-4 py-3 text-right">Billed</th>
                    <th class="px-4 py-3 text-right">Cash</th>
                    <th class="px-4 py-3 text-right">Cheque</th>
                    <th class="px-4 py-3 text-right">Outstanding credit</th>
                    <th class="px-4 py-3 text-right">Cancelled</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($breakdown as $b)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $b->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($b->billed, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($b->cash, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($b->cheque, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums {{ $b->credit > 0 ? 'text-orange-600 font-medium' : '' }}">{{ number_format($b->credit, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($b->cancelled, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No transactions for this shop yet.</td></tr>
                @endforelse
            </tbody>
            @if ($breakdown->isNotEmpty())
                <tfoot class="bg-gray-50 dark:bg-white/5">
                    <tr class="text-sm font-semibold text-gray-900 dark:text-white">
                        <td class="px-4 py-3">All dealerships</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['billed'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['cash'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['cheque'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['credit'], 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['cancelled'], 2) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Credit payments --}}
        <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
            <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Credit payments</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($creditPayments as $p)
                    <li class="flex items-center justify-between border-b border-gray-50 pb-1">
                        <span>
                            <span class="text-gray-500 dark:text-gray-400">{{ $p->paid_on->format('Y-m-d') }}</span>
                            @if ($p->method === 'cheque' && $p->chequeDetail)
                                <span class="ml-1 text-xs text-gray-400">{{ $p->chequeDetail->cheque_number }} · {{ $p->chequeDetail->bank_name }}</span>
                                <x-badge :color="$p->chequeDetail->status->color()">{{ $p->chequeDetail->status->label() }}</x-badge>
                            @endif
                            @if ($p->notes)<span class="ml-1 text-xs text-gray-400">{{ $p->notes }}</span>@endif
                        </span>
                        <span class="tabular-nums">{{ number_format($p->amount, 2) }}</span>
                    </li>
                @empty
                    <li class="text-gray-400">No credit payments recorded yet.</li>
                @endforelse
            </ul>
        </div>

        {{-- Cheques --}}
        <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
            <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Cheques</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($cheques as $c)
                    <li class="flex items-center justify-between border-b border-gray-50 pb-1">
                        <span>
                            <span class="font-medium">{{ $c->cheque_number }}</span>
                            <span class="text-gray-400">{{ $c->bank_name }}</span>
                            <span class="text-xs text-gray-400">· deposit {{ $c->deposit_date->format('Y-m-d') }}</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="tabular-nums">{{ number_format($c->payment->amount, 2) }}</span>
                            <x-badge :color="$c->status->color()">{{ $c->status->label() }}</x-badge>
                        </span>
                    </li>
                @empty
                    <li class="text-gray-400">No cheques from this shop.</li>
                @endforelse
            </ul>
        </div>

        {{-- History timeline --}}
        <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
            <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">History timeline</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($timeline as $t)
                    <li class="flex items-center justify-between border-b border-gray-50 pb-1">
                        <span>
                            <span class="text-gray-500 dark:text-gray-400">{{ $t->transaction_date->format('Y-m-d') }}</span>
                            <span class="ml-1">{{ $t->dealership?->name }}</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="tabular-nums">{{ number_format($t->bill_amount, 2) }}</span>
                            <x-badge :color="$t->outcome->value === 'completed' ? 'green' : ($t->outcome->value === 'cancelled' ? 'red' : 'orange')">
                                {{ $t->outcome->label() }}
                            </x-badge>
                        </span>
                    </li>
                @empty
                    <li class="text-gray-400">No history yet.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @if ($shop->aliases->isNotEmpty())
        <div class="mt-6 text-xs text-gray-400">
            Known spellings: {{ $shop->aliases->pluck('alias_text')->join(' · ') }}
        </div>
    @endif
</div>
