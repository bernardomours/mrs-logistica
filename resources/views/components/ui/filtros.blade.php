{{-- Barra de filtros das listagens: busca + situação (ou slot `filtro`) + limpar; `extra` abre uma segunda linha. Requer a trait WithFiltros. --}}
@props(['placeholder' => 'Buscar', 'descricao' => null, 'temFiltros' => false])

<div {{ $attributes->class('painel mb-5') }} role="search" aria-label="Filtros da lista" x-data="{ mais: false }">
    <div class="grid gap-3 p-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] sm:p-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_auto] lg:items-end">
        <x-ui.field label="Busca" name="busca">
            <div class="relative">
                <x-ui.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
                <input type="search" wire:model.live.debounce.300ms="busca" placeholder="{{ $placeholder }}" class="campo pl-9">
            </div>
        </x-ui.field>

        @if (isset($filtro))
            {{ $filtro }}
        @else
            <x-ui.field label="Situação" name="status">
                <select wire:model.live="status" class="campo">
                    <option value="todos">Todos</option>
                    <option value="ativos">Ativos</option>
                    <option value="inativos">Inativos</option>
                </select>
            </x-ui.field>
        @endif

        <button type="button" wire:click="limparFiltros" @disabled(! $temFiltros) class="btn btn-secundario sm:col-span-2 lg:col-span-1">
            <x-ui.icon name="x" class="size-4" /> Limpar filtros
        </button>
    </div>

    @isset($extra)
        <button type="button" x-on:click="mais = ! mais" :aria-expanded="mais.toString()" aria-controls="filtros-extra"
                class="flex min-h-11 w-full items-center justify-center gap-1.5 border-t border-gray-100 text-xs font-semibold tracking-[0.06em] text-aco-700 hover:bg-aco-50 lg:hidden">
            <span x-text="mais ? 'Menos filtros' : 'Mais filtros'">Mais filtros</span>
            <x-ui.icon name="chevron-down" class="size-4 transition-transform" ::class="mais && 'rotate-180'" />
        </button>
        <div id="filtros-extra" class="grid gap-3 border-t border-gray-100 p-3 sm:grid-cols-2 sm:p-4 lg:grid-cols-4" :class="{ 'max-lg:hidden': ! mais }">
            {{ $extra }}
        </div>
    @endisset
</div>
