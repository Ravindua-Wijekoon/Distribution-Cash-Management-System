@props(['label', 'value', 'color' => 'gray'])

{{-- Back-compat alias → unified theme stat (money pre-formatted). --}}
<x-ui.stat :label="$label" :value="\App\Support\Money::format($value)" {{ $attributes }} />
