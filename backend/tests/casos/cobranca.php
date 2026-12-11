<?php

declare(strict_types=1);

/**
 * Mensalidades pela API.
 *
 * O lançamento vale para todos os sócios ativos, então estes testes usam
 * competências de 1990 e sócios com adesão em 1989: o banco pode ter os dados
 * de demonstração (todos com adesão recente) sem que nada deles seja tocado.
 */

/** @return array{0: int, 1: array<string, mixed>} id da pessoa e o plano */
function socioAntigo(int $dia = 10): array
{
    $id = cadastrar(pessoa());
    $plano = criarPlano(4500);
    aderir($id, (int) $plano['id'], ['desde' => '1989-12-01', 'dia_vencimento' => $dia]);

    return [$id, $plano];
}

/** Desfaz tudo o que um teste criou, na ordem que as regras exigem. */
function desfazerSocio(int $id, array $plano): void
{
    foreach (corpo(api('GET', "/pessoas/$id/mensalidades"))['data'] ?? [] as $mensalidade) {
        api('DELETE', '/mensalidades/' . $mensalidade['id'] . '/pagamento');
        api('DELETE', '/mensalidades/' . $mensalidade['id']);
    }

    apagar($id);
    apagarPlano((int) $plano['id']);
}

function testeLancarCompetencia(): int
{
    [$id, $plano] = socioAntigo(10);

    $resposta = api('POST', '/mensalidades/lancamento', ['competencia' => '1990-01']);
    $resultado = corpo($resposta)['data'] ?? [];

    afirmarIgual(200, $resposta['status'], 'lançar responde 200');
    afirmarIgual('1990-01', $resultado['competencia'] ?? '', 'com a competência lançada');
    afirmar('e pelo menos uma mensalidade criada', ($resultado['criadas'] ?? 0) >= 1, (string) json_encode($resultado));

    $doSocio = corpo(api('GET', "/pessoas/$id/mensalidades"))['data'] ?? [];
    afirmarIgual(1, count($doSocio), 'o sócio recebe uma mensalidade');
    afirmarIgual(
        ['1990-01', '1990-01-10', 4500, null, null, 'vencida', $id],
        [
            $doSocio[0]['competencia'] ?? null, $doSocio[0]['vencimento'] ?? null, $doSocio[0]['valor_centavos'] ?? null,
            $doSocio[0]['paga_em'] ?? null, $doSocio[0]['forma'] ?? null, $doSocio[0]['estado'] ?? null,
            $doSocio[0]['pessoa_id'] ?? null,
        ],
        'com vencimento no dia do sócio, valor do plano e estado vencida',
    );

    $repetido = corpo(api('POST', '/mensalidades/lancamento', ['competencia' => '1990-01']))['data'] ?? [];
    afirmarIgual(0, $repetido['criadas'] ?? -1, 'lançar de novo não cria nada');
    afirmar('e informa as que já existiam', ($repetido['existentes'] ?? 0) >= 1);

    $doMes = corpo(api('GET', '/mensalidades?competencia=1990-01'));
    afirmar('a lista do mês contém a do sócio', in_array($id, array_column($doMes['data'] ?? [], 'pessoa_id'), true));
    afirmarIgual('1990-01', $doMes['meta']['competencia'] ?? '', 'e diz de que mês é');

    $ficha = corpo(api('GET', '/pessoas/' . $id))['data'] ?? [];
    afirmarIgual(
        ['codigo' => 'atrasado', 'parcelas_vencidas' => 1, 'devido_centavos' => 4500],
        $ficha['situacao'] ?? [],
        'a ficha passa a dizer atrasado, com parcelas e valor',
    );

    desfazerSocio($id, $plano);

    return 10;
}

function testeLancamentoInvalido(): int
{
    $formato = api('POST', '/mensalidades/lancamento', ['competencia' => '01/1990']);
    afirmarIgual(422, $formato['status'], 'competência mal formada responde 422');
    afirmar('com erro no campo competencia', isset(corpo($formato)['error']['fields']['competencia']));

    $futuro = api('POST', '/mensalidades/lancamento', ['competencia' => '2999-01']);
    afirmarIgual(422, $futuro['status'], 'competência distante no futuro responde 422');

    afirmarIgual(422, api('GET', '/mensalidades?competencia=janeiro')['status'], 'consulta com mês mal formado responde 422');
    afirmarIgual(200, api('GET', '/mensalidades')['status'], 'consulta sem mês usa o mês atual');
    afirmarIgual(404, api('GET', '/pessoas/999999/mensalidades')['status'], 'mensalidades de pessoa inexistente responde 404');

    return 6;
}

function testeBaixaEstornoECancelamento(): int
{
    [$id, $plano] = socioAntigo(15);
    api('POST', '/mensalidades/lancamento', ['competencia' => '1990-02']);
    $mensalidade = (int) (corpo(api('GET', "/pessoas/$id/mensalidades"))['data'][0]['id'] ?? 0);

    $invalida = api('PUT', "/mensalidades/$mensalidade/pagamento", ['forma' => 'cheque', 'paga_em' => '2999-01-01']);
    afirmarIgual(422, $invalida['status'], 'baixa inválida responde 422');
    afirmarIgual(['paga_em', 'forma'], array_keys(corpo($invalida)['error']['fields'] ?? []), 'com um erro por campo');

    $baixa = api('PUT', "/mensalidades/$mensalidade/pagamento", ['forma' => 'pix', 'paga_em' => '1990-02-14']);
    afirmarIgual(200, $baixa['status'], 'baixa responde 200');
    afirmarIgual(
        ['1990-02-14', 'pix', 'paga'],
        [corpo($baixa)['data']['paga_em'] ?? null, corpo($baixa)['data']['forma'] ?? null, corpo($baixa)['data']['estado'] ?? null],
        'com data, forma e estado paga',
    );
    afirmarIgual('em_dia', corpo(api('GET', '/pessoas/' . $id))['data']['situacao']['codigo'] ?? '', 'e o sócio volta a ficar em dia');

    $repetida = api('PUT', "/mensalidades/$mensalidade/pagamento", ['forma' => 'pix']);
    afirmarIgual([409, 'mensalidade_ja_paga'], [$repetida['status'], corpo($repetida)['error']['code'] ?? ''], 'baixa repetida responde 409');

    $cancelarPaga = api('DELETE', "/mensalidades/$mensalidade");
    afirmarIgual([409, 'mensalidade_paga'], [$cancelarPaga['status'], corpo($cancelarPaga)['error']['code'] ?? ''], 'cancelar mensalidade paga responde 409');

    $excluir = api('DELETE', '/pessoas/' . $id);
    afirmarIgual([409, 'pessoa_com_mensalidades'], [$excluir['status'], corpo($excluir)['error']['code'] ?? ''], 'excluir pessoa com mensalidade responde 409');

    $estorno = api('DELETE', "/mensalidades/$mensalidade/pagamento");
    afirmarIgual(
        [200, null, 'vencida'],
        [$estorno['status'], corpo($estorno)['data']['paga_em'] ?? null, corpo($estorno)['data']['estado'] ?? null],
        'estorno devolve a mensalidade em aberto',
    );
    afirmarIgual(409, api('DELETE', "/mensalidades/$mensalidade/pagamento")['status'], 'estornar duas vezes responde 409');

    afirmarIgual(204, api('DELETE', "/mensalidades/$mensalidade")['status'], 'cancelar mensalidade em aberto responde 204');
    afirmarIgual(404, api('DELETE', "/mensalidades/$mensalidade")['status'], 'cancelar de novo responde 404');
    afirmarIgual(404, api('PUT', '/mensalidades/999999/pagamento', ['forma' => 'pix'])['status'], 'baixa em mensalidade inexistente responde 404');

    desfazerSocio($id, $plano);
    afirmarIgual(404, api('GET', '/pessoas/' . $id)['status'], 'sem mensalidades, a pessoa pode ser excluída');

    return 14;
}
