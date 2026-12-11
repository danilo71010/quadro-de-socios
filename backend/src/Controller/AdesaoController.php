<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\FichaPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\AdesaoService;
use App\Service\QuadroService;

/**
 * Camada HTTP da adesão. Toda resposta é a ficha atualizada da pessoa: quem
 * chamou não precisa de um segundo pedido para saber como ela ficou.
 */
final class AdesaoController
{
    public function __construct(
        private readonly AdesaoService $adesao,
        private readonly QuadroService $quadro,
    ) {
    }

    public function registrar(Request $request, int $pessoaId): Response
    {
        $this->adesao->registrar($pessoaId, $request->json());

        return $this->ficha($pessoaId);
    }

    public function desligar(int $pessoaId): Response
    {
        $this->adesao->desligar($pessoaId);

        return $this->ficha($pessoaId);
    }

    public function readmitir(int $pessoaId): Response
    {
        $this->adesao->readmitir($pessoaId);

        return $this->ficha($pessoaId);
    }

    private function ficha(int $pessoaId): Response
    {
        return Response::json(['data' => FichaPresenter::toArray($this->quadro->ficha($pessoaId))]);
    }
}
