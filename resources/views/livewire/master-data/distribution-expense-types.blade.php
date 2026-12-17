<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Expense Types</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Types of distribution expenses (e.g. loading charges, delivery costs).</p>
        </div>
        <x-primary-button wire:click="create">+ New expense type</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="mb-4">
        <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name…" class="w-full sm:w-80" />
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($distributionExpenseTypes as $distributionExpenseType)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $distributionExpenseType->name }}</td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $distributionExpenseType->id }})">
                                <x-badge :color="$distributionExpenseType->is_active ? 'green' : 'gray'">
                                    {{ $distributionExpenseType->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" wire:click="edit({{ $distributionExpenseType->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $distributionExpenseType->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No expense types yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $distributionExpenseTypes->links() }}</div>

    <!-- Form modal -->
    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} expense type</h2>

            <div>
                <x-input-label for="name" value="Name" />
                <x-text-input id="name" wire:model="name" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-primary-600 dark:border-line-dark dark:bg-surface-dark-2 dark:text-primary-400">
                Active
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="$set('showForm', false)">Cancel</x-secondary-button>
                <x-primary-button>Save</x-primary-button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.confirm-modal
        :show="$confirmingDeleteId !== null"
        title="Delete expense type"
        message="This expense type will be soft-deleted and hidden from lists." />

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
