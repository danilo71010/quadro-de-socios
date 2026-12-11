<?php

declare(strict_types=1);

/** Planos pela API. Cada teste cria o próprio plano, com nome inédito, e apaga no fim. */

function nomeDePlano(): string
{
    return 'Plano de teste ' . bin2hex(random_bytes(4));
}

function criarPlano(int $valorCentavos = 4500): array
{
    return corpo(api('POST', '/planos', ['nome' => nomeDePlano(), 'valor_centavos' => $valorCentavos]))['data'] ?? [];
}

function apagarPlano(int $id): void
{
    if ($id > 0) {
        api('DELETE', '/planos/' . $id);
    }
}

function testePlanosCriarEListar(): int
{
    $nome = nomeDePlano();
    $resposta = api('POST', '/planos', ['nome' => $nome, 'valor_centavos' => 4500]);
    $plano = corpo($resposta)['data'] ?? [];

    afirmarIgual(201, $resposta['status'], 'criar plano responde 201');
    afirmarIgual('/planos/' . ($plano['id'] ?? ''), $resposta['cabecalhos']['location'] ?? '', 'com Location do recurso');
    afirmarIgual([$nome, 4500], [$plano['nome'] ?? '', $plano['valor_centavos'] ?? null], 'e devolve nome e valor em centavos');

    $lista = corpo(api('GET', '/planos'));
    $nomes = array_column($lista['data'] ?? [], 'nome');
    afirmar('o plano aparece na lista', in_array($nome, $nomes, true));
    afirmarIgual(count($lista['data'] ?? []), $lista['meta']['total'] ?? -1, 'meta.total conta a lista');

    apagarPlano((int) ($plano['id'] ?? 0));

    return 5;
}

function testePlanosInvalidos(): int
{
    $resposta = api('POST', '/planos', ['nome' => '', 'valor_centavos' => 'abc']);
    $erro = corpo($resposta)['error'] ?? [];

    afirmarIgual(422, $resposta['status'], 'plano inválido responde 422');
    afirmarIgual(['nome', 'valor_centavos'], array_keys($erro['fields'] ?? []), 'com um erro por campo');

    $plano = criarPlano();
    $repetido = api('POST', '/planos', ['nome' => $plano['nome'], 'valor_centavos' => 100]);
    afirmarIgual(422, $repetido['status'], 'nome repetido responde 422');
    afirmarIgual(
        'Já existe um plano com este nome.',
        corpo($repetido)['error']['fields']['nome'] ?? '',
        'com a mensagem no campo nome',
    );

    apagarPlano((int) $plano['id']);

    return 4;
}

function testePlanosAlterarEExcluir(): int
{
    $plano = criarPlano();
    $id = (int) $plano['id'];

    $alterado = api('PUT', '/planos/' . $id, ['nome' => $plano['nome'], 'valor_centavos' => 5200]);
    afirmarIgual(200, $alterado['status'], 'alterar plano responde 200');
    afirmarIgual(5200, corpo($alterado)['data']['valor_centavos'] ?? null, 'com o valor novo');
    afirmarIgual(404, api('PUT', '/planos/999999', ['nome' => 'Qualquer', 'valor_centavos' => 100])['status'], 'alterar id ausente responde 404');

    afirmarIgual(204, api('DELETE', '/planos/' . $id)['status'], 'excluir plano responde 204');
    afirmarIgual(404, api('DELETE', '/planos/' . $id)['status'], 'excluir de novo responde 404');
    afirmarIgual(404, api('GET', '/planos/abc')['status'], 'id não numérico não casa com a rota');

    return 6;
}
