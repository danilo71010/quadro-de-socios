<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Plano de associação: um nome e o valor da mensalidade.
 * O valor é um inteiro em centavos — dinheiro em float erra na soma.
 */
final class Plano
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $nome,
        private readonly int $valorCentavos,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function valorCentavos(): int
    {
        return $this->valorCentavos;
    }

    public function comId(int $id): self
    {
        return new self($id, $this->nome, $this->valorCentavos);
    }
}
