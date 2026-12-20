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
        $dados = $request->validate($this->regrasDaMedicao($request));

        $dados['placa'] = strtoupper($dados['placa']);
        $dados['temperatura'] = (float) $dados['temperatura'];
        $dados['status'] = $this->statusPela($dados['temperatura']);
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

        // Mesmas regras do registro, mas cada campo só é validado se vier
        // ("sometimes"): a edição continua parcial.
        $regras = array_map(fn (array $regra) => ['sometimes', ...$regra], $this->regrasDaMedicao($request));

        // Só os campos validados são gravados: status e user_id enviados
        // pelo cliente são descartados aqui.
        $dados = $request->validate($regras);

        if (isset($dados['placa'])) {
            $dados['placa'] = strtoupper($dados['placa']);
        }

        // Regra 2: o status é recalculado toda vez que a temperatura mudar.
        if (isset($dados['temperatura'])) {
            $dados['temperatura'] = (float) $dados['temperatura'];
            $dados['status'] = $this->statusPela($dados['temperatura']);
        }

        $medicao->update($dados);

        return new MedicaoResource($medicao);
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->medicaoDaEmpresa($request, $id)->delete();

        return response()->noContent();
    }

    /**
     * Regras 3, 4 e 5 de docs/regras.md. A placa é aceita em minúsculas
     * (o "i" no fim da expressão) e gravada em maiúsculas.
     */
    private function regrasDaMedicao(Request $request): array
    {
        return [
            'obra_id' => ['required', $this->obraDaEmpresa($request)],
            'placa' => ['required', 'string', 'regex:/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/i'],
            'temperatura' => ['required', 'numeric', 'between:0,300', 'decimal:0,1'],
            'medido_em' => ['required', 'date', 'before_or_equal:now'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Regra 1: aprovada entre 150 e 170 °C, incluindo os dois limites.
     */
    private function statusPela(float $temperatura): string
    {
        return ($temperatura >= 150 && $temperatura <= 170) ? 'aprovado' : 'reprovado';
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
