<?php

declare(strict_types=1);

namespace App\Tempo;

use DateTimeImmutable;
use DateTimeZone;

/**
 * O relógio da máquina, lido no fuso da associação: o servidor roda em UTC,
 * e às 22h de Brasília "hoje" já seria amanhã.
 */
final class CalendarioDoSistema implements Calendario
{
    public function __construct(private readonly string $fuso = 'America/Sao_Paulo')
    {
    }

    public function hoje(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone($this->fuso)))->format('Y-m-d');
    }
}
