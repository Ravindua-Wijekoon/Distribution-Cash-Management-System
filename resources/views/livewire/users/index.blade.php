<div>
    <x-ui.page-header title="Users" subtitle="Create and manage system accounts and their roles.">
        <x-slot name="actions">
            <x-ui.button wire:click="create"><x-ui.icon name="plus" class="h-4 w-4" /> New user</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    @if (session('status'))
        <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">{{ session('status') }}</div>
    @endif

    <div class="mb-4">
        <x-ui.input wire:model.live.debounce.300ms="search" placeholder="Search name or email…" class="w-full sm:w-80" />
    </div>

    <x-ui.card padding="p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-line-light dark:divide-line-dark">
                <thead>
                    <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-400">
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Email</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-light dark:divide-line-dark">
                    @forelse ($users as $user)
                        <tr class="text-sm text-gray-700 dark:text-gray-300">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <x-ui.avatar :name="$user->name" size="sm" />
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3">{{ $user->email }}</td>
                            <td class="px-5 py-3">
                                @foreach ($user->getRoleNames() as $role)
                                    <x-ui.badge color="primary">{{ str($role)->headline() }}</x-ui.badge>
                                @endforeach
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <x-ui.action variant="primary" wire:click="edit({{ $user->id }})">Edit</x-ui.action>
                                    @if ($user->id !== auth()->id())
                                        <x-ui.action variant="danger" wire:click="confirmDelete({{ $user->id }})">Delete</x-ui.action>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-gray-400">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <div class="mt-4">{{ $users->links() }}</div>

    {{-- Create / edit modal --}}
    <x-ui.modal :show="$showForm" model="showForm" maxWidth="lg">
        <form wire:submit="attemptSave" class="space-y-4 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $editingId ? 'Edit' : 'New' }} user</h2>

            <div>
                <x-ui.label value="Name" />
                <x-ui.input wire:model="name" class="mt-1" />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>
            <div>
                <x-ui.label value="Email" />
                <x-ui.input type="email" wire:model="email" class="mt-1" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>
            <div>
                <x-ui.label :value="$editingId ? 'New password (leave blank to keep)' : 'Password'" />
                <x-ui.input type="password" wire:model="password" class="mt-1" autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>
            <div>
                <x-ui.label value="Role" />
                <x-ui.select wire:model="role" class="mt-1">
                    @foreach ($roles as $r)
                        <option value="{{ $r }}">{{ str($r)->headline() }}</option>
                    @endforeach
                </x-ui.select>
                <x-input-error :messages="$errors->get('role')" class="mt-1" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <x-ui.button type="button" variant="secondary" wire:click="$set('showForm', false)">Cancel</x-ui.button>
                <x-ui.button type="submit">Save</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.confirm-modal
        :show="$confirmingDeleteId !== null"
        title="Delete user"
        message="This account will be soft-deleted and can no longer sign in. You can restore it from the database if needed." />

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
