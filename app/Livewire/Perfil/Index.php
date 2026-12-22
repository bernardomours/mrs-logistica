<?php

namespace App\Livewire\Perfil;

use App\Livewire\Concerns\EmiteToast;
use App\Support\PapeisDoSistema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Perfil do próprio usuário: altera o nome e a senha. Filial e perfil de acesso só o administrador muda
 * (na tela de Usuários).
 */
#[Layout('components.layouts.app')]
#[Title('Meu perfil')]
class Index extends Component
{
    use EmiteToast;

    public string $nome = '';

    public string $senha_atual = '';

    public string $nova_senha = '';

    public string $nova_senha_confirmation = '';

    public function mount(): void
    {
        // Motorista tem o perfil no portal (Dados pessoais).
        if (Auth::user()->hasRole('motorista')) {
            $this->redirectRoute('portal.dados');

            return;
        }

        $this->nome = Auth::user()->name;
    }

    public function salvarNome(): void
    {
        $this->validate(['nome' => ['required', 'string', 'max:150']], [], ['nome' => 'nome']);

        $usuario = Auth::user();
        $anterior = $usuario->name;
        $usuario->forceFill(['name' => trim($this->nome)])->save();

        activity('usuarios')->performedOn($usuario)->causedBy($usuario)
            ->withProperties(['alteracoes' => ['name' => ['de' => $anterior, 'para' => $usuario->name]]])
            ->log('Nome alterado pelo próprio usuário');

        $this->toast('Nome atualizado.');
    }

    public function salvarSenha(): void
    {
        $this->validate([
            'senha_atual' => ['required', 'current_password'],
            'nova_senha' => ['required', 'confirmed', 'different:senha_atual', Password::min(8)->letters()->numbers()],
        ], [], [
            'senha_atual' => 'senha atual',
            'nova_senha' => 'nova senha',
        ]);

        Auth::user()->forceFill(['password' => $this->nova_senha, 'deve_trocar_senha' => false])->save();

        $this->reset('senha_atual', 'nova_senha', 'nova_senha_confirmation');
        $this->toast('Senha alterada.');
    }

    public function render(): View
    {
        $usuario = Auth::user();

        return view('livewire.perfil.index', [
            'usuario' => $usuario,
            'perfil' => PapeisDoSistema::rotulo($usuario->perfil()),
            'filial' => $usuario->veTodasAsFiliais()
                ? 'Todas as filiais'
                : ($usuario->filiais()->orderBy('nome')->pluck('nome')->implode(', ') ?: 'Sem filial'),
        ]);
    }
}
