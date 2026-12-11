<?php

declare(strict_types=1);

use App\Tempo\Calendario;
use App\Tempo\CalendarioDoSistema;

function testeCalendario(): int
{
    $casos = 0;

    $sistema = new CalendarioDoSistema();
    afirmar('o calendário do sistema cumpre a interface', $sistema instanceof Calendario);
    $casos++;
    afirmar(
        'e devolve o dia como AAAA-MM-DD',
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $sistema->hoje()) === 1,
        'recebi ' . $sistema->hoje(),
    );
    $casos++;

    $toquio = (new CalendarioDoSistema('Asia/Tokyo'))->hoje();
    $honolulu = (new CalendarioDoSistema('Pacific/Honolulu'))->hoje();
    afirmar('o dia depende do fuso: Tóquio nunca está atrás de Honolulu', $toquio > $honolulu, "$toquio x $honolulu");
    $casos++;

    $fixo = new CalendarioFixo('2026-12-10');
    afirmarIgual('2026-12-10', $fixo->hoje(), 'o calendário fixo devolve o dia que recebeu');
    $casos++;
    $fixo->avancarPara('2027-01-02');
    afirmarIgual('2027-01-02', $fixo->hoje(), 'e avança quando o teste manda');
    $casos++;

    return $casos;
}
