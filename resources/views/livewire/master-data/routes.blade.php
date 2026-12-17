<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Routes</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Geographic delivery paths ("roots"), each owned by a dealership.</p>
        </div>
        <x-primary-button wire:click="create">+ New route</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="mb-4">
        <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search route name…" class="w-full sm:w-80" />
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Route</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Shops</th>
                    <th class="px-4 py-3">Forms</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($routes as $route)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                            <a href="{{ route('routes.shops', $route) }}" wire:navigate class="text-primary-600 dark:text-primary-400 hover:underline">{{ $route->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $route->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3"><code class="text-xs">{{ $route->code }}</code></td>
                        <td class="px-4 py-3">{{ $route->shops_count }}</td>
                        <td class="px-4 py-3">{{ $route->cash_forms_count }}</td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $route->id }})">
                                <x-badge :color="$route->is_active ? 'green' : 'gray'">{{ $route->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" wire:click="edit({{ $route->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $route->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No routes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $routes->links() }}</div>

    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} route</h2>

            <div>
                <x-input-label for="dealership_id" value="Dealership" />
                <select id="dealership_id" wire:model="dealership_id" class="mt-1 block w-full rounded-xl border-line-light shadow-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
                    <option value="">- select -</option>
                    @foreach ($dealerships as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('dealership_id')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="name" value="Name" />
                <x-text-input id="name" wire:model="name" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="code" value="Code (optional)" />
                <x-text-input id="code" wire:model="code" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('code')" class="mt-1" />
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
        title="Delete route"
        message="This route will be soft-deleted and hidden from lists. Existing cash forms on it are kept intact." />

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
