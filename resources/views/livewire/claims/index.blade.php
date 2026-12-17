<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Claims</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Company claim files, grouped by date range.</p>
        </div>
        <x-primary-button wire:click="create">+ New claim file</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark mb-4 grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
        <select wire:model.live="filterDealershipId" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">All dealerships</option>
            @foreach ($dealerships as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
        </select>
        <select wire:model.live="filterStatus" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">All statuses</option>
            <option value="open">Open</option>
            <option value="closed">Closed</option>
        </select>
        <input type="date" wire:model.live="filterDateFrom" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100" />
        <input type="date" wire:model.live="filterDateTo" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100" />
        <x-secondary-button type="button" wire:click="clearFilters">Clear filters</x-secondary-button>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Claim file</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3 text-right">Types</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3 text-right">Claimed</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($claims as $claim)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $claim->label }}</td>
                        <td class="px-4 py-3">{{ $claim->dealership?->name }}</td>
                        <td class="px-4 py-3 text-right">{{ $claim->lines_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($claim->lines_sum_amount ?? 0, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($claim->lines_sum_claimed_amount ?? 0, 2) }}</td>
                        <td class="px-4 py-3"><x-badge :color="$claim->status->color()">{{ $claim->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" :href="route('claims.show', $claim)" wire:navigate>Open →</x-ui.action>
                            @if ($claim->status->value === 'open')
                                <x-ui.action wire:click="edit({{ $claim->id }})">Edit</x-ui.action>
                                <x-ui.action variant="danger" wire:click="confirmDelete({{ $claim->id }})">Delete</x-ui.action>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No claim files yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $claims->links() }}</div>

    <!-- Create modal -->
    <x-ui.modal :show="$showForm" model="showForm" maxWidth="md">
        <form wire:submit="save" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} claim file</h2>

            <div>
                <x-input-label for="dealership_id" value="Dealership" />
                <select id="dealership_id" wire:model="dealership_id" class="mt-1 block w-full rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
                    <option value="">Select dealership…</option>
                    @foreach ($dealerships as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                </select>
                <x-input-error :messages="$errors->get('dealership_id')" class="mt-1" />
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="date_from" value="From" />
                    <x-text-input id="date_from" type="date" wire:model="date_from" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('date_from')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="date_to" value="To" />
                    <x-text-input id="date_to" type="date" wire:model="date_to" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('date_to')" class="mt-1" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-secondary-button type="button" wire:click="$set('showForm', false)">Cancel</x-secondary-button>
                <x-primary-button>{{ $editingId ? 'Save' : 'Create' }}</x-primary-button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.confirm-modal
        :show="$confirmingDeleteId !== null"
        title="Delete claim file"
        message="This claim file and its claim type entries will be soft-deleted and hidden from the list." />
</div>
