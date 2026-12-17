@props(['showText' => true])

{{-- The mark is black ink on a transparent PNG, so it rides on a light chip to stay visible in dark mode too. --}}
<span {{ $attributes->merge(['class' => 'flex items-center gap-2.5']) }}>
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-white shadow-sm ring-1 ring-black/5">
        <img src="{{ asset('images/kms-logo.png') }}" alt="{{ config('kms.owner.name') }}" class="h-7 w-7 object-contain">
    </span>
    @if ($showText)
        <span class="text-base font-bold leading-tight tracking-tight text-gray-900 dark:text-white">
            KMS <span class="text-primary-600 dark:text-primary-400">Distributors</span>
        </span>
    @endif
</span>
