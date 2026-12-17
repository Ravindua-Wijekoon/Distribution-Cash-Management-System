<div class="space-y-6">
    <h1 class="text-2xl font-semibold text-gray-900 dark:text-white mb-1">Import cash form</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">Upload → Parse → Match → Confirm. Nothing is saved until you confirm.</p>

    {{-- ===================== STEP 1: SETUP ===================== --}}
    @if ($step === 'setup')
        <form wire:submit="{{ $blank ? 'createBlank' : 'parse' }}" class="rounded-2xl border border-line-light bg-surface-light p-6 shadow-card dark:border-line-dark dark:bg-surface-dark space-y-5 max-w-2xl">
            <label class="flex items-center gap-3 cursor-pointer select-none">
                <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors {{ $blank ? 'bg-primary-600' : 'bg-gray-300 dark:bg-gray-600' }}">
                    <input type="checkbox" wire:model.live="blank" class="peer sr-only">
                    <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform {{ $blank ? 'translate-x-6' : 'translate-x-1' }}"></span>
                </span>
                <span class="text-sm text-gray-700 dark:text-gray-200">Create blank cash form (no file — add rows manually afterwards)</span>
            </label>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label value="Dealership" />
                    <select wire:model.live="dealership_id" class="mt-1 block w-full rounded-xl border-line-light shadow-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
                        <option value="">- select -</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('dealership_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Route" />
                    <select wire:model="route_id" class="mt-1 block w-full rounded-xl border-line-light shadow-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100" @disabled(!$dealership_id)>
                        <option value="">- select -</option>
                        @foreach ($routes as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('route_id')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="Vehicle (optional)" />
                    <select wire:model="vehicle_id" class="mt-1 block w-full rounded-xl border-line-light shadow-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100" @disabled(!$dealership_id)>
                        <option value="">- none -</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->registration_no }} {{ $v->name ? "($v->name)" : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label value="Form date" />
                    <x-text-input type="date" wire:model="form_date" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('form_date')" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label value="Reference no. (optional)" />
                    <x-text-input wire:model="reference_no" class="mt-1 block w-full" placeholder="e.g. lorry/run id" />
                </div>
            </div>

            @unless ($blank)
                <div>
                    <x-input-label value="Cash form file (.xlsx or .pdf)" />
                    <input type="file" wire:model="file" accept=".xlsx,.xls,.pdf"
                           class="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-primary-700">
                    <div wire:loading wire:target="file" class="mt-1 text-xs text-gray-400">Uploading…</div>
                    <x-input-error :messages="$errors->get('file')" class="mt-1" />
                </div>
            @endunless

            <div class="pt-2">
                @if ($blank)
                    <x-primary-button wire:loading.attr="disabled" wire:target="createBlank">
                        <span wire:loading.remove wire:target="createBlank">Create blank cash form</span>
                        <span wire:loading wire:target="createBlank">Creating…</span>
                    </x-primary-button>
                @else
                    <x-primary-button wire:loading.attr="disabled" wire:target="parse,file">
                        <span wire:loading.remove wire:target="parse">Parse &amp; preview</span>
                        <span wire:loading wire:target="parse">Parsing…</span>
                    </x-primary-button>
                @endif
            </div>
        </form>
    @endif

    {{-- ===================== STEP 2: PREVIEW ===================== --}}
    @if ($step === 'preview')
        <div class="mb-4 flex flex-wrap items-center gap-4">
            <button wire:click="$set('step', 'setup')" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">&larr; Back to setup</button>
            <div class="text-sm text-gray-500 dark:text-gray-400">
                Parsed header: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $parsedHeader['dealership'] ?? '-' }}</span>
                · {{ $parsedHeader['date'] ?? '-' }} · {{ $parsedHeader['route'] ?? '-' }}
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
            <div class="rounded-2xl border border-line-light bg-surface-light p-3 shadow-card dark:border-line-dark dark:bg-surface-dark">
                <div class="text-xs uppercase text-gray-400">Lines</div>
                <div class="text-lg font-semibold">{{ count($rows) }}</div>
            </div>
            <div class="rounded-2xl border border-line-light bg-surface-light p-3 shadow-card dark:border-line-dark dark:bg-surface-dark">
                <div class="text-xs uppercase text-gray-400">Total billed</div>
                <div class="text-lg font-semibold">{{ \App\Support\Money::format($this->totalBilled) }}</div>
            </div>
            <div class="rounded-2xl border border-line-light bg-surface-light p-3 shadow-card dark:border-line-dark dark:bg-surface-dark">
                <div class="text-xs uppercase text-gray-400">Unresolved</div>
                <div class="text-lg font-semibold {{ $this->unresolvedCount ? 'text-orange-600' : 'text-green-600' }}">{{ $this->unresolvedCount }}</div>
            </div>
            <div class="rounded-2xl border border-line-light bg-surface-light p-3 shadow-card dark:border-line-dark dark:bg-surface-dark flex items-center">
                <x-primary-button wire:click="confirm" wire:loading.attr="disabled" :disabled="$this->unresolvedCount > 0">
                    Confirm import
                </x-primary-button>
            </div>
        </div>
        <x-input-error :messages="$errors->get('confirm')" class="mb-3" />

        <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
            <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <th class="px-3 py-3 w-12">#</th>
                        <th class="px-3 py-3">Parsed name (Excel)</th>
                        <th class="px-3 py-3 text-right">Amount</th>
                        <th class="px-3 py-3">Matched shop</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-light dark:divide-line-dark">
                    @foreach ($rows as $i => $row)
                        <tr class="text-sm text-gray-700 dark:text-gray-300 align-top">
                            <td class="px-3 py-3 text-gray-400">{{ $row['line_no'] }}</td>
                            <td class="px-3 py-3">
                                <div class="font-medium text-gray-900 dark:text-white">{{ $row['parsed_name'] }}</div>
                                @if ($row['section_label'])
                                    <span class="text-xs text-gray-400">section: {{ $row['section_label'] }}</span>
                                @endif
                                @if ($row['amount_missing'])
                                    <span class="text-xs text-red-500">⚠ amount missing</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row['amount'], 2) }}</td>
                            <td class="px-3 py-3">
                                {{ $row['shop_name'] ?? '-' }}
                                @if ($row['shop_id'] && $row['score'] < 100)
                                    <span class="text-xs text-gray-400">({{ $row['score'] }}%)</span>
                                @endif
                                @if ($row['shop_id'] && $unsettledBounces->has($row['shop_id']))
                                    <div class="mt-1 flex items-center gap-1 text-xs text-red-600 dark:text-red-400">
                                        <x-ui.icon name="warning" class="h-3.5 w-3.5 flex-shrink-0" />
                                        <span>Unsettled bounced cheque ({{ number_format($unsettledBounces->get($row['shop_id']), 2) }}) -
                                            <a href="{{ route('bounced-cheques.index') }}" wire:navigate class="underline">settle first</a>
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($row['status'] === 'matched')
                                    <x-badge color="green">✅ Matched</x-badge>
                                @elseif ($row['status'] === 'needs_review')
                                    <x-badge color="yellow">⚠️ Review</x-badge>
                                @else
                                    <x-badge color="blue">🆕 New</x-badge>
                                @endif
                            </td>
                            <td class="px-3 py-3 w-96">
                                {{-- Suggestions for review/new --}}
                                @if ($row['status'] !== 'matched' && !empty($row['suggestions']))
                                    <div class="mb-2 space-y-1">
                                        @foreach ($row['suggestions'] as $sug)
                                            <button wire:click="assignShop({{ $i }}, {{ $sug['id'] }})"
                                                    class="block w-full rounded-lg border border-line-light px-2 py-1 text-left text-xs text-gray-700 hover:bg-primary-50 dark:border-line-dark dark:text-gray-200 dark:hover:bg-white/5">
                                                {{ $sug['name'] }} <span class="text-gray-400">{{ $sug['score'] }}%</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="flex flex-wrap gap-1">
                                    <x-ui.action variant="primary" wire:click="openResolver({{ $i }})">
                                        {{ $row['status'] === 'matched' ? 'Change' : 'Find existing' }}
                                    </x-ui.action>
                                    @if ($row['status'] !== 'matched')
                                        <x-ui.action variant="info" wire:click="promptCreate({{ $i }})">Create new</x-ui.action>
                                    @endif
                                </div>

                                {{-- Inline resolver search --}}
                                @if ($activeRow === $i)
                                    <div class="mt-2 rounded border border-line-light dark:border-line-dark p-2 bg-gray-50 dark:bg-white/5">
                                        <x-text-input type="text" wire:model.live.debounce.300ms="rowQuery" class="w-full text-xs" placeholder="Search shops…" />
                                        <div class="mt-1 max-h-40 overflow-y-auto">
                                            @forelse ($this->searchResults as $shop)
                                                <button wire:click="assignShop({{ $i }}, {{ $shop->id }})"
                                                        class="block w-full rounded-lg px-2 py-1 text-left text-xs text-gray-700 hover:bg-primary-50 dark:text-gray-200 dark:hover:bg-white/5">
                                                    {{ $shop->name }} <span class="text-gray-400">{{ $shop->city }}</span>
                                                </button>
                                            @empty
                                                <div class="px-2 py-1 text-xs text-gray-400">Type 2+ characters…</div>
                                            @endforelse
                                        </div>
                                        <button wire:click="closeResolver" class="mt-1 text-xs text-gray-500 dark:text-gray-400">Close</button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- New-shop creation confirmation --}}
    <x-ui.modal :show="$creatingRow !== null" onClose="cancelCreate" maxWidth="lg">
        @if ($creatingRow !== null)
            <div class="p-6">
                <div class="flex gap-4">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                        <x-ui.icon name="plus" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">Create new shop</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Add <span class="font-medium text-gray-700 dark:text-gray-200">"{{ $rows[$creatingRow]['parsed_name'] ?? '' }}"</span>
                            as a new shop in the shared master?
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <x-ui.button variant="secondary" wire:click="cancelCreate">Cancel</x-ui.button>
                    <x-ui.button variant="primary" wire:click="createShop({{ $creatingRow }})">Create shop</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.modal>
</div>
