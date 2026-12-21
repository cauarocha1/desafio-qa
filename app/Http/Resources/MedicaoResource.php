<?php

namespace App\Http\Resources;

use App\Models\Medicao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Medicao
 */
class MedicaoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'obra_id' => $this->obra_id,
            'placa' => $this->placa,
            'temperatura' => $this->temperatura,
            'medido_em' => $this->medido_em->format('Y-m-d H:i'),
            'status' => $this->status,
            'observacao' => $this->observacao,
            'registrado_por' => $this->user?->name,
            'medicao_original_id' => $this->medicao_original_id,
            'links' => [
                'self' => url("/api/medicoes/{$this->id}"),
                'obra' => url("/api/obras/{$this->obra_id}"),
                'resumo_da_obra' => url("/api/obras/{$this->obra_id}/resumo"),
            ],
        ];
    }
}
