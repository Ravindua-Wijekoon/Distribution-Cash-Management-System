<!DOCTYPE html>
{{-- Login/guest pages are always light - theme is a per-account preference that only applies once signed in. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kms-favicon.png') }}">

    {{-- Registers the Alpine theme store so the topbar toggle still works right after a
    login-driven wire:navigate - Alpine only boots once, and this may be that boot. --}}
    @include('layouts.partials.theme-store')

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none !important;}</style>
</head>
<body class="font-sans">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Brand panel --}}
        <div class="relative hidden overflow-hidden bg-gradient-to-br from-primary-600 via-primary-600 to-primary-800 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-white/10 blur-2xl"></div>

            <div class="relative flex items-center gap-3 text-white">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white shadow-sm">
                    <img src="{{ asset('images/kms-logo.png') }}" alt="{{ config('kms.owner.name') }}" class="h-9 w-9 object-contain">
                </span>
                <span class="text-2xl font-bold tracking-tight">KMS Distribution</span>
            </div>

            <div class="relative text-white">
                <h2 class="max-w-md text-3xl font-bold leading-tight">Distribution &amp; cash form management, all in one place.</h2>
                <p class="mt-4 max-w-md text-white/80">Upload morning cash forms, reconcile payments, track cheques and credit, and watch every shop's history roll up across dealerships.</p>
                <div class="mt-8 flex flex-wrap gap-3 text-sm">
                    <span class="rounded-full bg-white/15 px-3 py-1.5">Cash form import</span>
                    <span class="rounded-full bg-white/15 px-3 py-1.5">Cheque pipeline</span>
                    <span class="rounded-full bg-white/15 px-3 py-1.5">Shop analytics</span>
                </div>
            </div>

            <p class="relative text-sm text-white/60">{{ config('kms.owner.name') }} · v1.0</p>
        </div>

        {{-- Form panel --}}
        <div class="flex items-center justify-center bg-canvas-light px-6 py-12">
            <div class="w-full max-w-sm">
                <div class="mb-8 lg:hidden">
                    <x-ui.logo />
                </div>

                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
