<?php

namespace App\Models;

use Database\Factories\MedicaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('medicoes')]
#[Fillable(['obra_id', 'user_id', 'placa', 'temperatura', 'medido_em', 'status', 'observacao'])]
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
}
