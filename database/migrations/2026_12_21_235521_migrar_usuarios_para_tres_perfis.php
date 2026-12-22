<?php

use App\Models\User;
use App\Services\AcessoDoResponsavel;
use App\Support\PapeisDoSistema;
use Database\Seeders\PapeisEPermissoesSeeder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Passa o sistema para os 3 perfis fixos (Administrador, Filial, Motorista).
 * Quem era Gestor (via todas as filiais) vira Administrador; os demais papéis antigos e os
 * personalizados viram Filial. Os papéis antigos são apagados.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new PapeisEPermissoesSeeder)->run();

        $fixos = array_keys(PapeisEPermissoesSeeder::papeis());

        Role::query()->whereNotIn('name', $fixos)->with('users')->get()->each(function (Role $antigo) {
            $novo = $antigo->name === 'gestor' ? PapeisDoSistema::ADMIN : PapeisDoSistema::FILIAL;

            $antigo->users->each(function (User $usuario) use ($novo) {
                if (! $usuario->hasRole([PapeisDoSistema::ADMIN, PapeisDoSistema::MOTORISTA])) {
                    $usuario->assignRole($novo);
                }
            });

            $antigo->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        User::role(PapeisDoSistema::FILIAL)->get()->each(fn (User $usuario) => app(AcessoDoResponsavel::class)->sincronizar($usuario));
    }

    public function down(): void
    {
        // Não há volta automática: os papéis antigos foram apagados.
    }
};
