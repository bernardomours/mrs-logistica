<?php

namespace Tests;

use App\Models\Filial;
use App\Models\User;
use App\Services\AcessoDoResponsavel;
use Database\Seeders\PapeisEPermissoesSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\PapeisDeTeste;

abstract class TestCase extends BaseTestCase
{
    /** Semeia papéis/permissões (precisa de banco migrado). */
    protected function semearPapeis(): void
    {
        $this->seed(PapeisEPermissoesSeeder::class);
    }

    /**
     * Cria um usuário ativo com o papel informado e acesso às filiais dadas.
     *
     * @param  array<int, Filial>  $filiais
     */
    protected function usuarioComPapel(string $papel, array $filiais = [], array $atributos = []): User
    {
        $this->semearPapeis();

        // Papéis antigos continuam disponíveis só nos testes, com o mesmo conjunto de permissões de antes.
        if (isset(PapeisDeTeste::todos()[$papel])) {
            Role::findOrCreate($papel, 'web')->syncPermissions(PapeisDeTeste::todos()[$papel]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        $usuario = User::factory()->create($atributos + ['ativo' => true, 'deve_trocar_senha' => false]);
        $usuario->assignRole($papel);

        if ($filiais !== []) {
            $usuario->filiais()->sync(array_map(fn (Filial $f) => $f->getKey(), $filiais));
        }

        app(AcessoDoResponsavel::class)->sincronizar($usuario);

        return $usuario;
    }
}
