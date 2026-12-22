<div>
    <x-ui.page-header title="Perfis de acesso" subtitle="Perfis fixos do sistema. Para atribuir um perfil, edite o usuário." />

    {{-- Os três perfis --}}
    <ul class="mb-8 grid gap-4 md:grid-cols-3">
        @foreach ($perfis as $perfil)
            <li wire:key="perfil-{{ $perfil['nome'] }}" class="flex flex-col rounded-sm border border-borda bg-white p-5">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-lg font-semibold text-tinta">{{ $perfil['rotulo'] }}</h2>
                    <span class="numero text-2xl leading-none font-semibold text-tinta">{{ $perfil['usuarios'] }}</span>
                </div>
                <p class="mt-1 text-sm text-gray-500">{{ $perfil['descricao'] }}</p>
                <p class="mt-auto pt-3 text-xs text-gray-500">{{ $perfil['usuarios'] === 1 ? 'usuário' : 'usuários' }}</p>
            </li>
        @endforeach
    </ul>

    <div class="mb-4 flex flex-wrap gap-x-6 gap-y-2 text-xs text-gray-600">
        <span class="inline-flex items-center gap-2"><span class="grid size-5 place-items-center bg-roxo-600 text-white"><x-ui.icon name="check" class="size-3.5" /></span> Permitido</span>
        <span class="inline-flex items-center gap-2"><span class="grid size-5 place-items-center border border-roxo-600 text-roxo-700"><x-ui.icon name="check" class="size-3.5" /></span> Filial com "Visualizar e editar"</span>
        <span class="inline-flex items-center gap-2"><span class="grid size-5 place-items-center text-gray-300">—</span> Sem acesso</span>
    </div>

    {{-- Matriz por área --}}
    <div class="painel">
        <table class="tabela hidden md:table">
            <thead>
                <tr>
                    <th scope="col" class="w-1/2">Permissão</th>
                    @foreach ($perfis as $perfil)
                        <th scope="col" class="text-center">{{ $perfil['rotulo'] }}</th>
                    @endforeach
                </tr>
            </thead>
            @foreach ($grupos as $grupo)
                <tbody wire:key="grupo-{{ $loop->index }}">
                    <tr class="hover:bg-transparent">
                        <th scope="rowgroup" colspan="4" class="border-b border-borda bg-fundo px-4 py-2 text-left text-xs font-semibold tracking-wide text-tinta">{{ $grupo['titulo'] }}</th>
                    </tr>
                    @foreach ($grupo['linhas'] as $linha)
                        <tr>
                            <td class="text-gray-700">{{ $linha['rotulo'] }}</td>
                            <td class="text-center">@include('livewire.papeis._marca', ['valor' => $linha['admin'] ? 'sim' : 'nao'])</td>
                            <td class="text-center">@include('livewire.papeis._marca', ['valor' => $linha['filial']])</td>
                            <td class="text-center">@include('livewire.papeis._marca', ['valor' => $linha['motorista'] ? 'sim' : 'nao'])</td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>

        {{-- Celular: uma lista por área --}}
        <div class="divide-y divide-borda md:hidden">
            @foreach ($grupos as $grupo)
                <section wire:key="grupo-m-{{ $loop->index }}">
                    <h3 class="bg-fundo px-4 py-2 text-xs font-semibold tracking-wide text-tinta">{{ $grupo['titulo'] }}</h3>
                    <ul class="divide-y divide-borda">
                        @foreach ($grupo['linhas'] as $linha)
                            <li class="space-y-2 px-4 py-3">
                                <p class="text-sm text-gray-700">{{ $linha['rotulo'] }}</p>
                                <div class="grid grid-cols-3 gap-2 text-[11px] font-semibold text-gray-500">
                                    @foreach (['admin' => $linha['admin'] ? 'sim' : 'nao', 'filial' => $linha['filial'], 'motorista' => $linha['motorista'] ? 'sim' : 'nao'] as $nome => $valor)
                                        <span class="flex items-center gap-1.5">@include('livewire.papeis._marca', ['valor' => $valor]) {{ \App\Support\PapeisDoSistema::rotulo($nome) }}</span>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</div>
