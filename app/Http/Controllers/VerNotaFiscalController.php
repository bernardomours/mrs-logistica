<?php

namespace App\Http\Controllers;

use App\Models\Abastecimento;
use App\Models\CompraArla;
use App\Models\Scopes\FilialScope;
use App\Services\PerfilDoMotorista;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mostra a foto da nota fiscal guardada no lançamento, para a conferência ("Ver NF"). Vê quem pode ver o
 * lançamento no escritório (permissão e filial) ou o motorista dono do lançamento, pelo portal.
 */
class VerNotaFiscalController extends Controller
{
    public function abastecimento(Request $request, int $id): Response
    {
        return $this->mostrar($request, Abastecimento::withoutGlobalScope(FilialScope::class)->find($id));
    }

    public function arla(Request $request, int $id): Response
    {
        return $this->mostrar($request, CompraArla::withoutGlobalScope(FilialScope::class)->find($id));
    }

    private function mostrar(Request $request, ?Model $lancamento): Response
    {
        abort_if($lancamento === null || blank($lancamento->foto_nota), 404);

        $motorista = app(PerfilDoMotorista::class)->motoristaDoUsuario($request->user());
        $doProprioMotorista = $motorista !== null && $motorista->id === $lancamento->motorista_id;

        // Fora do escopo de filial responde 404, como as demais telas (não revela que o registro existe).
        abort_unless($doProprioMotorista || Gate::allows('view', $lancamento), 404);

        $disco = Storage::disk('local');
        abort_unless($disco->exists($lancamento->foto_nota), 404);

        return $disco->response($lancamento->foto_nota, 'nota-fiscal-'.$lancamento->getKey().'.'.pathinfo($lancamento->foto_nota, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
