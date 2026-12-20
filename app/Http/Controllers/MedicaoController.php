<?php

namespace App\Http\Controllers;

use App\Http\Resources\MedicaoResource;
use App\Models\Medicao;
use App\Models\Obra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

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
            'obra_id' => ['required', $this->obraDaEmpresa($request)],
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

    public function show(Request $request, int $id): MedicaoResource
    {
        return new MedicaoResource($this->medicaoDaEmpresa($request, $id));
    }

    public function update(Request $request, int $id): MedicaoResource
    {
        $medicao = $this->medicaoDaEmpresa($request, $id);

        $request->validate([
            'obra_id' => ['sometimes', 'required', $this->obraDaEmpresa($request)],
        ]);

        // O autor é sempre quem registrou a medição: user_id nunca vem do cliente.
        $medicao->update($request->except('user_id'));

        return new MedicaoResource($medicao);
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->medicaoDaEmpresa($request, $id)->delete();

        return response()->noContent();
    }

    /**
     * Busca a medição só entre as obras da empresa de quem está logado.
     * Medição de outra empresa responde 404, como se não existisse (regra 6).
     */
    private function medicaoDaEmpresa(Request $request, int $id): Medicao
    {
        return Medicao::whereHas('obra', fn ($obra) => $obra->where('empresa_id', $request->user()->empresa_id))
            ->findOrFail($id);
    }

    /**
     * Aceita só obra da empresa de quem está logado. Obra de outra empresa
     * recebe a mesma resposta de obra inexistente (422), sem revelar que existe.
     */
    private function obraDaEmpresa(Request $request): Exists
    {
        return Rule::exists('obras', 'id')->where('empresa_id', $request->user()->empresa_id);
    }
}
