<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A adesão de uma pessoa à associação: é ela que faz da pessoa um sócio.
 * O id é o número de matrícula. Imutável: trocar de plano, desligar ou
 * readmitir devolvem uma cópia.
 */
final class Adesao
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $pessoaId,
        private readonly int $planoId,
        private readonly string $desde,
        private readonly int $diaVencimento,
        private readonly ?string $email,
        private readonly ?string $desligadaEm,
    ) {
    }

    /** Número de matrícula. */
    public function id(): ?int
    {
        return $this->id;
    }

    public function pessoaId(): int
    {
        return $this->pessoaId;
    }

    public function planoId(): int
    {
        return $this->planoId;
    }

    /** Data de adesão (AAAA-MM-DD). */
    public function desde(): string
    {
        return $this->desde;
    }

    public function diaVencimento(): int
    {
        return $this->diaVencimento;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function desligadaEm(): ?string
    {
        return $this->desligadaEm;
    }

    public function ativa(): bool
    {
        return $this->desligadaEm === null;
    }

    public function comId(int $id): self
    {
        return new self($id, $this->pessoaId, $this->planoId, $this->desde, $this->diaVencimento, $this->email, $this->desligadaEm);
    }

    /** Novo plano, novo dia de vencimento e novo e-mail; matrícula e data de adesão não mudam. */
    public function comCondicoes(int $planoId, int $diaVencimento, ?string $email): self
    {
        return new self($this->id, $this->pessoaId, $planoId, $this->desde, $diaVencimento, $email, $this->desligadaEm);
    }

    public function desligar(string $dia): self
    {
        return new self($this->id, $this->pessoaId, $this->planoId, $this->desde, $this->diaVencimento, $this->email, $dia);
    }

    public function readmitir(): self
    {
        return new self($this->id, $this->pessoaId, $this->planoId, $this->desde, $this->diaVencimento, $this->email, null);
    }
}
