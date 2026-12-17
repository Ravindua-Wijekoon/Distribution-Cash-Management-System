<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Credit Payments</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Record a shop's repayment of outstanding credit. Applied to the oldest unpaid transaction first.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
        <form wire:submit="pay" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <x-input-label for="dealership_id" value="Dealership" />
                <x-ui.select id="dealership_id" wire:model.live="dealership_id" class="mt-1 block w-full">
                    <option value="">Select dealership…</option>
                    @foreach ($dealerships as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-input-error :messages="$errors->get('dealership_id')" class="mt-1" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="shop_id" value="Shop" />
                <div class="relative mt-1">
                    <x-text-input id="shop_id" type="text" autocomplete="off" :disabled="! $dealership_id"
                        wire:model.live.debounce.300ms="shopSearch"
                        placeholder="{{ $dealership_id ? 'Type at least 2 characters…' : 'Select a dealership first' }}" class="block w-full" />
                    @if ($candidates->isNotEmpty())
                        <div class="absolute z-10 mt-1 w-full rounded-md border border-line-light dark:border-line-dark bg-surface-light shadow-lg dark:bg-surface-dark-2">
                            @foreach ($candidates as $s)
                                <button type="button" wire:click="selectShop({{ $s->id }})"
                                        class="block w-full rounded-lg px-4 py-2 text-left text-sm text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5">
                                    {{ $s->name }} <span class="text-xs text-gray-400">{{ $s->city }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <x-input-error :messages="$errors->get('shop_id')" class="mt-1" />
                @if ($shop_id)
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Outstanding balance with this dealership: <span class="font-medium text-gray-900 dark:text-white">{{ number_format($outstanding, 2) }}</span>
                    </p>
                @endif
            </div>
            <div>
                <x-input-label for="paid_on" value="Date" />
                <x-text-input id="paid_on" type="date" wire:model="paid_on" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('paid_on')" class="mt-1" />
            </div>
            <div class="sm:col-span-3">
                <x-input-label for="notes" value="Notes (optional)" />
                <x-text-input id="notes" wire:model="notes" class="mt-1 block w-full" />
            </div>

            {{-- A payment can be split across cash and any number of cheques at once. --}}
            <div class="sm:col-span-4 grid grid-cols-1 gap-4 sm:grid-cols-4 rounded-xl border border-line-light p-4 dark:border-line-dark">
                <div>
                    <x-input-label for="cash_amount" value="Cash amount" />
                    <x-ui.money-input id="cash_amount" model="cash_amount" :live="true" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('cash_amount')" class="mt-1" />
                </div>

                <div class="sm:col-span-3">
                    <div class="flex items-center justify-between">
                        <x-input-label value="Cheques" />
                        <button type="button" wire:click="addCheque" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">+ Add cheque</button>
                    </div>
                    <div class="mt-1 space-y-2">
                        @forelse ($cheques as $i => $cheque)
                            <div class="rounded-xl border border-line-light p-3 dark:border-line-dark">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Cheque {{ $i + 1 }}</span>
                                    <button type="button" wire:click="removeCheque({{ $i }})"
                                            class="grid h-6 w-6 place-items-center rounded-lg text-red-500 transition hover:bg-red-50 dark:hover:bg-red-500/15" title="Remove cheque">
                                        <x-ui.icon name="close" class="h-4 w-4" />
                                    </button>
                                </div>

                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-gray-400">Amount</label>
                                        <x-ui.money-input model="cheques.{{ $i }}.amount" :live="true" placeholder="0.00" class="text-sm" />
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-gray-400">Cheque no.</label>
                                        <x-ui.input type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" wire:model="cheques.{{ $i }}.cheque_number" placeholder="123456" class="text-sm" />
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-gray-400">Deposit date</label>
                                        <x-ui.input type="date" wire:model="cheques.{{ $i }}.deposit_date" class="text-sm" />
                                    </div>
                                </div>

                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-gray-400">Bank</label>
                                        <x-ui.input type="text" wire:model="cheques.{{ $i }}.bank_name" placeholder="e.g. BOC" class="text-sm" />
                                    </div>
                                    <div>
                                        <label class="mb-0.5 block text-[11px] text-gray-400">Branch <span class="text-gray-300 dark:text-gray-600">(optional)</span></label>
                                        <x-ui.input type="text" wire:model="cheques.{{ $i }}.branch" placeholder="e.g. Galle" class="text-sm" />
                                    </div>
                                </div>

                                <x-input-error :messages="$errors->get('cheques.'.$i.'.cheque_number')" class="mt-1" />
                                <x-input-error :messages="$errors->get('cheques.'.$i.'.bank_name')" class="mt-1" />
                                <x-input-error :messages="$errors->get('cheques.'.$i.'.deposit_date')" class="mt-1" />
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">No cheques.</p>
                        @endforelse
                    </div>
                </div>

                <div class="sm:col-span-4 text-sm text-gray-500 dark:text-gray-400">
                    Total to record: <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($this->totalAmount, 2) }}</span>
                </div>
            </div>

            <div class="flex items-end">
                <x-primary-button>Record payment</x-primary-button>
            </div>
        </form>
    </div>

    {{-- Filters --}}
    <x-ui.card padding="p-4">
        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-5">
            <x-ui.select wire:model.live="filter_dealership_id">
                <option value="">All dealerships</option>
                @foreach ($dealerships as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.input type="text" wire:model.live.debounce.300ms="filter_shop" placeholder="Shop name…" />
            <x-ui.select wire:model.live="filter_method">
                <option value="">All methods</option>
                <option value="cash">Cash</option>
                <option value="cheque">Cheque</option>
            </x-ui.select>
            <x-ui.input type="date" wire:model.live="filter_from" />
            <x-ui.input type="date" wire:model.live="filter_to" />
        </div>
        <div class="mt-3">
            <x-ui.button variant="secondary" wire:click="clearFilters">Reset filters</x-ui.button>
        </div>
    </x-ui.card>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Shop</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Method</th>
                    <th class="px-4 py-3">Notes</th>
                    <th class="px-4 py-3">Recorded by</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($payments as $p)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3">{{ $p->paid_on->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                            <a href="{{ route('shops.show', $p->shop) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $p->shop?->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $p->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($p->amount, 2) }}</td>
                        <td class="px-4 py-3">
                            @if ($p->method === 'cheque' && $p->chequeDetail)
                                <div class="flex items-center gap-2">
                                    <span>
                                        <span class="font-medium">{{ $p->chequeDetail->cheque_number }}</span>
                                        <span class="text-xs text-gray-400">{{ $p->chequeDetail->bank_name }}</span>
                                        @if ($p->chequeDetail->deposit_date)
                                            <span class="text-xs text-gray-400">· {{ $p->chequeDetail->deposit_date->format('Y-m-d') }}</span>
                                        @endif
                                    </span>
                                    <x-badge :color="$p->chequeDetail->status->color()">{{ $p->chequeDetail->status->label() }}</x-badge>
                                </div>
                                @if ($p->chequeDetail->status->isOutstanding() && ! $p->reversed_at)
                                    <div class="mt-1 flex gap-2 text-xs">
                                        @if ($p->chequeDetail->status->value === 'pending')
                                            <button wire:click="confirmAction('markChequeDeposited', [{{ $p->chequeDetail->id }}], 'Mark this cheque as deposited?')" class="text-primary-600 dark:text-primary-400 hover:underline">Deposited</button>
                                        @endif
                                        <button wire:click="confirmAction('markChequeCleared', [{{ $p->chequeDetail->id }}], 'Mark this cheque as cleared?')" class="text-emerald-600 dark:text-emerald-400 hover:underline">Cleared</button>
                                        <button wire:click="confirmAction('markChequeBounced', [{{ $p->chequeDetail->id }}], 'Mark this cheque as bounced?', 'danger')" class="text-red-600 dark:text-red-400 hover:underline">Bounced</button>
                                    </div>
                                @endif
                            @else
                                <span class="text-gray-500 dark:text-gray-400">Cash</span>
                            @endif
                            @if ($p->reversed_at)
                                <div class="mt-1">
                                    <x-badge color="red">Reversed</x-badge>
                                    <div class="mt-1 text-xs text-gray-400">
                                        {{ $p->reversed_at->format('Y-m-d') }} by {{ $p->reversedBy?->name ?? '-' }}: {{ $p->reversal_reason }}
                                    </div>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $p->notes ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $p->recordedBy?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('edit reconciled forms')
                                @if (! $p->reversed_at)
                                    <x-ui.action variant="danger" wire:click="openReverse({{ $p->id }})">Reverse</x-ui.action>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No credit payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $payments->links() }}</div>

    {{-- Reverse-payment modal (admin only) --}}
    <x-ui.modal :show="$reversingPaymentId !== null" onClose="closeReverse" maxWidth="md">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Reverse payment</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                This marks the payment reversed. The shop's outstanding balance and the dashboard's collected/outstanding
                figures go back to what they were before this payment - the original record stays for audit.
            </p>

            <div>
                <x-input-label value="Reason" />
                <x-text-input wire:model="reversal_reason" class="mt-1 block w-full" placeholder="Why is this being reversed?" />
                <x-input-error :messages="$errors->get('reversal_reason')" class="mt-1" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closeReverse">Cancel</x-secondary-button>
                <x-ui.button variant="danger" wire:click="submitReverse" wire:loading.attr="disabled">Reverse payment</x-ui.button>
            </div>
        </div>
    </x-ui.modal>

    <x-ui.confirm-modal
        :show="$confirmingMethod !== null"
        onConfirm="runConfirmedAction"
        onCancel="cancelAction"
        title="Confirm cheque status"
        :message="$confirmingMessage"
        confirmLabel="Confirm"
        confirmIcon="warning"
        :confirmVariant="$confirmingVariant"
        :iconTone="$confirmingVariant === 'danger' ? 'red' : 'amber'" />
</div>
