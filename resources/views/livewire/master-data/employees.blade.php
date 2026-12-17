<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Employees</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Employee roster with EPF / Non-EPF classification.</p>
        </div>
        <x-primary-button wire:click="create">+ New employee</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div>
            <x-input-label for="filter_employee_type" value="Employee type" />
            <x-ui.select id="filter_employee_type" wire:model.live="filter_employee_type" class="mt-1 block w-full">
                <option value="">All types</option>
                <option value="epf">EPF</option>
                <option value="non_epf">Non-EPF</option>
            </x-ui.select>
        </div>
        <div class="sm:col-span-2">
            <x-input-label for="search" value="Search" />
            <x-text-input id="search" type="text" wire:model.live.debounce.300ms="search" placeholder="Search name or EID…" class="mt-1 block w-full" />
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">EID</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($employees as $employee)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $employee->eid }}</td>
                        <td class="px-4 py-3">{{ $employee->name }}</td>
                        <td class="px-4 py-3">
                            <x-badge :color="$employee->employee_type->color()">{{ $employee->employee_type->label() }}</x-badge>
                        </td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $employee->id }})">
                                <x-badge :color="$employee->is_active ? 'green' : 'gray'">
                                    {{ $employee->is_active ? 'Active' : 'Inactive' }}
                                </x-badge>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" wire:click="edit({{ $employee->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $employee->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No employees yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $employees->links() }}</div>

    <!-- Form modal -->
    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} employee</h2>

            <div>
                <x-input-label for="name" value="Employee name" />
                <x-text-input id="name" wire:model="name" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="eid" value="EID" />
                <x-text-input id="eid" wire:model="eid" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('eid')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="employee_type" value="Employee type" />
                <x-ui.select id="employee_type" wire:model="employee_type" class="mt-1 block w-full">
                    <option value="">Select type…</option>
                    <option value="epf">EPF</option>
                    <option value="non_epf">Non-EPF</option>
                </x-ui.select>
                <x-input-error :messages="$errors->get('employee_type')" class="mt-1" />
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
        title="Delete employee"
        message="This employee will be soft-deleted and hidden from lists." />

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
