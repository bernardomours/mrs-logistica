@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-asfalto-900 text-tinta antialiased">
    <main class="grid min-h-screen place-items-center px-4 py-10">
        <div class="w-full max-w-[26rem]">
            <div class="mb-7 flex flex-col items-center gap-3 text-center">
                <x-ui.logo altura="h-28" :escuro="true" />
                <span class="leading-tight">
                    <span class="block text-sm font-semibold tracking-[0.12em] text-white">MRS Logística</span>
                    <span class="block text-xs text-asfalto-300">Gestão de frota</span>
                </span>
            </div>

            <div class="overflow-hidden rounded-lg bg-white">
                <div class="h-1 bg-laranja-500" aria-hidden="true"></div>
                <div class="p-6 sm:p-8">
                    {{ $slot }}
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-asfalto-300">Ambiente privado. Dados protegidos.</p>
        </div>
    </main>
</body>
</html>
