<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Distribution Expenses</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Record operating expenses incurred per dealership, and keep the reference document on file.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-5 shadow-card dark:border-line-dark dark:bg-surface-dark">
        <form wire:submit="recordExpense" class="grid grid-cols-1 gap-4 sm:grid-cols-5">
            <div>
                <x-input-label for="dealership_id" value="Dealership" />
                <x-ui.select id="dealership_id" wire:model="dealership_id" class="mt-1 block w-full">
                    <option value="">Select dealership…</option>
                    @foreach ($dealerships as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-input-error :messages="$errors->get('dealership_id')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="distribution_expense_type_id" value="Expense type" />
                <x-ui.select id="distribution_expense_type_id" wire:model="distribution_expense_type_id" class="mt-1 block w-full">
                    <option value="">Select expense type…</option>
                    @foreach ($expenseTypes as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-input-error :messages="$errors->get('distribution_expense_type_id')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="expense_date" value="Date" />
                <x-text-input id="expense_date" type="date" wire:model="expense_date" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('expense_date')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="amount" value="Amount" />
                <x-ui.money-input id="amount" model="amount" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="document" value="Reference doc (PDF/image, optional)" />
                <input id="document" type="file" wire:model="document" accept=".pdf,.jpg,.jpeg,.png"
                    class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-700 dark:text-gray-300 dark:file:bg-primary-500/15 dark:file:text-primary-300" />
                <div wire:loading wire:target="document" class="mt-1 text-xs text-gray-400">Uploading…</div>
                <x-input-error :messages="$errors->get('document')" class="mt-1" />
            </div>

            <div class="sm:col-span-4">
                <x-input-label for="notes" value="Notes (optional)" />
                <x-text-input id="notes" wire:model="notes" class="mt-1 block w-full" />
            </div>
            <div class="flex items-end">
                <x-primary-button>Record expense</x-primary-button>
            </div>
        </form>
    </div>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div>
                <x-input-label for="filter_dealership_id" value="Dealership" />
                <x-ui.select id="filter_dealership_id" wire:model.live="filter_dealership_id" class="mt-1 block w-full">
                    <option value="">All dealerships</option>
                    @foreach ($dealerships as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <x-input-label for="filter_distribution_expense_type_id" value="Expense type" />
                <x-ui.select id="filter_distribution_expense_type_id" wire:model.live="filter_distribution_expense_type_id" class="mt-1 block w-full">
                    <option value="">All types</option>
                    @foreach ($filterExpenseTypes as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}{{ $t->trashed() ? ' (deleted)' : '' }}</option>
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
            Total{{ $filter_dealership_id || $filter_distribution_expense_type_id ? '' : ' (all dealerships)' }}:
            <span class="font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($filteredTotal, 2) }}</span>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3">Expense type</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Document</th>
                    <th class="px-4 py-3">Notes</th>
                    <th class="px-4 py-3">Recorded by</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($expenses as $e)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3">{{ $e->expense_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $e->dealership?->name }}</td>
                        <td class="px-4 py-3">{{ $e->distributionExpenseType?->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($e->amount, 2) }}</td>
                        <td class="px-4 py-3">
                            @if ($e->document_path)
                                <a href="{{ $e->documentUrl() }}" target="_blank" rel="noopener" class="text-primary-600 hover:underline dark:text-primary-400">{{ $e->document_original_name ?? 'View' }}</a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $e->notes ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $e->recordedBy?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action wire:click="openEdit({{ $e->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $e->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No distribution expenses recorded yet.</td></tr>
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
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model="edit_dealership_id" class="mt-1 block w-full">
                        <option value="">Select dealership…</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-input-error :messages="$errors->get('edit_dealership_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Expense type" />
                    <x-ui.select wire:model="edit_distribution_expense_type_id" class="mt-1 block w-full">
                        <option value="">Select expense type…</option>
                        @foreach ($expenseTypes as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-input-error :messages="$errors->get('edit_distribution_expense_type_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Date" />
                    <x-text-input type="date" wire:model="edit_expense_date" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('edit_expense_date')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Amount" />
                    <x-ui.money-input model="edit_amount" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('edit_amount')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Replace reference doc (optional)" />
                    <input type="file" wire:model="edit_document" accept=".pdf,.jpg,.jpeg,.png"
                        class="mt-1 block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-700 dark:text-gray-300 dark:file:bg-primary-500/15 dark:file:text-primary-300" />
                    <div wire:loading wire:target="edit_document" class="mt-1 text-xs text-gray-400">Uploading…</div>
                    <x-input-error :messages="$errors->get('edit_document')" class="mt-1" />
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
        :show="$confirmingDeleteId !== null"
        title="Delete expense"
        message="This expense and its reference document (if any) will be permanently deleted." />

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
