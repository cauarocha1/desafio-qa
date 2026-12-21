<?php

namespace App\Models;

use Database\Factories\MedicaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('medicoes')]
#[Fillable(['obra_id', 'user_id', 'placa', 'temperatura', 'medido_em', 'status', 'observacao', 'medicao_original_id'])]
class Medicao extends Model
{
    /** @use HasFactory<MedicaoFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'temperatura' => 'float',
            'medido_em' => 'datetime',
        ];
    }

    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** A primeira medição da carga, quando esta é uma remedição. */
    public function original(): BelongsTo
    {
        return $this->belongsTo(Medicao::class, 'medicao_original_id');
    }

    /** As novas medições da mesma carga, quando esta é a primeira. */
    public function remedicoes(): HasMany
    {
        return $this->hasMany(Medicao::class, 'medicao_original_id');
    }
}
