<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Plano;
use App\Http\PlanoPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\PlanoService;

/** Camada HTTP do catálogo de planos. */
final class PlanoController
{
    public function __construct(private readonly PlanoService $planos)
    {
    }

    public function index(): Response
    {
        $socios = $this->planos->sociosPorPlano();

        $planos = array_map(
            static fn (Plano $plano): array => PlanoPresenter::toArray($plano) + ['socios' => $socios[(int) $plano->id()] ?? 0],
            $this->planos->listar(),
        );

        return Response::json(['data' => $planos, 'meta' => ['total' => count($planos)]]);
    }

    public function store(Request $request): Response
    {
        $plano = $this->planos->criar($request->json());

        return Response::json(
            ['data' => PlanoPresenter::toArray($plano)],
            201,
            ['Location' => '/planos/' . $plano->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => PlanoPresenter::toArray($this->planos->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->planos->remover($id);

        return Response::noContent();
    }
}
