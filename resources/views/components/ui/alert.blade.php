{{-- Faixa de mensagem dentro da página. Tipos: info, aviso, erro, sucesso. --}}
@props(['tipo' => 'info', 'icone' => null, 'titulo' => null])

@php
    [$caixa, $cor] = match ($tipo) {
        'aviso' => ['border-amber-300 bg-amber-50 text-amber-950', 'text-amber-600'],
        'erro' => ['border-red-300 bg-red-50 text-red-950', 'text-red-600'],
        'sucesso' => ['border-emerald-300 bg-emerald-50 text-emerald-950', 'text-emerald-600'],
        default => ['border-aco-200 bg-aco-50 text-tinta', 'text-aco-600'],
    };
    $icone ??= match ($tipo) {
        'aviso', 'erro' => 'alert',
        'sucesso' => 'check-circle',
        default => 'info',
    };
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-lg border px-4 py-3 text-[13px] leading-relaxed', $caixa]) }} role="{{ $tipo === 'erro' ? 'alert' : 'status' }}">
    <x-ui.icon :name="$icone" @class(['mt-0.5 size-[18px] shrink-0', $cor]) />
    <div class="min-w-0 flex-1">
        @if ($titulo)
            <p class="font-semibold">{{ $titulo }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
