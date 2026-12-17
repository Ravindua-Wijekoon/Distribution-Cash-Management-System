@php
    // Authenticated-only partial: theme is strictly the signed-in account's
    // saved preference, defaulting to light if never set.
    $serverTheme = auth()->user()?->theme ?? 'light';
@endphp

@include('layouts.partials.theme-store')

<script>
    // Apply before paint to avoid a flash of the wrong theme.
    (function () {
        var theme = @json($serverTheme);
        document.documentElement.classList.toggle('dark', theme === 'dark');
        localStorage.setItem('theme', theme);

        // On a real full page load Alpine hasn't booted yet, so the
        // alpine:init listener in theme-store picks up the class we just
        // set. On a wire:navigate landing here (e.g. straight after login,
        // where Alpine actually booted on the never-dark guest page) Alpine
        // already exists - without this the store stays stuck at whatever
        // it was when Alpine first booted, and the toggle button starts
        // from a stale baseline until a manual refresh.
        if (window.Alpine && typeof Alpine.store === 'function') {
            var store = Alpine.store('theme');
            if (store) store.dark = theme === 'dark';
        }
    })();

    // wire:navigate morphs <html>; re-assert the chosen theme after each visit.
    document.addEventListener('livewire:navigated', () => {
        var dark = (localStorage.getItem('theme') || 'light') === 'dark';
        document.documentElement.classList.toggle('dark', dark);
        var store = window.Alpine && Alpine.store('theme');
        if (store) store.dark = dark;
    });
</script>
