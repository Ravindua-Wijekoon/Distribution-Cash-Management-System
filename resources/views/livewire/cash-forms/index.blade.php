<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Cash forms</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Daily forms issued per lorry / route / dealership.</p>
        </div>
        @can('upload cash form')
            <a href="{{ route('cash-forms.import') }}" wire:navigate>
                <x-primary-button>+ Import cash form</x-primary-button>
            </a>
        @endcan
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark mb-4 grid grid-cols-2 sm:grid-cols-5 gap-3 text-sm">
        <select wire:model.live="dealership_id" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">All dealerships</option>
            @foreach ($dealerships as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
        </select>
        <select wire:model.live="route_id" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">All routes</option>
            @foreach ($routes as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
        </select>
        <select wire:model.live="status" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
            <option value="">All statuses</option>
            <option value="issued">Issued</option>
            <option value="partially_reconciled">Partially reconciled</option>
            <option value="reconciled">Reconciled</option>
            <option value="closed">Closed</option>
        </select>
        <input type="date" wire:model.live="date_from" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100" />
        <input type="date" wire:model.live="date_to" class="rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100" />
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3">Route</th>
                    <th class="px-4 py-3">Vehicle</th>
                    <th class="px-4 py-3 text-right">Lines</th>
                    <th class="px-4 py-3 text-right">Billed</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($forms as $form)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $form->form_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-3">{{ $form->dealership?->name }}</td>
                        <td class="px-4 py-3">{{ $form->route?->name }}</td>
                        <td class="px-4 py-3">{{ $form->vehicle?->registration_no ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">{{ $form->lines_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($form->total_billed, 2) }}</td>
                        <td class="px-4 py-3"><x-badge :color="$form->status->color()">{{ $form->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.action variant="primary" :href="route('cash-forms.reconcile', $form)" wire:navigate>Open →</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No cash forms yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $forms->links() }}</div>
</div>
