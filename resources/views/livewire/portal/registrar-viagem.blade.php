@php use App\Support\Numero; @endphp

<div class="space-y-4">
    @if ($veiculo === null)
        <x-ui.alert tipo="aviso">Você ainda não tem um veículo ligado ao seu cadastro. Peça ao escritório para vincular o seu caminhão e depois volte aqui.</x-ui.alert>
    @endif

    <form wire:submit="registrar" novalidate class="space-y-4">
        <section class="space-y-5 rounded-2xl border border-borda bg-white p-4 shadow-cartao sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-tinta">Nova viagem</h2>
                <p class="mt-1 text-sm text-gray-500">Informe a data e a rota. O valor é calculado pela tarifa e o escritório confere depois.</p>
            </div>

            <x-ui.field label="Veículo" name="form.veiculo" hint="Sempre o caminhão ligado ao seu cadastro.">
                <input type="text" value="{{ $veiculo?->placa_formatada ?? 'Sem veículo ligado' }}" readonly class="campo bg-gray-50 text-gray-600">
            </x-ui.field>

            <x-ui.field label="Data da viagem" name="form.data_viagem" :required="true">
                <input type="date" wire:model.live="form.data_viagem" max="{{ now()->toDateString() }}" @class(['campo', 'campo-erro' => $errors->has('form.data_viagem')])>
            </x-ui.field>

            <x-ui.field label="Origem" name="form.origem_local_id" :required="true">
                <select wire:model.live="form.origem_local_id" @class(['campo', 'campo-erro' => $errors->has('form.origem_local_id')])>
                    <option value="">Selecione</option>
                    @foreach ($locais as $local)<option value="{{ $local->id }}">{{ $local->nome }}</option>@endforeach
                </select>
            </x-ui.field>

            <x-ui.field label="Destino" name="form.destino_local_id" :required="true">
                <select wire:model.live="form.destino_local_id" @class(['campo', 'campo-erro' => $errors->has('form.destino_local_id')])>
                    <option value="">Selecione</option>
                    @foreach ($locais as $local)<option value="{{ $local->id }}">{{ $local->nome }}</option>@endforeach
                </select>
            </x-ui.field>

            @if ($previa)
                @if ($previa['frete'] !== null)
                    <div class="rounded-xl bg-roxo-50 px-4 py-3 text-sm text-tinta">
                        <p>Frete da tarifa: <strong>R$ {{ Numero::formatar($previa['frete']) }}</strong></p>
                        <p>Sua comissão: <strong class="text-roxo-700">R$ {{ Numero::formatar($previa['comissao']) }}</strong> <span class="text-gray-500">(depois da conferência)</span></p>
                    </div>
                @else
                    <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">Esta rota ainda não tem tarifa. Você pode registrar assim mesmo: o escritório define o valor.</div>
                @endif
            @endif

            <x-ui.field label="Observações" name="form.observacoes" hint="Opcional. Ex.: carga, cliente ou algo que o escritório precise saber.">
                <textarea wire:model="form.observacoes" rows="3" maxlength="500" class="campo"></textarea>
            </x-ui.field>
        </section>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('portal.viagens') }}" wire:navigate class="btn btn-secundario min-h-11">Cancelar</a>
            <button type="submit" class="btn btn-primario min-h-11" @disabled($veiculo === null) wire:loading.attr="disabled" wire:target="registrar">
                <span wire:loading.remove wire:target="registrar">Registrar viagem</span>
                <span wire:loading wire:target="registrar">Registrando…</span>
            </button>
        </div>
    </form>
</div>
