@php use App\Support\Numero; @endphp

<div class="space-y-4">
    @if ($veiculo === null)
        <x-ui.alert tipo="aviso">Nenhum veículo ligado ao seu cadastro. Solicite o vínculo ao escritório.</x-ui.alert>
    @endif

    <form wire:submit="registrar" novalidate class="space-y-4">
        <section class="painel space-y-5 p-4 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-tinta">Novo abastecimento</h2>
                <p class="mt-1 text-sm text-gray-500">Comece pela foto da nota. Confira os valores antes de salvar.</p>
            </div>

            <div class="grid gap-5">
                @include('livewire.abastecimentos._nota', ['fotoAtual' => null])
            </div>

            <x-ui.field label="Veículo" name="veiculo" hint="Caminhão ligado ao seu cadastro.">
                <input type="text" value="{{ $veiculo?->placa_formatada ?? 'Sem veículo ligado' }}" readonly class="campo bg-gray-50 text-gray-600">
            </x-ui.field>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.field label="Data" name="form.data_abastecimento" :required="true" hint="Semana anterior ou atual.">
                    <input type="date" wire:model="form.data_abastecimento" min="{{ $dataMinima }}" max="{{ now()->toDateString() }}" @class(['campo', 'campo-erro' => $errors->has('form.data_abastecimento')])>
                </x-ui.field>

                <x-ui.field label="Posto" name="form.posto_id" :hint="$postoNovo ? 'Lido da nota: '.$postoNovo['nome'].' (será cadastrado).' : null">
                    <select wire:model.live="form.posto_id" @class(['campo', 'campo-erro' => $errors->has('form.posto_id')])>
                        <option value="">{{ $postoNovo ? 'Novo: '.$postoNovo['nome'] : 'Não informado' }}</option>
                        @foreach ($postos as $posto)<option value="{{ $posto->id }}">{{ $posto->nome }}</option>@endforeach
                    </select>
                </x-ui.field>
            </div>

            <label class="flex items-start gap-2 text-sm text-tinta">
                <input type="checkbox" wire:model.live="lancarCombustivel" class="mt-0.5 size-4 rounded border-borda">
                <span class="font-semibold">Lançar combustível (diesel)</span>
            </label>

            @if ($lancarCombustivel)
                <div class="space-y-4 rounded-lg border border-borda p-4">
                    <x-ui.field label="Combustível" name="form.combustivel" :required="true">
                        <select wire:model="form.combustivel" @class(['campo', 'campo-erro' => $errors->has('form.combustivel')])>
                            @foreach ($combustiveis as $chave => $rotulo)<option value="{{ $chave }}">{{ $rotulo }}</option>@endforeach
                        </select>
                    </x-ui.field>

                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        <x-ui.field label="Litros" name="form.litros">
                            <input type="text" wire:model.live.blur="form.litros" inputmode="decimal" placeholder="0,000" @class(['campo', 'campo-erro' => $errors->has('form.litros')])>
                        </x-ui.field>
                        <x-ui.field label="Preço/L (R$)" name="form.preco_litro">
                            <input type="text" wire:model.live.blur="form.preco_litro" inputmode="decimal" placeholder="0,000" @class(['campo', 'campo-erro' => $errors->has('form.preco_litro')])>
                        </x-ui.field>
                        <x-ui.field label="Valor total (R$)" name="form.valor_total" class="col-span-2 sm:col-span-1">
                            <input type="text" wire:model.live.blur="form.valor_total" inputmode="decimal" placeholder="0,00" @class(['campo', 'campo-erro' => $errors->has('form.valor_total')])>
                        </x-ui.field>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        @if ($previa['precisa_km_inicial'])
                            <x-ui.field label="Km inicial" name="form.km_anterior" hint="Primeiro abastecimento do caminhão.">
                                <input type="text" wire:model.live.debounce.400ms="form.km_anterior" inputmode="decimal" placeholder="0,0" @class(['campo', 'campo-erro' => $errors->has('form.km_anterior')])>
                            </x-ui.field>
                        @else
                            <x-ui.field label="Km inicial" name="form.km_anterior" hint="Último abastecimento.">
                                <input type="text" value="{{ $previa['referencia'] !== null ? Numero::formatar($previa['referencia'], 1) : '—' }}" class="campo bg-gray-50" readonly tabindex="-1">
                            </x-ui.field>
                        @endif
                        <x-ui.field label="Km do painel agora" name="form.odometro_km" :required="true">
                            <input type="text" wire:model.live.debounce.400ms="form.odometro_km" inputmode="decimal" placeholder="0,0" @class(['campo', 'campo-erro' => $errors->has('form.odometro_km')])>
                        </x-ui.field>
                    </div>

                    @if ($previa['rodados'] !== null)
                        <p class="rounded bg-aco-50 px-3 py-2 text-sm text-tinta">
                            {{ Numero::formatar($previa['rodados'], 1) }} km rodados{{ $previa['media'] !== null ? ' · média de '.Numero::formatar($previa['media'], 2).' km/l' : '' }}
                        </p>
                    @endif

                    <label class="flex items-start gap-2 text-sm text-tinta">
                        <input type="checkbox" wire:model="form.tanque_cheio" class="mt-0.5 size-4 rounded border-borda">
                        <span>Completei o tanque</span>
                    </label>
                </div>
            @endif

            @include('livewire.abastecimentos._arla')

            <x-ui.field label="Nota fiscal (chave de acesso)" name="form.nota_fiscal" hint="Preenchida pela leitura da foto.">
                <input type="text" wire:model="form.nota_fiscal" maxlength="60" inputmode="numeric" class="campo">
            </x-ui.field>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('portal.abastecimentos') }}" wire:navigate class="btn btn-secundario min-h-11">Cancelar</a>
            <button type="submit" class="btn btn-primario min-h-11" @disabled($veiculo === null || $lendoNota) wire:loading.attr="disabled" wire:target="registrar,fotoNota">
                <span wire:loading.remove wire:target="registrar">Salvar abastecimento</span>
                <span wire:loading wire:target="registrar">Salvando…</span>
            </button>
        </div>
    </form>
</div>
