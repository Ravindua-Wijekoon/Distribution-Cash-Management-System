<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Vehicles</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Lorries assigned a cash form for the day.</p>
        </div>
        <x-primary-button wire:click="create">+ New vehicle</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    @if ($expiring['count'] > 0)
        <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            <div class="flex items-center gap-2 font-medium">
                <x-ui.icon name="warning" class="h-5 w-5 flex-shrink-0" />
                {{ $expiring['count'] }} {{ Str::plural('vehicle', $expiring['count']) }} {{ $expiring['count'] === 1 ? 'has' : 'have' }} a revenue licence or insurance expired or expiring within 30 days
            </div>
            <ul class="mt-2 space-y-1 text-xs">
                @foreach ($expiring['rows'] as $v)
                    <li class="flex flex-wrap items-center gap-x-2">
                        <span class="font-medium">{{ $v->registration_no }}</span>
                        <span class="text-red-600/70 dark:text-red-400/70">{{ $v->name ?? $v->dealership?->name }}</span>
                        @if ($v->revenue_licence_due)
                            <span>· Licence {{ $v->revenue_licence_expired ? 'expired' : 'expires' }} {{ $v->revenue_licence_expiry_date->format('Y-m-d') }}</span>
                        @endif
                        @if ($v->insurance_due)
                            <span>· Insurance {{ $v->insurance_expired ? 'expired' : 'expires' }} {{ $v->insurance_expiry_date->format('Y-m-d') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4">
        <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search registration or name…" class="w-full sm:w-80" />
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Registration</th>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Dealership</th>
                    <th class="px-4 py-3">Documents</th>
                    <th class="px-4 py-3">Service (km)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @php
                    $today = \Illuminate\Support\Carbon::today();
                    $expiryCutoff = $today->copy()->addDays(30);
                    $expiryTone = fn ($date) => ! $date
                        ? 'text-gray-300 dark:text-gray-600'
                        : ($today->greaterThanOrEqualTo($date)
                            ? 'text-red-600 dark:text-red-400 font-medium'
                            : ($date->lessThanOrEqualTo($expiryCutoff)
                                ? 'text-amber-600 dark:text-amber-400 font-medium'
                                : 'text-gray-500 dark:text-gray-400'));
                @endphp
                @forelse ($vehicles as $vehicle)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $vehicle->registration_no }}</td>
                        <td class="px-4 py-3">{{ $vehicle->name ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $vehicle->dealership?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs">
                            @if (! $vehicle->revenue_licence_expiry_date && ! $vehicle->insurance_expiry_date)
                                <span class="text-gray-300 dark:text-gray-600">-</span>
                            @else
                                @if ($vehicle->revenue_licence_expiry_date)
                                    <div>
                                        <span class="text-gray-400">Licence:</span>
                                        <span class="{{ $expiryTone($vehicle->revenue_licence_expiry_date) }}">{{ $vehicle->revenue_licence_expiry_date->format('Y-m-d') }}</span>
                                    </div>
                                @endif
                                @if ($vehicle->insurance_expiry_date)
                                    <div>
                                        <span class="text-gray-400">Insurance:</span>
                                        <span class="{{ $expiryTone($vehicle->insurance_expiry_date) }}">{{ $vehicle->insurance_expiry_date->format('Y-m-d') }}</span>
                                    </div>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if (! $vehicle->last_service_mileage_km && ! $vehicle->next_service_due_mileage_km)
                                <span class="text-gray-300 dark:text-gray-600">-</span>
                            @else
                                @if ($vehicle->last_service_mileage_km)
                                    <div><span class="text-gray-400">Last:</span> {{ number_format($vehicle->last_service_mileage_km) }}</div>
                                @endif
                                @if ($vehicle->next_service_due_mileage_km)
                                    <div><span class="text-gray-400">Next due:</span> {{ number_format($vehicle->next_service_due_mileage_km) }}</div>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <button wire:click="toggleActive({{ $vehicle->id }})">
                                <x-badge :color="$vehicle->is_active ? 'green' : 'gray'">{{ $vehicle->is_active ? 'Active' : 'Inactive' }}</x-badge>
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <x-ui.action variant="primary" wire:click="edit({{ $vehicle->id }})">Edit</x-ui.action>
                            <x-ui.action variant="danger" wire:click="confirmDelete({{ $vehicle->id }})">Delete</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No vehicles yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $vehicles->links() }}</div>

    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} vehicle</h2>

            <div>
                <x-input-label for="registration_no" value="Registration no." />
                <x-text-input id="registration_no" wire:model="registration_no" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('registration_no')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="vname" value="Name (optional)" />
                <x-text-input id="vname" wire:model="name" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="vdealership" value="Dealership (optional)" />
                <select id="vdealership" wire:model="dealership_id" class="mt-1 block w-full rounded-xl border-line-light shadow-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
                    <option value="">- none -</option>
                    @foreach ($dealerships as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="vrevlicence" value="Revenue licence expiry (optional)" />
                    <x-text-input id="vrevlicence" type="date" wire:model="revenue_licence_expiry_date" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('revenue_licence_expiry_date')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="vinsurance" value="Insurance expiry (optional)" />
                    <x-text-input id="vinsurance" type="date" wire:model="insurance_expiry_date" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('insurance_expiry_date')" class="mt-1" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="vlastservice" value="Last serviced mileage, km (optional)" />
                    <x-text-input id="vlastservice" type="number" min="0" wire:model="last_service_mileage_km" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('last_service_mileage_km')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="vnextservice" value="Next service due mileage, km (optional)" />
                    <x-text-input id="vnextservice" type="number" min="0" wire:model="next_service_due_mileage_km" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('next_service_due_mileage_km')" class="mt-1" />
                </div>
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
        title="Delete vehicle"
        message="This vehicle will be soft-deleted and hidden from lists. Forms that referenced it are kept intact." />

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
