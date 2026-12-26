@props(['tipo' => 'neutro'])

@php
    $classes = match ($tipo) {
        'sucesso' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/25',
        'aviso' => 'bg-amber-50 text-amber-800 ring-amber-600/30',
        'erro' => 'bg-red-50 text-red-800 ring-red-600/25',
        'destaque' => 'bg-aco-50 text-aco-700 ring-aco-600/25',
        default => 'bg-gray-100 text-gray-600 ring-gray-500/15',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-sm px-1.5 py-0.5 text-[11px] leading-4 font-semibold tracking-[0.05em] whitespace-nowrap ring-1 ring-inset', $classes]) }}>{{ $slot }}</span>
