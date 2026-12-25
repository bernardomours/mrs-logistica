<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Viagem;
use App\Services\TravaDeSemana;
use Illuminate\Database\Eloquent\Model;

class ViagemPolicy extends CadastroPolicy
{
    protected function recurso(): string
    {
        return 'viagens';
    }

    /** Semana fechada do motorista trava a viagem (RN-11). */
    private function semanaFechada(Viagem $viagem): bool
    {
        return app(TravaDeSemana::class)->semanaFechada($viagem->motorista_id, $viagem->data_viagem);
    }

    /** RN-24: viagem conferida de semana que já terminou só muda na mão de quem pode reabrir fechamentos. */
    private function travadaPorData(User $user, Viagem $viagem): bool
    {
        $trava = app(TravaDeSemana::class);

        return $trava->viagemTravadaPorData($viagem) && ! $trava->podeAlterarSemanaEncerrada($user);
    }

    /** Importar viagens a partir dos contratos Repom em PDF. */
    public function importar(User $user): bool
    {
        return $user->can('viagens.importar');
    }

    /** Excluir (exclusão lógica) é uma permissão própria (RN-12). */
    public function delete(User $user, Model $modelo): bool
    {
        return $user->can('viagens.excluir') && $this->acessa($modelo) && ! $this->semanaFechada($modelo) && ! $this->travadaPorData($user, $modelo);
    }

    /** Cancelar preserva o histórico; só viagens ainda não canceladas. */
    public function cancelar(User $user, Viagem $viagem): bool
    {
        return $user->can('viagens.cancelar') && $this->acessa($viagem) && ! $viagem->estaCancelada()
            && ! $this->semanaFechada($viagem) && ! $this->travadaPorData($user, $viagem);
    }

    /** Viagem cancelada fica somente para consulta, e a de semana fechada ou encerrada também. */
    public function update(User $user, Model $modelo): bool
    {
        return parent::update($user, $modelo) && ! $modelo->estaCancelada()
            && ! $this->semanaFechada($modelo) && ! $this->travadaPorData($user, $modelo);
    }
}
