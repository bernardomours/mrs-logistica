<?php

namespace App\Livewire\Papeis;

use App\Support\CatalogoDePermissoes;
use App\Support\PapeisDoSistema;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

/**
 * Perfis de acesso (somente consulta): os 3 perfis fixos e o que cada um pode fazer, área por área.
 * Para o perfil Filial, a edição depende do acesso definido no cadastro da filial.
 */
#[Layout('components.layouts.app')]
#[Title('Perfis de acesso')]
class Index extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::user()->can('papeis.gerenciar'), 403);
    }

    public function render(): View
    {
        $papeis = Role::query()->where('guard_name', 'web')
            ->whereIn('name', [...PapeisDoSistema::padrao(), PapeisDoSistema::FILIAL_EDICAO])
            ->with('permissions:id,name')->withCount('users')->get()->keyBy('name');

        $permissoesDe = fn (string $papel): array => $papeis->get($papel)?->permissions->pluck('name')->all() ?? [];

        $admin = $permissoesDe(PapeisDoSistema::ADMIN);
        $filial = $permissoesDe(PapeisDoSistema::FILIAL);
        $filialEdicao = $permissoesDe(PapeisDoSistema::FILIAL_EDICAO);
        $motorista = $permissoesDe(PapeisDoSistema::MOTORISTA);

        $grupos = collect(CatalogoDePermissoes::grupos())->map(fn (array $grupo) => [
            'titulo' => $grupo['titulo'],
            'linhas' => collect($grupo['permissoes'])->map(fn (string $rotulo, string $permissao) => [
                'rotulo' => $rotulo,
                'admin' => in_array($permissao, $admin, true),
                'filial' => match (true) {
                    in_array($permissao, $filial, true) => 'sim',
                    in_array($permissao, $filialEdicao, true) => 'se_editar',
                    default => 'nao',
                },
                'motorista' => in_array($permissao, $motorista, true),
            ])->values(),
        ])->values();

        return view('livewire.papeis.index', [
            'perfis' => collect(PapeisDoSistema::padrao())->map(fn (string $nome) => [
                'nome' => $nome,
                'rotulo' => PapeisDoSistema::rotulo($nome),
                'descricao' => PapeisDoSistema::descricao($nome),
                'usuarios' => $papeis->get($nome)?->users_count ?? 0,
            ]),
            'grupos' => $grupos,
        ]);
    }
}
