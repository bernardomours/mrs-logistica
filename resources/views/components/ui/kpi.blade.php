{{-- Uma célula da faixa de indicadores (use dentro de <div class="faixa ...">). --}}
@props(['rotulo', 'valor', 'nota' => null, 'tom' => null])

<div {{ $attributes }}>
    <p class="legenda">{{ $rotulo }}</p>
    <p @class([
        'numero mt-1 text-[22px] whitespace-nowrap sm:text-[26px] leading-none font-semibold',
        'text-tinta' => $tom === null,
        'text-aco-700' => $tom === 'aco',
        'text-emerald-700' => $tom === 'sucesso',
        'text-red-700' => $tom === 'erro',
        'text-amber-700' => $tom === 'aviso',
    ])>{{ $valor }}</p>
    @if ($nota)
        <p class="mt-1 text-xs text-gray-500">{{ $nota }}</p>
    @endif
</div>
