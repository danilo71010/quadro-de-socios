<?php

declare(strict_types=1);

/** O resumo pela API. Os números dependem do banco; aqui se confere o formato. */

function testeBalancoDoMes(): int
{
    $resposta = api('GET', '/balanco');
    $balanco = corpo($resposta)['data'] ?? [];

    afirmarIgual(200, $resposta['status'], 'o balanço responde 200');
    afirmarIgual(
        ['mes', 'hoje', 'socios', 'do_mes', 'divida_centavos', 'meses', 'planos', 'devedores'],
        array_keys($balanco),
        'com as oito partes do resumo',
    );
    afirmarIgual(substr((string) ($balanco['hoje'] ?? ''), 0, 7), $balanco['mes'] ?? '', 'sem mês informado, é o mês de hoje');
    afirmarIgual(
        ['em_dia', 'atrasado', 'desligado', 'sem_adesao'],
        array_keys($balanco['socios'] ?? []),
        'a contagem cobre as quatro situações',
    );
    afirmarIgual(6, count($balanco['meses'] ?? []), 'e o histórico tem seis meses');
    afirmar('os valores são inteiros de centavos', is_int($balanco['do_mes']['previsto_centavos'] ?? null) && is_int($balanco['divida_centavos'] ?? null));

    return 6;
}

function testeBalancoDeOutroMes(): int
{
    $passado = corpo(api('GET', '/balanco?mes=1990-06'))['data'] ?? [];

    afirmarIgual('1990-06', $passado['mes'] ?? '', 'o balanço aceita o mês por parâmetro');
    afirmarIgual(
        ['1990-01', '1990-06'],
        [$passado['meses'][0]['competencia'] ?? '', $passado['meses'][5]['competencia'] ?? ''],
        'e o histórico termina nele',
    );

    $invalido = api('GET', '/balanco?mes=junho');
    afirmarIgual(422, $invalido['status'], 'mês mal formado responde 422');
    afirmar('com erro no campo mes', isset(corpo($invalido)['error']['fields']['mes']));

    return 4;
}
