<x-app-layout>
    <x-ui.page-header title="Profile" subtitle="Manage your account information, password and data." />

    <div class="max-w-xl space-y-6">
        <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark sm:p-8">
            <livewire:profile.update-profile-information-form />
        </div>

        <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark sm:p-8">
            <livewire:profile.update-password-form />
        </div>

        <div class="rounded-2xl border border-line-light bg-surface-light p-4 shadow-card dark:border-line-dark dark:bg-surface-dark sm:p-8">
            <livewire:profile.delete-user-form />
        </div>
    </div>
</x-app-layout>
