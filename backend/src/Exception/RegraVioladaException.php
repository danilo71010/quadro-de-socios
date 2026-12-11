<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * O pedido está bem formado, mas a regra de negócio não deixa fazer isso
 * agora: excluir plano em uso, dar baixa em mensalidade já paga.
 * Carrega um código estável para quem consome a API; a tradução para 409
 * fica em App\Http\ErrorHandler.
 */
final class RegraVioladaException extends RuntimeException
{
    public function __construct(private readonly string $codigo, string $mensagem)
    {
        parent::__construct($mensagem);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }
}
