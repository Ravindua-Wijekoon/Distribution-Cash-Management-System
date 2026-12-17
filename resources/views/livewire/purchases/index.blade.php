<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Purchases</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Record stock bought from a dealership's company by cash, credit, or cheque, and pay off credit (or bounced-cheque) purchases by cash or cheque.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
        <form wire:submit="recordPurchase" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <x-input-label for="dealership_id" value="Dealership" />
                <x-ui.select id="dealership_id" wire:model="dealership_id" class="mt-1 block w-full">
                    <option value="">Select dealership…</option>
                    @foreach ($dealerships as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-input-error :messages="$errors->get('dealership_id')" class="mt-1" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="invoice_number" value="Invoice no. (optional)" />
                <x-text-input id="invoice_number" wire:model="invoice_number" class="mt-1 block w-full" />
            </div>
            <div>
                <x-input-label for="amount" value="Amount" />
                <x-ui.money-input id="amount" model="amount" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="purchased_on" value="Date" />
                <x-text-input id="purchased_on" type="date" wire:model="purchased_on" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('purchased_on')" class="mt-1" />
            </div>

            <div class="sm:col-span-4">
                <x-input-label value="Method" />
                <div class="mt-1 inline-flex overflow-hidden rounded-xl border border-line-light dark:border-line-dark">
                    <button type="button" wire:click="$set('method', 'cash')"
                            class="px-4 py-2 text-sm font-medium transition {{ $method === 'cash' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cash
                    </button>
                    <button type="button" wire:click="$set('method', 'credit')"
                            class="px-4 py-2 text-sm font-medium transition {{ $method === 'credit' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Credit
                    </button>
                    <button type="button" wire:click="$set('method', 'cheque')"
                            class="px-4 py-2 text-sm font-medium transition {{ $method === 'cheque' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cheque
                    </button>
                </div>
            </div>

            @if ($method === 'cheque')
                <div class="sm:col-span-4 grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <x-input-label value="Cheque no." />
                        <x-text-input type="text" inputmode="numeric" maxlength="6" pattern="\d{6}"
                            wire:model="new_cheque_number" placeholder="123456" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('new_cheque_number')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label value="Bank" />
                        <x-text-input wire:model="new_bank_name" placeholder="e.g. BOC" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('new_bank_name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label value="Branch (optional)" />
                        <x-text-input wire:model="new_branch" placeholder="e.g. Galle" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label value="Cheque date" />
                        <x-text-input type="date" wire:model="new_claim_date" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('new_claim_date')" class="mt-1" />
                    </div>
                </div>
            @endif

            <div class="sm:col-span-3">
                <x-input-label for="notes" value="Notes (optional)" />
                <x-text-input id="notes" wire:model="notes" class="mt-1 block w-full" />
            </div>
            <div class="flex items-end">
                <x-primary-button>Record purchase</x-primary-button>
            </div>
        </form>
    </div>

    {{-- Filters --}}
    <x-ui.card padding="p-4">
        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-4">
            <x-ui.select wire:model.live="filter_dealership_id">
                <option value="">All dealerships</option>
                @foreach ($dealerships as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.input type="date" wire:model.live="filter_from" />
            <x-ui.input type="date" wire:model.live="filter_to" />
            <x-ui.button variant="secondary" wire:click="clearFilters">Reset</x-ui.button>
        </div>
    </x-ui.card>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3 w-8"></th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3">Invoice</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Method</th>
                    <th class="px-4 py-3">Status / Payment</th>
                    <th class="px-4 py-3">Recorded by</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            @forelse ($purchases as $p)
                @php
                    // Worth expanding whenever there's more than one attempt, or the
                    // one attempt on record bounced - a bounce alone (not yet repaid)
                    // still has history worth seeing, even though the count stays at 1.
                    $hasHistory = $p->payments_count > 1 || $p->payment?->chequeDetail?->status?->value === 'bounced';
                @endphp
                <tbody x-data="{ open: false }" class="divide-y divide-line-light dark:divide-line-dark">
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3">
                            @if ($hasHistory)
                                <button type="button" @click="open = !open" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" title="Payment history">
                                    <svg :class="open ? 'rotate-90' : ''" class="h-4 w-4 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $p->purchased_on->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $p->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $p->invoice_number ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($p->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $p->method }}</td>
                        <td class="px-4 py-3">
                            @if ($p->method === 'cash')
                                @if ($p->payment?->reversed_at)
                                    <x-badge color="red">Reversed</x-badge>
                                    <div class="mt-1 text-xs text-gray-400">
                                        {{ $p->payment->reversed_at->format('Y-m-d') }} by {{ $p->payment->reversedBy?->name ?? '-' }}: {{ $p->payment->reversal_reason }}
                                    </div>
                                @else
                                    <x-badge color="green">Paid (cash)</x-badge>
                                @endif
                            @elseif ($p->payment_status === 'unpaid')
                                <x-badge color="red">Unpaid</x-badge>
                                @if ($p->payment?->reversed_at)
                                    <div class="mt-1 text-xs text-gray-400">
                                        Previously paid - reversed {{ $p->payment->reversed_at->format('Y-m-d') }}
                                        by {{ $p->payment->reversedBy?->name ?? '-' }}: {{ $p->payment->reversal_reason }}
                                    </div>
                                @elseif ($p->payment?->chequeDetail?->status?->value === 'bounced')
                                    <div class="mt-1 text-xs text-gray-400">
                                        Cheque <span class="font-medium">{{ $p->payment->chequeDetail->cheque_number }}</span> bounced - see history
                                    </div>
                                @endif
                            @elseif ($p->payment)
                                <div class="flex items-center gap-2">
                                    <x-badge color="green">Paid</x-badge>
                                    @if ($p->payment->method === 'cheque' && $p->payment->chequeDetail)
                                        <span class="text-xs">
                                            cheque <span class="font-medium">{{ $p->payment->chequeDetail->cheque_number }}</span>
                                            <span class="text-gray-400">{{ $p->payment->chequeDetail->bank_name }}</span>
                                            @if ($p->payment->chequeDetail->claim_date)
                                                <span class="text-gray-400">· {{ $p->payment->chequeDetail->claim_date->format('Y-m-d') }}</span>
                                            @endif
                                        </span>
                                        <x-badge :color="$p->payment->chequeDetail->status->color()">{{ $p->payment->chequeDetail->status->label() }}</x-badge>
                                    @else
                                        <span class="text-xs text-gray-400">Cash</span>
                                    @endif
                                </div>
                                @if ($p->payment->method === 'cheque' && $p->payment->chequeDetail && $p->payment->chequeDetail->status->value === 'pending')
                                    <div class="mt-1 flex gap-2 text-xs">
                                        <button wire:click="confirmAction('markChequeCleared', [{{ $p->payment->chequeDetail->id }}], 'Mark this cheque as cleared?')" class="text-emerald-600 dark:text-emerald-400 hover:underline">Cleared</button>
                                        <button wire:click="confirmAction('markChequeBounced', [{{ $p->payment->chequeDetail->id }}], 'Mark this cheque as bounced? The purchase will reopen as unpaid.', 'danger')" class="text-red-600 dark:text-red-400 hover:underline">Bounced</button>
                                    </div>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $p->recordedBy?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                @if ($p->method !== 'cash' && $p->payment_status === 'unpaid')
                                    <x-ui.action variant="primary" wire:click="openPay({{ $p->id }})">Pay</x-ui.action>
                                @endif
                                @can('edit reconciled forms')
                                    @if ($p->payment && $p->payment_status === 'paid' && ! $p->payment->reversed_at)
                                        <x-ui.action variant="danger" wire:click="openReverse({{ $p->payment->id }})">Reverse</x-ui.action>
                                    @endif
                                @endcan
                                @if ($p->payments_count === 0)
                                    <x-ui.action wire:click="openEdit({{ $p->id }})">Edit</x-ui.action>
                                    <x-ui.action variant="danger" wire:click="confirmDelete({{ $p->id }})">Delete</x-ui.action>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @if ($hasHistory)
                        <tr x-show="open" x-cloak x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                            <td colspan="9" class="bg-gray-50 px-4 py-3 dark:bg-white/5">
                                <div class="text-xs font-medium uppercase tracking-wide text-gray-400">Payment history</div>
                                <table class="mt-2 min-w-full divide-y divide-line-light dark:divide-line-dark">
                                    <thead>
                                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                            <th class="px-3 py-1.5">Date</th>
                                            <th class="px-3 py-1.5">Method</th>
                                            <th class="px-3 py-1.5 text-right">Amount</th>
                                            <th class="px-3 py-1.5">Cheque</th>
                                            <th class="px-3 py-1.5">Outcome</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line-light dark:divide-line-dark">
                                        @foreach ($p->payments as $attempt)
                                            <tr class="text-sm text-gray-700 dark:text-gray-300">
                                                <td class="px-3 py-1.5">{{ $attempt->paid_on->format('Y-m-d') }}</td>
                                                <td class="px-3 py-1.5 capitalize">{{ $attempt->method }}</td>
                                                <td class="px-3 py-1.5 text-right tabular-nums">{{ number_format($attempt->amount, 2) }}</td>
                                                <td class="px-3 py-1.5">
                                                    @if ($attempt->chequeDetail)
                                                        <span class="font-medium">{{ $attempt->chequeDetail->cheque_number }}</span>
                                                        <span class="text-xs text-gray-400">{{ $attempt->chequeDetail->bank_name }}</span>
                                                        @if ($attempt->chequeDetail->claim_date)
                                                            <span class="text-xs text-gray-400">· {{ $attempt->chequeDetail->claim_date->format('Y-m-d') }}</span>
                                                        @endif
                                                        <x-badge :color="$attempt->chequeDetail->status->color()">{{ $attempt->chequeDetail->status->label() }}</x-badge>
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-1.5">
                                                    @if ($attempt->reversed_at)
                                                        <x-badge color="red">Reversed</x-badge>
                                                        <span class="text-xs text-gray-400">{{ $attempt->reversed_at->format('Y-m-d') }} by {{ $attempt->reversedBy?->name ?? '-' }}: {{ $attempt->reversal_reason }}</span>
                                                    @elseif ($attempt->chequeDetail?->status?->value === 'bounced')
                                                        <x-badge color="red">Bounced</x-badge>
                                                    @elseif ($attempt->id === $p->payment?->id)
                                                        <x-badge color="green">Current</x-badge>
                                                    @else
                                                        <span class="text-gray-400">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    @endif
                </tbody>
            @empty
                <tbody>
                    <tr><td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No purchases recorded yet.</td></tr>
                </tbody>
            @endforelse
        </table>
    </div>

    <div class="mt-4">{{ $purchases->links() }}</div>

    {{-- Pay modal --}}
    <x-ui.modal :show="$payingId !== null" onClose="closePay" maxWidth="lg">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Pay purchase</h2>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label value="Amount" />
                    <x-ui.money-input model="pay_amount" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('pay_amount')" class="mt-1" />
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
                    <button type="button" wire:click="$set('pay_method', 'cash')"
                            class="px-4 py-2 text-sm font-medium transition {{ $pay_method === 'cash' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cash
                    </button>
                    <button type="button" wire:click="$set('pay_method', 'cheque')"
                            class="px-4 py-2 text-sm font-medium transition {{ $pay_method === 'cheque' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cheque
                    </button>
                </div>
            </div>

            @if ($pay_method === 'cheque')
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
                        <x-input-label value="Cheque date" />
                        <x-text-input type="date" wire:model="claim_date" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('claim_date')" class="mt-1" />
                    </div>
                </div>
            @endif

            <div>
                <x-input-label value="Notes (optional)" />
                <x-text-input wire:model="pay_notes" class="mt-1 block w-full" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closePay">Cancel</x-secondary-button>
                <x-primary-button wire:click="submitPay" wire:loading.attr="disabled">Record payment</x-primary-button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Edit modal - only reachable when the purchase has no payment history yet --}}
    <x-ui.modal :show="$editingId !== null" onClose="closeEdit" maxWidth="lg">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Edit purchase</h2>

            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model="edit_dealership_id" class="mt-1 block w-full">
                        <option value="">Select dealership…</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-input-error :messages="$errors->get('edit_dealership_id')" class="mt-1" />
                </div>
                <div class="col-span-2">
                    <x-input-label value="Invoice no. (optional)" />
                    <x-text-input wire:model="edit_invoice_number" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="Amount" />
                    <x-ui.money-input model="edit_amount" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('edit_amount')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Date" />
                    <x-text-input type="date" wire:model="edit_purchased_on" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('edit_purchased_on')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label value="Method" />
                <div class="mt-1 inline-flex overflow-hidden rounded-xl border border-line-light dark:border-line-dark">
                    <button type="button" wire:click="$set('edit_method', 'cash')"
                            class="px-4 py-2 text-sm font-medium transition {{ $edit_method === 'cash' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Cash
                    </button>
                    <button type="button" wire:click="$set('edit_method', 'credit')"
                            class="px-4 py-2 text-sm font-medium transition {{ $edit_method === 'credit' ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 dark:bg-surface-dark-2 dark:text-gray-300 dark:hover:bg-white/5' }}">
                        Credit
                    </button>
                </div>
            </div>

            <div>
                <x-input-label value="Notes (optional)" />
                <x-text-input wire:model="edit_notes" class="mt-1 block w-full" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closeEdit">Cancel</x-secondary-button>
                <x-primary-button wire:click="confirmAction('updatePurchase', [], 'Save changes to this purchase?')" wire:loading.attr="disabled">Save changes</x-primary-button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Reverse-payment modal (admin only) --}}
    <x-ui.modal :show="$reversingPaymentId !== null" onClose="closeReverse" maxWidth="md">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Reverse payment</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                This marks the payment reversed and reopens the purchase as unpaid. The original payment stays on
                record for audit but no longer counts toward anything.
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
        :show="$confirmingDeleteId !== null"
        title="Delete purchase"
        message="This purchase has never been paid, so it will be permanently deleted." />

    <x-ui.confirm-modal
        :show="$confirmingMethod !== null"
        onConfirm="runConfirmedAction"
        onCancel="cancelAction"
        title="Please confirm"
        :message="$confirmingMessage"
        confirmLabel="Confirm"
        confirmIcon="warning"
        :confirmVariant="$confirmingVariant"
        :iconTone="$confirmingVariant === 'danger' ? 'red' : 'amber'" />
</div>
