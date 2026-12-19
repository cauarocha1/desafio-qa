<?php

namespace App\Http\Controllers;

use App\Http\Resources\MedicaoResource;
use App\Models\Medicao;
use App\Models\Obra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MedicaoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $obras = Obra::where('empresa_id', $request->user()->empresa_id)->pluck('id');

        $consulta = Medicao::whereIn('obra_id', $obras)->orderByDesc('medido_em');

        if ($request->filled('obra_id')) {
            $consulta->where('obra_id', $request->input('obra_id'));
        }

        if ($request->filled('status')) {
            $consulta->where('status', $request->input('status'));
        }

        return MedicaoResource::collection($consulta->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'obra_id' => 'required|exists:obras,id',
            'placa' => 'required|string|max:8',
            'temperatura' => 'required',
            'medido_em' => 'required|date',
            'observacao' => 'nullable|string|max:500',
        ]);

        $temperatura = (float) $dados['temperatura'];

        $dados['temperatura'] = $temperatura;
        $dados['status'] = ($temperatura > 150 && $temperatura < 170) ? 'aprovado' : 'reprovado';
        $dados['user_id'] = $request->user()->id;

        $medicao = Medicao::create($dados);

        return (new MedicaoResource($medicao))->response()->setStatusCode(201);
    }

    public function show(int $id): MedicaoResource
    {
        return new MedicaoResource(Medicao::findOrFail($id));
    }

    public function update(Request $request, int $id): MedicaoResource
    {
        $medicao = Medicao::findOrFail($id);

        $medicao->update($request->all());

        return new MedicaoResource($medicao);
    }

    public function destroy(int $id): Response
    {
        Medicao::findOrFail($id)->delete();

        return response()->noContent();
    }
}
