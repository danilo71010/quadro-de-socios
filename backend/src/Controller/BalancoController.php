<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\BalancoService;

/** Camada HTTP do resumo. */
final class BalancoController
{
    public function __construct(private readonly BalancoService $balanco)
    {
    }

    /** GET /balanco?mes=AAAA-MM — sem o parâmetro, o mês atual. */
    public function show(Request $request): Response
    {
        return Response::json(['data' => $this->balanco->doMes($request->query('mes'))]);
    }
}
