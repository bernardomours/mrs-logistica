<?php

namespace App\Services;

use App\Enums\AcessoDaFilial;
use App\Models\Filial;
use App\Models\User;
use App\Support\PapeisDoSistema;
use Spatie\Permission\Models\Role;

/**
 * Mantém o complemento de edição (`filial_edicao`) dos usuários com perfil Filial de acordo com o
 * acesso definido na filial deles: "Visualizar" tira, "Visualizar e editar" dá.
 */
class AcessoDoResponsavel
{
    public function sincronizar(User $usuario): void
    {
        $deveEditar = $usuario->hasRole(PapeisDoSistema::FILIAL)
            && $usuario->filiais()->where('acesso_responsavel', AcessoDaFilial::Editar->value)->exists();

        if (Role::query()->where('name', PapeisDoSistema::FILIAL_EDICAO)->doesntExist()) {
            return;
        }

        if ($deveEditar && ! $usuario->hasRole(PapeisDoSistema::FILIAL_EDICAO)) {
            $usuario->assignRole(PapeisDoSistema::FILIAL_EDICAO);
        } elseif (! $deveEditar && $usuario->hasRole(PapeisDoSistema::FILIAL_EDICAO)) {
            $usuario->removeRole(PapeisDoSistema::FILIAL_EDICAO);
        }
    }

    public function sincronizarFilial(Filial $filial): void
    {
        $filial->users()->with('roles')->get()->each(fn (User $usuario) => $this->sincronizar($usuario));
    }
}
