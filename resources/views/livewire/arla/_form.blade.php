{{-- Campos compartilhados entre Create e Edit. Espera $this->form (CompraArlaForm), $veiculos, $motoristas, $postos e $leituraDisponivel. --}}
<div class="grid gap-5 sm:grid-cols-2">
    @include('livewire.abastecimentos._nota', ['fotoAtual' => $this->form->compra?->foto_nota ? route('notas-fiscais.arla', $this->form->compra) : null])

    <x-ui.field label="Veículo" name="form.veiculo_id" :required="true">
        <select wire:model.live="form.veiculo_id" @class(['campo', 'campo-erro' => $errors->has('form.veiculo_id')])>
            <option value="">Selecione</option>
            @foreach ($veiculos as $veiculo)
                <option value="{{ $veiculo->id }}">{{ $veiculo->placa_formatada }} ({{ $veiculo->filial->codigo }})</option>
            @endforeach
        </select>
    </x-ui.field>

    <x-ui.field label="Motorista" name="form.motorista_id" :required="true" hint="Só aparecem motoristas da filial do veículo.">
        <select wire:model="form.motorista_id" @disabled($motoristas->isEmpty()) @class(['campo', 'campo-erro' => $errors->has('form.motorista_id')])>
            <option value="">{{ $motoristas->isEmpty() ? 'Escolha o veículo primeiro' : 'Selecione' }}</option>
            @foreach ($motoristas as $motorista)<option value="{{ $motorista->id }}">{{ $motorista->nome }}</option>@endforeach
        </select>
    </x-ui.field>

    <x-ui.field label="Data da compra" name="form.data_compra" :required="true">
        <input type="date" wire:model="form.data_compra" max="{{ now()->toDateString() }}" @class(['campo', 'campo-erro' => $errors->has('form.data_compra')])>
    </x-ui.field>

    <x-ui.field label="Posto" name="form.posto_id" :hint="$postoNovo ? 'Posto lido da nota: '.$postoNovo['nome'].' (será cadastrado).' : null">
        <select wire:model.live="form.posto_id" @class(['campo', 'campo-erro' => $errors->has('form.posto_id')])>
            <option value="">{{ $postoNovo ? 'Novo: '.$postoNovo['nome'] : 'Não informado' }}</option>
            @foreach ($postos as $posto)<option value="{{ $posto->id }}">{{ $posto->nome }}</option>@endforeach
        </select>
    </x-ui.field>

    <div class="rounded-lg border border-borda p-4 sm:col-span-2">
        <p class="mb-1 text-sm font-semibold text-tinta">Quantidade e valor</p>
        <p class="mb-3 text-xs text-gray-500">Informe a quantidade e o valor unitário ou o total; o outro é calculado.</p>
        <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 xl:grid-cols-5">
            <x-ui.field label="Quantidade" name="form.quantidade" :required="true">
                <input type="text" wire:model="form.quantidade" inputmode="decimal" placeholder="0" @class(['campo', 'campo-erro' => $errors->has('form.quantidade')])>
            </x-ui.field>
            <x-ui.field label="Unidade" name="form.unidade">
                <select wire:model.live="form.unidade" class="campo">
                    <option value="UN">Galão (UN)</option>
                    <option value="L">Litros (granel)</option>
                </select>
            </x-ui.field>
            @if ($form->unidade === 'UN')
                <x-ui.field label="Litros por galão" name="form.litros_por_unidade">
                    <input type="text" wire:model="form.litros_por_unidade" inputmode="decimal" placeholder="{{ config('frota.arla_litros_por_unidade') }}" class="campo">
                </x-ui.field>
            @endif
            <x-ui.field label="Valor unitário (R$)" name="form.valor_unitario">
                <input type="text" wire:model="form.valor_unitario" inputmode="decimal" placeholder="0,00" @class(['campo', 'campo-erro' => $errors->has('form.valor_unitario')])>
            </x-ui.field>
            <x-ui.field label="Valor total (R$)" name="form.valor_total">
                <input type="text" wire:model="form.valor_total" inputmode="decimal" placeholder="0,00" @class(['campo', 'campo-erro' => $errors->has('form.valor_total')])>
            </x-ui.field>
        </div>
    </div>

    <x-ui.field label="Nota fiscal (número ou chave de acesso)" name="form.nota_fiscal">
        <input type="text" wire:model="form.nota_fiscal" maxlength="60" inputmode="numeric" class="campo">
    </x-ui.field>

    <x-ui.field label="Observações" name="form.observacoes" class="sm:col-span-2">
        <textarea wire:model="form.observacoes" rows="3" maxlength="2000" class="campo"></textarea>
    </x-ui.field>
</div>
