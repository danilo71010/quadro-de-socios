<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A cobrança de um mês de um sócio. Guarda o valor e o vencimento do momento
 * do lançamento: reajustar o plano depois não muda o que já foi cobrado.
 * Imutável: dar baixa e estornar devolvem uma cópia.
 */
final class Mensalidade
{
    public const PAGA = 'paga';
    public const VENCIDA = 'vencida';
    public const A_VENCER = 'a_vencer';

    /** Formas de pagamento aceitas na baixa. */
    public const FORMAS = ['dinheiro', 'pix', 'cartao', 'boleto'];

    public function __construct(
        private readonly ?int $id,
        private readonly int $adesaoId,
        private readonly string $competencia,
        private readonly string $vencimento,
        private readonly int $valorCentavos,
        private readonly ?string $pagaEm,
        private readonly ?string $forma,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    /** A matrícula do sócio cobrado. */
    public function adesaoId(): int
    {
        return $this->adesaoId;
    }

    /** Mês de referência (AAAA-MM). */
    public function competencia(): string
    {
        return $this->competencia;
    }

    public function vencimento(): string
    {
        return $this->vencimento;
    }

    public function valorCentavos(): int
    {
        return $this->valorCentavos;
    }

    public function pagaEm(): ?string
    {
        return $this->pagaEm;
    }

    public function forma(): ?string
    {
        return $this->forma;
    }

    public function paga(): bool
    {
        return $this->pagaEm !== null;
    }

    /** Vencida é a que não foi paga e venceu antes de hoje; no dia do vencimento ainda não. */
    public function vencidaEm(string $hoje): bool
    {
        return !$this->paga() && $this->vencimento < $hoje;
    }

    public function estadoEm(string $hoje): string
    {
        if ($this->paga()) {
            return self::PAGA;
        }

        return $this->vencidaEm($hoje) ? self::VENCIDA : self::A_VENCER;
    }

    public function comId(int $id): self
    {
        return new self($id, $this->adesaoId, $this->competencia, $this->vencimento, $this->valorCentavos, $this->pagaEm, $this->forma);
    }

    public function baixar(string $dia, string $forma): self
    {
        return new self($this->id, $this->adesaoId, $this->competencia, $this->vencimento, $this->valorCentavos, $dia, $forma);
    }

    public function estornar(): self
    {
        return new self($this->id, $this->adesaoId, $this->competencia, $this->vencimento, $this->valorCentavos, null, null);
    }
}
