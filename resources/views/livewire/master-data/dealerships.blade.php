<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Dealerships</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Each dealership is a brand K.M.S. distributes (e.g. Manchee).</p>
        </div>
        <x-primary-button wire:click="create">+ New dealership</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="mb-4">
        <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name or code…" class="w-full sm:w-80" />
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Grace period</th>
                    <th class="px-4 py-3">Routes</th>
                    <th class="px-4 py-3">Forms</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($dealerships as $dealership)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $dealership->name }}</td>
                        <td class="px-4 py-3"><code class="text-xs">{{ $dealership->code }}</code></td>
                        <td class="px-4 py-3">{{ $dealership->grace_period_days }} {{ Str::plural('day', $dealership->grace_period_days) }}</td>
                        <td class="px-4 py-3">{{ $dealership->routes_count }}</td>
                        <td class="px-4 py-3">{{ $dealership->cash_forms_count }}</td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $dealership->id }})">
                                <x-badge :color="$dealership->is_active ? 'green' : 'gray'">
                                    {{ $dealership->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" wire:click="edit({{ $dealership->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $dealership->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No dealerships yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $dealerships->links() }}</div>

    <!-- Form modal -->
    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} dealership</h2>

            <div>
                <x-input-label for="name" value="Name" />
                <x-text-input id="name" wire:model="name" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="code" value="Code" />
                <x-text-input id="code" wire:model="code" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('code')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="grace_period_days" value="Grace period (days)" />
                <x-text-input id="grace_period_days" type="number" min="0" max="365" wire:model="grace_period_days" class="mt-1 block w-full sm:w-1/3" />
                <p class="mt-1 text-xs text-gray-400">How long a shop's credit with this dealership can stay outstanding, from when it was billed, before it's flagged as overdue on the dashboard.</p>
                <x-input-error :messages="$errors->get('grace_period_days')" class="mt-1" />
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
        title="Delete dealership"
        message="This dealership will be soft-deleted and hidden from lists. Its existing forms and history are kept intact." />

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
