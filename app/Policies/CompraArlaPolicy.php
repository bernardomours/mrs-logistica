<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** O ARLA usa as mesmas permissões dos abastecimentos. Fica fora do acerto, então não trava com a semana fechada. */
class CompraArlaPolicy extends CadastroPolicy
{
    protected function recurso(): string
    {
        return 'abastecimentos';
    }

    public function delete(User $user, Model $modelo): bool
    {
        return $user->can('abastecimentos.excluir') && $this->acessa($modelo);
    }
}
