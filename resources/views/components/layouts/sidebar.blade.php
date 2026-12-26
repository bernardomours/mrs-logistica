@props(['iniciais'])

@php
    $usuario = auth()->user();
    $papel = $usuario->perfil();

    // Filtra itens: rota existente + permissão.
    $grupos = collect(config('navegacao.grupos'))->map(function ($grupo) use ($usuario) {
        $grupo['itens'] = collect($grupo['itens'])->filter(fn ($i) => Route::has($i['rota']) && ($i['permissao'] === null || $usuario->can($i['permissao'])))->values();

        return $grupo;
    })->filter(fn ($g) => $g['itens']->isNotEmpty());
@endphp

{{-- Marca --}}
<div class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-white/5 px-4 lg:h-16">
    <a href="{{ route('dashboard') }}" wire:navigate class="flex min-w-0 items-center gap-2.5" title="Visão geral">
        <x-ui.logo altura="h-9" :escuro="true" />
        <span class="so-aberto min-w-0 leading-tight">
            <span class="block truncate text-[13px] font-semibold text-white">MRS Logística</span>
            <span class="block truncate text-[11px] text-asfalto-300">Gestão de frota</span>
        </span>
    </a>
    <button type="button" class="grid size-10 place-items-center rounded-sm text-asfalto-300 hover:bg-asfalto-800 hover:text-white lg:hidden" x-on:click="menuAberto = false" aria-label="Fechar menu">
        <x-ui.icon name="x" class="size-5" />
    </button>
</div>

{{-- Filial ativa --}}
<div class="so-aberto px-3 pt-4 pb-2">
    <livewire:layout.seletor-de-filial />
</div>
<div class="so-recolhido px-3 pt-4 pb-2">
    <button type="button" x-on:click="alternarMenu()" class="menu-item relative flex min-h-11 w-full items-center rounded-sm text-asfalto-200 hover:bg-asfalto-800 hover:text-white" aria-label="Trocar a filial ativa" data-dica="Filial ativa"
            x-on:mouseenter="mostrarDica($el)" x-on:focus="mostrarDica($el)" x-on:mouseleave="dica.visivel = false" x-on:blur="dica.visivel = false">
        <x-ui.icon name="building" class="size-5 shrink-0" />
        <span class="menu-rotulo">Filial ativa</span>
    </button>
</div>

{{-- Navegação --}}
<nav class="flex-1 overflow-y-auto px-3 pt-2 pb-4 [scrollbar-color:var(--color-asfalto-700)_transparent] [scrollbar-width:thin]" aria-label="Módulos">
    @foreach ($grupos as $grupo)
        <div class="mt-4 first:mt-0">
            @if ($grupo['rotulo'])
                <p class="so-aberto mb-1 px-3 text-[11px] font-semibold tracking-[0.1em] text-asfalto-300/75">{{ $grupo['rotulo'] }}</p>
                <hr class="so-recolhido mx-2 mb-3 border-white/10">
            @endif
            <ul class="space-y-px">
                @foreach ($grupo['itens'] as $item)
                    @php($ativo = request()->routeIs(explode('.', $item['rota'])[0].'*'))
                    <li>
                        <a href="{{ route($item['rota']) }}" wire:navigate data-dica="{{ $item['rotulo'] }}"
                           x-on:mouseenter="mostrarDica($el)" x-on:focus="mostrarDica($el)" x-on:mouseleave="dica.visivel = false" x-on:blur="dica.visivel = false"
                           @class([
                               'menu-item relative flex min-h-11 items-center gap-3 rounded-sm px-3 text-[13.5px]',
                               'bg-asfalto-800 font-semibold text-white' => $ativo,
                               'text-asfalto-200 hover:bg-asfalto-800/60 hover:text-white' => ! $ativo,
                           ])
                           @if ($ativo) aria-current="page" @endif>
                            @if ($ativo)
                                <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-sm bg-laranja-500" aria-hidden="true"></span>
                            @endif
                            <x-ui.icon :name="$item['icone']" @class(['size-5 shrink-0', 'text-laranja-400' => $ativo]) />
                            <span class="menu-rotulo truncate">{{ $item['rotulo'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>

{{-- Usuário --}}
<div class="shrink-0 border-t border-white/5 p-3">
    <div class="flex items-center gap-3 lg:[[data-menu=recolhido]_&]:flex-col lg:[[data-menu=recolhido]_&]:gap-1">
        <a href="{{ route('perfil') }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3 rounded-sm p-1 hover:bg-asfalto-800" title="Meu perfil">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-asfalto-700 text-[11px] font-semibold text-white">{{ $iniciais }}</span>
            <span class="so-aberto min-w-0 leading-tight">
                <span class="block truncate text-[13px] font-semibold text-white">{{ $usuario->name }}</span>
                <span class="block truncate text-[11px] text-asfalto-300">{{ \App\Support\PapeisDoSistema::rotulo($papel) }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="grid size-10 place-items-center rounded-sm text-asfalto-300 hover:bg-asfalto-800 hover:text-white" title="Sair" aria-label="Sair">
                <x-ui.icon name="logout" class="size-5" />
            </button>
        </form>
    </div>
</div>
