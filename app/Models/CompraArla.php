<?php

namespace App\Models;

use App\Models\Concerns\PertenceAFilial;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Compra de ARLA 32 (agente redutor do diesel). Lançamento à parte do abastecimento: não entra na cadeia de
 * hodômetro, na média km/l nem no acerto semanal do motorista; é custo do veículo e aparece nos relatórios.
 */
#[Fillable([
    'filial_id', 'veiculo_id', 'motorista_id', 'posto_id', 'data_compra', 'quantidade', 'unidade', 'litros',
    'valor_unitario', 'valor_total', 'nota_fiscal', 'foto_nota', 'observacoes',
])]
class CompraArla extends Model
{
    use HasFactory, LogsActivity, PertenceAFilial, SoftDeletes;

    protected $table = 'compras_arla';

    protected function casts(): array
    {
        return [
            'data_compra' => 'date',
            'quantidade' => 'decimal:3',
            'litros' => 'decimal:3',
            'valor_unitario' => 'decimal:3',
            'valor_total' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['veiculo_id', 'motorista_id', 'posto_id', 'data_compra', 'quantidade', 'unidade', 'litros', 'valor_unitario', 'valor_total', 'nota_fiscal', 'observacoes'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('arla');
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class);
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class);
    }

    public function posto(): BelongsTo
    {
        return $this->belongsTo(Posto::class);
    }

    public function scopeNoPeriodo(Builder $query, string $inicio, string $fim): Builder
    {
        return $query->whereBetween('data_compra', [$inicio, $fim]);
    }
}
