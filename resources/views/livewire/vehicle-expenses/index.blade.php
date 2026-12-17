<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Vehicle Expenses</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Track fuel, repairs, maintenance, and other costs against each lorry.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
        <form wire:submit="recordExpense" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <x-input-label for="vehicle_id" value="Vehicle" />
                <x-ui.select id="vehicle_id" wire:model="vehicle_id" class="mt-1 block w-full">
                    <option value="">Select vehicle…</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}">{{ $v->registration_no }}{{ $v->name ? ' - '.$v->name : '' }}</option>
                    @endforeach
                </x-ui.select>
                <x-input-error :messages="$errors->get('vehicle_id')" class="mt-1" />
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="category" value="Category" />
                <x-ui.select id="category" wire:model="category" class="mt-1 block w-full">
                    <option value="fuel">Fuel</option>
                    <option value="repair">Repair</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="insurance">Insurance</option>
                    <option value="other">Other</option>
                </x-ui.select>
                <x-input-error :messages="$errors->get('category')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="amount" value="Amount" />
                <x-ui.money-input id="amount" model="amount" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="expense_date" value="Date" />
                <x-text-input id="expense_date" type="date" wire:model="expense_date" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('expense_date')" class="mt-1" />
            </div>

            <div class="sm:col-span-3">
                <x-input-label for="notes" value="Notes (optional)" />
                <x-text-input id="notes" wire:model="notes" class="mt-1 block w-full" />
            </div>
            <div class="flex items-end">
                <x-primary-button>Record expense</x-primary-button>
            </div>
        </form>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div>
                <x-input-label for="filter_vehicle_id" value="Vehicle" />
                <x-ui.select id="filter_vehicle_id" wire:model.live="filter_vehicle_id" class="mt-1 block w-full">
                    <option value="">All vehicles</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}">{{ $v->registration_no }}{{ $v->name ? ' - '.$v->name : '' }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <x-input-label for="filter_date_from" value="From" />
                <x-text-input id="filter_date_from" type="date" wire:model.live="filter_date_from" class="mt-1 block w-full" />
            </div>
            <div>
                <x-input-label for="filter_date_to" value="To" />
                <x-text-input id="filter_date_to" type="date" wire:model.live="filter_date_to" class="mt-1 block w-full" />
            </div>
        </div>
        <div class="text-sm text-gray-500 dark:text-gray-400">
            Total{{ $filter_vehicle_id ? ' for this vehicle' : ' (all vehicles)' }}:
            <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($filteredTotal, 2) }}</span>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Vehicle</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Notes</th>
                    <th class="px-4 py-3">Recorded by</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($expenses as $e)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3">{{ $e->expense_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                            {{ $e->vehicle?->registration_no }}{{ $e->vehicle?->name ? ' - '.$e->vehicle->name : '' }}
                        </td>
                        <td class="px-4 py-3"><x-badge :color="$e->category->color()">{{ $e->category->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($e->amount, 2) }}</td>
                        <td class="px-4 py-3">{{ $e->notes ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $e->recordedBy?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.action wire:click="openEdit({{ $e->id }})">Edit</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No vehicle expenses recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $expenses->links() }}</div>

    {{-- Edit modal --}}
    <x-ui.modal :show="$editingId !== null" onClose="closeEdit" maxWidth="lg">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Edit expense</h2>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label value="Vehicle" />
                    <x-ui.select wire:model="edit_vehicle_id" class="mt-1 block w-full">
                        <option value="">Select vehicle…</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->registration_no }}{{ $v->name ? ' - '.$v->name : '' }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-input-error :messages="$errors->get('edit_vehicle_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Category" />
                    <x-ui.select wire:model="edit_category" class="mt-1 block w-full">
                        <option value="fuel">Fuel</option>
                        <option value="repair">Repair</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="insurance">Insurance</option>
                        <option value="other">Other</option>
                    </x-ui.select>
                    <x-input-error :messages="$errors->get('edit_category')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Amount" />
                    <x-ui.money-input model="edit_amount" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('edit_amount')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Date" />
                    <x-text-input type="date" wire:model="edit_expense_date" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('edit_expense_date')" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label value="Notes (optional)" />
                    <x-text-input wire:model="edit_notes" class="mt-1 block w-full" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="closeEdit">Cancel</x-secondary-button>
                <x-primary-button wire:click="confirmAction('updateExpense', [], 'Save changes to this expense?')" wire:loading.attr="disabled">Save changes</x-primary-button>
            </div>
        </div>
    </x-ui.modal>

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
