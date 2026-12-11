<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Ficha;
use App\Http\FichaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\PessoaService;
use App\Service\QuadroService;

/**
 * Camada HTTP do cadastro: traduz requisição em chamadas de serviço
 * e serviço em resposta JSON. As respostas são fichas — a pessoa com a
 * adesão e a situação dela.
 */
final class PessoaController
{
    public function __construct(
        private readonly PessoaService $service,
        private readonly QuadroService $quadro,
    ) {
    }

    public function index(): Response
    {
        $fichas = array_map(
            static fn (Ficha $ficha): array => FichaPresenter::toArray($ficha),
            $this->quadro->fichas(),
        );

        return Response::json([
            'data' => $fichas,
            'meta' => ['total' => count($fichas)],
        ]);
    }

    public function show(int $id): Response
    {
        return $this->ficha($id);
    }

    public function store(Request $request): Response
    {
        $id = (int) $this->service->criar($request->json())->id();

        return $this->ficha($id, 201, ['Location' => '/pessoas/' . $id]);
    }

    public function update(Request $request, int $id): Response
    {
        $this->service->atualizar($id, $request->json());

        return $this->ficha($id);
    }

    public function destroy(int $id): Response
    {
        $this->quadro->excluir($id);

        return Response::noContent();
    }

    /**
     * @param array<string, string> $headers
     */
    private function ficha(int $id, int $status = 200, array $headers = []): Response
    {
        return Response::json(['data' => FichaPresenter::toArray($this->quadro->ficha($id))], $status, $headers);
    }
}
