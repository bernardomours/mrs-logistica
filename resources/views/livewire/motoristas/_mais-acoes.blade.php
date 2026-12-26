{{-- Ações secundárias de um motorista (menu "Mais ações"). --}}
@php
    $usuarioAtual = auth()->user();
    $podeRelatorio = $usuarioAtual->can('exportar', [\App\Models\FechamentoSemanal::class, $motorista]);
    $podeCriarAcesso = $usuarioAtual->can('criarAcesso', $motorista);
    $podeRedefinir = $motorista->user_id && $usuarioAtual->can('redefinirSenha', $motorista);
    $podeDesativar = $usuarioAtual->can('desativar', $motorista);
@endphp

@if ($podeRelatorio || $podeCriarAcesso || $podeRedefinir || $podeDesativar)
    <x-ui.menu-linha :rotulo="'Mais ações para '.$motorista->nome">
        @if ($podeRelatorio)
            <button type="button" role="menuitem" class="menu-opcao" wire:click="$dispatch('abrir-relatorio-semanal', { motoristaId: {{ $motorista->id }} })">
                <x-ui.icon name="clipboard" class="size-4 text-gray-400" /> Relatório semanal
            </button>
        @endif
        @if ($podeCriarAcesso)
            <button type="button" role="menuitem" class="menu-opcao" wire:click="criarAcesso({{ $motorista->id }})" wire:confirm="Criar o acesso ao portal? O motorista entra com o CPF como login e senha.">
                <x-ui.icon name="lock" class="size-4 text-gray-400" /> Criar acesso
            </button>
        @elseif ($podeRedefinir)
            <button type="button" role="menuitem" class="menu-opcao" wire:click="redefinirSenha({{ $motorista->id }})" wire:confirm="Voltar a senha de {{ $motorista->nome }} para o CPF?">
                <x-ui.icon name="lock" class="size-4 text-gray-400" /> Redefinir senha
            </button>
        @endif
        @if ($podeDesativar)
            <button type="button" role="menuitem" @class(['menu-opcao', 'menu-opcao-perigo' => $motorista->ativo]) wire:click="alternarAtivo({{ $motorista->id }})"
                    wire:confirm="{{ ($motorista->ativo ? 'Desativar ' : 'Reativar ').'o motorista '.$motorista->nome.'?' }}">
                <x-ui.icon name="power" class="size-4" /> {{ $motorista->ativo ? 'Desativar' : 'Reativar' }}
            </button>
        @endif
    </x-ui.menu-linha>
@endif
