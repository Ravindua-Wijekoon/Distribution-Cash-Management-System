<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Bounced Cheques</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">A shop with an unsettled bounced cheque stays flagged during import until it's repaid in full - by cash or cheque, across as many collections as it takes.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="flex gap-2 text-sm">
        <button wire:click="setFilter('outstanding')"
                class="rounded-full px-4 py-1.5 font-medium transition {{ $filter === 'outstanding' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300' }}">
            Outstanding
        </button>
        <button wire:click="setFilter('settled')"
                class="rounded-full px-4 py-1.5 font-medium transition {{ $filter === 'settled' ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-300' }}">
            Settled
        </button>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Shop</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3">Cheque</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3 text-right">Settled</th>
                    <th class="px-4 py-3 text-right">Remaining</th>
                    <th class="px-4 py-3">Status</th>
                    @if ($filter === 'outstanding')
                        <th class="px-4 py-3 text-right">Action</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($rows as $row)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                            <a href="{{ route('shops.show', $row->shop_id) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $row->shop?->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $row->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ $row->cheque_number }}</span>
                            <span class="text-xs text-gray-400">{{ $row->bank_name }}</span>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row->amount, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-emerald-600 dark:text-emerald-400">{{ number_format($row->settled_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-semibold text-red-600 dark:text-red-400">{{ number_format($row->remaining, 2) }}</td>
                        <td class="px-4 py-3"><x-badge :color="$row->status->color()">{{ $row->status->label() }}</x-badge></td>
                        @if ($filter === 'outstanding')
                            <td class="px-4 py-3 text-right">
                                <x-ui.action variant="primary" wire:click="openSettle('{{ $row->row_key }}')">Settle</x-ui.action>
                            </td>
                        @endif
                    </tr>
                    @if ($row->settlements->isNotEmpty())
                        <tr>
                            <td colspan="8" class="bg-gray-50 px-4 py-3 dark:bg-white/5">
                                <p class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Settlement history</p>
                                <ul class="space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                    @foreach ($row->settlements as $s)
                                        <li class="flex items-center gap-2">
                                            <span class="tabular-nums">{{ $s->paid_on->format('Y-m-d') }}</span>
                                            <span class="tabular-nums font-medium">{{ number_format($s->amount, 2) }}</span>
                                            @if ($s->method === 'cheque' && $s->chequeDetail)
                                                <span>cheque {{ $s->chequeDetail->cheque_number }}</span>
                                                <x-badge :color="$s->chequeDetail->status->color()">{{ $s->chequeDetail->status->label() }}</x-badge>
                                                @if ($s->chequeDetail->status->isOutstanding())
                                                    <span class="flex gap-2">
                                                        @if ($s->chequeDetail->status->value === 'pending')
                                                            <button wire:click="confirmAction('markSettlementDeposited', [{{ $s->chequeDetail->id }}], 'Mark this settlement cheque as deposited?')" class="text-primary-600 dark:text-primary-400 hover:underline">Deposited</button>
                                                        @endif
                                                        <button wire:click="confirmAction('markSettlementCleared', [{{ $s->chequeDetail->id }}], 'Mark this settlement cheque as cleared?')" class="text-emerald-600 dark:text-emerald-400 hover:underline">Cleared</button>
                                                        <button wire:click="confirmAction('markSettlementBounced', [{{ $s->chequeDetail->id }}], 'Mark this settlement cheque as bounced?', 'danger')" class="text-red-600 dark:text-red-400 hover:underline">Bounced</button>
                                                    </span>
                                                @endif
                                            @else
                                                <span class="text-gray-400">Cash</span>
                                            @endif
                                            @if ($s->notes)
                                                <span class="text-gray-400">- {{ $s->notes }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            {{ $filter === 'settled' ? 'No settled bounced cheques yet.' : 'No unsettled bounced cheques - nothing is blocking billing right now.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Settle modal --}}
    <x-ui.modal :show="$settlingRowKey !== null" onClose="closeSettle" maxWidth="lg">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Settle bounced cheque</h2>

            @if ($settlingRow)
                <div class="rounded-xl border border-line-light bg-gray-50 px-3 py-2 text-sm dark:border-line-dark dark:bg-white/5">
                    <div class="flex justify-between text-gray-600 dark:text-gray-300">
                        <span>{{ $settlingRow->shop?->name }} · {{ $settlingRow->dealership?->name }}</span>
                        <span>Cheque {{ $settlingRow->cheque_number }}</span>
                    </div>
                    <div class="mt-1 flex justify-between font-medium text-gray-900 dark:text-white">
                        <span>Remaining to settle</span>
                        <span class="tabular-nums">{{ number_format($settlingRow->remaining, 2) }}</span>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label value="Amount" />
                    <x-ui.money-input model="amount" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Date" />
                    <x-text-input type="date" wire:model="paid_on" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('paid_on')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label value="Method" />
                <div class="mt-1 inline-flex overflow-hidden rounded-xl border border-line-light dark:border-line-dark">
                    <button type="button" wire:click="$set('method', 'cash')"
                            class="px-4 py-2 text-sm font-medium transition {{ $method === 'cash' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cash
                    </button>
                    <button type="button" wire:click="$set('method', 'cheque')"
                            class="px-4 py-2 text-sm font-medium transition {{ $method === 'cheque' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cheque
                    </button>
                </div>
            </div>

            @if ($method === 'cheque')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label value="Cheque no." />
                        <x-text-input type="text" inputmode="numeric" maxlength="6" pattern="\d{6}"
                            wire:model="cheque_number" placeholder="123456" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('cheque_number')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label value="Bank" />
                        <x-text-input wire:model="bank_name" placeholder="e.g. BOC" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('bank_name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label value="Branch (optional)" />
                        <x-text-input wire:model="branch" placeholder="e.g. Galle" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label value="Deposit date" />
                        <x-text-input type="date" wire:model="deposit_date" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('deposit_date')" class="mt-1" />
                    </div>
                </div>
            @endif

            <div>
                <x-input-label value="Notes (optional)" />
                <x-text-input wire:model="notes" class="mt-1 block w-full" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closeSettle">Cancel</x-secondary-button>
                <x-primary-button wire:click="submitSettle" wire:loading.attr="disabled">Record settlement</x-primary-button>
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
