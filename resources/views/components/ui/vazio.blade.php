@props(['icone' => 'info', 'titulo' => 'Nenhum registro encontrado', 'filtrado' => false, 'dica' => 'Cadastre o primeiro registro para começar.'])

<div class="flex flex-col items-center px-6 py-14 text-center">
    <span class="grid size-12 place-items-center rounded-full bg-gray-100 text-gray-400">
        <x-ui.icon :name="$filtrado ? 'search' : $icone" class="size-6" />
    </span>
    <p class="mt-4 text-sm font-semibold text-tinta">{{ $titulo }}</p>
    <p class="mt-1 max-w-sm text-[13px] text-gray-500">{{ $filtrado ? 'Ajuste ou limpe os filtros para ver mais resultados.' : $dica }}</p>
    @if ($filtrado)
        <button type="button" wire:click="limparFiltros" class="btn btn-secundario mt-4">Limpar filtros</button>
    @elseif (isset($acao))
        <div class="mt-4">{{ $acao }}</div>
    @endif
</div>
