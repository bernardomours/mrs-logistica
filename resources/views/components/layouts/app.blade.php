@props(['title' => null])

@php
    $usuario = auth()->user();
    $iniciais = collect(explode(' ', trim($usuario->name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');

    // Breadcrumb a partir do nome da rota: "filiais.edit" => Início › Filiais › Editar
    $rota = request()->route()?->getName() ?? '';
    $partes = explode('.', $rota);
    $modulo = config('navegacao.modulos.'.($partes[0] ?? ''), null);
    $acao = config('navegacao.acoes.'.($partes[1] ?? ''), null);
    $migalhas = array_values(array_filter([
        ['rotulo' => 'Início', 'url' => route('dashboard')],
        $modulo && ($partes[0] ?? '') !== 'dashboard'
            ? ['rotulo' => $modulo, 'url' => Route::has(($partes[0]).'.index') && $acao ? route($partes[0].'.index') : null]
            : null,
        $acao ? ['rotulo' => $acao, 'url' => null] : null,
    ]));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1c262e">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    {{-- Aplica o menu recolhido antes de desenhar a página, para não piscar. --}}
    <script>try { if (localStorage.getItem('menu-recolhido') === '1') { document.documentElement.dataset.menu = 'recolhido'; } } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-fundo text-tinta antialiased"
      x-data="{
          menuAberto: false,
          recolhido: false,
          dica: { texto: '', topo: 0, visivel: false },
          mostrarDica(el) {
              if (! this.recolhido || ! window.matchMedia('(min-width: 1024px)').matches) { return; }
              const caixa = el.getBoundingClientRect();
              this.dica = { texto: el.dataset.dica, topo: caixa.top + caixa.height / 2, visivel: true };
          },
          init() {
              try { this.recolhido = localStorage.getItem('menu-recolhido') === '1'; } catch (e) {}
              this.aplicar();
          },
          aplicar() {
              if (this.recolhido) { document.documentElement.dataset.menu = 'recolhido'; } else { delete document.documentElement.dataset.menu; }
          },
          alternarMenu() {
              if (window.matchMedia('(min-width: 1024px)').matches) {
                  this.recolhido = ! this.recolhido;
                  try { localStorage.setItem('menu-recolhido', this.recolhido ? '1' : '0'); } catch (e) {}
                  this.aplicar();
              } else {
                  this.menuAberto = ! this.menuAberto;
              }
          },
      }"
      x-on:keydown.escape.window="menuAberto = false">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-sm focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold">Ir para o conteúdo</a>

    {{-- Fundo escuro do menu no celular --}}
    <div x-cloak x-show="menuAberto" x-transition.opacity class="fixed inset-0 z-30 bg-asfalto-950/60 lg:hidden" x-on:click="menuAberto = false"></div>

    <aside
        id="menu-principal"
        class="menu-lateral fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-asfalto-900 text-asfalto-200 transition-transform duration-200 lg:translate-x-0 print:hidden"
        :class="{ 'translate-x-0': menuAberto }"
        aria-label="Menu principal"
    >
        <x-layouts.sidebar :iniciais="$iniciais" />
    </aside>

    <div class="area-principal flex min-h-screen flex-col lg:pl-64 print:pl-0">
        <header class="sticky top-0 z-20 flex h-14 items-center justify-between gap-3 border-b border-borda bg-white px-3 sm:px-5 lg:h-16 lg:px-6 print:hidden">
            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                <button type="button" class="grid size-10 shrink-0 place-items-center rounded-sm text-gray-500 hover:bg-gray-100 hover:text-tinta"
                        x-on:click="alternarMenu()" aria-controls="menu-principal"
                        :aria-label="recolhido ? 'Mostrar o menu' : 'Recolher o menu'" title="Mostrar ou recolher o menu">
                    <x-ui.icon name="menu" class="size-5 lg:hidden" />
                    <x-ui.icon name="sidebar" class="hidden size-5 transition-transform lg:block" ::class="recolhido && 'rotate-180'" />
                </button>

                <span class="hidden h-6 w-px bg-borda sm:block" aria-hidden="true"></span>

                <nav aria-label="Caminho" class="min-w-0">
                    <ol class="flex min-w-0 items-center gap-1.5 text-xs text-gray-500">
                        @foreach ($migalhas as $migalha)
                            <li @class(['flex min-w-0 items-center gap-1.5', 'hidden sm:flex' => ! $loop->last])>
                                @if (! $loop->first)
                                    <x-ui.icon name="chevron-right" class="hidden size-3.5 shrink-0 text-gray-300 sm:block" />
                                @endif
                                @if ($migalha['url'] && ! $loop->last)
                                    <a href="{{ $migalha['url'] }}" wire:navigate class="truncate hover:text-aco-700">{{ $migalha['rotulo'] }}</a>
                                @else
                                    <span @class(['truncate', 'font-semibold text-tinta' => $loop->last]) @if ($loop->last) aria-current="page" @endif>{{ $migalha['rotulo'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
            </div>

            <div class="flex items-center gap-1 sm:gap-2">
                <x-ui.sino />
                <a href="{{ route('perfil') }}" wire:navigate class="grid size-9 place-items-center rounded-full bg-asfalto-800 text-[11px] font-semibold text-white hover:bg-asfalto-700" title="Meu perfil" aria-label="Meu perfil">{{ $iniciais }}</a>
            </div>
        </header>

        <main id="conteudo" class="mx-auto w-full max-w-[1440px] flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
            {{ $slot }}
        </main>
    </div>

    {{-- Dica com o nome do item quando o menu está recolhido. --}}
    <div x-cloak x-show="dica.visivel" class="pointer-events-none fixed left-[4.75rem] z-50 -translate-y-1/2 rounded-sm bg-asfalto-950 px-2.5 py-1.5 text-xs font-semibold text-white print:hidden"
         :style="`top: ${dica.topo}px`" x-text="dica.texto" aria-hidden="true"></div>

    <x-ui.toasts />
</body>
</html>
