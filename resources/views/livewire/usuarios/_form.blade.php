{{-- Campos compartilhados entre Create e Edit. Espera $this->form (UsuarioForm), $papeis, $filiais, $filialDoUsuario e $editando. --}}
{{-- Só quem NÃO é administrador fica travado no próprio papel/situação; administrador pode tudo (a trava do último admin é no servidor). --}}
@php($ehOProprio = $editando && $form->usuario->is(auth()->user()) && ! auth()->user()->hasRole(\App\Support\PapeisDoSistema::ADMIN))

<div class="grid gap-5 sm:grid-cols-2">
    <x-ui.field label="Nome" name="form.name" :required="true">
        <input type="text" wire:model="form.name" maxlength="150" autofocus @class(['campo', 'campo-erro' => $errors->has('form.name')])>
    </x-ui.field>

    <x-ui.field label="E-mail (login)" name="form.email" :required="true">
        <input type="email" wire:model="form.email" maxlength="150" autocomplete="off" @class(['campo', 'campo-erro' => $errors->has('form.email')])>
    </x-ui.field>

    <x-ui.field label="CPF" name="form.cpf" hint="Opcional.">
        <input type="text" wire:model="form.cpf" inputmode="numeric" maxlength="14" @class(['campo', 'campo-erro' => $errors->has('form.cpf')])>
    </x-ui.field>
    <x-ui.field label="Perfil de acesso" name="form.papel" :required="true"
                :hint="$ehOProprio ? 'Você não pode alterar o seu próprio perfil.' : null">
        <select wire:model.live="form.papel" @disabled($ehOProprio) @class(['campo', 'campo-erro' => $errors->has('form.papel')])>
            <option value="">Selecione</option>
            @foreach ($papeis as $opcao)
                <option value="{{ $opcao->name }}">{{ \App\Support\PapeisDoSistema::rotulo($opcao->name) }}</option>
            @endforeach
            @if ($editando && $form->papel !== '' && ! $papeis->contains('name', $form->papel))
                <option value="{{ $form->papel }}">{{ \App\Support\PapeisDoSistema::rotulo($form->papel) }}</option>
            @endif
        </select>
    </x-ui.field>

    @if ($form->papel === \App\Support\PapeisDoSistema::FILIAL)
        <div class="sm:col-span-2 grid gap-5 sm:grid-cols-2">
            <x-ui.field label="Filial" name="form.filiais" :required="true">
                <select wire:model.live="form.filial_padrao_id" @class(['campo', 'campo-erro' => $errors->has('form.filiais')])>
                    <option value="">Selecione</option>
                    @foreach ($filiais as $filial)
                        <option value="{{ $filial->id }}">{{ $filial->nome }} ({{ $filial->codigo }})</option>
                    @endforeach
                </select>
            </x-ui.field>
            @if ($filialDoUsuario)
                <div>
                    <p class="rotulo">Acesso da filial</p>
                    <p class="flex min-h-11 items-center gap-2 border border-borda bg-fundo px-3 text-sm sm:min-h-10">
                        <x-ui.icon name="lock" class="size-4 shrink-0 text-gray-400" /> {{ $filialDoUsuario->acesso_responsavel->rotulo() }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">Definido no cadastro da filial.</p>
                </div>
            @endif
        </div>
    @elseif ($form->papel === \App\Support\PapeisDoSistema::ADMIN)
        <div class="flex items-end">
            <p class="flex min-h-11 w-full items-center border border-roxo-100 bg-roxo-50 px-3 text-sm text-roxo-700 sm:min-h-10">Acesso a todas as filiais.</p>
        </div>
    @endif


    <x-ui.field :label="$editando ? 'Nova senha' : 'Senha'" name="form.senha" :required="! $editando"
                :hint="$editando ? 'Deixe em branco para manter a senha atual. Mínimo de 8 caracteres, com letras e números.' : 'Mínimo de 8 caracteres, com letras e números.'">
        <x-ui.input-senha wire:model="form.senha" :erro="$errors->has('form.senha')" :gerar="true" autocomplete="new-password" />
    </x-ui.field>

    <div class="flex flex-col justify-end gap-3 pb-1">
        <label class="flex items-center gap-2 text-sm text-tinta">
            <input type="checkbox" wire:model="form.deve_trocar_senha" class="size-4 rounded border-borda text-roxo-600 focus:ring-roxo-200">
            Pedir para trocar a senha no próximo acesso
        </label>

        <label class="flex items-center gap-2 text-sm text-tinta">
            <input type="checkbox" wire:model="form.ativo" @disabled($ehOProprio) class="size-4 rounded border-borda text-roxo-600 focus:ring-roxo-200">
            Usuário ativo
        </label>
        @error('form.ativo')
            <p class="text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
