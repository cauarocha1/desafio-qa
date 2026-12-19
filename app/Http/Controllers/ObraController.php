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

        $consulta = Medicao::where('obra_id', $obra->id);

        $total = $consulta->count();
        $aprovadas = $consulta->where('status', 'aprovado')->count();
        $reprovadas = $total - $aprovadas;

        return response()->json([
            'obra' => ['id' => $obra->id, 'nome' => $obra->nome],
            'total' => $total,
            'aprovadas' => $aprovadas,
            'reprovadas' => $reprovadas,
            'percentual_aprovado' => round($aprovadas / $total * 100, 1),
            'temperatura_media' => round((float) $consulta->avg('temperatura'), 1),
        ]);
    }
}
