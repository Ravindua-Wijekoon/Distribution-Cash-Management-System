<div class="space-y-6">
    <h1 class="text-2xl font-semibold text-gray-900 dark:text-white mb-1">Cheques</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Track the cheque pipeline: pending → deposited → cleared / bounced.</p>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark mb-4 flex flex-wrap gap-3 text-sm">
        <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search cheque #, bank or shop…" class="w-full sm:w-72" />
        <select wire:model.live="status" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="deposited">Deposited</option>
            <option value="cleared">Cleared</option>
            <option value="bounced">Bounced</option>
            <option value="returned">Returned</option>
        </select>
        <select wire:model.live="due" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">Any deposit date</option>
            <option value="overdue">Overdue (pending, past deposit date)</option>
            <option value="week">Due within 7 days</option>
        </select>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            @php
                $chequeCols = [
                    'cheque_number' => ['label' => 'Cheque #', 'align' => 'text-left'],
                    'bank_name' => ['label' => 'Bank', 'align' => 'text-left'],
                    'shop' => ['label' => 'Shop', 'align' => 'text-left'],
                    'dealership' => ['label' => 'Dealership', 'align' => 'text-left'],
                    'amount' => ['label' => 'Amount', 'align' => 'text-right'],
                    'deposit_date' => ['label' => 'Deposit date', 'align' => 'text-left'],
                    'status' => ['label' => 'Status', 'align' => 'text-left'],
                    'remark' => ['label' => 'Remark', 'align' => 'text-left'],
                ];
            @endphp
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    @foreach ($chequeCols as $field => $col)
                        <th class="cursor-pointer select-none px-4 py-3 {{ $col['align'] }}" wire:click="sortBy('{{ $field }}')">
                            <span class="inline-flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                                {{ $col['label'] }}
                                <x-ui.icon name="chevron-down" class="w-3 h-3 {{ $sortField === $field ? '' : 'opacity-0' }} {{ $sortField === $field && $sortDir === 'asc' ? 'rotate-180' : '' }}" />
                            </span>
                        </th>
                    @endforeach
                    @can('update cheque status')<th class="px-4 py-3 text-right">Actions</th>@endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($cheques as $cheque)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $cheque->cheque_number }}</td>
                        <td class="px-4 py-3">{{ $cheque->bank_name }}{{ $cheque->branch ? " · {$cheque->branch}" : '' }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('shops.show', $cheque->shop) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $cheque->shop->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $cheque->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($cheque->amount, 2) }}</td>
                        <td class="px-4 py-3 {{ $cheque->status->value === 'pending' && $cheque->deposit_date->isPast() ? 'text-red-600 font-medium' : '' }}">
                            {{ $cheque->deposit_date->format('Y-m-d') }}
                        </td>
                        <td class="px-4 py-3"><x-badge :color="$cheque->status->color()">{{ $cheque->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $cheque->remark ?? '-' }}</td>
                        @can('update cheque status')
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                    @if ($cheque->status->value === 'pending')
                                        <x-ui.action variant="info" wire:click="confirmAction('markDeposited', ['{{ $cheque->row_key }}'], 'Mark this cheque as deposited?')">Deposit</x-ui.action>
                                    @endif
                                    @if (in_array($cheque->status->value, ['pending','deposited']))
                                        <x-ui.action variant="success" wire:click="confirmAction('markCleared', ['{{ $cheque->row_key }}'], 'Mark this cheque as cleared?')">Clear</x-ui.action>
                                        <x-ui.action variant="danger" wire:click="confirmAction('markBounced', ['{{ $cheque->row_key }}'], 'Mark this cheque as bounced? This affects related balances.', 'danger')">Bounce</x-ui.action>
                                    @endif
                                </div>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No cheques match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $cheques->links() }}</div>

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
