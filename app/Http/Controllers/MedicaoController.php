<?php

namespace App\Http\Controllers;

use App\Http\Resources\MedicaoResource;
use App\Models\Medicao;
use App\Models\Obra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Exists;

class MedicaoController extends Controller
{
    /** Decisão do pedido novo: a remedição precisa ser feita até 30 minutos depois da primeira medição. */
    private const PRAZO_REMEDICAO_MINUTOS = 30;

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
        // medicao_original_id só existe no registro: a ligação não muda pela edição.
        $dados = $request->validate([
            ...$this->regrasDaMedicao($request),
            'medicao_original_id' => ['nullable', 'integer'],
        ]);

        if (! empty($dados['medicao_original_id'])) {
            $this->conferirRemedicao($request, $dados);
        }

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
     * Pedido novo: a nova medição precisa ser da mesma carga da medição original.
     * Original de outra empresa recebe a mesma resposta de original inexistente.
     */
    private function conferirRemedicao(Request $request, array $dados): void
    {
        $original = Medicao::whereHas('obra', fn ($obra) => $obra->where('empresa_id', $request->user()->empresa_id))
            ->find($dados['medicao_original_id']);

        $erros = [];

        if (! $original) {
            $erros['medicao_original_id'] = 'A medição original não existe.';
        } elseif ($original->medicao_original_id !== null) {
            $erros['medicao_original_id'] = 'Informe a primeira medição da carga, não uma remedição.';
        } else {
            // A última medição da carga: a remedição mais recente ou, se não houver, a própria original.
            $ultima = $original->remedicoes()->orderByDesc('medido_em')->orderByDesc('id')->first() ?? $original;

            // Resposta da Sisquali: só carga reprovada pode ser medida de novo.
            if ($ultima->status !== 'reprovado') {
                $erros['medicao_original_id'] = 'Só carga reprovada pode ser medida de novo.';
            }

            if ((int) $dados['obra_id'] !== (int) $original->obra_id) {
                $erros['obra_id'] = 'A nova medição precisa ser da mesma obra da medição original.';
            }

            if (strtoupper($dados['placa']) !== strtoupper($original->placa)) {
                $erros['placa'] = 'A nova medição precisa ter a mesma placa da medição original.';
            }

            $medidoEm = Carbon::parse($dados['medido_em']);
            $prazo = $original->medido_em->copy()->addMinutes(self::PRAZO_REMEDICAO_MINUTOS);

            if ($medidoEm->lte($ultima->medido_em)) {
                $erros['medido_em'] = 'A nova medição precisa ser depois da última medição da carga.';
            } elseif ($medidoEm->gt($prazo)) {
                $erros['medido_em'] = 'A nova medição precisa ser feita até '.self::PRAZO_REMEDICAO_MINUTOS.' minutos depois da primeira.';
            }
        }

        if ($erros) {
            throw ValidationException::withMessages($erros);
        }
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
