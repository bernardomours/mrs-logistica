{{-- Origem e destino de uma viagem, com a seta que indica o sentido. --}}
@props(['origem', 'destino'])

<span {{ $attributes->class('inline') }}>{{ $origem }}<x-ui.icon name="arrow-right" class="mx-1.5 inline size-3.5 -translate-y-px text-gray-400" /><span class="sr-only"> para </span>{{ $destino }}</span>
