<?php

declare(strict_types=1);

/** Adesão pela API: cada teste cria a própria pessoa e o próprio plano. */

function aderir(int $pessoaId, int $planoId, array $troca = []): array
{
    return api('PUT', "/pessoas/$pessoaId/adesao", $troca + ['plano_id' => $planoId, 'dia_vencimento' => 10]);
}

function testeFichaSemAdesao(): int
{
    $id = cadastrar(pessoa());
    $ficha = corpo(api('GET', '/pessoas/' . $id))['data'] ?? [];

    afirmar('a ficha de quem não aderiu traz adesao null', array_key_exists('adesao', $ficha) && $ficha['adesao'] === null);
    afirmarIgual(
        ['codigo' => 'sem_adesao', 'parcelas_vencidas' => 0, 'devido_centavos' => 0],
        $ficha['situacao'] ?? [],
        'e a situação sem_adesao',
    );

    $naLista = array_values(array_filter(
        corpo(api('GET', '/pessoas'))['data'] ?? [],
        static fn (array $item): bool => ($item['id'] ?? 0) === $id,
    ));
    afirmarIgual('sem_adesao', $naLista[0]['situacao']['codigo'] ?? '', 'a lista de pessoas também devolve fichas');

    apagar($id);

    return 3;
}

function testeAderirETrocarDePlano(): int
{
    $id = cadastrar(pessoa());
    $plano = criarPlano(4500);
    $outro = criarPlano(8000);

    $resposta = aderir($id, (int) $plano['id'], ['desde' => '2024-03-15', 'email' => 'socio@exemplo.com']);
    $ficha = corpo($resposta)['data'] ?? [];

    afirmarIgual(200, $resposta['status'], 'aderir responde 200 com a ficha');
    afirmar('a matrícula é um inteiro', is_int($ficha['adesao']['matricula'] ?? null));
    afirmarIgual(
        [$plano['id'], $plano['nome'], 4500, '2024-03-15', 10, 'socio@exemplo.com', null],
        [
            $ficha['adesao']['plano_id'] ?? null, $ficha['adesao']['plano_nome'] ?? null,
            $ficha['adesao']['valor_centavos'] ?? null, $ficha['adesao']['desde'] ?? null,
            $ficha['adesao']['dia_vencimento'] ?? null, $ficha['adesao']['email'] ?? null,
            $ficha['adesao']['desligada_em'] ?? null,
        ],
        'com plano, valor, data, dia e e-mail',
    );
    afirmarIgual('em_dia', $ficha['situacao']['codigo'] ?? '', 'e o sócio começa em dia');

    $trocada = corpo(aderir($id, (int) $outro['id'], ['dia_vencimento' => 20]))['data'] ?? [];
    afirmarIgual(
        [$ficha['adesao']['matricula'], $outro['id'], 20, '2024-03-15'],
        [
            $trocada['adesao']['matricula'] ?? null, $trocada['adesao']['plano_id'] ?? null,
            $trocada['adesao']['dia_vencimento'] ?? null, $trocada['adesao']['desde'] ?? null,
        ],
        'aderir de novo troca o plano e mantém matrícula e data',
    );

    $emUso = api('DELETE', '/planos/' . $outro['id']);
    afirmarIgual(409, $emUso['status'], 'excluir plano em uso responde 409');
    afirmarIgual('plano_em_uso', corpo($emUso)['error']['code'] ?? '', 'com code plano_em_uso');

    $planos = array_column(corpo(api('GET', '/planos'))['data'] ?? [], 'socios', 'id');
    afirmarIgual([0, 1], [$planos[$plano['id']] ?? null, $planos[$outro['id']] ?? null], 'a lista de planos conta os sócios ativos');

    apagar($id);
    apagarPlano((int) $plano['id']);
    apagarPlano((int) $outro['id']);
    afirmarIgual(404, api('GET', '/pessoas/' . $id)['status'], 'excluir a pessoa leva a adesão junto e libera o plano');

    return 9;
}

function testeAdesaoInvalida(): int
{
    $id = cadastrar(pessoa());

    $resposta = api('PUT', "/pessoas/$id/adesao", ['plano_id' => 999999, 'dia_vencimento' => 31, 'email' => 'x']);
    afirmarIgual(422, $resposta['status'], 'adesão inválida responde 422');
    afirmarIgual(
        ['plano_id', 'dia_vencimento', 'email'],
        array_keys(corpo($resposta)['error']['fields'] ?? []),
        'com um erro por campo',
    );
    afirmarIgual(404, api('PUT', '/pessoas/999999/adesao', ['plano_id' => 1, 'dia_vencimento' => 10])['status'], 'pessoa inexistente responde 404');

    apagar($id);

    return 3;
}

function testeDesligarEReadmitir(): int
{
    $id = cadastrar(pessoa());
    $plano = criarPlano();
    aderir($id, (int) $plano['id']);

    $desligada = api('POST', "/pessoas/$id/adesao/desligamento");
    afirmarIgual(200, $desligada['status'], 'desligar responde 200 com a ficha');
    afirmarIgual('desligado', corpo($desligada)['data']['situacao']['codigo'] ?? '', 'e a situação vira desligado');
    afirmar(
        'com a data do desligamento',
        preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) (corpo($desligada)['data']['adesao']['desligada_em'] ?? '')) === 1,
    );

    $repetido = api('POST', "/pessoas/$id/adesao/desligamento");
    afirmarIgual([409, 'adesao_ja_desligada'], [$repetido['status'], corpo($repetido)['error']['code'] ?? ''], 'desligar duas vezes responde 409');

    $readmitida = api('DELETE', "/pessoas/$id/adesao/desligamento");
    afirmarIgual(
        [200, 'em_dia', null],
        [$readmitida['status'], corpo($readmitida)['data']['situacao']['codigo'] ?? '', corpo($readmitida)['data']['adesao']['desligada_em'] ?? null],
        'readmitir devolve o sócio ao quadro',
    );
    afirmarIgual(409, api('DELETE', "/pessoas/$id/adesao/desligamento")['status'], 'readmitir quem está ativo responde 409');

    $semAdesao = cadastrar(pessoa());
    afirmarIgual(404, api('POST', "/pessoas/$semAdesao/adesao/desligamento")['status'], 'desligar quem não aderiu responde 404');

    apagar($semAdesao);
    apagar($id);
    apagarPlano((int) $plano['id']);

    return 7;
}
