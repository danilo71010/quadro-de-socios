<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Mês de referência de uma mensalidade (AAAA-MM).
 * Objeto de valor: só existe se o texto for um mês de verdade.
 */
final class Competencia
{
    private function __construct(
        private readonly int $ano,
        private readonly int $mes,
    ) {
    }

    public static function de(string $texto): ?self
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', $texto, $partes) !== 1) {
            return null;
        }

        $mes = (int) $partes[2];

        return $mes >= 1 && $mes <= 12 ? new self((int) $partes[1], $mes) : null;
    }

    /** @param string $data AAAA-MM-DD já validada */
    public static function daData(string $data): self
    {
        return new self((int) substr($data, 0, 4), (int) substr($data, 5, 2));
    }

    public function texto(): string
    {
        return sprintf('%04d-%02d', $this->ano, $this->mes);
    }

    public function vencimento(int $dia): string
    {
        return sprintf('%s-%02d', $this->texto(), $dia);
    }

    public function ultimoDia(): string
    {
        return $this->vencimento((int) date('t', (int) mktime(0, 0, 0, $this->mes, 1, $this->ano)));
    }

    public function anterior(): self
    {
        return $this->mes === 1 ? new self($this->ano - 1, 12) : new self($this->ano, $this->mes - 1);
    }

    public function seguinte(): self
    {
        return $this->mes === 12 ? new self($this->ano + 1, 1) : new self($this->ano, $this->mes + 1);
    }

    public function depoisDe(self $outra): bool
    {
        return $this->texto() > $outra->texto();
    }
}
