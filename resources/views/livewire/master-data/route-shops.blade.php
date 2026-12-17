<div class="space-y-6">
    <div class="mb-6">
        <a href="{{ route('routes.index') }}" wire:navigate class="text-sm text-primary-600 dark:text-primary-400 hover:underline">&larr; Routes</a>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white mt-1">{{ $route->name }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $route->dealership?->name }} · manage the shops served on this route.</p>
    </div>

    <div class="rounded-2xl border border-line-light bg-surface-light p-6 shadow-card dark:border-line-dark dark:bg-surface-dark mb-6">
        <x-input-label value="Add a shop to this route" />
        <div class="relative mt-1">
            <x-text-input type="text" wire:model.live.debounce.300ms="search" placeholder="Type at least 2 characters…" class="w-full" />
            @if ($candidates->isNotEmpty())
                <div class="absolute z-10 mt-1 w-full rounded-md border border-line-light dark:border-line-dark bg-surface-light shadow-lg dark:bg-surface-dark-2">
                    @foreach ($candidates as $shop)
                        <button type="button" wire:click="attach({{ $shop->id }})"
                                class="block w-full rounded-lg px-4 py-2 text-left text-sm text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5">
                            {{ $shop->name }} <span class="text-xs text-gray-400">{{ $shop->city }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
        <p class="mt-2 text-xs text-gray-400">Need a brand-new outlet? Create it under <a href="{{ route('shops.index') }}" wire:navigate class="text-primary-600 dark:text-primary-400">Shops</a> first, then add it here.</p>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3 w-16">#</th>
                    <th class="px-4 py-3">Shop</th>
                    <th class="px-4 py-3">City</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($assigned as $shop)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 text-gray-400">{{ $shop->pivot->sort_order }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $shop->name }}</td>
                        <td class="px-4 py-3">{{ $shop->city ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            <x-ui.action variant="danger" wire:click="confirmDetach({{ $shop->id }})">Remove</x-ui.action>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No shops on this route yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-ui.confirm-modal
        :show="$confirmingDetachId !== null"
        title="Remove shop from route"
        message="This only unlinks the shop from this route. The shop and its history are not deleted."
        confirmLabel="Remove"
        onConfirm="detachConfirmed"
        onCancel="cancelDetach" />
</div>
