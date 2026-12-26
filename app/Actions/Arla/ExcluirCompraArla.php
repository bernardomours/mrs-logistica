<?php

namespace App\Actions\Arla;

use App\Models\CompraArla;
use App\Models\User;

class ExcluirCompraArla
{
    /** Exclusão lógica (a foto da nota fica guardada). */
    public function handle(CompraArla $compra, User $usuario): void
    {
        $compra->updated_by = $usuario->id;
        $compra->saveQuietly();
        $compra->delete();
    }
}
