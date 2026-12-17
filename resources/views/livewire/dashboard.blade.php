<div class="space-y-6">
    <x-ui.page-header title="Dashboard" subtitle="Operational overview · {{ config('kms.currency.code') }}" />

    @if ($graceExceeded->isNotEmpty())
        @php
            $graceShopCount = $graceExceeded->sum(fn ($g) => $g->shops->count());
            $graceAlreadyExceeded = $graceExceeded->sum(fn ($g) => $g->shops->where('is_exceeded', true)->count());
        @endphp
        <a href="#grace-period-section"
           class="flex items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 transition hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-500/20">
            <span class="flex items-center gap-2">
                <x-ui.icon name="warning" class="h-5 w-5 flex-shrink-0" />
                {{ $graceShopCount }} {{ Str::plural('shop', $graceShopCount) }}
                {{ $graceAlreadyExceeded > 0 ? 'have exceeded, or are about to exceed,' : 'are about to exceed' }}
                their dealership's credit grace period &mdash; check the section below.
            </span>
            <span class="flex-shrink-0 text-xs underline">View</span>
        </a>
    @endif

    @if ($vehicleExpiries['count'] > 0)
        @php
            $vehicleExpiredCount = collect($vehicleExpiries['rows'])->filter(fn ($v) => $v->revenue_licence_expired || $v->insurance_expired)->count();
            $vehicleWarningClasses = 'flex items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 transition dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300';
        @endphp
        @can('manage master data')
            <a href="{{ route('vehicles.index') }}" wire:navigate
               class="{{ $vehicleWarningClasses }} hover:bg-red-100 dark:hover:bg-red-500/20">
                <span class="flex items-center gap-2">
                    <x-ui.icon name="warning" class="h-5 w-5 flex-shrink-0" />
                    {{ $vehicleExpiries['count'] }} {{ Str::plural('vehicle', $vehicleExpiries['count']) }}
                    {{ $vehicleExpiredCount > 0 ? 'have a licence or insurance expired, or expiring soon' : 'have a licence or insurance expiring within 30 days' }}
                </span>
                <span class="flex-shrink-0 text-xs underline">View</span>
            </a>
        @else
            <div class="{{ $vehicleWarningClasses }}">
                <span class="flex items-center gap-2">
                    <x-ui.icon name="warning" class="h-5 w-5 flex-shrink-0" />
                    {{ $vehicleExpiries['count'] }} {{ Str::plural('vehicle', $vehicleExpiries['count']) }}
                    {{ $vehicleExpiredCount > 0 ? 'have a licence or insurance expired, or expiring soon' : 'have a licence or insurance expiring within 30 days' }}
                </span>
            </div>
        @endcan
    @endif

    {{-- Filters --}}
    <x-ui.card padding="p-4">
        <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
            <x-ui.select wire:model.live="dealership_id">
                <option value="">All dealerships</option>
                @foreach ($dealerships as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.select wire:model.live="route_id">
                <option value="">All routes</option>
                @foreach ($routes as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.input type="date" wire:model.live="from" />
            <x-ui.input type="date" wire:model.live="to" />
            <x-ui.button variant="secondary" wire:click="clearFilters">Reset</x-ui.button>
        </div>
    </x-ui.card>

    {{-- KPI cards + composition of the billed total --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="grid grid-cols-2 gap-4">
            <x-ui.stat label="Total billed" :value="\App\Support\Money::format($summary['billed'])"
                       caption="Across reconciled lines" />
            <x-ui.stat label="Collected" :value="\App\Support\Money::format($summary['collected'])"
                       caption="Cash + cheque" :trend="$summary['collection_rate'].'%'" trendDir="up" />
            <x-ui.stat label="Outstanding credit" :value="\App\Support\Money::format($summary['credit'])"
                       caption="Receivable" :trend="$summary['credit'] > 0 ? 'owed' : null" trendDir="down" />
            <x-ui.stat label="Cancelled" :value="\App\Support\Money::format($summary['cancelled'])"
                       caption="Full + partial" />
        </div>

        {{-- Composition of the billed total: collected / outstanding credit / cancelled always sum to it --}}
        <x-ui.card title="Billed composition">
            @php
                $billedSlices = [
                    'Collected' => ['value' => $summary['collected'], 'stroke' => 'stroke-emerald-600 dark:stroke-emerald-500', 'dot' => 'bg-emerald-600 dark:bg-emerald-500'],
                    'Outstanding credit' => ['value' => $summary['credit'], 'stroke' => 'stroke-amber-600 dark:stroke-amber-500', 'dot' => 'bg-amber-600 dark:bg-amber-500'],
                    'Cancelled' => ['value' => $summary['cancelled'], 'stroke' => 'stroke-red-600 dark:stroke-red-500', 'dot' => 'bg-red-600 dark:bg-red-500'],
                ];
            @endphp
            <x-ui.donut-chart :slices="$billedSlices" :total="$summary['billed']" />
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Payment split --}}
        <x-ui.card title="Payment-method split">
            @php
                $splitTotal = max(0.01, array_sum($split));
                // Distinct hues per slot (not just light/dark of the same warm tone) so
                // credit and cancelled stay visually separable in a thin bar segment.
                $colors = ['cash' => 'bg-emerald-600', 'cheque' => 'bg-sky-600', 'credit' => 'bg-amber-600', 'cancelled' => 'bg-red-600'];
            @endphp
            <div class="mb-4 flex h-3 w-full gap-0.5 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                @foreach ($split as $key => $val)
                    <div class="{{ $colors[$key] }} rounded-full" style="width: {{ round($val / $splitTotal * 100, 2) }}%"></div>
                @endforeach
            </div>
            <ul class="space-y-2.5 text-sm">
                @foreach ($split as $key => $val)
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                            <span class="inline-block h-3 w-3 rounded {{ $colors[$key] }}"></span>{{ ucfirst($key) }}
                        </span>
                        <span class="tabular-nums font-medium text-gray-900 dark:text-white">{{ \App\Support\Money::format($val) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 border-t border-line-light pt-3 text-sm text-gray-500 dark:border-line-dark dark:text-gray-400">
                Collection rate <span class="font-semibold text-gray-900 dark:text-white">{{ $summary['collection_rate'] }}%</span>
                · Forms {{ $summary['forms_reconciled'] }}/{{ $summary['forms_total'] }} reconciled
            </div>
        </x-ui.card>

        {{-- Cheque pipeline --}}
        <x-ui.card title="Cheque pipeline">
            <div class="mb-3 grid grid-cols-2 gap-2 text-sm">
                @foreach (['pending' => 'gray','deposited' => 'blue','cleared' => 'green','bounced' => 'red'] as $st => $c)
                    @php $row = $cheques['by_status'][$st] ?? null; @endphp
                    <div class="rounded-xl border border-line-light p-3 dark:border-line-dark">
                        <div class="text-[11px] font-medium uppercase tracking-wide text-gray-400">{{ $st }}</div>
                        <div class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ \App\Support\Money::format($row->total ?? 0) }}</div>
                        <div class="text-xs text-gray-400">{{ $row->count ?? 0 }} cheque(s)</div>
                    </div>
                @endforeach
            </div>
            @if ($cheques['overdue_pending'] || $cheques['bounced'])
                <p class="text-xs text-red-600 dark:text-red-400">⚠ {{ $cheques['overdue_pending'] }} overdue · {{ $cheques['bounced'] }} bounced/returned to chase</p>
            @endif
            <h3 class="mt-4 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Upcoming deposits</h3>
            <ul class="scroll-slim mt-1 max-h-32 space-y-1 overflow-y-auto text-sm">
                @forelse ($cheques['upcoming'] as $u)
                    <li class="flex justify-between text-gray-600 dark:text-gray-300">
                        <span>{{ \Illuminate\Support\Carbon::parse($u->deposit_date)->format('Y-m-d') }}</span>
                        <span class="tabular-nums">{{ \App\Support\Money::format($u->total) }} ({{ $u->count }})</span>
                    </li>
                @empty
                    <li class="text-gray-400">No cheques pending deposit.</li>
                @endforelse
            </ul>
        </x-ui.card>

        {{-- Receivables ageing + cancellations --}}
        <x-ui.card title="Credit ageing" subtitle="As of today · not affected by the date range above">
            @php $ageMax = max(0.01, max($receivables['ageing'])); @endphp
            <ul class="space-y-2.5 text-sm">
                @foreach ($receivables['ageing'] as $bucket => $val)
                    <li>
                        <div class="flex justify-between text-gray-600 dark:text-gray-300"><span>{{ $bucket }} days</span><span class="tabular-nums">{{ \App\Support\Money::format($val) }}</span></div>
                        <div class="mt-1 h-2 w-full rounded-full bg-gray-100 dark:bg-white/10">
                            <div class="h-2 rounded-full bg-orange-400" style="width: {{ round($val / $ageMax * 100, 2) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 border-t border-line-light pt-2 text-sm text-gray-500 dark:border-line-dark dark:text-gray-400">
                Total outstanding <span class="font-semibold text-gray-900 dark:text-white">{{ \App\Support\Money::format($receivables['total']) }}</span>
            </div>

            <h3 class="mb-2 mt-5 text-sm font-semibold text-gray-700 dark:text-gray-200">Cancellations</h3>
            <div class="grid grid-cols-2 gap-2 text-sm">
                <div class="rounded-xl border border-line-light p-3 dark:border-line-dark">
                    <div class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Full</div>
                    <div class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ \App\Support\Money::format($cancellations['full']->total ?? 0) }}</div>
                    <div class="text-xs text-gray-400">{{ $cancellations['full']->count ?? 0 }} line(s)</div>
                </div>
                <div class="rounded-xl border border-line-light p-3 dark:border-line-dark">
                    <div class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Partial</div>
                    <div class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ \App\Support\Money::format($cancellations['partial']->total ?? 0) }}</div>
                    <div class="text-xs text-gray-400">{{ $cancellations['partial']->count ?? 0 }} line(s)</div>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Outgoing purchase cheques about to become claimable - make sure the bank balance covers them --}}
    <x-ui.card title="Purchase cheques due soon" subtitle="Pending cheques written to dealerships, claimable within the next 2 days">
        <div class="mb-3 flex items-center gap-4">
            <div class="rounded-xl border border-line-light p-3 dark:border-line-dark">
                <div class="text-[11px] font-medium uppercase tracking-wide text-gray-400">Due within 2 days</div>
                <div class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ \App\Support\Money::format($purchaseChequesDueSoon['total']) }}</div>
                <div class="text-xs text-gray-400">{{ $purchaseChequesDueSoon['count'] }} cheque(s)</div>
            </div>
            @if ($purchaseChequesDueSoon['count'])
                <p class="text-xs text-amber-600 dark:text-amber-400">⚠ Make sure the bank balance covers these before they're claimed.</p>
            @endif
        </div>
        <ul class="scroll-slim max-h-40 space-y-1 overflow-y-auto text-sm">
            @forelse ($purchaseChequesDueSoon['rows'] as $r)
                <li class="flex items-center justify-between text-gray-600 dark:text-gray-300">
                    <span class="flex items-center gap-2">
                        <span class="tabular-nums">{{ \Illuminate\Support\Carbon::parse($r->claim_date)->format('Y-m-d') }}</span>
                        <span>{{ $r->purchasePayment->dealership?->name ?? '-' }}</span>
                        <span class="text-xs text-gray-400">{{ $r->cheque_number }} · {{ $r->bank_name }}</span>
                    </span>
                    <span class="tabular-nums font-medium text-gray-900 dark:text-white">{{ \App\Support\Money::format($r->purchasePayment->amount) }}</span>
                </li>
            @empty
                <li class="text-gray-400">No purchase cheques due in the next 2 days.</li>
            @endforelse
        </ul>
    </x-ui.card>

    {{-- Distribution expenses and tax paid, each broken down by type --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @php
            // Cycled per type since both breakdowns come from open-ended lookup
            // tables (expense/tax types), not a small fixed set of keys.
            $donutPalette = [
                ['stroke' => 'stroke-emerald-600 dark:stroke-emerald-500', 'dot' => 'bg-emerald-600 dark:bg-emerald-500'],
                ['stroke' => 'stroke-sky-600 dark:stroke-sky-500', 'dot' => 'bg-sky-600 dark:bg-sky-500'],
                ['stroke' => 'stroke-amber-600 dark:stroke-amber-500', 'dot' => 'bg-amber-600 dark:bg-amber-500'],
                ['stroke' => 'stroke-purple-600 dark:stroke-purple-500', 'dot' => 'bg-purple-600 dark:bg-purple-500'],
                ['stroke' => 'stroke-red-600 dark:stroke-red-500', 'dot' => 'bg-red-600 dark:bg-red-500'],
                ['stroke' => 'stroke-cyan-600 dark:stroke-cyan-500', 'dot' => 'bg-cyan-600 dark:bg-cyan-500'],
                ['stroke' => 'stroke-orange-600 dark:stroke-orange-500', 'dot' => 'bg-orange-600 dark:bg-orange-500'],
                ['stroke' => 'stroke-pink-600 dark:stroke-pink-500', 'dot' => 'bg-pink-600 dark:bg-pink-500'],
            ];
            $expenseSlices = collect($distributionExpenses['by_type'])
                ->values()
                ->mapWithKeys(fn ($row, $i) => [
                    ($row->expense_type?->name ?? 'Unassigned') => ['value' => $row->total, ...$donutPalette[$i % count($donutPalette)]],
                ])->all();
            $taxSlices = collect($taxPayments['by_tax_type'])
                ->values()
                ->mapWithKeys(fn ($row, $i) => [
                    ($row->tax_type?->name ?? 'Unassigned') => ['value' => $row->total, ...$donutPalette[$i % count($donutPalette)]],
                ])->all();
        @endphp

        <x-ui.card title="Distribution expenses by type">
            <x-ui.donut-chart :slices="$expenseSlices" :total="$distributionExpenses['total']" />
            <div class="mt-4 border-t border-line-light pt-3 text-sm text-gray-500 dark:border-line-dark dark:text-gray-400">
                Total expenses <span class="font-semibold text-gray-900 dark:text-white">{{ \App\Support\Money::format($distributionExpenses['total']) }}</span>
                · {{ $distributionExpenses['count'] }} {{ Str::plural('entry', $distributionExpenses['count']) }}
            </div>
        </x-ui.card>

        <x-ui.card title="Tax paid by type">
            <x-ui.donut-chart :slices="$taxSlices" :total="$taxPayments['total']" />
            <div class="mt-4 border-t border-line-light pt-3 text-sm text-gray-500 dark:border-line-dark dark:text-gray-400">
                Total tax paid <span class="font-semibold text-gray-900 dark:text-white">{{ \App\Support\Money::format($taxPayments['total']) }}</span>
                · {{ $taxPayments['count'] }} {{ Str::plural('payment', $taxPayments['count']) }}
            </div>
        </x-ui.card>
    </div>

    {{-- Credit that has aged past (or will soon age past) its dealership's grace period --}}
    <x-ui.card id="grace-period-section" title="Credit Grace Period Exceeded" subtitle="As of today, plus what will exceed within the next 2 days · not affected by the date range above · counted from when each bill's cash form was completed">
        @forelse ($graceExceeded as $group)
            <div x-data="{ open: false }" class="mb-3 overflow-hidden rounded-xl border border-line-light last:mb-0 dark:border-line-dark">
                <button type="button" @click="open = !open" class="flex w-full items-center justify-between px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-white/5">
                    <span class="flex items-center gap-2">
                        <svg :class="open ? 'rotate-90' : ''" class="h-4 w-4 flex-shrink-0 text-gray-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                        <span class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $group->dealership?->name ?? 'Unassigned' }}</span>
                        <span class="text-xs text-gray-400">({{ $group->shops->count() }} {{ Str::plural('shop', $group->shops->count()) }})</span>
                    </span>
                    <span class="text-sm font-semibold tabular-nums text-red-600 dark:text-red-400">{{ number_format($group->total, 2) }}</span>
                </button>
                <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    <div class="overflow-x-auto border-t border-line-light dark:border-line-dark">
                        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
                            <thead class="bg-gray-50 dark:bg-white/5">
                                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    <th class="px-4 py-2">Shop</th>
                                    <th class="px-4 py-2">Status</th>
                                    <th class="px-4 py-2 text-right">Exceeded amount</th>
                                    <th class="px-4 py-2">Exceed date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                                @foreach ($group->shops as $row)
                                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                                        <td class="px-4 py-2 font-medium text-gray-900 dark:text-white">
                                            <a href="{{ route('shops.show', $row->shop_id) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $row->shop?->name }}</a>
                                            @if ($row->shop?->trashed())
                                                <span class="text-xs text-gray-400 dark:text-gray-500">(deleted)</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if ($row->is_exceeded)
                                                <x-badge color="red">Exceeded</x-badge>
                                            @else
                                                <x-badge color="yellow">In {{ \Illuminate\Support\Carbon::today()->diffInDays($row->exceed_date) }}d</x-badge>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right tabular-nums font-semibold {{ $row->is_exceeded ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">{{ number_format($row->exceeded_amount, 2) }}</td>
                                        <td class="px-4 py-2 tabular-nums {{ $row->is_exceeded ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">{{ $row->exceed_date->format('Y-m-d') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <p class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No credit currently exceeds its dealership's grace period.</p>
        @endforelse
    </x-ui.card>
</div>
