<div>
    <x-ui.page-header eyebrow="MRS / Operação" title="ARLA 32" subtitle="Compras de ARLA por veículo. É custo do veículo: não entra na média km/l nem no acerto da semana do motorista.">
        <x-slot:actions>
            @can('create', \App\Models\CompraArla::class)
                <a href="{{ route('arla.create') }}" wire:navigate class="btn btn-primario">
                    <x-ui.icon name="plus" class="size-4" /> Nova compra de ARLA
                </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.filtros placeholder="Placa, motorista, posto ou nota" :tem-filtros="$this->temFiltros">
        <x-slot:filtro>
            <x-ui.field label="Veículo" name="veiculo">
                <select wire:model.live="veiculo" class="campo">
                    <option value="">Todos</option>
                    @foreach ($veiculos as $v)<option value="{{ $v->id }}">{{ $v->placa }}</option>@endforeach
                </select>
            </x-ui.field>
        </x-slot:filtro>
        <x-slot:extra>
            <x-ui.field label="De" name="de"><input type="date" wire:model.live="de" class="campo"></x-ui.field>
            <x-ui.field label="Até" name="ate"><input type="date" wire:model.live="ate" class="campo"></x-ui.field>
        </x-slot:extra>
    </x-ui.filtros>

    <div class="faixa mb-6">
        <x-ui.kpi rotulo="Compras" :valor="$totais->quantidade" />
        <x-ui.kpi rotulo="Litros" :valor="\App\Support\Numero::formatar($totais->litros, 0).' L'" />
        <x-ui.kpi rotulo="Valor gasto" :valor="'R$ '.\App\Support\Numero::formatar($totais->valor)" tom="aco" />
    </div>

    <x-ui.card :flush="true" wire:loading.class="opacity-70" wire:target="busca,veiculo,de,ate,ordenar,limparFiltros">
        @if ($compras->isEmpty())
            <x-ui.vazio icone="droplet" titulo="Nenhuma compra de ARLA encontrada" :filtrado="$this->temFiltros" dica="O ARLA também é lançado junto do abastecimento quando vem na mesma nota." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="tabela">
                    <thead>
                        <tr>
                            <x-ui.th-ordenavel coluna="data_compra" :atual="$ordenarPor" :direcao="$direcao" :padrao="true">Data</x-ui.th-ordenavel>
                            <th scope="col">Veículo / motorista</th>
                            <th scope="col">Posto</th>
                            <x-ui.th-ordenavel coluna="litros" :atual="$ordenarPor" :direcao="$direcao" class="text-right">Quantidade</x-ui.th-ordenavel>
                            <x-ui.th-ordenavel coluna="valor_total" :atual="$ordenarPor" :direcao="$direcao" class="text-right">Valor</x-ui.th-ordenavel>
                            <th scope="col" class="text-right"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($compras as $c)
                            <tr wire:key="arla-{{ $c->id }}">
                                <td class="whitespace-nowrap font-medium text-tinta">{{ $c->data_compra->format('d/m/Y') }}</td>
                                <td class="text-gray-600"><x-ui.placa :valor="$c->veiculo->placa_formatada" /><span class="mt-1 block text-xs">{{ $c->motorista->nome }}</span></td>
                                <td class="text-gray-600">{{ $c->posto?->nome ?? '—' }}</td>
                                <td class="text-right whitespace-nowrap">
                                    {{ \App\Support\Numero::formatar($c->quantidade, $c->unidade === 'L' ? 3 : 0) }} {{ $c->unidade === 'L' ? 'L' : 'galão(ões)' }}
                                    <span class="block text-xs text-gray-500">{{ \App\Support\Numero::formatar($c->litros, 0) }} L · R$ {{ \App\Support\Numero::formatar($c->valor_unitario) }}/{{ $c->unidade === 'L' ? 'L' : 'UN' }}</span>
                                </td>
                                <td class="text-right font-medium whitespace-nowrap">R$ {{ \App\Support\Numero::formatar($c->valor_total) }}</td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($c->foto_nota)
                                        <a href="{{ route('notas-fiscais.arla', $c) }}" target="_blank" rel="noopener" class="btn btn-link"><x-ui.icon name="eye" class="size-4" /> Ver NF</a>
                                    @endif
                                    @can('update', $c)
                                        <a href="{{ route('arla.edit', $c) }}" wire:navigate class="btn btn-link"><x-ui.icon name="pencil" class="size-4" /> Editar</a>
                                    @endcan
                                    @can('delete', $c)
                                        <button type="button" wire:click="excluir({{ $c->id }})" wire:confirm="Excluir esta compra de ARLA?" class="btn btn-link text-red-700 hover:bg-red-50">Excluir</button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-borda md:hidden">
                @foreach ($compras as $c)
                    <li wire:key="arla-card-{{ $c->id }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="flex flex-wrap items-center gap-2 font-semibold text-tinta"><x-ui.placa :valor="$c->veiculo->placa_formatada" /> {{ $c->data_compra->format('d/m/Y') }}</p>
                                <p class="text-sm text-gray-500">{{ $c->motorista->nome }}{{ $c->posto ? ' · '.$c->posto->nome : '' }}</p>
                            </div>
                            <span class="text-base font-semibold text-tinta">R$ {{ \App\Support\Numero::formatar($c->valor_total) }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                            <x-ui.badge>{{ \App\Support\Numero::formatar($c->litros, 0) }} L</x-ui.badge>
                            <div class="ml-auto flex flex-wrap gap-2">
                                @if ($c->foto_nota)<a href="{{ route('notas-fiscais.arla', $c) }}" target="_blank" rel="noopener" class="btn btn-secundario">Ver NF</a>@endif
                                @can('update', $c)<a href="{{ route('arla.edit', $c) }}" wire:navigate class="btn btn-secundario">Editar</a>@endcan
                                @can('delete', $c)<button type="button" wire:click="excluir({{ $c->id }})" wire:confirm="Excluir esta compra de ARLA?" class="btn btn-perigo">Excluir</button>@endcan
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($compras->hasPages())
                <div class="border-t border-borda px-4 py-3">{{ $compras->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</div>
