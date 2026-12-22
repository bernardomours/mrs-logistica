<div class="max-w-3xl">
    <x-ui.page-header title="Meu perfil" />

    <div class="painel divide-y divide-borda">
        {{-- Nome --}}
        <form wire:submit="salvarNome" novalidate class="grid gap-4 p-5 sm:grid-cols-[12rem_1fr] sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-tinta">Nome</h2>
            </div>
            <div class="space-y-3">
                <x-ui.field label="Nome completo" name="nome">
                    <input type="text" wire:model="nome" maxlength="150" autocomplete="name" @class(['campo', 'campo-erro' => $errors->has('nome')])>
                </x-ui.field>
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primario w-full sm:w-auto" wire:loading.attr="disabled" wire:target="salvarNome">Salvar nome</button>
                </div>
            </div>
        </form>

        {{-- Senha --}}
        <form wire:submit="salvarSenha" novalidate class="grid gap-4 p-5 sm:grid-cols-[12rem_1fr] sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-tinta">Senha</h2>
                <p class="mt-1 text-xs text-gray-500">Mínimo de 8 caracteres, com letras e números.</p>
            </div>
            <div class="space-y-4">
                <x-ui.field label="Senha atual" name="senha_atual">
                    <x-ui.input-senha wire:model="senha_atual" autocomplete="current-password" :erro="$errors->has('senha_atual')" />
                </x-ui.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Nova senha" name="nova_senha">
                        <x-ui.input-senha wire:model="nova_senha" autocomplete="new-password" :erro="$errors->has('nova_senha')" />
                    </x-ui.field>
                    <x-ui.field label="Confirmar nova senha" name="nova_senha_confirmation">
                        <x-ui.input-senha wire:model="nova_senha_confirmation" autocomplete="new-password" />
                    </x-ui.field>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primario w-full sm:w-auto" wire:loading.attr="disabled" wire:target="salvarSenha">Alterar senha</button>
                </div>
            </div>
        </form>

        {{-- Acesso (somente leitura) --}}
        <div class="grid gap-4 p-5 sm:grid-cols-[12rem_1fr] sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-tinta">Acesso</h2>
                <p class="mt-1 text-xs text-gray-500">Alterado somente pelo administrador.</p>
            </div>
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="rotulo">Filial</dt>
                    <dd class="flex min-h-11 items-center gap-2 border border-borda bg-fundo px-3 text-sm text-gray-600 sm:min-h-10">
                        <x-ui.icon name="lock" class="size-4 shrink-0 text-gray-400" /> {{ $filial }}
                    </dd>
                </div>
                <div>
                    <dt class="rotulo">Perfil de acesso</dt>
                    <dd class="flex min-h-11 items-center gap-2 border border-borda bg-fundo px-3 text-sm text-gray-600 sm:min-h-10">
                        <x-ui.icon name="lock" class="size-4 shrink-0 text-gray-400" /> {{ $perfil }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    <p class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm">
        <a href="{{ route('termos') }}" class="inline-flex min-h-11 items-center font-semibold text-roxo-700 hover:underline">Termos e condições</a>
        <a href="{{ route('privacidade') }}" class="inline-flex min-h-11 items-center font-semibold text-roxo-700 hover:underline">Política de privacidade</a>
    </p>
</div>
