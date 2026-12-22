@php use App\Support\PapeisDoSistema; @endphp

<div>
    <x-ui.page-header title="Usuários">
        <x-slot:actions>
            @can('create', \App\Models\User::class)
                <a href="{{ route('usuarios.create') }}" wire:navigate class="btn btn-primario">
                    <x-ui.icon name="plus" class="size-4" /> Novo usuário
                </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Resumo --}}
    <dl class="mb-6 grid grid-cols-3 gap-3 sm:gap-4">
        <div class="min-w-0 rounded-sm border border-borda bg-white p-3 sm:p-5">
            <dt class="text-[11px] font-semibold break-words text-gray-500 sm:text-xs">Ativos</dt>
            <dd class="numero mt-1 text-2xl font-semibold text-tinta sm:text-3xl">{{ $resumo['ativos'] }}</dd>
        </div>
        <div class="min-w-0 rounded-sm border border-borda bg-white p-3 sm:p-5">
            <dt class="text-[11px] font-semibold break-words text-gray-500 sm:text-xs">Inativos</dt>
            <dd class="numero mt-1 text-2xl font-semibold text-tinta sm:text-3xl">{{ $resumo['inativos'] }}</dd>
        </div>
        <div class="min-w-0 rounded-sm border border-borda bg-white p-3 sm:p-5">
            <dt class="text-[11px] font-semibold break-words text-gray-500 sm:text-xs">Administradores</dt>
            <dd class="numero mt-1 text-2xl font-semibold text-tinta sm:text-3xl">{{ $resumo['administradores'] }}</dd>
        </div>
    </dl>

    {{-- Filiais --}}
    <section class="mb-6">
        <div class="mb-3 flex items-end justify-between gap-3">
            <h2 class="text-sm font-semibold tracking-wide text-gray-500">Filiais</h2>
            @if ($filial !== '')
                <button type="button" wire:click="$set('filial', '')" class="btn btn-link">Mostrar todas</button>
            @endif
        </div>

        @if ($painel->isEmpty())
            <div class="painel px-6 py-10 text-center text-sm text-gray-500">Nenhuma filial cadastrada.</div>
        @else
            <div class="painel">
                <table class="tabela hidden lg:table">
                    <thead>
                        <tr>
                            <th scope="col">Filial</th>
                            <th scope="col">Acesso da filial</th>
                            <th scope="col" class="text-right">Usuários ativos</th>
                            <th scope="col">Último acesso</th>
                            <th scope="col" class="text-right">Motoristas</th>
                            <th scope="col"><span class="sr-only">Filtrar</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($painel as $linha)
                            <tr wire:key="painel-{{ $linha['filial']->id }}" @class(['bg-roxo-50/60' => $filial === (string) $linha['filial']->id])>
                                <td>
                                    <p class="font-semibold text-tinta">{{ $linha['filial']->nome }}</p>
                                    <p class="text-xs text-gray-500">{{ $linha['filial']->codigo }}@unless ($linha['filial']->ativo) (inativa)@endunless</p>
                                </td>
                                <td>
                                    <x-ui.badge :tipo="$linha['filial']->acesso_responsavel->podeEditar() ? 'destaque' : 'neutro'">{{ $linha['filial']->acesso_responsavel->rotulo() }}</x-ui.badge>
                                </td>
                                <td class="text-right">
                                    <span class="font-semibold text-tinta">{{ $linha['usuarios_ativos'] }}</span>
                                    @if ($linha['usuarios_inativos'] > 0)<span class="text-xs text-gray-500"> / {{ $linha['usuarios_inativos'] }} inativo(s)</span>@endif
                                </td>
                                <td class="whitespace-nowrap text-gray-600">{{ $linha['ultimo_acesso']?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                                <td class="text-right">
                                    <span class="font-semibold text-tinta">{{ $linha['motoristas'] }}</span>
                                    <span class="text-xs text-gray-500"> / {{ $linha['motoristas_portal'] }} com portal</span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <button type="button" wire:click="filtrarFilial({{ $linha['filial']->id }})" class="btn btn-link">
                                        {{ $filial === (string) $linha['filial']->id ? 'Ver todos' : 'Ver usuários' }}
                                    </button>
                                    @can('update', $linha['filial'])
                                        <a href="{{ route('filiais.edit', $linha['filial']) }}" wire:navigate class="btn btn-link">Editar filial</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <ul class="divide-y divide-borda lg:hidden">
                    @foreach ($painel as $linha)
                        <li wire:key="painel-m-{{ $linha['filial']->id }}" @class(['space-y-3 p-4', 'bg-roxo-50/60' => $filial === (string) $linha['filial']->id])>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-tinta">{{ $linha['filial']->nome }}</p>
                                    <p class="text-xs text-gray-500">{{ $linha['filial']->codigo }}@unless ($linha['filial']->ativo) (inativa)@endunless</p>
                                </div>
                                <x-ui.badge :tipo="$linha['filial']->acesso_responsavel->podeEditar() ? 'destaque' : 'neutro'">{{ $linha['filial']->acesso_responsavel->rotulo() }}</x-ui.badge>
                            </div>
                            <dl class="grid grid-cols-3 gap-2 text-sm">
                                <div><dt class="text-xs text-gray-500">Usuários</dt><dd class="font-semibold">{{ $linha['usuarios_ativos'] }}</dd></div>
                                <div><dt class="text-xs text-gray-500">Motoristas</dt><dd class="font-semibold">{{ $linha['motoristas'] }}</dd></div>
                                <div><dt class="text-xs text-gray-500">Último acesso</dt><dd class="font-semibold">{{ $linha['ultimo_acesso']?->format('d/m/Y') ?? 'Nunca' }}</dd></div>
                            </dl>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" wire:click="filtrarFilial({{ $linha['filial']->id }})" class="btn btn-secundario">
                                    {{ $filial === (string) $linha['filial']->id ? 'Ver todos' : 'Ver usuários' }}
                                </button>
                                @can('update', $linha['filial'])
                                    <a href="{{ route('filiais.edit', $linha['filial']) }}" wire:navigate class="btn btn-secundario">Editar filial</a>
                                @endcan
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    {{-- Usuários --}}
    <h2 class="mb-3 text-sm font-semibold tracking-wide text-gray-500">
        @php($escolhida = $filial !== '' ? $painel->first(fn ($l) => (string) $l['filial']->id === $filial) : null)
        {{ $escolhida ? 'Usuários de '.$escolhida['filial']->nome : 'Usuários' }}
    </h2>

    <div class="painel mb-px grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_auto] lg:items-end">
        <x-ui.field label="Busca" name="busca">
            <input type="search" wire:model.live.debounce.300ms="busca" placeholder="Nome, e-mail ou CPF" class="campo">
        </x-ui.field>

        <x-ui.field label="Perfil" name="papel">
            <select wire:model.live="papel" class="campo">
                <option value="">Todos</option>
                @foreach ($papeis as $opcao)
                    <option value="{{ $opcao->name }}">{{ PapeisDoSistema::rotulo($opcao->name) }}</option>
                @endforeach
            </select>
        </x-ui.field>

        <x-ui.field label="Situação" name="status">
            <select wire:model.live="status" class="campo">
                <option value="todos">Todos</option>
                <option value="ativos">Ativos</option>
                <option value="inativos">Inativos</option>
            </select>
        </x-ui.field>

        <button type="button" wire:click="limparFiltros" @disabled(! $this->temFiltros) class="btn btn-secundario">Limpar filtros</button>
    </div>

    <x-ui.card :flush="true" wire:loading.class="opacity-70" wire:target="busca,status,papel,filial,filtrarFilial,ordenar,limparFiltros">
        @if ($usuarios->isEmpty())
            <x-ui.vazio icone="user-cog" titulo="Nenhum usuário encontrado" :filtrado="$this->temFiltros" dica="Cadastre o primeiro usuário da equipe." />
        @else
            <div class="hidden overflow-x-auto xl:block">
                <table class="tabela">
                    <thead>
                        <tr>
                            <x-ui.th-ordenavel coluna="name" :atual="$ordenarPor" :direcao="$direcao" :padrao="true">Usuário</x-ui.th-ordenavel>
                            <th scope="col">Perfil</th>
                            <th scope="col">Filiais</th>
                            <x-ui.th-ordenavel coluna="ultimo_login_at" :atual="$ordenarPor" :direcao="$direcao">Último acesso</x-ui.th-ordenavel>
                            <x-ui.th-ordenavel coluna="ativo" :atual="$ordenarPor" :direcao="$direcao">Situação</x-ui.th-ordenavel>
                            <th scope="col" class="text-right"><span class="sr-only">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($usuarios as $usuario)
                            @php($nomesDasFiliais = $usuario->filiais->pluck('codigo')->implode(', '))
                            <tr wire:key="usuario-{{ $usuario->id }}">
                                <td>
                                    <p class="font-medium text-tinta">{{ $usuario->name }}@if ($usuario->is(auth()->user())) <x-ui.badge tipo="destaque">Você</x-ui.badge>@endif</p>
                                    <p class="text-xs text-gray-500">{{ $usuario->email }}</p>
                                </td>
                                <td><x-ui.badge tipo="destaque">{{ PapeisDoSistema::rotulo($usuario->perfil()) }}</x-ui.badge></td>
                                <td class="text-gray-600">{{ $usuario->veTodasAsFiliais() ? 'Todas' : ($nomesDasFiliais ?: '—') }}</td>
                                <td class="whitespace-nowrap text-gray-600">{{ $usuario->ultimo_login_at?->format('d/m/Y H:i') ?? 'Nunca entrou' }}</td>
                                <td><x-ui.badge :tipo="$usuario->ativo ? 'sucesso' : 'neutro'">{{ $usuario->ativo ? 'Ativo' : 'Inativo' }}</x-ui.badge></td>
                                <td class="text-right whitespace-nowrap">
                                    <x-ui.acoes-linha :editar="route('usuarios.edit', $usuario)" :pode-editar="auth()->user()->can('update', $usuario)"
                                        :pode-desativar="auth()->user()->can('desativar', $usuario)" :ativo="$usuario->ativo" :id="$usuario->id" :nome="'o usuário '.$usuario->name" />
                                    @can('delete', $usuario)
                                        <button type="button" wire:click="excluir({{ $usuario->id }})"
                                                wire:confirm="Excluir o usuário {{ $usuario->name }}? Isso não pode ser desfeito."
                                                class="btn btn-link text-red-700 hover:bg-red-50">
                                            <x-ui.icon name="trash" class="size-4" /> Excluir
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-borda xl:hidden">
                @foreach ($usuarios as $usuario)
                    <li wire:key="usuario-card-{{ $usuario->id }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-tinta">{{ $usuario->name }}@if ($usuario->is(auth()->user())) <x-ui.badge tipo="destaque">Você</x-ui.badge>@endif</p>
                                <p class="truncate text-sm text-gray-500">{{ $usuario->email }}</p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ PapeisDoSistema::rotulo($usuario->perfil()) }}<br>
                                    {{ $usuario->veTodasAsFiliais() ? 'Todas as filiais' : ($usuario->filiais->pluck('codigo')->implode(', ') ?: 'Sem filial') }}
                                </p>
                            </div>
                            <x-ui.badge :tipo="$usuario->ativo ? 'sucesso' : 'neutro'">{{ $usuario->ativo ? 'Ativo' : 'Inativo' }}</x-ui.badge>
                        </div>
                        <div class="flex flex-wrap justify-end gap-2">
                            <x-ui.acoes-linha :compacto="true" :editar="route('usuarios.edit', $usuario)" :pode-editar="auth()->user()->can('update', $usuario)"
                                :pode-desativar="auth()->user()->can('desativar', $usuario)" :ativo="$usuario->ativo" :id="$usuario->id" :nome="'o usuário '.$usuario->name" />
                            @can('delete', $usuario)
                                <button type="button" wire:click="excluir({{ $usuario->id }})"
                                        wire:confirm="Excluir o usuário {{ $usuario->name }}? Isso não pode ser desfeito."
                                        class="btn btn-perigo">Excluir</button>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($usuarios->hasPages())
                <div class="border-t border-borda px-4 py-3">{{ $usuarios->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</div>
