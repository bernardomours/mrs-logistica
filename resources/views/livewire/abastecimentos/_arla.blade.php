{{-- ARLA 32 da mesma nota, lançado à parte (fora da média km/l e do acerto da semana). --}}
<div class="rounded-lg border border-borda p-4 sm:col-span-2">
    <label class="flex items-start gap-2 text-sm text-tinta">
        <input type="checkbox" wire:model.live="lancarArla" class="mt-0.5 size-4 rounded border-borda">
        <span><span class="font-semibold">Lançar ARLA 32 desta nota</span>
            <span class="block text-xs text-gray-500">Fica num lançamento à parte: não entra na média km/l nem no acerto da semana do motorista.</span>
        </span>
    </label>

    @if ($lancarArla)
        <div class="mt-4 grid gap-4 grid-cols-2 sm:grid-cols-3 xl:grid-cols-5">
            <x-ui.field label="Quantidade" name="arlaQuantidade" :required="true">
                <input type="text" wire:model="arlaQuantidade" inputmode="decimal" placeholder="0" @class(['campo', 'campo-erro' => $errors->has('arlaQuantidade')])>
            </x-ui.field>
            <x-ui.field label="Unidade" name="arlaUnidade">
                <select wire:model.live="arlaUnidade" class="campo">
                    <option value="UN">Galão (UN)</option>
                    <option value="L">Litros (granel)</option>
                </select>
            </x-ui.field>
            @if ($arlaUnidade === 'UN')
                <x-ui.field label="Litros por galão" name="arlaLitrosPorUnidade">
                    <input type="text" wire:model="arlaLitrosPorUnidade" inputmode="decimal" placeholder="{{ config('frota.arla_litros_por_unidade') }}" class="campo">
                </x-ui.field>
            @endif
            <x-ui.field label="Valor unitário (R$)" name="arlaValorUnitario">
                <input type="text" wire:model="arlaValorUnitario" inputmode="decimal" placeholder="0,00" @class(['campo', 'campo-erro' => $errors->has('arlaValorUnitario')])>
            </x-ui.field>
            <x-ui.field label="Valor total (R$)" name="arlaValorTotal">
                <input type="text" wire:model="arlaValorTotal" inputmode="decimal" placeholder="0,00" @class(['campo', 'campo-erro' => $errors->has('arlaValorTotal')])>
            </x-ui.field>
        </div>
    @endif
</div>
