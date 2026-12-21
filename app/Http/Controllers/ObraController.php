<?php

namespace App\Http\Controllers;

use App\Models\Medicao;
use App\Models\Obra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ObraController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $obras = Obra::where('empresa_id', $request->user()->empresa_id)
            ->orderBy('nome')
            ->get(['id', 'nome']);

        return response()->json(['data' => $obras]);
    }

    public function resumo(Request $request, int $id): JsonResponse
    {
        $obra = Obra::where('empresa_id', $request->user()->empresa_id)->findOrFail($id);

        // Pedido novo: cada carga conta uma vez só, pelo resultado da última medição.
        // As medições anteriores da mesma carga ficam como histórico e saem do resumo.
        $cargas = Medicao::where('obra_id', $obra->id)
            ->get()
            ->groupBy(fn (Medicao $medicao) => $medicao->medicao_original_id ?? $medicao->id)
            ->map(fn ($medicoes) => $medicoes->sortBy([['medido_em', 'asc'], ['id', 'asc']])->last());

        $total = $cargas->count();
        $aprovadas = $cargas->where('status', 'aprovado')->count();
        $reprovadas = $total - $aprovadas;

        return response()->json([
            'obra' => ['id' => $obra->id, 'nome' => $obra->nome],
            'total' => $total,
            'aprovadas' => $aprovadas,
            'reprovadas' => $reprovadas,
            // Obra sem medição mostra tudo zerado (regra 7), sem dividir por zero.
            'percentual_aprovado' => $total > 0 ? round($aprovadas / $total * 100, 1) : 0,
            'temperatura_media' => round((float) $cargas->avg('temperatura'), 1),
        ]);
    }
}
