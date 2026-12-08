<div>
    <x-ui.page-header eyebrow="MRS / Cadastros / Tarifas de rota" title="Importar tarifas" subtitle="Crie e atualize várias tarifas de uma vez a partir de uma planilha ou de uma foto da tabela.">
        <x-slot:actions>
            <a href="{{ route('tarifas.index') }}" wire:navigate class="btn btn-secundario">Voltar às tarifas</a>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert class="mb-6">
        <p class="font-medium">Como funciona</p>
        <ul class="mt-1 list-inside list-disc space-y-0.5 text-gray-600">
            <li>Pode enviar a <strong>tabela de fretes</strong> como ela é: o sistema lê as colunas <strong>Local de coleta</strong>, <strong>Local de entrega</strong> e <strong>Valor</strong> (mantenha o cabeçalho) e ignora as demais.</li>
            <li>Nessa tabela, <strong>Porto de Natal</strong> entra como <strong>Natal</strong>, <strong>Cross Docking</strong> como <strong>Fortaleza</strong> e a palavra “Filial” sai do nome da coleta.</li>
            <li>Também vale a planilha simples: coluna <strong>A</strong> = origem, <strong>B</strong> = destino e <strong>C</strong> = valor.</li>
            <li>Sem a planilha, envie uma <strong>foto da tabela</strong>: o sistema lê a imagem e mostra o que entendeu para você conferir.</li>
            <li>Rota sem tarifa vigente é <strong>criada</strong>; se o valor mudou, a tarifa antiga é encerrada na véspera e uma <strong>nova</strong> começa na data de vigência (o histórico fica guardado); se o valor é o mesmo, <strong>nada muda</strong> — pode reenviar o mesmo arquivo com segurança.</li>
            <li>Origens e destinos que ainda não existem são <strong>cadastrados automaticamente</strong>.</li>
        </ul>
        <p class="mt-2"><a href="{{ route('tarifas.modelo') }}" class="font-medium text-roxo-700 underline">Baixar planilha-modelo</a></p>
    </x-ui.alert>

    @php($campoDeArquivo = 'block w-full rounded-lg border border-borda bg-white text-sm file:mr-4 file:border-0 file:bg-roxo-50 file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-roxo-700 hover:file:bg-roxo-100 disabled:opacity-60')

    <x-ui.card title="1. Envie a tabela" description="Uma planilha ou, se não tiver a planilha na hora, uma foto da tabela.">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-ui.field label="Planilha" name="arquivo" hint="Arquivos .xlsx, .xls ou .csv de até 5 MB." class="sm:col-span-2">
                <input type="file" wire:model="arquivo" wire:key="arquivo-{{ $versaoDosCampos }}" accept=".xlsx,.xls,.csv" class="{{ $campoDeArquivo }}">
                <div wire:loading wire:target="arquivo" class="mt-1 text-xs text-gray-500">Enviando arquivo…</div>
            </x-ui.field>

            <x-ui.field label="Ou foto da tabela" name="foto" class="sm:col-span-2"
                        :hint="$leituraPorFotoDisponivel
                            ? 'Foto ou print em JPG, PNG ou WEBP, até 10 MB. A imagem é enviada à Anthropic (Claude) para ser lida.'
                            : 'A leitura por foto ainda não está ligada: falta a chave ANTHROPIC_API_KEY no arquivo .env do servidor.'">
                <input type="file" wire:model="foto" wire:key="foto-{{ $versaoDosCampos }}" accept="image/jpeg,image/png,image/webp"
                       class="{{ $campoDeArquivo }}" @disabled(! $leituraPorFotoDisponivel)>
                <div wire:loading wire:target="foto" class="mt-1 text-xs text-gray-500">Enviando foto…</div>
            </x-ui.field>

            <x-ui.field label="Vigente a partir de" name="vigencia_inicio" :required="true" hint="Data em que os valores novos passam a valer.">
                <input type="date" wire:model.live="vigencia_inicio" @class(['campo', 'campo-erro' => $errors->has('vigencia_inicio')])>
            </x-ui.field>

            <label class="flex items-start gap-2 text-sm text-tinta sm:col-span-2">
                <input type="checkbox" wire:model.live="encerrar_ausentes" class="mt-0.5 size-4 rounded border-borda text-roxo-600 focus:ring-roxo-200">
                <span>Encerrar as tarifas vigentes que <strong>não estão</strong> na planilha
                    <span class="block text-xs text-gray-500">Use quando a planilha é a lista completa e atual. Elas deixam de valer na véspera da data acima; nada é apagado.</span>
                </span>
            </label>
        </div>

        @php($lerAFoto = $foto && ! $planilhaDaFoto)

        @if ($lendo)
            <div wire:poll.3s="verificarLeitura" role="status" class="mt-6 rounded-xl border border-borda bg-roxo-50 p-4 text-sm text-roxo-700">
                <p class="font-medium">Lendo a foto…</p>
                <p class="mt-1 text-xs">Pode levar alguns minutos. Deixe esta página aberta: o resultado aparece sozinho.</p>
            </div>
        @endif

        <div class="mt-6 flex justify-end gap-3">
            @if ($lendo)
                <button type="button" wire:click="cancelar" wire:key="botao-cancelar-leitura" class="btn btn-secundario">Cancelar leitura</button>
            @else
                <button type="button" wire:click="{{ $lerAFoto ? 'lerFoto' : 'analisar' }}" wire:key="botao-{{ $lerAFoto ? 'foto' : 'planilha' }}"
                        class="btn btn-primario" wire:loading.attr="disabled" wire:target="analisar,lerFoto,arquivo,foto">
                    <span wire:loading.remove wire:target="analisar,lerFoto">{{ $lerAFoto ? 'Ler foto' : 'Analisar planilha' }}</span>
                    <span wire:loading wire:target="analisar">Analisando…</span>
                    <span wire:loading wire:target="lerFoto">Enviando…</span>
                </button>
            @endif
        </div>
    </x-ui.card>

    @if ($analise)
        @php($r = ($analise['resumo'] ?? []) + ['criar' => 0, 'atualizar' => 0, 'sem_alteracao' => 0, 'repetida' => 0, 'erro' => 0, 'locais_novos' => 0, 'a_encerrar' => 0])

        @if ($planilhaDaFoto)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-medium">Lido da foto por inteligência artificial: compare cada valor com a imagem antes de confirmar.</p>
                <p class="mt-1 text-xs">Antes de encerrar as tarifas ausentes, confira se a foto mostra a tabela inteira.</p>

                @if ($observacoes)
                    <ul class="mt-2 list-inside list-disc text-xs">
                        @foreach ($observacoes as $indice => $observacao)
                            <li wire:key="observacao-{{ $indice }}">{{ $observacao }}</li>
                        @endforeach
                    </ul>
                @endif

                <button type="button" wire:click="baixarPlanilhaDaFoto" class="mt-3 min-h-11 font-medium underline">
                    Baixar a planilha lida (para corrigir e enviar de novo)
                </button>

                @if ($foto?->isPreviewable())
                    <details class="mt-1">
                        <summary class="min-h-11 cursor-pointer py-3 font-medium">Ver a foto enviada</summary>
                        <img src="{{ $foto->temporaryUrl() }}" alt="Foto da tabela de fretes enviada" class="mt-1 max-w-full rounded-lg border border-amber-200">
                    </details>
                @endif
            </div>
        @endif

        <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-6">
            @foreach ([
                ['Novas', $r['criar'], 'text-emerald-700'],
                ['Atualizadas', $r['atualizar'], 'text-roxo-700'],
                ['Sem alteração', $r['sem_alteracao'], 'text-gray-600'],
                ['Com erro', $r['erro'], $r['erro'] ? 'text-red-700' : 'text-gray-400'],
                ['Locais novos', $r['locais_novos'], 'text-gray-600'],
                ['A encerrar', $r['a_encerrar'], $r['a_encerrar'] ? 'text-amber-700' : 'text-gray-400'],
            ] as [$rotulo, $valor, $cor])
                <div class="rounded-2xl border border-borda bg-white p-4 shadow-cartao">
                    <p class="text-xs font-medium text-gray-500">{{ $rotulo }}</p>
                    <p class="mt-2 text-2xl font-semibold {{ $cor }}">{{ $valor }}</p>
                </div>
            @endforeach
        </div>

        @if ($r['repetida'])
            <p class="mt-3 text-sm text-gray-500">{{ $r['repetida'] }} linha(s) repetem uma rota com o mesmo valor e contam uma vez só.</p>
        @endif

        <x-ui.card title="2. Confira antes de importar" description="Nada foi gravado ainda. Linhas com erro serão ignoradas." class="mt-6" :flush="false">
            <x-slot:actions>
                <select wire:model.live="mostrar" class="campo !w-auto" aria-label="Filtrar linhas">
                    <option value="mudancas">Só o que muda</option>
                    <option value="erros">Só erros</option>
                    <option value="todas">Todas as linhas</option>
                </select>
            </x-slot:actions>

            @if ($linhasVisiveis->isEmpty())
                <p class="py-6 text-center text-sm text-gray-500">Nenhuma linha neste filtro.</p>
            @else
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="tabela">
                        <thead>
                            <tr>
                                <th scope="col">Linha</th>
                                <th scope="col">Rota</th>
                                <th scope="col" class="text-right">Valor</th>
                                <th scope="col">Resultado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($linhasVisiveis as $linha)
                                <tr wire:key="linha-{{ $linha['linha'] }}">
                                    <td class="text-gray-500">{{ $linha['linha'] }}</td>
                                    <td class="font-medium text-tinta">
                                        {{ $linha['origem'] ?: '—' }} <span class="text-gray-400">→</span> {{ $linha['destino'] ?: '—' }}
                                        @if ($linha['locais_novos'])
                                            <span class="block text-xs font-normal text-amber-700">Cadastrar: {{ implode(', ', $linha['locais_novos']) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        @if ($linha['valor'])
                                            @if ($linha['valor_atual'] !== null && $linha['acao'] === 'atualizar')
                                                <span class="text-gray-400 line-through">{{ \App\Support\Numero::formatar($linha['valor_atual']) }}</span>
                                            @endif
                                            R$ {{ \App\Support\Numero::formatar($linha['valor']) }}
                                        @else
                                            {{ $linha['valor_original'] ?: '—' }}
                                        @endif
                                    </td>
                                    <td>
                                        @switch($linha['acao'])
                                            @case('criar') <x-ui.badge tipo="sucesso">Nova</x-ui.badge> @break
                                            @case('atualizar') <x-ui.badge tipo="destaque">Atualizar</x-ui.badge> @break
                                            @case('sem_alteracao') <x-ui.badge>Sem alteração</x-ui.badge> @break
                                            @case('repetida') <x-ui.badge>Repetida</x-ui.badge> @break
                                            @default <x-ui.badge tipo="erro">Erro</x-ui.badge> <span class="ml-1 text-xs text-red-700">{{ $linha['mensagem'] }}</span>
                                        @endswitch
                                        @if ($linha['acao'] !== 'erro' && $linha['mensagem'])
                                            <span class="block text-xs text-amber-700">{{ $linha['mensagem'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($linhasOcultas > 0)
                    <p class="mt-3 text-xs text-gray-500">Mostrando as primeiras 300 linhas; mais {{ $linhasOcultas }} não exibidas (todas são importadas).</p>
                @endif
            @endif

            @if ($analise['ausentes'])
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-medium">{{ count($analise['ausentes']) }} tarifa(s) vigente(s) fora da planilha serão encerradas:</p>
                    <ul class="mt-1 list-inside list-disc text-xs">
                        @foreach (array_slice($analise['ausentes'], 0, 15) as $ausente)
                            <li>{{ $ausente['rota'] }}</li>
                        @endforeach
                        @if (count($analise['ausentes']) > 15)<li>… e mais {{ count($analise['ausentes']) - 15 }}</li>@endif
                    </ul>
                </div>
            @endif
        </x-ui.card>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" wire:click="cancelar" class="btn btn-secundario">Cancelar</button>
            <button type="button" wire:click="confirmar" wire:confirm="{{ $planilhaDaFoto ? 'Conferiu os valores com a foto? Importar agora?' : 'Importar a planilha agora?' }}" class="btn btn-primario"
                    wire:loading.attr="disabled" wire:target="confirmar" @disabled($this->totalDeMudancas() === 0)>
                <span wire:loading.remove wire:target="confirmar">Confirmar importação</span>
                <span wire:loading wire:target="confirmar">Importando…</span>
            </button>
        </div>
    @endif
</div>
