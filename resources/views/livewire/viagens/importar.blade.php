<div>
    <x-ui.page-header title="Importar viagens" subtitle="Contratos de transporte da Repom em PDF. O frete gravado é o valor líquido.">
        <x-slot:actions>
            <a href="{{ route('viagens.index') }}" wire:navigate class="btn btn-secundario">Voltar às viagens</a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert class="mb-6">
        <ul class="list-inside list-disc space-y-0.5">
            <li>Motorista pelo CPF do contrato; data = data de emissão; frete = valor líquido.</li>
            <li>Rota sugerida pela tarifa vigente de mesmo valor. Confira antes de gravar.</li>
            <li>Viagem já lançada pelo motorista na data é atualizada, não duplicada.</li>
            <li>Viagens gravadas entram como concluídas. Contrato já importado é ignorado.</li>
        </ul>
    </x-ui.alert>

    <x-ui.card title="1. Contratos">
        <x-ui.field label="Arquivos PDF" name="arquivos" hint="Até 100 arquivos de até 5 MB cada.">
            <input type="file" wire:model="arquivos" wire:key="arquivos-{{ $versaoDoCampo }}" accept=".pdf,application/pdf" multiple
                   class="block w-full border border-borda bg-white text-sm file:mr-4 file:min-h-11 file:border-0 file:bg-roxo-50 file:px-4 file:text-sm file:font-medium file:text-roxo-700 hover:file:bg-roxo-100">
            <div wire:loading wire:target="arquivos" class="mt-1 text-xs text-gray-500">Enviando arquivos…</div>
        </x-ui.field>
        @error('arquivos.*')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror

        <div class="mt-6 flex justify-end">
            <button type="button" wire:click="analisar" class="btn btn-primario" wire:loading.attr="disabled" wire:target="analisar,arquivos">
                <span wire:loading.remove wire:target="analisar">Ler contratos</span>
                <span wire:loading wire:target="analisar">Lendo…</span>
            </button>
        </div>
    </x-ui.card>

    @if ($resultado)
        <div class="painel mt-6 p-4 text-sm" role="status">
            <p class="font-medium text-tinta">Última importação: {{ $resultado['criadas'] }} criada(s), {{ $resultado['atualizadas'] }} atualizada(s).</p>
            @if ($resultado['erros'])
                <ul class="mt-2 list-inside list-disc text-red-700">
                    @foreach ($resultado['erros'] as $indice => $erro)
                        <li wire:key="erro-{{ $indice }}">{{ $erro }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @if ($analise)
        @php($r = $analise['resumo'])

        <div class="mt-6 grid grid-cols-2 gap-px border border-borda bg-borda lg:grid-cols-5">
            @foreach ([
                ['Viagens novas', $r['nova'], 'text-emerald-700'],
                ['Atualizar existentes', $r['atualizar'], 'text-roxo-700'],
                ['Já importados', $r['ja_importado'], 'text-gray-600'],
                ['Repetidos', $r['repetido'], 'text-gray-600'],
                ['Com erro', $r['erro'], $r['erro'] ? 'text-red-700' : 'text-gray-400'],
            ] as [$rotulo, $valor, $cor])
                <div class="bg-white p-4 last:col-span-2 lg:last:col-span-1">
                    <p class="text-xs font-medium text-gray-500">{{ $rotulo }}</p>
                    <p class="numero mt-1 text-3xl {{ $cor }}">{{ $valor }}</p>
                </div>
            @endforeach
        </div>

        <x-ui.card title="2. Conferência" description="Nada foi gravado ainda." class="mt-6">
            <ul class="-mx-5 divide-y divide-borda sm:-mx-6">
                @foreach ($analise['linhas'] as $linha)
                    @php($chave = $linha['chave'])
                    @php($importavel = $linha['situacao'] === 'importar')
                    <li wire:key="linha-{{ $chave }}" @class(['grid gap-4 px-5 py-4 sm:px-6 lg:grid-cols-12', 'bg-gray-50' => ! $importavel])>
                        <div class="lg:col-span-4">
                            <div class="flex items-start gap-3">
                                @if ($importavel)
                                    <input type="checkbox" wire:model.live="escolhas.{{ $chave }}.incluir" aria-label="Incluir contrato {{ $linha['codigo'] }}"
                                           class="mt-1 size-5 border-borda text-roxo-600 focus:ring-roxo-200">
                                @endif
                                <div class="min-w-0">
                                    <p class="font-medium text-tinta">{{ $linha['motorista'] ?? $linha['motorista_contrato'] ?? $linha['arquivo'] }}</p>
                                    <p class="text-sm text-gray-500">
                                        @if ($linha['data']){{ \Carbon\Carbon::parse($linha['data'])->format('d/m/Y') }} · @endif
                                        {{ $linha['roteiro'] ?? $linha['arquivo'] }}
                                    </p>
                                    @if ($linha['codigo'])<p class="text-xs text-gray-400">Contrato {{ $linha['codigo'] }}@if ($linha['placa']) · {{ $linha['placa'] }}@endif</p>@endif
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-2 lg:text-right">
                            @if ($linha['valor_liquido'])
                                <p class="numero text-xl text-tinta">R$ {{ \App\Support\Numero::formatar($linha['valor_liquido']) }}</p>
                                @if ($linha['frete_inicial'])
                                    <p class="text-xs text-gray-500">Bruto R$ {{ \App\Support\Numero::formatar($linha['frete_inicial']) }}</p>
                                @endif
                            @endif
                        </div>

                        <div class="lg:col-span-6">
                            @if ($importavel)
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="sm:col-span-2">
                                        <span class="mb-1 block text-xs font-medium text-gray-500">Gravar como</span>
                                        <select wire:model.live="escolhas.{{ $chave }}.viagem" class="campo">
                                            <option value="nova">Nova viagem</option>
                                            @foreach ($linha['candidatas'] as $candidata)
                                                <option value="{{ $candidata['id'] }}">
                                                    Atualizar: {{ \Carbon\Carbon::parse($candidata['data'])->format('d/m') }} · {{ $candidata['rota'] }} · R$ {{ \App\Support\Numero::formatar($candidata['valor_frete']) }} ({{ $candidata['status'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label>
                                        <span class="mb-1 block text-xs font-medium text-gray-500">Origem</span>
                                        <select wire:model.live="escolhas.{{ $chave }}.origem" @class(['campo', 'campo-erro' => ($escolhas[$chave]['origem'] ?? '') === ''])>
                                            <option value="">Escolha</option>
                                            @foreach ($locais as $local)<option value="{{ $local->id }}">{{ $local->nome }}</option>@endforeach
                                        </select>
                                    </label>
                                    <label>
                                        <span class="mb-1 block text-xs font-medium text-gray-500">Destino</span>
                                        <select wire:model.live="escolhas.{{ $chave }}.destino" @class(['campo', 'campo-erro' => ($escolhas[$chave]['destino'] ?? '') === ''])>
                                            <option value="">Escolha</option>
                                            @foreach ($locais as $local)<option value="{{ $local->id }}">{{ $local->nome }}</option>@endforeach
                                        </select>
                                    </label>
                                </div>
                                @php($avisos = $linha['avisos'])
                                @if (($escolhas[$chave]['viagem'] ?? 'nova') === 'nova' && $linha['aviso_veiculo'])
                                    @php($avisos[] = $linha['aviso_veiculo'])
                                @endif
                                @foreach ($avisos as $indice => $aviso)
                                    <p wire:key="aviso-{{ $chave }}-{{ $indice }}" class="mt-2 text-xs text-amber-700">{{ $aviso }}</p>
                                @endforeach
                            @else
                                @switch($linha['situacao'])
                                    @case('ja_importado') <x-ui.badge>Já importado</x-ui.badge> @break
                                    @case('repetido') <x-ui.badge>Repetido</x-ui.badge> @break
                                    @default <x-ui.badge tipo="erro">Erro</x-ui.badge>
                                @endswitch
                                <p class="mt-1 text-sm {{ $linha['situacao'] === 'erro' ? 'text-red-700' : 'text-gray-500' }}">{{ $linha['mensagem'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" wire:click="cancelar" class="btn btn-secundario">Cancelar</button>
            <button type="button" wire:click="confirmar" wire:confirm="Gravar {{ $aGravar }} viagem(ns)?" class="btn btn-primario"
                    wire:loading.attr="disabled" wire:target="confirmar" @disabled($aGravar === 0)>
                <span wire:loading.remove wire:target="confirmar">Gravar {{ $aGravar }} viagem(ns)</span>
                <span wire:loading wire:target="confirmar">Gravando…</span>
            </button>
        </div>
    @endif
</div>
