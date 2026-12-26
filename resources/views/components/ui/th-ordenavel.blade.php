{{-- Cabeçalho de coluna ordenável. Requer a trait WithOrdenacao no componente. --}}
@props(['coluna', 'atual', 'direcao' => 'asc', 'padrao' => false])

@php($ativa = $atual === $coluna || ($atual === '' && $padrao))

<th scope="col" @if ($ativa) aria-sort="{{ $direcao === 'desc' ? 'descending' : 'ascending' }}" @endif {{ $attributes }}>
    <button type="button" wire:click="ordenar('{{ $coluna }}')" @class(['-mx-1 inline-flex items-center gap-1 rounded-xs px-1 tracking-[0.06em] hover:text-tinta', 'text-tinta' => $ativa])>
        {{ $slot }}
        @if ($ativa)
            <x-ui.icon name="chevron-down" @class(['size-3.5 text-aco-600', 'rotate-180' => $direcao !== 'desc']) />
        @else
            <x-ui.icon name="sort" class="size-3.5 opacity-50" />
        @endif
    </button>
</th>
