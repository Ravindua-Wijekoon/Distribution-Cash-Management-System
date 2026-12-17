<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('salary.index') }}" wire:navigate class="text-sm text-primary-600 hover:underline dark:text-primary-400">&larr; Back to salary</a>
            <h1 class="mt-1 text-2xl font-semibold text-gray-900 dark:text-white">{{ $salaryFile->label }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('salary.export', $salaryFile) }}" target="_blank"
               class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>

            <x-badge :color="$salaryFile->status->color()">{{ $salaryFile->status->label() }}</x-badge>

            @if ($this->locked)
                @can('edit reconciled forms')
                    <x-secondary-button wire:click="reopen">Reopen</x-secondary-button>
                @endcan
            @else
                <x-primary-button wire:click="confirmClose">Close salary file</x-primary-button>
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
            This salary file is closed and locked. Only an admin can reopen it for edits.
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Employee</th>
                    <th class="px-4 py-3 text-right">Wage</th>
                    <th class="px-4 py-3 text-right">Bonus</th>
                    <th class="px-4 py-3 text-right">Loan</th>
                    <th class="px-4 py-3 text-right">Net Pay</th>
                    @unless ($this->locked)
                        <th class="px-4 py-3 text-right">Actions</th>
                    @endunless
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($lines as $line)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                            {{ $line->employee->name }}
                            <span class="ml-1 text-xs text-gray-400">({{ $line->employee->eid }})</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="ml-auto w-28">
                                <x-ui.money-input model="editableLines.{{ $line->id }}.wage" :live="true" class="text-right text-sm" :disabled="$this->locked" />
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="ml-auto w-28">
                                <x-ui.money-input model="editableLines.{{ $line->id }}.bonus" :live="true" class="text-right text-sm" :disabled="$this->locked" />
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="ml-auto w-28">
                                <x-ui.money-input model="editableLines.{{ $line->id }}.loan_amount" :live="true" class="text-right text-sm" :disabled="$this->locked" />
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium text-gray-900 dark:text-white">{{ number_format($line->net_pay, 2) }}</td>
                        @unless ($this->locked)
                            <td class="px-4 py-3 text-right">
                                <x-ui.action variant="danger" wire:click="confirmDelete({{ $line->id }})">Remove</x-ui.action>
                            </td>
                        @endunless
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No employees added yet.</td></tr>
                @endforelse
            </tbody>
            @if ($lines->isNotEmpty())
                <tfoot class="bg-gray-50 dark:bg-white/5">
                    <tr class="text-sm font-semibold text-gray-900 dark:text-white">
                        <td class="px-4 py-3">Total</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($this->totalWage, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($this->totalBonus, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($this->totalLoan, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($this->totalNet, 2) }}</td>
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
            <h2 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Add an employee</h2>
            <form wire:submit="addLine" class="grid grid-cols-1 gap-3 sm:grid-cols-5 sm:items-start">
                <div>
                    <select wire:model="new_employee_id" class="w-full rounded-xl border-line-light dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100">
                        <option value="">Select employee…</option>
                        @foreach ($this->availableEmployees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->eid }})</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('new_employee_id')" class="mt-1" />
                </div>
                <div>
                    <x-ui.money-input model="new_wage" placeholder="Wage" class="w-full" />
                    <x-input-error :messages="$errors->get('new_wage')" class="mt-1" />
                </div>
                <div>
                    <x-ui.money-input model="new_bonus" placeholder="Bonus (optional)" class="w-full" />
                    <x-input-error :messages="$errors->get('new_bonus')" class="mt-1" />
                </div>
                <div>
                    <x-ui.money-input model="new_loan_amount" placeholder="Loan (optional)" class="w-full" />
                    <x-input-error :messages="$errors->get('new_loan_amount')" class="mt-1" />
                </div>
                <div>
                    <x-primary-button>Add</x-primary-button>
                </div>
            </form>
        </div>
    @endunless

    <x-ui.confirm-modal
        :show="$confirmingDeleteId !== null"
        title="Remove employee"
        message="This employee's salary row will be removed from the file." />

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
