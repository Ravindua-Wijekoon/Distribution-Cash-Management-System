<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('claims.index') }}" wire:navigate class="text-sm text-primary-600 hover:underline dark:text-primary-400">&larr; Back to claims</a>
            <h1 class="mt-1 text-2xl font-semibold text-gray-900 dark:text-white">{{ $claim->label }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <x-badge :color="$claim->status->color()">{{ $claim->status->label() }}</x-badge>

            @if ($this->locked)
                @can('edit reconciled forms')
                    <x-secondary-button wire:click="reopen">Reopen</x-secondary-button>
                @endcan
            @else
                <x-primary-button wire:click="confirmClose">Close claim file</x-primary-button>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    @if (session('error'))
        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">{{ session('error') }}</div>
    @endif

    @if ($this->locked)
        <div class="mb-4 rounded-md bg-gray-100 p-3 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-400">
            This claim file is closed and locked. Only an admin can reopen it for edits.
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Claim Type</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3 text-right">Claimed Amount</th>
                    <th class="px-4 py-3 text-right">Variance</th>
                    @unless ($this->locked)
                        <th class="px-4 py-3 text-right">Actions</th>
                    @endunless
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($lines as $line)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $line->claimType->name }}</td>
                        <td class="px-4 py-3 text-right">
                            <input type="number" step="0.01" min="0"
                                wire:model.blur="editableLines.{{ $line->id }}.amount"
                                @disabled($this->locked)
                                class="w-28 rounded-lg border-line-light text-right text-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100 disabled:opacity-60" />
                        </td>
                        <td class="px-4 py-3 text-right">
                            <input type="number" step="0.01" min="0" placeholder="Enter later"
                                wire:model.blur="editableLines.{{ $line->id }}.claimed_amount"
                                @disabled($this->locked)
                                class="w-28 rounded-lg border-line-light text-right text-sm dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100 disabled:opacity-60" />
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums {{ $line->variance !== null && $line->variance < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-700 dark:text-gray-300' }}">
                            @if ($line->variance !== null)
                                {{ number_format($line->variance, 2) }}
                            @else
                                <span class="text-xs italic text-gray-400 dark:text-gray-500">Pending</span>
                            @endif
                        </td>
                        @unless ($this->locked)
                            <td class="px-4 py-3 text-right">
                                <x-ui.action variant="danger" wire:click="confirmDelete({{ $line->id }})">Remove</x-ui.action>
                            </td>
                        @endunless
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No claim types added yet.</td></tr>
                @endforelse
            </tbody>
            @if ($lines->isNotEmpty())
                <tfoot class="bg-gray-50 dark:bg-white/5">
                    <tr class="text-sm font-semibold text-gray-900 dark:text-white">
                        <td class="px-4 py-3">Total</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($this->totalAmount, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($this->totalClaimed, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums {{ $this->totalVariance < 0 ? 'text-red-600 dark:text-red-400' : '' }}">{{ number_format($this->totalVariance, 2) }}</td>
                        @unless ($this->locked)
                            <td class="px-4 py-3"></td>
                        @endunless
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    @unless ($this->locked)
        <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark">
            <h2 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Add a claim type</h2>
            <form wire:submit="addLine" class="grid grid-cols-1 gap-3 sm:grid-cols-4 sm:items-start">
                <div>
                    <select wire:model="new_claim_type_id" class="w-full rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
                        <option value="">Select claim type…</option>
                        @foreach ($this->availableClaimTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('new_claim_type_id')" class="mt-1" />
                </div>
                <div>
                    <x-text-input type="number" step="0.01" min="0" wire:model="new_amount" placeholder="Amount" class="w-full" />
                    <x-input-error :messages="$errors->get('new_amount')" class="mt-1" />
                </div>
                <div>
                    <x-text-input type="number" step="0.01" min="0" wire:model="new_claimed_amount" placeholder="Claimed amount (optional)" class="w-full" />
                    <x-input-error :messages="$errors->get('new_claimed_amount')" class="mt-1" />
                </div>
                <div>
                    <x-primary-button>Add</x-primary-button>
                </div>
            </form>
        </div>
    @endunless

    <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark">
        <h2 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Attachments</h2>

        <div class="overflow-x-auto rounded-xl border border-line-light dark:border-line-dark">
            <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-3">File</th>
                        <th class="px-4 py-3">Uploaded by</th>
                        <th class="px-4 py-3">Uploaded</th>
                        @unless ($this->locked)
                            <th class="px-4 py-3 text-right">Actions</th>
                        @endunless
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-light dark:divide-line-dark">
                    @forelse ($attachments as $attachment)
                        <tr class="text-sm text-gray-700 dark:text-gray-300">
                            <td class="px-4 py-3">
                                <a href="{{ $attachment->url() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-primary-600 hover:underline dark:text-primary-400">
                                    <x-badge color="gray">{{ strtoupper($attachment->extension()) }}</x-badge>
                                    {{ $attachment->original_name }}
                                </a>
                            </td>
                            <td class="px-4 py-3">{{ $attachment->uploadedBy?->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $attachment->created_at->format('Y-m-d H:i') }}</td>
                            @unless ($this->locked)
                                <td class="px-4 py-3 text-right">
                                    <x-ui.action variant="danger" wire:click="confirmRemoveAttachment({{ $attachment->id }})">Remove</x-ui.action>
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No files uploaded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @unless ($this->locked)
            <form wire:submit="uploadAttachments" class="mt-4 flex flex-wrap items-start gap-3">
                <div class="flex-1 min-w-[16rem]">
                    <input type="file" wire:model="newAttachments" multiple accept=".pdf,.xls,.xlsx,.csv,.jpg,.jpeg,.png"
                        class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary-700 dark:text-gray-300 dark:file:bg-primary-500/15 dark:file:text-primary-300" />
                    <div wire:loading wire:target="newAttachments" class="mt-1 text-xs text-gray-400">Uploading…</div>
                    <x-input-error :messages="$errors->get('newAttachments.*')" class="mt-1" />
                    <p class="mt-1 text-xs text-gray-400">PDF, Excel (xls/xlsx/csv), or images (jpg/png), up to 10MB each.</p>
                </div>
                <x-primary-button wire:loading.attr="disabled" wire:target="newAttachments,uploadAttachments">Upload</x-primary-button>
            </form>
        @endunless
    </div>

    <x-ui.confirm-modal
        :show="$confirmingDeleteId !== null"
        title="Remove claim type"
        message="This claim type entry will be removed from the file." />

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
