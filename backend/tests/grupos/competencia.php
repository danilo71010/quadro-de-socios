<?php

declare(strict_types=1);

use App\Domain\Competencia;

/** Competência é o mês de referência de uma mensalidade, no formato AAAA-MM. */
function testeCompetencia(): int
{
    $casos = 0;

    afirmarIgual('2026-12', Competencia::de('2026-12')?->texto(), 'aceita AAAA-MM');
    $casos++;

    foreach (['2026-13', '2026-00', '2026-1', '26-12', '2026/12', '', '2026-12-01', 'abcd-ef'] as $ruim) {
        afirmarIgual(null, Competencia::de($ruim), "recusa \"$ruim\"");
        $casos++;
    }

    afirmarIgual('2026-12', Competencia::daData('2026-12-10')->texto(), 'tira a competência de uma data');
    $casos++;

    $dezembro = Competencia::de('2026-12');
    afirmarIgual('2026-12-05', $dezembro->vencimento(5), 'vencimento junta o dia com dois dígitos');
    $casos++;
    afirmarIgual('2026-12-31', $dezembro->ultimoDia(), 'último dia de dezembro');
    $casos++;
    afirmarIgual('2028-02-29', Competencia::de('2028-02')->ultimoDia(), 'fevereiro de ano bissexto');
    $casos++;
    afirmarIgual('2027-02-28', Competencia::de('2027-02')->ultimoDia(), 'e de ano comum');
    $casos++;

    afirmarIgual('2026-11', $dezembro->anterior()->texto(), 'mês anterior');
    $casos++;
    afirmarIgual('2025-12', Competencia::de('2026-01')->anterior()->texto(), 'anterior vira o ano para trás');
    $casos++;
    afirmarIgual('2027-01', $dezembro->seguinte()->texto(), 'seguinte vira o ano para a frente');
    $casos++;

    afirmarIgual(true, Competencia::de('2027-01')->depoisDe($dezembro), 'janeiro de 2027 vem depois de dezembro de 2026');
    $casos++;
    afirmarIgual(false, $dezembro->depoisDe($dezembro), 'o mesmo mês não vem depois dele mesmo');
    $casos++;

    return $casos;
}
