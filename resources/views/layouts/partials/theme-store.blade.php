{{--
    Alpine only boots once per real (non wire:navigate) page load. If the
    browser's first page is the login screen - which never applies dark mode
    - and the user then signs in via a wire:navigate redirect, the dashboard
    never gets a fresh Alpine boot. So the store must be registered on every
    layout, even ones that never show a toggle or apply dark mode themselves.
--}}
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('theme', {
            dark: document.documentElement.classList.contains('dark'),
            toggle() {
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);
                const value = this.dark ? 'dark' : 'light';
                localStorage.setItem('theme', value);

                // Persist to the user's account so it sticks across
                // navigations, reloads and devices.
                fetch(@json(route('theme.update')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                    body: JSON.stringify({ theme: value }),
                });
            },
        });
    });
</script>
