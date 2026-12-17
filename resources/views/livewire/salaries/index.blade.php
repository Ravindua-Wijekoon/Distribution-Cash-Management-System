<div class="space-y-6">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Salary</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Monthly salary records — wage, bonus and loan amounts per employee.</p>
        </div>
        <x-primary-button wire:click="create">+ New salary file</x-primary-button>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <x-ui.card padding="p-4">
        <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
            <div>
                <x-input-label value="Year" />
                <x-ui.input type="number" wire:model.live="filterYear" placeholder="All years" class="mt-1 block w-full" />
            </div>
            <div>
                <x-input-label value="Month" />
                <x-ui.select wire:model.live="filterMonth" class="mt-1 block w-full">
                    <option value="">All months</option>
                    @foreach (range(1, 12) as $m)
                        <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create()->month($m)->format('F') }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <x-input-label value="Status" />
                <x-ui.select wire:model.live="filterStatus" class="mt-1 block w-full">
                    <option value="">All statuses</option>
                    <option value="open">Open</option>
                    <option value="closed">Closed</option>
                </x-ui.select>
            </div>
        </div>
        <x-ui.button variant="secondary" wire:click="clearFilters" class="mt-3">Reset filters</x-ui.button>
    </x-ui.card>

    <div class="overflow-x-auto rounded-2xl border border-line-light bg-surface-light shadow-card dark:border-line-dark dark:bg-surface-dark">
        <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
            <thead class="bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Period</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Employees</th>
                    <th class="px-4 py-3 text-right">Wage</th>
                    <th class="px-4 py-3 text-right">Bonus</th>
                    <th class="px-4 py-3 text-right">Loan</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-light dark:divide-line-dark">
                @forelse ($salaries as $salary)
                    <tr class="text-sm text-gray-700 dark:text-gray-300">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $salary->label }}</td>
                        <td class="px-4 py-3"><x-badge :color="$salary->status->color()">{{ $salary->status->label() }}</x-badge></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $salary->lines_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($salary->lines_sum_wage ?? 0, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($salary->lines_sum_bonus ?? 0, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($salary->lines_sum_loan_amount ?? 0, 2) }}</td>
                        <td class="px-4 py-3 text-right space-x-1">
                            <a href="{{ route('salary.show', $salary) }}" wire:navigate class="text-primary-600 hover:underline dark:text-primary-400">Open →</a>
                            @if ($salary->status === \App\Enums\SalaryFileStatus::Open)
                                <x-ui.action wire:click="edit({{ $salary->id }})">Edit</x-ui.action>
                                <x-ui.action variant="danger" wire:click="confirmDelete({{ $salary->id }})">Delete</x-ui.action>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No salary files yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $salaries->links() }}</div>

    <!-- Create/Edit modal -->
    <x-ui.modal :show="$showForm" model="showForm" maxWidth="md">
        <form wire:submit="save" class="p-6 space-y-4">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} salary file</h2>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <x-input-label for="year" value="Year" />
                    <x-text-input id="year" type="number" wire:model="year" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('year')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="month" value="Month" />
                    <x-ui.select id="month" wire:model="month" class="mt-1 block w-full">
                        <option value="">Select month…</option>
                        @foreach (range(1, 12) as $m)
                            <option value="{{ $m }}">{{ \Illuminate\Support\Carbon::create()->month($m)->format('F') }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-input-error :messages="$errors->get('month')" class="mt-1" />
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
        title="Delete salary file"
        message="This salary file and its employee salary rows will be soft-deleted and hidden from the list." />
</div>
