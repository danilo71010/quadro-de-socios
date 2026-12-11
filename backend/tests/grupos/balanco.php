<?php

declare(strict_types=1);

use App\Amostra\Semeador;
use App\Domain\Cpf;
use App\Exception\ValidationException;

/**
 * Cenário do balanço, com hoje = 10/12/2026:
 *   Ana  — Individual (R$ 45), vence dia 5,  desde outubro:  pagou out e nov, dezembro venceu.
 *   Bia  — Familiar (R$ 80),   vence dia 20, desde novembro: pagou nov, dezembro a vencer.
 *   Caio — Individual (R$ 45), vence dia 10, desde outubro:  não pagou nada; dezembro vence hoje.
 *   Dora — só cadastro.
 */
function secretariaDoBalanco(): SecretariaDeTeste
{
    $s = new SecretariaDeTeste('2026-12-10');
    $individual = $s->plano('Individual', 4500);
    $familiar = $s->plano('Familiar', 8000);

    $ana = $s->pessoa('Ana Clara', '111.444.777-35');
    $bia = $s->pessoa('Bia Prado', '529.982.247-25');
    $caio = $s->pessoa('Caio Lima', '123.456.789-09');
    $s->pessoa('Dora Reis', '390.533.447-05');

    $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 5, 'desde' => '2026-10-01']);
    $s->adesao->registrar($bia, ['plano_id' => $familiar, 'dia_vencimento' => 20, 'desde' => '2026-11-01']);
    $s->adesao->registrar($caio, ['plano_id' => $individual, 'dia_vencimento' => 10, 'desde' => '2026-10-01']);

    foreach (['2026-10', '2026-11', '2026-12'] as $mes) {
        $s->cobranca->lancar(['competencia' => $mes]);
    }

    foreach ([$ana, $bia] as $pessoa) {
        foreach ($s->cobranca->daPessoa($pessoa) as $cobranca) {
            if ($cobranca->mensalidade()->competencia() !== '2026-12') {
                $s->cobranca->baixar(
                    (int) $cobranca->mensalidade()->id(),
                    ['forma' => 'pix', 'paga_em' => $cobranca->mensalidade()->vencimento()],
                );
            }
        }
    }

    return $s;
}

function testeBalanco(): int
{
    $casos = 0;
    $s = secretariaDoBalanco();
    $balanco = $s->servicos->balanco()->doMes(null);

    afirmarIgual(['2026-12', '2026-12-10'], [$balanco['mes'], $balanco['hoje']], 'sem mês informado, o balanço é do mês atual');
    $casos++;

    afirmarIgual(
        ['em_dia' => 1, 'atrasado' => 2, 'desligado' => 0, 'sem_adesao' => 1],
        $balanco['socios'],
        'conta as pessoas por situação',
    );
    $casos++;

    afirmarIgual(
        [
            'lancadas' => 3,
            'pagas' => 0,
            'previsto_centavos' => 17000,
            'recebido_centavos' => 0,
            'a_vencer_centavos' => 12500,
            'vencido_centavos' => 4500,
        ],
        $balanco['do_mes'],
        'do mês: previsto, recebido, a vencer (inclui a que vence hoje) e vencido',
    );
    $casos++;

    afirmarIgual(13500, $balanco['divida_centavos'], 'a dívida soma o vencido de todos os meses');
    $casos++;

    afirmarIgual(
        [
            ['competencia' => '2026-07', 'previsto_centavos' => 0, 'recebido_centavos' => 0],
            ['competencia' => '2026-08', 'previsto_centavos' => 0, 'recebido_centavos' => 0],
            ['competencia' => '2026-09', 'previsto_centavos' => 0, 'recebido_centavos' => 0],
            ['competencia' => '2026-10', 'previsto_centavos' => 9000, 'recebido_centavos' => 4500],
            ['competencia' => '2026-11', 'previsto_centavos' => 17000, 'recebido_centavos' => 12500],
            ['competencia' => '2026-12', 'previsto_centavos' => 17000, 'recebido_centavos' => 0],
        ],
        $balanco['meses'],
        'seis meses em ordem, com zero nos meses sem lançamento',
    );
    $casos++;

    afirmarIgual(
        [['Familiar', 8000, 1], ['Individual', 4500, 2]],
        array_map(static fn (array $p): array => [$p['nome'], $p['valor_centavos'], $p['socios']], $balanco['planos']),
        'sócios ativos por plano, em ordem de nome',
    );
    $casos++;

    afirmarIgual(
        [['Caio Lima', 2, 9000], ['Ana Clara', 1, 4500]],
        array_map(static fn (array $d): array => [$d['nome'], $d['parcelas'], $d['devido_centavos']], $balanco['devedores']),
        'devedores do maior para o menor',
    );
    $casos++;
    afirmar('cada devedor traz o id da pessoa, para abrir a ficha', is_int($balanco['devedores'][0]['pessoa_id'] ?? null));
    $casos++;

    $novembro = $s->servicos->balanco()->doMes('2026-11');
    afirmarIgual(
        [
            'lancadas' => 3,
            'pagas' => 2,
            'previsto_centavos' => 17000,
            'recebido_centavos' => 12500,
            'a_vencer_centavos' => 0,
            'vencido_centavos' => 4500,
        ],
        $novembro['do_mes'],
        'balanço de um mês passado',
    );
    $casos++;
    afirmarIgual(
        ['2026-06', '2026-11'],
        [$novembro['meses'][0]['competencia'], $novembro['meses'][5]['competencia']],
        'e os seis meses terminam no mês pedido',
    );
    $casos++;
    afirmarIgual($balanco['socios'], $novembro['socios'], 'a contagem por situação é sempre a de hoje');
    $casos++;

    $invalido = capturar(static fn () => $s->servicos->balanco()->doMes('novembro'));
    afirmarIgual(
        ['mes' => 'Informe o mês no formato AAAA-MM.'],
        $invalido instanceof ValidationException ? $invalido->fields() : [],
        'mês mal formado vira erro no campo mes',
    );
    $casos++;

    $vazio = (new SecretariaDeTeste('2026-12-10'))->servicos->balanco()->doMes(null);
    afirmarIgual(
        [0, 0, [], [], 6],
        [$vazio['do_mes']['previsto_centavos'], $vazio['divida_centavos'], $vazio['planos'], $vazio['devedores'], count($vazio['meses'])],
        'associação vazia: tudo zero e nenhuma lista faltando',
    );
    $casos++;

    return $casos;
}

function testeAmostra(): int
{
    $casos = 0;
    $s = new SecretariaDeTeste('2026-12-10');

    afirmarIgual(true, Semeador::semear($s->servicos), 'banco vazio recebe os dados de demonstração');
    $casos++;

    $fichas = $s->quadro->fichas();
    afirmarIgual([4, 16], [count($s->catalogo->listar()), count($fichas)], 'quatro planos e dezesseis pessoas');
    $casos++;

    $porSituacao = array_count_values(array_map(static fn ($f): string => $f->situacao()->codigo(), $fichas));
    ksort($porSituacao);
    afirmarIgual(
        ['atrasado' => 4, 'desligado' => 1, 'em_dia' => 9, 'sem_adesao' => 2],
        $porSituacao,
        'com gente em cada situação',
    );
    $casos++;

    $cpfs = array_map(static fn ($f): Cpf => $f->pessoa()->cpf(), $fichas);
    afirmarIgual(
        [],
        array_values(array_filter($cpfs, static fn (Cpf $cpf): bool => !$cpf->valido())),
        'todo CPF da demonstração tem dígito verificador certo',
    );
    $casos++;
    afirmarIgual(16, count(array_unique(array_map(static fn (Cpf $cpf): string => $cpf->digitos(), $cpfs))), 'e nenhum se repete');
    $casos++;

    $emails = array_values(array_filter(array_map(static fn ($f): ?string => $f->adesao()?->email(), $fichas)));
    afirmar('os sócios têm e-mail de contato', count($emails) >= 10, 'achei ' . count($emails));
    $casos++;
    afirmarIgual(
        [],
        array_values(array_filter($emails, static fn (string $email): bool => !str_ends_with($email, '@exemplo.com'))),
        'e todo e-mail é do domínio fictício exemplo.com',
    );
    $casos++;

    $meses = array_values(array_unique(array_map(
        static fn ($m): string => $m->competencia(),
        $s->mensalidades->todas(),
    )));
    afirmarIgual(
        ['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'],
        $meses,
        'seis meses de mensalidades, terminando no mês atual',
    );
    $casos++;

    $formas = array_unique(array_filter(array_map(static fn ($m): ?string => $m->forma(), $s->mensalidades->todas())));
    afirmar('as baixas usam mais de uma forma de pagamento', count($formas) >= 3, implode(',', $formas));
    $casos++;

    $antes = count($s->mensalidades->todas());
    afirmarIgual(false, Semeador::semear($s->servicos), 'rodar de novo não carrega nada');
    $casos++;
    afirmarIgual([16, $antes], [count($s->quadro->fichas()), count($s->mensalidades->todas())], 'e não duplica pessoas nem mensalidades');
    $casos++;

    $soPlano = new SecretariaDeTeste('2026-12-10');
    $soPlano->plano('Meu plano', 1000);
    afirmarIgual(false, Semeador::semear($soPlano->servicos), 'banco que já tem um plano não é vazio: fica como está');
    $casos++;

    $soPessoa = new SecretariaDeTeste('2026-12-10');
    $soPessoa->pessoa('Ana Clara', '111.444.777-35');
    afirmarIgual(false, Semeador::semear($soPessoa->servicos), 'banco que já tem uma pessoa também');
    $casos++;
    afirmarIgual(1, count($soPessoa->quadro->fichas()), 'e a pessoa que estava lá continua sozinha');
    $casos++;

    $janeiro = new SecretariaDeTeste('2027-01-02');
    Semeador::semear($janeiro->servicos);
    $todas = $janeiro->mensalidades->todas();
    afirmarIgual(
        ['2026-08', '2027-01'],
        [$todas[0]->competencia(), $todas[count($todas) - 1]->competencia()],
        'a demonstração acompanha a data: carregada em janeiro, vai de agosto a janeiro',
    );
    $casos++;

    return $casos;
}

/**
 * A mesma carga, agora no SQLite de verdade (com chave estrangeira ligada):
 * o balanço tem que sair idêntico ao dos dublês.
 */
function testeAmostraNoSqlite(): int
{
    $casos = 0;
    $pdo = bancoEmMemoria();

    $noBanco = new App\Servicos(
        new App\Repository\PdoPessoaRepository($pdo),
        new App\Repository\PdoPlanoRepository($pdo),
        new App\Repository\PdoAdesaoRepository($pdo),
        new App\Repository\PdoMensalidadeRepository($pdo),
        new CalendarioFixo('2026-12-10'),
    );

    afirmarIgual(true, Semeador::semear($noBanco), 'a carga passa pelas restrições do banco');
    $casos++;

    $emMemoria = new SecretariaDeTeste('2026-12-10');
    Semeador::semear($emMemoria->servicos);

    afirmarIgual(
        $emMemoria->servicos->balanco()->doMes(null),
        $noBanco->balanco()->doMes(null),
        'o balanço do SQLite é igual ao dos dublês, número por número',
    );
    $casos++;

    afirmarIgual(false, Semeador::semear($noBanco), 'e a segunda carga no banco também não faz nada');
    $casos++;

    return $casos;
}
