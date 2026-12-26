{{-- Foto da nota fiscal (comprovante "VER NF") e leitura automática. Usado no abastecimento, no ARLA e no portal.
     Espera $leituraDisponivel e, opcionalmente, $fotoAtual (URL da foto já guardada). --}}
<div class="rounded-lg border border-borda bg-gray-50/60 p-4 sm:col-span-2">
    <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
            <p class="text-sm font-semibold text-tinta">Nota fiscal</p>
            <p class="mt-0.5 text-xs text-gray-500">
                {{ $leituraDisponivel ? 'Tire ou envie a foto da nota: o sistema lê os dados e preenche os campos para você conferir.' : 'Tire ou envie a foto da nota: ela fica guardada como comprovante.' }}
            </p>
        </div>
        @if (! empty($fotoAtual))
            <a href="{{ $fotoAtual }}" target="_blank" rel="noopener" class="btn btn-link"><x-ui.icon name="eye" class="size-4" /> Ver NF</a>
        @endif
    </div>

    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
        <x-ui.field label="Foto da nota" name="fotoNota" class="flex-1">
            {{-- Dois botões: "Tirar foto" abre direto a câmera traseira no celular (no computador abre a escolha de arquivo);
                 "Escolher da galeria" pega uma foto já tirada. --}}
            <div class="flex flex-col gap-2 sm:flex-row">
                <label class="btn btn-secundario min-h-11 cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-aco-500">
                    <x-ui.icon name="camera" class="size-4" /> Tirar foto
                    <input type="file" wire:model="fotoNota" accept="image/*" capture="environment" class="sr-only">
                </label>
                <label class="btn btn-secundario min-h-11 cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-aco-500">
                    <x-ui.icon name="upload" class="size-4" /> Escolher da galeria
                    <input type="file" wire:model="fotoNota" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
            </div>
            <div wire:loading wire:target="fotoNota" class="mt-1 text-xs text-gray-500">Enviando foto…</div>
            @if ($fotoNota)
                <p wire:loading.remove wire:target="fotoNota" class="mt-1 flex items-center gap-1 text-xs font-medium text-tinta">
                    <x-ui.icon name="check" class="size-4 text-green-700" /> Foto anexada
                </p>
            @endif
        </x-ui.field>

        @if ($fotoNota && $leituraDisponivel && ! $lendoNota)
            <button type="button" wire:click="lerNota" wire:loading.attr="disabled" wire:target="lerNota,fotoNota" class="btn btn-secundario min-h-11">
                <x-ui.icon name="search" class="size-4" /> {{ $notaLida ? 'Ler de novo' : 'Ler nota fiscal' }}
            </button>
        @endif
    </div>

    @if ($lendoNota)
        <div wire:poll.3s="verificarLeituraNota" role="status" class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded border border-aco-200 bg-aco-50 px-3 py-2.5 text-sm text-aco-700">
            <span class="font-medium">Lendo a nota… leva uns 20 segundos.</span>
            <button type="button" wire:click="cancelarLeituraNota" class="btn btn-link">Cancelar</button>
        </div>
    @endif

    @if ($notaLida)
        <x-ui.alert tipo="aviso" titulo="Lido da nota: confira cada valor com a foto antes de salvar." class="mt-3">
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @if ($postoNovo)
                    <li>Posto novo: <strong>{{ $postoNovo['nome'] }}</strong> será cadastrado ao salvar.</li>
                @endif
                @if ($notaLida['chave'] === null)
                    <li>A chave de acesso não foi lida: sem ela o sistema não impede lançar a mesma nota duas vezes.</li>
                @endif
                @if ($notaLida['placa'] !== null)
                    <li>Placa na nota: {{ $notaLida['placa'] }}.</li>
                @endif
                @if ($notaLida['escrito_a_mao'] !== null)
                    <li>Escrito à mão: “{{ $notaLida['escrito_a_mao'] }}”.</li>
                @endif
                @foreach ($notaLida['outros'] as $outro)
                    <li>Item não lançado: {{ $outro }}.</li>
                @endforeach
                @foreach ($notaLida['observacoes'] as $observacao)
                    <li>{{ $observacao }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($fotoNota?->isPreviewable())
        <details class="mt-3 text-sm" @if ($notaLida) open @endif>
            <summary class="min-h-11 cursor-pointer py-2 font-medium text-aco-700">Ver a foto enviada</summary>
            <img src="{{ $fotoNota->temporaryUrl() }}" alt="Foto da nota fiscal enviada" class="mt-1 max-h-[32rem] max-w-full rounded border border-borda">
        </details>
    @endif
</div>
