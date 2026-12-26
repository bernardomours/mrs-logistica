{{-- Placa do veículo no desenho da placa Mercosul (faixa azul no topo). --}}
@props(['valor'])

<span {{ $attributes->class('placa') }} title="Placa {{ $valor }}">{{ $valor }}</span>
