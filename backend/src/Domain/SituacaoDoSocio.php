<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A situação de uma pessoa perante a associação. É sempre calculada, nunca
 * gravada: um campo "atrasado" no banco ficaria errado no dia seguinte ao
 * vencimento sem que ninguém tivesse mexido nele.
 */
final class SituacaoDoSocio
{
    public const SEM_ADESAO = 'sem_adesao';
    public const EM_DIA = 'em_dia';
    public const ATRASADO = 'atrasado';
    public const DESLIGADO = 'desligado';

    private function __construct(
        private readonly string $codigo,
        private readonly int $parcelasVencidas,
        private readonly int $devidoCentavos,
    ) {
    }

    /**
     * @param int $parcelasVencidas mensalidades não pagas com vencimento anterior a hoje
     * @param int $devidoCentavos   soma dessas mensalidades
     */
    public static function avaliar(?Adesao $adesao, int $parcelasVencidas = 0, int $devidoCentavos = 0): self
    {
        if ($adesao === null) {
            return new self(self::SEM_ADESAO, 0, 0);
        }

        // Desligado continua desligado mesmo devendo; a dívida segue visível.
        if (!$adesao->ativa()) {
            return new self(self::DESLIGADO, $parcelasVencidas, $devidoCentavos);
        }

        return new self($parcelasVencidas > 0 ? self::ATRASADO : self::EM_DIA, $parcelasVencidas, $devidoCentavos);
    }

    public function codigo(): string
    {
        return $this->codigo;
    }

    public function parcelasVencidas(): int
    {
        return $this->parcelasVencidas;
    }

    public function devidoCentavos(): int
    {
        return $this->devidoCentavos;
    }
}
