<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Shops</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Shared master of outlets - one record per real-world shop, billed across all dealerships.</p>
        </div>
        <x-primary-button wire:click="create">+ New shop</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-4">
        <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search shop name…" class="w-full sm:w-96" />
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" wire:model.live="onlyWithCredit" class="rounded border-gray-300 text-primary-600 dark:border-line-dark dark:bg-surface-dark-2 dark:text-primary-400">
            Only with outstanding credit
        </label>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">City</th>
                    <th class="px-4 py-3">Routes</th>
                    <th class="px-4 py-3 text-right">Outstanding credit</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($shops as $shop)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                            <a href="{{ route('shops.show', $shop) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $shop->name }}</a>
                            <div class="text-xs text-gray-400">{{ $shop->normalized_name }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $shop->city ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $shop->routes_count }}</td>
                        <td class="px-4 py-3 text-right">{{ number_format(($shop->credit_extended ?? 0) - ($shop->credit_paid ?? 0), 2) }}</td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $shop->id }})">
                                <x-badge :color="$shop->is_active ? 'green' : 'gray'">{{ $shop->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" wire:click="edit({{ $shop->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $shop->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No shops yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $shops->links() }}</div>

    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} shop</h2>

            <div>
                <x-input-label for="sname" value="Name" />
                <x-text-input id="sname" wire:model="name" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="city" value="City" />
                    <x-text-input id="city" wire:model="city" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="phone" value="Phone" />
                    <x-text-input id="phone" wire:model="phone" class="mt-1 block w-full" />
                </div>
            </div>
            <div>
                <x-input-label for="address" value="Address" />
                <x-text-input id="address" wire:model="address" class="mt-1 block w-full" />
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-primary-600 dark:border-line-dark dark:bg-surface-dark-2 dark:text-primary-400"> Active
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="$set('showForm', false)">Cancel</x-secondary-button>
                <x-primary-button>Save</x-primary-button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.confirm-modal
        :show="$confirmingDeleteId !== null"
        title="Delete shop"
        message="This shop will be soft-deleted and hidden from lists. Its transaction history is kept intact." />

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
