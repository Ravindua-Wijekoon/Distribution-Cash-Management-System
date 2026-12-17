<div>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Welcome back</h1>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Sign in to your KMS Distribution account.</p>

    <form wire:submit="login" class="mt-8 space-y-5">
        <div>
            <x-ui.label value="Email" />
            <x-ui.input type="email" wire:model="form.email" required autofocus autocomplete="username"
                        class="mt-1" placeholder="you@kms.test" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-1" />
        </div>

        <div>
            <x-ui.label value="Password" />
            <x-ui.input type="password" wire:model="form.password" required autocomplete="current-password"
                        class="mt-1" placeholder="••••••••" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-1" />
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
            <input type="checkbox" wire:model="form.remember"
                   class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-line-dark dark:bg-surface-dark-2">
            Remember me
        </label>

        <x-ui.button type="submit" class="w-full" size="lg" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in…</span>
        </x-ui.button>
    </form>

    <p class="mt-6 text-center text-xs text-gray-400">
        Accounts are created by an administrator. Contact your admin for access.
    </p>
</div>
