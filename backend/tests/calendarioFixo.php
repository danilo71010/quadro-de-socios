<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Tempo\Calendario;

/**
 * Calendário dos testes: "hoje" é o dia que o teste escolher.
 * Sem ele, um teste de atraso passaria num dia e falharia no seguinte.
 */
final class CalendarioFixo implements Calendario
{
    public function __construct(private string $dia)
    {
    }

    public function hoje(): string
    {
        return $this->dia;
    }

    public function avancarPara(string $dia): void
    {
        $this->dia = $dia;
    }
}
