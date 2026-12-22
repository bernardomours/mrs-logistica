{{-- Página de documento (termos e política). Pública: abre também para quem não entrou no sistema. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fundo text-tinta antialiased">
    <header class="bg-marinho-900">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <x-ui.logo altura="h-12" :escuro="true" />
            <a href="{{ auth()->check() ? (auth()->user()->hasRole('motorista') ? route('portal.dados') : route('perfil')) : route('login') }}"
               class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-marinho-200 hover:text-white">
                <x-ui.icon name="chevron-left" class="size-4" /> Voltar
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-10">
        <article class="painel p-5 sm:p-8">
            <h1 class="text-2xl font-semibold sm:text-[28px]">@yield('titulo')</h1>
            <p class="mt-1 text-sm text-gray-500">Última atualização: [DATA DA PUBLICAÇÃO]</p>

            <div class="documento mt-6 max-w-[68ch] space-y-6 text-[15px] leading-relaxed text-gray-700">
                @yield('conteudo')
            </div>
        </article>

        <nav class="mt-5 flex flex-wrap gap-x-5 text-sm">
            <a href="{{ route('termos') }}" class="inline-flex min-h-11 items-center font-semibold text-roxo-700 hover:underline">Termos e condições</a>
            <a href="{{ route('privacidade') }}" class="inline-flex min-h-11 items-center font-semibold text-roxo-700 hover:underline">Política de privacidade</a>
        </nav>
    </main>
</body>
</html>
