<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Cobranca;
use App\Http\MensalidadePresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\CobrancaService;

/** Camada HTTP das mensalidades. */
final class CobrancaController
{
    public function __construct(private readonly CobrancaService $cobranca)
    {
    }

    /** GET /mensalidades?competencia=AAAA-MM — sem o parâmetro, o mês atual. */
    public function doMes(Request $request): Response
    {
        $competencia = $request->query('competencia') ?? $this->cobranca->competenciaAtual();
        $cobrancas = $this->cobranca->daCompetencia($competencia);

        return Response::json([
            'data' => $this->lista($cobrancas),
            'meta' => ['competencia' => $competencia, 'total' => count($cobrancas)],
        ]);
    }

    public function daPessoa(int $pessoaId): Response
    {
        $cobrancas = $this->cobranca->daPessoa($pessoaId);

        return Response::json(['data' => $this->lista($cobrancas), 'meta' => ['total' => count($cobrancas)]]);
    }

    public function lancar(Request $request): Response
    {
        return Response::json(['data' => $this->cobranca->lancar($request->json())]);
    }

    public function baixar(Request $request, int $id): Response
    {
        return Response::json(['data' => MensalidadePresenter::toArray($this->cobranca->baixar($id, $request->json()))]);
    }

    public function estornar(int $id): Response
    {
        return Response::json(['data' => MensalidadePresenter::toArray($this->cobranca->estornar($id))]);
    }

    public function cancelar(int $id): Response
    {
        $this->cobranca->cancelar($id);

        return Response::noContent();
    }

    /**
     * @param Cobranca[] $cobrancas
     * @return list<array<string, mixed>>
     */
    private function lista(array $cobrancas): array
    {
        return array_values(array_map(
            static fn (Cobranca $cobranca): array => MensalidadePresenter::toArray($cobranca),
            $cobrancas,
        ));
    }
}
