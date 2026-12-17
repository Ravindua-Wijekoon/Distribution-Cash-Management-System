@php($user = auth()->user())

<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line-light bg-surface-light/80 px-4 backdrop-blur dark:border-line-dark dark:bg-surface-dark/80 sm:px-6">
    {{-- Mobile menu --}}
    <button @click="sidebarOpen = true" class="text-gray-500 lg:hidden">
        <x-ui.icon name="menu" class="h-6 w-6" />
    </button>

    {{-- Search --}}
    <div class="relative hidden flex-1 sm:block">
        <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
        <input type="text" placeholder="Search here…"
               class="w-full max-w-md rounded-full border-transparent bg-gray-100 py-2 pl-10 pr-4 text-sm text-gray-700 placeholder-gray-400 transition focus:border-primary-400 focus:bg-white focus:ring-primary-400 dark:bg-white/5 dark:text-gray-200 dark:focus:bg-surface-dark-2" />
    </div>

    <div class="flex flex-1 items-center justify-end gap-2 sm:flex-none">
        <x-ui.theme-toggle />

        {{-- User menu --}}
        <x-dropdown align="right" width="56">
            <x-slot name="trigger">
                <button class="flex items-center gap-2 rounded-full py-1 pl-2 pr-1 transition hover:bg-gray-100 dark:hover:bg-white/5">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-semibold leading-tight text-gray-800 dark:text-gray-100">{{ $user->name }}</div>
                        <div class="flex items-center justify-end gap-1 text-xs text-gray-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Online
                        </div>
                    </div>
                    <x-ui.avatar :name="$user->name" />
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="border-b border-line-light px-4 py-3 dark:border-line-dark">
                    <div class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $user->name }}</div>
                    <div class="truncate text-xs text-gray-400">{{ $user->email }}</div>
                    <div class="mt-1.5 flex flex-wrap gap-1">
                        @foreach ($user->getRoleNames() as $role)
                            <x-ui.badge color="primary">{{ str($role)->headline() }}</x-ui.badge>
                        @endforeach
                    </div>
                </div>
                <x-dropdown-link :href="route('profile')" wire:navigate>Profile</x-dropdown-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')"
                        onclick="event.preventDefault(); this.closest('form').submit();">
                        Log out
                    </x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</header>
