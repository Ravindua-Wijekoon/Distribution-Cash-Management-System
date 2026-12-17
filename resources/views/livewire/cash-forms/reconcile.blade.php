<div class="space-y-6">
    <a href="{{ route('cash-forms.index') }}" wire:navigate class="text-sm text-primary-600 dark:text-primary-400 hover:underline">&larr; Cash forms</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $form->dealership?->name }} · {{ $form->route?->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $form->form_date->format('Y-m-d') }}
                @if ($form->vehicle) · {{ $form->vehicle->registration_no }} @endif
                @if ($form->reference_no) · ref {{ $form->reference_no }} @endif
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('cash-forms.export', $form) }}" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">Export Excel</a>
            <x-badge :color="$form->status->color()">{{ $form->status->label() }}</x-badge>
        </div>
    </div>

    @if (session('status'))
        <div class="my-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="my-4 rounded-xl bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">{{ session('error') }}</div>
    @endif

    {{-- Completed / locked banner --}}
    @if ($this->locked)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
            <div class="flex items-center gap-2 text-sm text-emerald-700 dark:text-emerald-400">
                <x-ui.icon name="cheque" class="h-5 w-5" />
                <span><span class="font-semibold">Completed &amp; locked.</span> This form is read-only and included in dashboards and reports.</span>
            </div>
            @can('edit reconciled forms')
                <x-ui.button variant="secondary" size="sm" wire:click="reopen"
                             wire:confirm="Reopen this form for edits? It will be hidden from reports until completed again.">Reopen for edits</x-ui.button>
            @else
                <span class="text-xs text-emerald-600 dark:text-emerald-400">Only an admin can reopen it.</span>
            @endcan
        </div>
    @endif

    {{-- Totals --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 my-5">
        <div class="rounded-2xl border border-line-light bg-surface-light p-3 shadow-card dark:border-line-dark dark:bg-surface-dark">
            <div class="text-xs uppercase text-gray-400">Billed count</div>
            <div class="text-lg font-semibold tabular-nums">{{ $lines->whereIn('status', [\App\Enums\LineStatus::Completed, \App\Enums\LineStatus::PartiallyCancelled, \App\Enums\LineStatus::Held])->count() }}</div>
            <div class="text-xs text-gray-400">Excludes cancelled</div>
        </div>
        @foreach ([['Billed','total_billed','gray'],['Cash','total_cash','green'],['Cheque','total_cheque','blue'],['Credit','total_credit','orange'],['Cancelled','total_cancelled','red']] as [$label,$col,$c])
            <div class="rounded-2xl border border-line-light bg-surface-light p-3 shadow-card dark:border-line-dark dark:bg-surface-dark">
                <div class="text-xs uppercase text-gray-400">{{ $label }}</div>
                <div class="text-lg font-semibold tabular-nums">{{ number_format($form->$col, 2) }}</div>
            </div>
        @endforeach
    </div>

    {{-- Cash settlement (lorry return) --}}
    <x-ui.card title="Cash settlement" subtitle="Reconcile the cash the rep collected on the route against deposits and expenses.">
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Deposits --}}
            <div>
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Deposits made</h4>
                    @can('enter payments') @unless ($this->locked)
                        <x-ui.action variant="primary" wire:click="openDepositModal"><x-ui.icon name="plus" class="h-3.5 w-3.5" /> Add deposit</x-ui.action>
                    @endunless @endcan
                </div>
                <p class="mt-0.5 text-xs text-gray-400">Money banked before returning to the office.</p>

                <div class="mt-2 space-y-2">
                    @forelse ($this->deposits as $deposit)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-line-light p-2.5 text-sm dark:border-line-dark">
                            <div>
                                <div class="font-medium text-gray-900 dark:text-white">{{ \App\Support\Money::format($deposit->amount) }}</div>
                                <div class="text-xs text-gray-400">{{ $deposit->bank }}{{ $deposit->reference ? ' · ref '.$deposit->reference : '' }}</div>
                            </div>
                            @can('enter payments') @unless ($this->locked)
                                <button type="button" wire:click="removeDeposit({{ $deposit->id }})" class="text-red-500 hover:text-red-600" title="Remove"><x-ui.icon name="close" class="h-4 w-4" /></button>
                            @endunless @endcan
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">No deposits recorded.</p>
                    @endforelse
                </div>
            </div>

            {{-- Expenses --}}
            <div>
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Expenses</h4>
                    @can('enter payments') @unless ($this->locked)
                        <x-ui.action variant="primary" wire:click="openExpenseModal"><x-ui.icon name="plus" class="h-3.5 w-3.5" /> Add expense</x-ui.action>
                    @endunless @endcan
                </div>
                <p class="mt-0.5 text-xs text-gray-400">Money the rep spent out of the collected cash.</p>

                <div class="mt-2 space-y-2">
                    @forelse ($this->expenses as $expense)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-line-light p-2.5 text-sm dark:border-line-dark">
                            <div>
                                <div class="font-medium text-gray-900 dark:text-white">{{ $expense->description }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="tabular-nums text-gray-700 dark:text-gray-300">{{ \App\Support\Money::format($expense->amount) }}</span>
                                @can('enter payments') @unless ($this->locked)
                                    <button type="button" wire:click="removeExpense({{ $expense->id }})" class="text-red-500 hover:text-red-600" title="Remove"><x-ui.icon name="close" class="h-4 w-4" /></button>
                                @endunless @endcan
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">No expenses recorded.</p>
                    @endforelse
                </div>
            </div>

            {{-- Summary --}}
            <div class="rounded-xl bg-gray-50 p-4 dark:bg-white/5">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500 dark:text-gray-400">Cash collected</dt>
                        <dd class="tabular-nums font-medium text-gray-900 dark:text-white">{{ \App\Support\Money::format($this->cashCollected) }}</dd>
                    </div>
                    @if ($this->creditPaymentsCashTotal > 0)
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">+ Credit payments (cash)</dt>
                            <dd class="tabular-nums text-gray-700 dark:text-gray-300">+ {{ \App\Support\Money::format($this->creditPaymentsCashTotal) }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-gray-500 dark:text-gray-400">Less deposits</dt>
                        <dd class="tabular-nums text-gray-700 dark:text-gray-300">− {{ \App\Support\Money::format($this->depositsTotal) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500 dark:text-gray-400">Less expenses</dt>
                        <dd class="tabular-nums text-gray-700 dark:text-gray-300">− {{ \App\Support\Money::format($this->expensesTotal) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-line-light pt-2 dark:border-line-dark">
                        <dt class="font-semibold text-gray-900 dark:text-white">To hand over</dt>
                        <dd class="text-lg font-bold tabular-nums {{ $this->cashToHandOver < 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                            {{ \App\Support\Money::format($this->cashToHandOver) }}
                        </dd>
                    </div>
                </dl>
                @if ($this->cashToHandOver < 0)
                    <p class="mt-2 text-xs text-red-600 dark:text-red-400">Deposits + expenses exceed the cash collected - check the figures.</p>
                @endif

                {{-- Complete reconciliation --}}
                @can('enter payments')
                    @unless ($this->locked)
                        @if ($this->allLinesReconciled)
                            <x-ui.button wire:click="confirmComplete" class="mt-4 w-full">Complete reconciliation</x-ui.button>
                            <p class="mt-2 text-center text-xs text-gray-400">Locks the form and adds it to dashboards &amp; reports.</p>
                        @else
                            <x-ui.button variant="secondary" class="mt-4 w-full" disabled>Complete reconciliation</x-ui.button>
                            <p class="mt-2 text-center text-xs text-gray-400">Enter a payment outcome for every line first.</p>
                        @endif
                    @endunless
                @endcan
            </div>
        </div>
    </x-ui.card>

    {{-- Add deposit modal --}}
    <x-ui.modal :show="$showDepositModal" model="showDepositModal" maxWidth="md">
        <form wire:submit="saveDeposit" class="space-y-4 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Add deposit</h2>
            <div>
                <x-ui.label value="Amount" />
                <x-ui.money-input model="depositForm.amount" class="mt-1" placeholder="0.00" />
                <x-input-error :messages="$errors->get('depositForm.amount')" class="mt-1" />
            </div>
            <div>
                <x-ui.label value="Bank" />
                <x-ui.input type="text" wire:model="depositForm.bank" class="mt-1" placeholder="e.g. BOC" />
                <x-input-error :messages="$errors->get('depositForm.bank')" class="mt-1" />
            </div>
            <div>
                <x-ui.label value="Reference (optional)" />
                <x-ui.input type="text" wire:model="depositForm.reference" class="mt-1" placeholder="Deposit slip / txn reference" />
                <x-input-error :messages="$errors->get('depositForm.reference')" class="mt-1" />
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showDepositModal', false)">Cancel</x-ui.button>
                <x-ui.button type="submit">Add deposit</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Add expense modal --}}
    <x-ui.modal :show="$showExpenseModal" model="showExpenseModal" maxWidth="md">
        <form wire:submit="saveExpense" class="space-y-4 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Add expense</h2>
            <div>
                <x-ui.label value="Expense type" />
                <x-ui.input type="text" wire:model="expenseForm.description" class="mt-1" placeholder="e.g. Fuel, Meals, Repairs" />
                <x-input-error :messages="$errors->get('expenseForm.description')" class="mt-1" />
            </div>
            <div>
                <x-ui.label value="Amount" />
                <x-ui.money-input model="expenseForm.amount" class="mt-1" placeholder="0.00" />
                <x-input-error :messages="$errors->get('expenseForm.amount')" class="mt-1" />
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showExpenseModal', false)">Cancel</x-ui.button>
                <x-ui.button type="submit">Add expense</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    @can('enter payments')
        @unless ($this->locked)
            @if (count($selectedLines) > 0)
                <div class="mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-line-light bg-surface-light px-4 py-2.5 shadow-card dark:border-line-dark dark:bg-surface-dark">
                    <span class="text-sm text-gray-600 dark:text-gray-300">{{ count($selectedLines) }} selected</span>
                    <x-ui.button variant="secondary" wire:click="bulkMarkCash" wire:loading.attr="disabled">Mark as cash</x-ui.button>
                    <x-ui.button variant="primary" wire:click="bulkMarkCredit" wire:loading.attr="disabled">Mark as credit</x-ui.button>
                    <button type="button" wire:click="clearSelection" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Clear</button>
                </div>
            @endif
            <div class="mb-3 flex justify-end">
                <x-ui.action variant="primary" wire:click="openAddLineModal"><x-ui.icon name="plus" class="h-3.5 w-3.5" /> Add row</x-ui.action>
            </div>
        @endunless
    @endcan

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    @can('enter payments')
                        @unless ($this->locked)
                            <th class="px-3 py-3 w-8">
                                <input type="checkbox" wire:click="toggleSelectAll"
                                       @checked(count($selectedLines) > 0 && count($selectedLines) === $lines->count())
                                       class="rounded border-gray-300 text-primary-600 dark:border-line-dark dark:bg-surface-dark-2 dark:text-primary-400">
                            </th>
                        @endunless
                    @endcan
                    <th class="px-3 py-3 w-10">#</th>
                    <th class="px-3 py-3">Shop</th>
                    <th class="px-3 py-3 text-right">Bill</th>
                    <th class="px-3 py-3 text-right">Cash</th>
                    <th class="px-3 py-3 text-right">Cheque</th>
                    <th class="px-3 py-3 text-right">Credit</th>
                    <th class="px-3 py-3 text-right">Cancelled</th>
                    <th class="px-3 py-3">Status</th>
                    @can('enter payments')<th class="px-3 py-3"></th>@endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @foreach ($lines as $line)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        @can('enter payments')
                            @unless ($this->locked)
                                <td class="px-3 py-3">
                                    <input type="checkbox" wire:model.live="selectedLines" value="{{ $line->id }}"
                                           class="rounded border-gray-300 text-primary-600 dark:border-line-dark dark:bg-surface-dark-2 dark:text-primary-400">
                                </td>
                            @endunless
                        @endcan
                        <td class="px-3 py-3 text-gray-400">{{ $line->line_no }}</td>
                        <td class="px-3 py-3 relative">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="flex items-center gap-1.5">
                                    <a href="{{ route('shops.show', $line->shop) }}" wire:navigate class="font-medium text-gray-900 dark:text-white hover:text-primary-600 dark:text-primary-400">{{ $line->shop->name }}</a>
                                    @if ($line->shop->trashed())<span class="text-xs text-gray-400">(deleted)</span>@endif
                                    @if ($line->section_label)<span class="text-xs text-gray-400">{{ $line->section_label }}</span>@endif
                                    @if ($line->transferredFrom)
                                        <a href="{{ route('cash-forms.reconcile', $line->transferredFrom) }}" wire:navigate
                                           class="text-xs text-amber-600 dark:text-amber-400 hover:underline" title="Transferred from this cash form">
                                            ↪ transferred from {{ $line->transferredFrom->form_date->format('Y-m-d') }}
                                        </a>
                                    @endif
                                </span>
                                @can('enter payments')
                                    @unless ($this->locked)
                                        <button type="button" wire:click="openShopEditor({{ $line->id }})" title="Fix shop"
                                                class="shrink-0 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400">
                                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                        </button>
                                    @endunless
                                @endcan
                            </div>

                            @if ($shopEditingLineId === $line->id)
                                <div class="absolute z-10 mt-1 w-64 rounded-md border border-line-light dark:border-line-dark bg-surface-light shadow-lg dark:bg-surface-dark-2 p-2">
                                    <x-text-input type="text" wire:model.live.debounce.300ms="shopQuery" placeholder="Search shops…" class="w-full text-xs" />
                                    <div class="mt-1 max-h-40 overflow-y-auto">
                                        @forelse ($this->shopSearchResults as $s)
                                            <button type="button" wire:click="assignLineShop({{ $s->id }})"
                                                    class="block w-full rounded-lg px-2 py-1 text-left text-xs text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5">
                                                {{ $s->name }} <span class="text-gray-400">{{ $s->city }}</span>
                                            </button>
                                        @empty
                                            <div class="px-2 py-1 text-xs text-gray-400">
                                                {{ strlen(trim($shopQuery)) >= 2 ? 'No match.' : 'Type 2+ characters…' }}
                                            </div>
                                        @endforelse
                                    </div>
                                    @if (strlen(trim($shopQuery)) >= 2)
                                        <button type="button" wire:click="promptCreateShop"
                                                class="mt-1 block w-full rounded-lg px-2 py-1 text-left text-xs text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-white/5">
                                            + Create shop "{{ trim($shopQuery) }}"
                                        </button>
                                    @endif
                                    <button type="button" wire:click="closeShopEditor" class="mt-1 text-xs text-gray-500 dark:text-gray-400">Close</button>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($line->bill_amount, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($line->cash_amount, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($line->cheque_amount, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($line->credit_amount, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format($line->cancelled_amount, 2) }}</td>
                        <td class="px-3 py-3"><x-badge :color="$line->status->color()">{{ $line->status->label() }}</x-badge></td>
                        @can('enter payments')
                            <td class="px-3 py-3 text-right">
                                <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                    @if ($line->status->value === 'held')
                                        <x-ui.action variant="info" wire:click="openTransferModal({{ $line->id }})">Transfer</x-ui.action>
                                    @endif
                                    @unless ($this->locked)
                                        @if ($line->status->value === 'held')
                                            <x-ui.action variant="secondary" wire:click="unholdLine({{ $line->id }})">Unhold</x-ui.action>
                                        @else
                                            <x-ui.action variant="primary" wire:click="openLine({{ $line->id }})">
                                                {{ $line->status->value === 'pending' ? 'Enter' : 'Edit' }}
                                            </x-ui.action>
                                            @if ($line->status->value === 'pending')
                                                <x-ui.action variant="secondary" wire:click="confirmHoldLine({{ $line->id }})">Hold</x-ui.action>
                                            @endif
                                        @endif
                                    @else
                                        @if ($line->status->value !== 'held')
                                            <span class="text-xs text-gray-400">Locked</span>
                                        @endif
                                    @endunless
                                </div>
                            </td>
                        @endcan
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Credit payments (a shop settling an older balance while the rep is here) --}}
    <x-ui.card title="Credit payments" subtitle="A shop can settle an older outstanding balance with this dealership while the rep is on this route.">
        @can('enter payments')
            @unless ($this->locked)
                <div class="mb-3 flex justify-end">
                    <x-ui.action variant="primary" wire:click="openCreditPayModal"><x-ui.icon name="plus" class="h-3.5 w-3.5" /> Add credit payment</x-ui.action>
                </div>
            @endunless
        @endcan

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
                <thead>
                    <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <th class="px-3 py-2">Shop</th>
                        <th class="px-3 py-2 text-right">Amount</th>
                        <th class="px-3 py-2">Method</th>
                        <th class="px-3 py-2">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-light dark:divide-line-dark">
                    @forelse ($this->creditPayments as $cp)
                        <tr class="text-sm text-gray-700 dark:text-gray-300">
                            <td class="px-3 py-2 font-medium text-gray-900 dark:text-white">
                                <a href="{{ route('shops.show', $cp->shop) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $cp->shop?->name }}</a>
                            </td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format($cp->amount, 2) }}</td>
                            <td class="px-3 py-2">
                                @if ($cp->method === 'cheque' && $cp->chequeDetail)
                                    <span class="font-medium">{{ $cp->chequeDetail->cheque_number }}</span>
                                    <span class="text-xs text-gray-400">{{ $cp->chequeDetail->bank_name }}</span>
                                    <x-badge :color="$cp->chequeDetail->status->color()">{{ $cp->chequeDetail->status->label() }}</x-badge>
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">Cash</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">{{ $cp->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-sm text-gray-500 dark:text-gray-400">No credit payments recorded on this form yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    {{-- Add credit payment modal --}}
    <x-ui.modal :show="$showCreditPayModal" onClose="closeCreditPayModal" maxWidth="lg">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Add credit payment</h2>

            <div>
                <x-input-label value="Dealership" />
                <div class="mt-1 rounded-xl border border-line-light bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:border-line-dark dark:bg-white/5 dark:text-gray-300">
                    {{ $form->dealership?->name }}
                </div>
            </div>

            <div>
                <x-input-label value="Shop" />
                <div class="relative mt-1">
                    <x-text-input type="text" autocomplete="off"
                        wire:model.live.debounce.300ms="creditPayShopSearch"
                        placeholder="Type at least 2 characters…" class="block w-full" />
                    @if ($this->creditPayShopCandidates->isNotEmpty())
                        <div class="absolute z-10 mt-1 w-full rounded-md border border-line-light dark:border-line-dark bg-surface-light shadow-lg dark:bg-surface-dark-2">
                            @foreach ($this->creditPayShopCandidates as $s)
                                <button type="button" wire:click="selectCreditPayShop({{ $s->id }})"
                                        class="block w-full rounded-lg px-4 py-2 text-left text-sm text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5">
                                    {{ $s->name }} <span class="text-xs text-gray-400">{{ $s->city }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <x-input-error :messages="$errors->get('creditPayShopId')" class="mt-1" />
                @if ($creditPayShopId && $this->creditPayOutstanding !== null)
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Outstanding balance with this dealership: <span class="font-medium text-gray-900 dark:text-white">{{ number_format($this->creditPayOutstanding, 2) }}</span>
                    </p>
                @endif
            </div>

            {{-- A payment can be split across cash and any number of cheques at once. --}}
            <div>
                <x-input-label value="Cash amount" />
                <x-ui.money-input model="creditPayCashAmount" :live="true" class="mt-1 block w-full sm:w-1/2" />
                <x-input-error :messages="$errors->get('creditPayCashAmount')" class="mt-1" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <x-input-label value="Cheques" />
                    <button type="button" wire:click="addCreditPayCheque" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">+ Add cheque</button>
                </div>
                <div class="mt-1 space-y-2">
                    @forelse ($creditPayCheques as $i => $cheque)
                        <div class="rounded-xl border border-line-light p-3 dark:border-line-dark">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Cheque {{ $i + 1 }}</span>
                                <button type="button" wire:click="removeCreditPayCheque({{ $i }})"
                                        class="grid h-6 w-6 place-items-center rounded-lg text-red-500 transition hover:bg-red-50 dark:hover:bg-red-500/15" title="Remove cheque">
                                    <x-ui.icon name="close" class="h-4 w-4" />
                                </button>
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-gray-400">Amount</label>
                                    <x-ui.money-input model="creditPayCheques.{{ $i }}.amount" :live="true" placeholder="0.00" class="text-sm" />
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-gray-400">Cheque no.</label>
                                    <x-ui.input type="text" inputmode="numeric" maxlength="6" pattern="\d{6}" wire:model="creditPayCheques.{{ $i }}.cheque_number" placeholder="123456" class="text-sm" />
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-gray-400">Deposit date</label>
                                    <x-ui.input type="date" wire:model="creditPayCheques.{{ $i }}.deposit_date" class="text-sm" />
                                </div>
                            </div>

                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-gray-400">Bank</label>
                                    <x-ui.input type="text" wire:model="creditPayCheques.{{ $i }}.bank_name" placeholder="e.g. BOC" class="text-sm" />
                                </div>
                                <div>
                                    <label class="mb-0.5 block text-[11px] text-gray-400">Branch <span class="text-gray-300 dark:text-gray-600">(optional)</span></label>
                                    <x-ui.input type="text" wire:model="creditPayCheques.{{ $i }}.branch" placeholder="e.g. Galle" class="text-sm" />
                                </div>
                            </div>

                            <x-input-error :messages="$errors->get('creditPayCheques.'.$i.'.cheque_number')" class="mt-1" />
                            <x-input-error :messages="$errors->get('creditPayCheques.'.$i.'.bank_name')" class="mt-1" />
                            <x-input-error :messages="$errors->get('creditPayCheques.'.$i.'.deposit_date')" class="mt-1" />
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">No cheques.</p>
                    @endforelse
                </div>
            </div>

            <div class="text-sm text-gray-500 dark:text-gray-400">
                Total to record: <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($this->creditPayTotal, 2) }}</span>
            </div>

            <div>
                <x-input-label value="Notes (optional)" />
                <x-text-input wire:model="creditPayNotes" class="mt-1 block w-full" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closeCreditPayModal">Cancel</x-secondary-button>
                <x-primary-button wire:click="payCredit" wire:loading.attr="disabled">Record payment</x-primary-button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Add a new bill line (e.g. a shop missed during import) --}}
    <x-ui.modal :show="$showAddLineModal" onClose="closeAddLineModal" maxWidth="lg">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Add row</h2>

            <div>
                <x-input-label value="Shop" />
                <div class="relative mt-1">
                    <x-text-input type="text" autocomplete="off"
                        wire:model.live.debounce.300ms="addLineShopSearch"
                        placeholder="Type at least 2 characters…" class="block w-full" />
                    @if ($this->addLineShopCandidates->isNotEmpty())
                        <div class="absolute z-10 mt-1 w-full rounded-md border border-line-light dark:border-line-dark bg-surface-light shadow-lg dark:bg-surface-dark-2">
                            @foreach ($this->addLineShopCandidates as $s)
                                <button type="button" wire:click="selectAddLineShop({{ $s->id }})"
                                        class="block w-full rounded-lg px-4 py-2 text-left text-sm text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5">
                                    {{ $s->name }} <span class="text-xs text-gray-400">{{ $s->city }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <x-input-error :messages="$errors->get('addLineShopId')" class="mt-1" />
            </div>

            <div>
                <x-input-label value="Bill amount" />
                <x-ui.money-input model="addLineBillAmount" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('addLineBillAmount')" class="mt-1" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closeAddLineModal">Cancel</x-secondary-button>
                <x-primary-button wire:click="saveNewLine" wire:loading.attr="disabled">Add row</x-primary-button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Line editor modal --}}
    <x-ui.modal :show="$editingLineId !== null" onClose="closeLine" maxWidth="3xl">
        @if ($editingLineId)
            @php $editingLine = $lines->firstWhere('id', $editingLineId); @endphp
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-white">Enter payment</h2>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Bill: <span class="font-semibold tabular-nums">{{ number_format($editBill, 2) }}</span></div>
                </div>

                <x-input-error :messages="$errors->get('balance')" />
                <x-input-error :messages="$errors->get('cancelled_amount')" />

                {{-- Cancellation --}}
                <div>
                    <x-input-label value="Cancellation" />
                    <div class="mt-1 flex gap-4 text-sm">
                        @foreach (['none' => 'None', 'full' => 'Full', 'partial' => 'Partial'] as $val => $lbl)
                            <label class="flex items-center gap-1">
                                <input type="radio" wire:model.live="cancellation" value="{{ $val }}" class="text-primary-600 dark:text-primary-400"> {{ $lbl }}
                            </label>
                        @endforeach
                    </div>
                </div>

                @if ($cancellation === 'partial')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label value="Cancelled amount" />
                            <x-ui.money-input model="cancelled_amount" :live="true" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <x-input-label value="Purchased (derived)" />
                            <div class="mt-2 text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ number_format(max(0, $editBill - (float)$cancelled_amount), 2) }}</div>
                        </div>
                    </div>
                @endif

                @if ($cancellation !== 'full')
                    {{-- Cash --}}
                    <div>
                        <x-input-label value="Cash amount" />
                        <x-ui.money-input model="cash_amount" :live="true" class="mt-1 block w-full sm:w-1/2" />
                    </div>

                    {{-- Cheques --}}
                    <div>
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

                                    {{-- Line 1: amount, cheque no, deposit date (always one row) --}}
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

                                    {{-- Line 2: bank, branch (always one row) --}}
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

                    {{-- Credit --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <x-input-label value="Credit (left to collect)" />
                            <button type="button" wire:click="fillCredit" class="text-xs text-primary-600 dark:text-primary-400 hover:underline">Use remaining</button>
                        </div>
                        <x-ui.money-input model="credit_amount" :live="true" class="mt-1 block w-full sm:w-1/2" />
                    </div>
                @endif

                {{-- Note --}}
                <div>
                    <x-input-label value="Note" />
                    <x-text-input type="text" wire:model="note" class="mt-1 block w-full" />
                </div>

                {{-- Live balance --}}
                <div class="rounded-md p-3 text-sm {{ abs($this->remaining) < 0.005 ? 'bg-green-50 text-green-700' : 'bg-orange-50 text-orange-700' }}">
                    @if (abs($this->remaining) < 0.005)
                        ✓ Balanced
                    @else
                        Remaining to allocate: <span class="font-semibold tabular-nums">{{ number_format($this->remaining, 2) }}</span>
                        (cash + cheque + credit + cancelled must equal the bill)
                    @endif
                </div>

                <div class="flex items-center justify-between gap-3 pt-2">
                    @if ($editingLine && $editingLine->status->value !== 'pending')
                        <x-ui.button type="button" variant="danger" wire:click="confirmClearLine({{ $editingLineId }})">Clear</x-ui.button>
                    @else
                        <span></span>
                    @endif
                    <div class="flex gap-3">
                        <x-secondary-button type="button" wire:click="closeLine">Cancel</x-secondary-button>
                        <x-primary-button wire:click="saveLine" wire:loading.attr="disabled">Save line</x-primary-button>
                    </div>
                </div>
            </div>
        @endif
    </x-ui.modal>

    {{-- Complete reconciliation confirmation --}}
    <x-ui.modal :show="$confirmingComplete" onClose="cancelComplete" maxWidth="md">
        <div class="p-6">
            <div class="flex gap-4">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                    <x-ui.icon name="cheque" class="h-5 w-5" />
                </span>
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Complete this cash form?</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        It will be <span class="font-medium">locked from further edits</span> and added to the dashboard and reports.
                        Only an admin can reopen it afterwards.
                    </p>
                    <div class="mt-3 rounded-xl bg-gray-50 p-3 text-sm dark:bg-white/5">
                        <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Total billed</span><span class="tabular-nums font-medium text-gray-900 dark:text-white">{{ number_format($form->total_billed, 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Cash to hand over</span><span class="tabular-nums font-medium text-gray-900 dark:text-white">{{ \App\Support\Money::format($this->cashToHandOver) }}</span></div>
                    </div>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-ui.button variant="secondary" wire:click="cancelComplete">Cancel</x-ui.button>
                <x-ui.button wire:click="completeConfirmed" wire:loading.attr="disabled">Complete &amp; lock</x-ui.button>
            </div>
        </div>
    </x-ui.modal>

    {{-- New-shop creation confirmation (fixing a misidentified shop) --}}
    <x-ui.modal :show="$creatingShopForLine !== null" onClose="cancelCreateShop" maxWidth="lg">
        @if ($creatingShopForLine !== null)
            <div class="p-6">
                <div class="flex gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                        <x-ui.icon name="plus" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Create new shop</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Add <span class="font-medium text-gray-700 dark:text-gray-200">"{{ trim($shopQuery) }}"</span>
                            as a new shop in the shared master and assign it to this line?
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="cancelCreateShop">Cancel</x-ui.button>
                    <x-ui.button variant="primary" wire:click="createShopForLine">Create shop</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.modal>

    {{-- Hold confirmation (shop was closed on the visit) --}}
    <x-ui.modal :show="$confirmingHoldLineId !== null" onClose="cancelHoldLine" maxWidth="md">
        @if ($confirmingHoldLineId !== null)
            @php $holdLine = $lines->firstWhere('id', $confirmingHoldLineId); @endphp
            <div class="p-6">
                <div class="flex gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                        <x-ui.icon name="warning" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Hold this bill?</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            @if ($holdLine)
                                Line #{{ $holdLine->line_no }} · <span class="font-medium text-gray-700 dark:text-gray-200">{{ $holdLine->shop?->name }}</span> ·
                                bill {{ number_format($holdLine->bill_amount, 2) }}.
                            @endif
                            Nothing was collected this trip. It won't block completing the form, and you can transfer it to a later cash form afterwards.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="cancelHoldLine">Cancel</x-ui.button>
                    <x-ui.button variant="primary" wire:click="holdLine">Hold bill</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.modal>

    {{-- Clear confirmation (undo an already-entered line back to pending) --}}
    <x-ui.modal :show="$confirmingClearLineId !== null" onClose="cancelClearLine" maxWidth="md">
        @if ($confirmingClearLineId !== null)
            @php $clearLine = $lines->firstWhere('id', $confirmingClearLineId); @endphp
            <div class="p-6">
                <div class="flex gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400">
                        <x-ui.icon name="warning" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Clear this line?</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            @if ($clearLine)
                                Line #{{ $clearLine->line_no }} · <span class="font-medium text-gray-700 dark:text-gray-200">{{ $clearLine->shop?->name }}</span> ·
                                bill {{ number_format($clearLine->bill_amount, 2) }}.
                            @endif
                            This removes everything entered for it - cash, cheques, credit, and cancellation - and puts it back to pending so it can be entered again from scratch.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="cancelClearLine">Cancel</x-ui.button>
                    <x-ui.button variant="danger" wire:click="clearLine">Clear line</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.modal>

    {{-- Transfer a held line to a different cash form (same dealership + route) --}}
    <x-ui.modal :show="$transferLineId !== null" onClose="closeTransferModal" maxWidth="md">
        @if ($transferLineId !== null)
            <div class="p-6">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Transfer held bill</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Move this bill to a different cash form for the same dealership and route - typically a later trip
                    where the shop can actually be collected from.
                </p>

                <x-input-error :messages="$errors->get('transfer')" class="mt-3" />

                @if ($this->transferCandidates->isEmpty())
                    <p class="mt-4 text-sm text-gray-400">
                        No other open cash form yet for this dealership and route. Import one first, then come back to transfer.
                    </p>
                @else
                    @php
                        $transferOptions = $this->transferCandidates->map(fn ($c) => [
                            'id' => $c->id,
                            'label' => $c->form_date->format('Y-m-d')
                                .($c->reference_no ? ' · ref '.$c->reference_no : '')
                                .' · '.$c->status->label(),
                        ])->values();
                    @endphp
                    {{-- Always-visible, inline-scrolling results (not an absolute-positioned
                    dropdown) so a long list scrolls with the modal instead of being clipped by it. --}}
                    <div class="mt-4" x-data="{
                            query: '',
                            options: {{ Illuminate\Support\Js::from($transferOptions) }},
                            get filtered() {
                                return this.query === ''
                                    ? this.options
                                    : this.options.filter(o => o.label.toLowerCase().includes(this.query.toLowerCase()));
                            },
                        }">
                        <x-input-label value="Destination cash form" />
                        <input type="text" x-model="query"
                               placeholder="Search by date or reference…" autocomplete="off"
                               class="mt-1 block w-full rounded-xl border-line-light bg-white text-sm text-gray-800 placeholder-gray-400 shadow-sm transition focus:border-primary-400 focus:ring-primary-400 dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100 dark:placeholder-gray-500">

                        <div class="mt-2 max-h-60 overflow-y-auto rounded-md border border-line-light divide-y divide-line-light dark:divide-line-dark dark:border-line-dark">
                            <template x-for="option in filtered" :key="option.id">
                                <button type="button" @click="$wire.transferLine(option.id)"
                                        class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5"
                                        x-text="option.label"></button>
                            </template>
                            <div x-show="filtered.length === 0" class="px-4 py-3 text-sm text-gray-400">No matching cash form.</div>
                        </div>
                    </div>
                @endif

                <div class="mt-6 flex justify-end">
                    <x-ui.button variant="secondary" wire:click="closeTransferModal">Cancel</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.modal>
</div>
