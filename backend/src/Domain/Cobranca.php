<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Uma mensalidade pronta para ser mostrada: com o nome de quem deve e o
 * estado dela no dia de hoje (paga, vencida ou a vencer).
 */
final class Cobranca
{
    public function __construct(
        private readonly Mensalidade $mensalidade,
        private readonly int $pessoaId,
        private readonly string $pessoaNome,
        private readonly string $estado,
    ) {
    }

    public function mensalidade(): Mensalidade
    {
        return $this->mensalidade;
    }

    public function pessoaId(): int
    {
        return $this->pessoaId;
    }

    public function pessoaNome(): string
    {
        return $this->pessoaNome;
    }

    public function estado(): string
    {
        return $this->estado;
    }
}
