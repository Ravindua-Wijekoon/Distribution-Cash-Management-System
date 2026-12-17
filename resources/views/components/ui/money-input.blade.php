@props(['model', 'live' => false])

{{--
    Comma-formatted amount input, entangled with the given Livewire property.
    Without .live, entangle() defaults to deferred (isLive = false in
    Livewire's own supportEntangle.js) — same as a plain wire:model, only
    synced to the server on the next network request, not on every
    keystroke. Pass :live="true" (matching a wire:model.live field this is
    replacing) when something else on the page recomputes from this value
    as you type — e.g. the reconcile screen's running balance.
    "40000" reads as "40,000" while typing; Livewire only ever sees the
    clean numeric string. Uses @entangle rather than a paired hidden input +
    $refs: a ref on a sibling isn't registered yet when x-init runs on the
    parent (Alpine initializes depth-first), which left the field blank when
    opening pre-filled (edit). entangle avoids that entirely, and also stays
    correct if the property is updated some other way after mount (e.g.
    openEdit() populating it).
--}}
<div
    x-data="{
        raw: @entangle($model){{ $live ? '.live' : '' }},
        display: '',
        format(v) {
            let clean = String(v ?? '').replace(/[^0-9.]/g, '');
            let dot = clean.indexOf('.');
            if (dot !== -1) clean = clean.slice(0, dot + 1) + clean.slice(dot + 1).replace(/\./g, '');
            let [intPart, decPart] = clean.split('.');
            intPart = (intPart || '').replace(/^0+(?=\d)/, '');
            let formatted = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return decPart !== undefined ? formatted + '.' + decPart.slice(0, 2) : formatted;
        },
    }"
    x-effect="display = format(raw)"
>
    <input type="text" inputmode="decimal" autocomplete="off"
        :value="display"
        x-on:input="display = format($event.target.value); raw = display.replace(/,/g, '')"
        {{ $attributes->merge(['class' => 'block w-full rounded-xl border-line-light bg-white text-sm text-gray-800 placeholder-gray-400 shadow-sm transition focus:border-primary-400 focus:ring-primary-400 dark:border-line-dark dark:bg-surface-dark-2 dark:text-gray-100 dark:placeholder-gray-500']) }}
    />
</div>
