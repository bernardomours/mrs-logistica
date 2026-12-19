{{-- Km e média lado a lado; abastecido, maior, embaixo, no mesmo bloco. --}}
<div class="rounded-2xl border border-borda bg-white p-3 shadow-cartao">
    <div class="grid grid-cols-2 gap-3">
        <div class="rounded-xl bg-fundo p-4 text-center">
            <p class="text-xs font-medium text-gray-500">Km rodados</p>
            <p class="mt-1 text-xl font-semibold text-tinta">{{ \App\Support\Numero::formatar($dados->km, 0) }} km</p>
        </div>
        <div class="rounded-xl bg-fundo p-4 text-center">
            <p class="text-xs font-medium text-gray-500">{{ $rotuloMedia }}</p>
            <p class="mt-1 text-xl font-semibold text-tinta">{{ $dados->mediaSimples !== null ? \App\Support\Numero::formatar($dados->mediaSimples, 2).' km/l' : '—' }}</p>
        </div>
    </div>

    <div class="mt-3 rounded-xl bg-fundo p-5 text-center">
        <p class="text-sm font-medium text-gray-500">Abastecido</p>
        <p class="mt-1 text-3xl font-bold tracking-tight text-tinta">R$ {{ \App\Support\Numero::formatar($dados->abastecimento) }}</p>
        <p class="mt-0.5 text-sm text-gray-500">{{ \App\Support\Numero::formatar($dados->litros, 1) }} litros</p>
    </div>
</div>
