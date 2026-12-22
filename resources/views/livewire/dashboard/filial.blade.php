@php use App\Support\Numero; @endphp

<div>
    <section class="mb-6 rounded-sm bg-marinho-900 px-4 pt-6 pb-7 text-white sm:px-6 lg:px-8 lg:pt-8">
        @if ($voltarParaGeral)
            <a href="{{ route('dashboard') }}" wire:navigate class="mb-4 inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-marinho-200 hover:text-white">
                <x-ui.icon name="chevron-left" class="size-4" /> Todas as filiais
            </a>
        @endif

        <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <h1 class="text-xl font-semibold sm:text-2xl">{{ $filial->nome }}</h1>
                <p class="mt-1 text-sm text-marinho-200">{{ $semanaAtual->rotulo() }}@if ($ehSemanaAtual) (em andamento)@endif</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-[auto_1fr] lg:w-[34rem]">
                <div>
                    <span class="mb-1.5 block text-xs font-semibold tracking-wide text-marinho-200">Semana</span>
                    <div class="flex">
                        <button type="button" wire:click="irParaSemana('anterior')" class="grid min-h-11 w-11 place-items-center border border-marinho-700 bg-marinho-800 hover:bg-marinho-700" aria-label="Semana anterior">
                            <x-ui.icon name="chevron-left" class="size-4" />
                        </button>
                        <select wire:model.live="semana" class="campo -mx-px min-w-0 flex-1 border-marinho-700 bg-marinho-800 text-white sm:w-52" aria-label="Escolher semana">
                            @foreach ($opcoesDeSemana as $opcao)<option value="{{ $opcao->chave() }}">Sem. {{ $opcao->semana }}/{{ $opcao->ano }} ({{ $opcao->inicio->format('d/m') }} a {{ $opcao->fim->format('d/m') }})</option>@endforeach
                        </select>
                        <button type="button" wire:click="irParaSemana('proxima')" @disabled($ehSemanaAtual) class="grid min-h-11 w-11 place-items-center border border-marinho-700 bg-marinho-800 hover:bg-marinho-700 disabled:opacity-40" aria-label="Próxima semana">
                            <x-ui.icon name="chevron-right" class="size-4" />
                        </button>
                    </div>
                </div>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold tracking-wide text-marinho-200">Motorista</span>
                    <select wire:model.live="motorista" class="campo border-marinho-700 bg-marinho-800 text-white">
                        <option value="">Todos</option>
                        @foreach ($listaDeMotoristas as $opcao)<option value="{{ $opcao->id }}">{{ $opcao->nome }}</option>@endforeach
                    </select>
                </label>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-end gap-x-10 gap-y-3 border-t border-marinho-700 pt-5">
            <div>
                <p class="text-xs font-semibold tracking-wide text-marinho-300">Faturamento da semana</p>
                <p class="numero mt-1 text-4xl leading-none font-semibold sm:text-5xl">R$ {{ Numero::formatar($escolhido['faturamento'] ?? $total) }}</p>
            </div>
            <dl class="flex gap-8 pb-1">
                <div><dt class="text-xs text-marinho-300">Viagens concluídas</dt><dd class="numero text-2xl font-semibold">{{ $escolhido['viagens'] ?? $totalViagens }}</dd></div>
                <div><dt class="text-xs text-marinho-300">Aguardando conferência</dt><dd class="numero text-2xl font-semibold">{{ $escolhido['pendentes'] ?? $totalPendentes }}</dd></div>
            </dl>
        </div>
    </section>

    @if ($escolhido)
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold tracking-wide text-gray-500">Viagens de {{ $escolhido['motorista']->nome }}</h2>
            <button type="button" wire:click="$set('motorista', '')" class="btn btn-secundario">Ver todos</button>
        </div>

        @if ($viagens->isEmpty())
            <div class="painel px-6 py-10 text-center text-sm text-gray-500">Nenhuma viagem nesta semana.</div>
        @else
            <div class="painel">
                <table class="tabela hidden md:table">
                    <thead>
                        <tr>
                            <th scope="col">Data</th>
                            <th scope="col">Rota</th>
                            <th scope="col">Situação</th>
                            <th scope="col" class="text-right">Faturamento</th>
                            <th scope="col"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($viagens as $viagem)
                            <tr wire:key="viagem-{{ $viagem->id }}">
                                <td class="whitespace-nowrap">{{ $viagem->data_viagem->format('d/m/Y') }}</td>
                                <td>{{ $viagem->origem->nome }} <span class="text-gray-400">›</span> {{ $viagem->destino->nome }}</td>
                                <td><x-ui.badge :tipo="$viagem->status->tipoDeBadge()">{{ $viagem->status->rotulo() }}</x-ui.badge></td>
                                <td class="text-right font-semibold whitespace-nowrap">R$ {{ Numero::formatar($viagem->comissao_valor) }}</td>
                                <td class="text-right">
                                    @can('update', $viagem)
                                        <a href="{{ route('viagens.edit', $viagem) }}" wire:navigate class="btn btn-link">Editar</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <ul class="divide-y divide-borda md:hidden">
                    @foreach ($viagens as $viagem)
                        <li wire:key="viagem-m-{{ $viagem->id }}" class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <p class="font-semibold text-tinta">{{ $viagem->origem->nome }} <span class="text-gray-400">›</span> {{ $viagem->destino->nome }}</p>
                                <x-ui.badge :tipo="$viagem->status->tipoDeBadge()">{{ $viagem->status->rotulo() }}</x-ui.badge>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-500">{{ $viagem->data_viagem->format('d/m/Y') }}</span>
                                <span class="font-semibold">R$ {{ Numero::formatar($viagem->comissao_valor) }}</span>
                            </div>
                            @can('update', $viagem)
                                <a href="{{ route('viagens.edit', $viagem) }}" wire:navigate class="btn btn-secundario w-full">Editar</a>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @else
        <h2 class="mb-3 text-sm font-semibold tracking-wide text-gray-500">Motoristas</h2>

        @if ($motoristas->isEmpty())
            <div class="painel px-6 py-12 text-center text-sm text-gray-500">Nenhum motorista nesta filial.</div>
        @else
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($motoristas as $item)
                    <li wire:key="motorista-{{ $item['motorista']->id }}" class="overflow-hidden rounded-sm border border-borda bg-white transition-colors hover:border-roxo-300">
                        <button type="button" wire:click="filtrarMotorista({{ $item['motorista']->id }})"
                                class="group flex h-full w-full flex-col p-5 text-left transition-colors hover:bg-roxo-50/50">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 truncate text-base font-semibold text-tinta">{{ $item['motorista']->nome }}</p>
                                @unless ($item['motorista']->ativo)
                                    <x-ui.badge>Inativo</x-ui.badge>
                                @endunless
                            </div>
                            <p class="numero mt-4 text-[34px] leading-none font-semibold text-tinta">R$ {{ Numero::formatar($item['faturamento']) }}</p>
                            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-borda pt-3 text-sm">
                                <div><dt class="text-xs text-gray-500">Viagens</dt><dd class="font-semibold text-tinta">{{ $item['viagens'] }}</dd></div>
                                <div>
                                    <dt class="text-xs text-gray-500">Aguardando</dt>
                                    <dd @class(['font-semibold', 'text-amber-700' => $item['pendentes'] > 0, 'text-tinta' => $item['pendentes'] === 0])>{{ $item['pendentes'] }}</dd>
                                </div>
                            </dl>
                            <span class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-roxo-700 group-hover:underline">Ver viagens <x-ui.icon name="chevron-right" class="size-3.5" /></span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
