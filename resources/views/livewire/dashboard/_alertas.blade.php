{{-- Alertas da Visão geral. Espera $aguardandoConferencia, $semanasPendentes, $preventivas, $inconsistencias, $periodoEscolhido. --}}
@php
    $temAlerta = $aguardandoConferencia > 0 || $preventivas->isNotEmpty() || ($semanasPendentes?->isNotEmpty() ?? false) || ($inconsistencias ?? 0) > 0;
@endphp

@if ($temAlerta)
    <div class="mb-6 space-y-2">
        @if ($aguardandoConferencia > 0)
            <x-ui.alert tipo="aviso">
                <strong>{{ $aguardandoConferencia }}</strong> {{ $aguardandoConferencia === 1 ? 'viagem aguarda' : 'viagens aguardam' }} conferência.
                <a href="{{ route('viagens.index', ['status' => 'pendente']) }}" wire:navigate class="font-semibold underline">Conferir</a>
            </x-ui.alert>
        @endif
        @if ($semanasPendentes?->isNotEmpty())
            <x-ui.alert tipo="aviso">
                <strong>{{ $semanasPendentes->count() }}</strong> {{ $semanasPendentes->count() === 1 ? 'semana sem fechamento' : 'semanas sem fechamento' }} nas últimas 8 semanas.
                <a href="{{ route('fechamentos.index') }}" wire:navigate class="font-semibold underline">Abrir fechamento</a>
            </x-ui.alert>
        @endif
        @foreach ($preventivas as $alerta)
            <x-ui.alert :tipo="$alerta['situacao'] === 'vencida' ? 'erro' : 'aviso'" wire:key="prev-{{ $alerta['veiculo']->id }}">
                <a href="{{ route('veiculos.show', $alerta['veiculo']) }}" wire:navigate class="font-semibold underline">{{ $alerta['veiculo']->placa_formatada }}</a>:
                preventiva {{ $alerta['situacao'] === 'vencida' ? 'vencida' : 'próxima' }}. {{ implode(' ', $alerta['motivos']) }}
            </x-ui.alert>
        @endforeach
        @if (($inconsistencias ?? 0) > 0)
            <x-ui.alert tipo="aviso">
                <strong>{{ $inconsistencias }}</strong> {{ $inconsistencias === 1 ? 'inconsistência' : 'inconsistências' }} no período.
                <a href="{{ route('relatorios.show', ['relatorio' => 'inconsistencias', 'periodo' => 'personalizado', 'de' => $periodoEscolhido->de(), 'ate' => $periodoEscolhido->ate()]) }}" wire:navigate class="font-semibold underline">Ver</a>
            </x-ui.alert>
        @endif
    </div>
@endif
