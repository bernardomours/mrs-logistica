@php use App\Support\Numero; @endphp

<div>
    @unless ($completo)
        <x-ui.page-header title="Visão geral" />
        <x-ui.alert>Use o menu para acessar as telas liberadas para o seu perfil.</x-ui.alert>
    @else
        {{-- Faixa de abertura: total das filiais no período --}}
        <section class="mb-6 rounded-sm bg-marinho-900 px-4 pt-6 pb-7 text-white sm:px-6 lg:px-8 lg:pt-8">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold sm:text-2xl">{{ $saudacao }}, {{ $primeiroNome }}</h1>
                    <p class="mt-1 text-sm text-marinho-200">Faturamento das filiais em {{ $periodoEscolhido->rotulo() }}@if ($parcial) (parcial)@endif</p>
                </div>
                <label class="block w-full sm:w-56">
                    <span class="mb-1.5 block text-xs font-semibold tracking-wide text-marinho-200">Período</span>
                    <select wire:model.live="periodo" class="campo border-marinho-700 bg-marinho-800 text-white focus:border-roxo-400 focus:ring-roxo-500/40">
                        @foreach ($atalhos as $chave => $rotulo)<option value="{{ $chave }}">{{ $rotulo }}</option>@endforeach
                    </select>
                </label>
            </div>

            <div class="mt-6 flex flex-wrap items-end gap-x-10 gap-y-3 border-t border-marinho-700 pt-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-marinho-300">Faturamento total</p>
                    <p class="numero mt-1 text-4xl leading-none font-semibold sm:text-5xl">R$ {{ Numero::formatar($total) }}</p>
                </div>
                <dl class="flex gap-8 pb-1 text-sm">
                    <div><dt class="text-xs text-marinho-300">Filiais</dt><dd class="numero text-2xl font-semibold">{{ $filiais->count() }}</dd></div>
                    <div><dt class="text-xs text-marinho-300">Viagens concluídas</dt><dd class="numero text-2xl font-semibold">{{ $totalViagens }}</dd></div>
                </dl>
            </div>
        </section>

        @include('livewire.dashboard._alertas')

        @if ($filiais->isEmpty())
            <div class="painel px-6 py-12 text-center">
                <p class="font-semibold text-tinta">Nenhuma filial ativa.</p>
                @can('filiais.criar')
                    <a href="{{ route('filiais.create') }}" wire:navigate class="btn btn-primario mt-4">Cadastrar filial</a>
                @endcan
            </div>
        @else
            <h2 class="mb-3 text-sm font-semibold tracking-wide text-gray-500">Filiais</h2>
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($filiais as $item)
                    <li wire:key="filial-{{ $item['filial']->id }}" class="overflow-hidden rounded-sm border border-borda bg-white transition-colors hover:border-roxo-300">
                        <a href="{{ route('dashboard.filial', ['filial' => $item['filial'], 'semana' => \App\Support\SemanaIso::deData($periodoEscolhido->fim->min(now()))->chave()]) }}" wire:navigate
                           class="group flex h-full flex-col p-5 transition-colors hover:bg-roxo-50/50 focus-visible:bg-roxo-50/50">
                            <div class="flex items-start justify-between gap-3">
                                <p class="min-w-0 truncate text-base font-semibold text-tinta">{{ $item['filial']->nome }}</p>
                                <span class="shrink-0 border border-borda px-1.5 py-0.5 text-[11px] font-semibold text-gray-500">{{ $item['filial']->codigo }}</span>
                            </div>
                            <p class="numero mt-4 text-[34px] leading-none font-semibold text-tinta">R$ {{ Numero::formatar($item['faturamento']) }}</p>
                            <div class="mt-4 h-1.5 bg-fundo" role="img" aria-label="{{ Numero::formatar($item['participacao'], 1) }}% do faturamento total">
                                <div class="h-full bg-roxo-600" style="width: {{ max(0, min(100, $item['participacao'])) }}%"></div>
                            </div>
                            <p class="mt-1.5 text-xs text-gray-500">{{ Numero::formatar($item['participacao'], 1) }}% do total</p>
                            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-borda pt-3 text-sm">
                                <div><dt class="text-xs text-gray-500">Viagens</dt><dd class="font-semibold text-tinta">{{ $item['viagens'] }}</dd></div>
                                <div><dt class="text-xs text-gray-500">Motoristas</dt><dd class="font-semibold text-tinta">{{ $item['motoristas'] }}</dd></div>
                            </dl>
                            <span class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-roxo-700 group-hover:underline">Abrir filial <x-ui.icon name="chevron-right" class="size-3.5" /></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endunless
</div>
