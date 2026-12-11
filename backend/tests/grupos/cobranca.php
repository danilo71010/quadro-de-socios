<?php

declare(strict_types=1);

use App\Domain\Mensalidade;
use App\Exception\NotFoundException;
use App\Exception\RegraVioladaException;
use App\Exception\ValidationException;

function testeMensalidade(): int
{
    $casos = 0;
    $aberta = new Mensalidade(1, 1, '2026-12', '2026-12-10', 4500, null, null);

    afirmarIgual('a_vencer', $aberta->estadoEm('2026-12-09'), 'antes do vencimento está a vencer');
    $casos++;
    afirmarIgual('a_vencer', $aberta->estadoEm('2026-12-10'), 'no dia do vencimento ainda não venceu');
    $casos++;
    afirmarIgual('vencida', $aberta->estadoEm('2026-12-11'), 'no dia seguinte está vencida');
    $casos++;

    $paga = $aberta->baixar('2026-12-20', 'dinheiro');
    afirmarIgual('paga', $paga->estadoEm('2027-01-15'), 'paga é paga, mesmo com atraso e muito depois');
    $casos++;
    afirmarIgual([true, false], [$paga->paga(), $aberta->paga()], 'baixar devolve uma cópia; a original não muda');
    $casos++;
    afirmarIgual('vencida', $paga->estornar()->estadoEm('2026-12-11'), 'estornar devolve a mensalidade ao estado em aberto');
    $casos++;

    return $casos;
}

/** @return array{0: SecretariaDeTeste, 1: int, 2: int, 3: int, 4: int} secretaria, ana, bia, caio, plano */
function secretariaComTresPessoas(string $hoje): array
{
    $s = new SecretariaDeTeste($hoje);
    $individual = $s->plano('Individual', 4500);

    return [
        $s,
        $s->pessoa('Ana Clara', '111.444.777-35'),
        $s->pessoa('Bia Prado', '529.982.247-25'),
        $s->pessoa('Caio Lima', '123.456.789-09'),
        $individual,
    ];
}

function testeLancamento(): int
{
    $casos = 0;
    [$s, $ana, $bia, $caio, $individual] = secretariaComTresPessoas('2026-12-10');
    $familiar = $s->plano('Familiar', 8000);

    $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 5, 'desde' => '2026-10-20']);
    $s->adesao->registrar($bia, ['plano_id' => $familiar, 'dia_vencimento' => 28, 'desde' => '2026-12-01']);
    $s->adesao->registrar($caio, ['plano_id' => $individual, 'dia_vencimento' => 10, 'desde' => '2026-01-01']);
    $s->adesao->desligar($caio);

    afirmarIgual(
        ['competencia' => '2026-12', 'criadas' => 2, 'existentes' => 0],
        $s->cobranca->lancar(['competencia' => '2026-12']),
        'lança uma mensalidade por sócio ativo; o desligado fica de fora',
    );
    $casos++;

    $doMes = $s->cobranca->daCompetencia('2026-12');
    afirmarIgual(
        [['Ana Clara', '2026-12-05', 4500, 'vencida'], ['Bia Prado', '2026-12-28', 8000, 'a_vencer']],
        array_map(
            static fn ($c): array => [$c->pessoaNome(), $c->mensalidade()->vencimento(), $c->mensalidade()->valorCentavos(), $c->estado()],
            $doMes,
        ),
        'cada uma com o dia de vencimento do sócio, o valor do plano dele e o estado de hoje',
    );
    $casos++;

    afirmarIgual(
        ['competencia' => '2026-12', 'criadas' => 0, 'existentes' => 2],
        $s->cobranca->lancar(['competencia' => '2026-12']),
        'lançar o mesmo mês de novo não duplica nada',
    );
    $casos++;

    afirmarIgual(
        ['competencia' => '2026-11', 'criadas' => 1, 'existentes' => 0],
        $s->cobranca->lancar(['competencia' => '2026-11']),
        'mês anterior: só quem já tinha aderido até o fim daquele mês',
    );
    $casos++;

    $s->catalogo->atualizar($individual, ['nome' => 'Individual', 'valor_centavos' => 5000]);
    $s->cobranca->lancar(['competencia' => '2027-01']);
    afirmarIgual(
        [5000, 4500],
        [
            $s->cobranca->daCompetencia('2027-01')[0]->mensalidade()->valorCentavos(),
            $s->cobranca->daCompetencia('2026-12')[0]->mensalidade()->valorCentavos(),
        ],
        'reajuste do plano vale para os próximos lançamentos; o que já foi lançado não muda',
    );
    $casos++;

    $recusas = [
        'Informe o mês no formato AAAA-MM.' => [[], ['competencia' => '12/2026'], ['competencia' => '2026-13']],
        'Só é possível lançar até o mês que vem.' => [['competencia' => '2027-02']],
    ];

    foreach ($recusas as $mensagem => $entradas) {
        foreach ($entradas as $dados) {
            $erro = capturar(static fn () => $s->cobranca->lancar($dados));
            afirmarIgual(
                ['competencia' => $mensagem],
                $erro instanceof ValidationException ? $erro->fields() : [],
                'lançar ' . json_encode($dados) . ": $mensagem",
            );
            $casos++;
        }
    }

    afirmarIgual('2026-12', $s->cobranca->daCompetencia(null)[0]->mensalidade()->competencia(), 'sem mês informado, a lista é a do mês atual');
    $casos++;
    afirmar(
        'mês mal formado na consulta vira ValidationException',
        capturar(static fn () => $s->cobranca->daCompetencia('dezembro')) instanceof ValidationException,
    );
    $casos++;

    afirmarIgual(
        ['2027-01', '2026-12', '2026-11'],
        array_map(static fn ($c): string => $c->mensalidade()->competencia(), $s->cobranca->daPessoa($ana)),
        'daPessoa traz as mensalidades do sócio, da mais nova para a mais antiga',
    );
    $casos++;
    afirmarIgual([], $s->cobranca->daPessoa($caio), 'sócio sem lançamento devolve lista vazia');
    $casos++;
    afirmar('daPessoa de pessoa inexistente vira NotFoundException', capturar(static fn () => $s->cobranca->daPessoa(999)) instanceof NotFoundException);
    $casos++;

    return $casos;
}

function testeBaixa(): int
{
    $casos = 0;
    [$s, $ana, , , $individual] = secretariaComTresPessoas('2026-12-10');
    $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 5, 'desde' => '2026-11-01']);
    $s->cobranca->lancar(['competencia' => '2026-12']);
    $id = (int) $s->cobranca->daPessoa($ana)[0]->mensalidade()->id();

    $recusas = [
        ['forma', [], 'Escolha a forma de pagamento.'],
        ['forma', ['forma' => 'cheque'], 'Escolha a forma de pagamento.'],
        ['paga_em', ['forma' => 'pix', 'paga_em' => '08/12/2026'], 'A data do pagamento deve estar no formato AAAA-MM-DD.'],
        ['paga_em', ['forma' => 'pix', 'paga_em' => '2026-12-11'], 'A data do pagamento não pode ser futura.'],
    ];

    foreach ($recusas as [$campo, $dados, $mensagem]) {
        $erro = capturar(static fn () => $s->cobranca->baixar($id, $dados));
        afirmarIgual($mensagem, $erro instanceof ValidationException ? ($erro->fields()[$campo] ?? '') : '', "baixa $campo: $mensagem");
        $casos++;
    }

    $paga = $s->cobranca->baixar($id, ['forma' => 'pix']);
    afirmarIgual(
        ['2026-12-10', 'pix', 'paga', 'Ana Clara'],
        [$paga->mensalidade()->pagaEm(), $paga->mensalidade()->forma(), $paga->estado(), $paga->pessoaNome()],
        'baixa sem data vale hoje',
    );
    $casos++;

    $deNovo = capturar(static fn () => $s->cobranca->baixar($id, ['forma' => 'dinheiro']));
    afirmarIgual('mensalidade_ja_paga', $deNovo instanceof RegraVioladaException ? $deNovo->codigo() : $deNovo::class, 'dar baixa duas vezes é regra violada');
    $casos++;

    $cancelarPaga = capturar(static fn () => $s->cobranca->cancelar($id));
    afirmarIgual('mensalidade_paga', $cancelarPaga instanceof RegraVioladaException ? $cancelarPaga->codigo() : $cancelarPaga::class, 'mensalidade paga não pode ser cancelada');
    $casos++;

    $estornada = $s->cobranca->estornar($id);
    afirmarIgual([null, 'vencida'], [$estornada->mensalidade()->pagaEm(), $estornada->estado()], 'estornar desfaz a baixa');
    $casos++;

    $semBaixa = capturar(static fn () => $s->cobranca->estornar($id));
    afirmarIgual('mensalidade_nao_paga', $semBaixa instanceof RegraVioladaException ? $semBaixa->codigo() : $semBaixa::class, 'estornar o que não foi pago é regra violada');
    $casos++;

    $retroativa = $s->cobranca->baixar($id, ['forma' => 'dinheiro', 'paga_em' => '2026-12-03']);
    afirmarIgual('2026-12-03', $retroativa->mensalidade()->pagaEm(), 'a baixa aceita a data em que o pagamento aconteceu');
    $casos++;

    $s->cobranca->estornar($id);
    $s->cobranca->cancelar($id);
    afirmarIgual([], $s->cobranca->daPessoa($ana), 'cancelar remove a mensalidade em aberto');
    $casos++;

    $ausentes = [
        'baixar' => static fn () => $s->cobranca->baixar(999, ['forma' => 'pix']),
        'estornar' => static fn () => $s->cobranca->estornar(999),
        'cancelar' => static fn () => $s->cobranca->cancelar(999),
    ];

    foreach ($ausentes as $acao => $chamada) {
        afirmar("$acao mensalidade inexistente vira NotFoundException", capturar($chamada) instanceof NotFoundException);
        $casos++;
    }

    return $casos;
}

function testeAtraso(): int
{
    $casos = 0;
    [$s, $ana, $bia, , $individual] = secretariaComTresPessoas('2026-12-10');
    $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 5, 'desde' => '2026-10-01']);
    $s->adesao->registrar($bia, ['plano_id' => $individual, 'dia_vencimento' => 20, 'desde' => '2026-10-01']);

    foreach (['2026-10', '2026-11', '2026-12'] as $mes) {
        $s->cobranca->lancar(['competencia' => $mes]);
    }

    $situacao = static function (int $pessoa) use ($s): array {
        $lida = $s->quadro->ficha($pessoa)->situacao();

        return [$lida->codigo(), $lida->parcelasVencidas(), $lida->devidoCentavos()];
    };

    afirmarIgual(['atrasado', 3, 13500], $situacao($ana), 'três vencidas e nenhuma paga: atrasado, com parcelas e valor');
    $casos++;
    afirmarIgual(['atrasado', 2, 9000], $situacao($bia), 'a de dezembro vence dia 20 e ainda não conta');
    $casos++;

    foreach ($s->cobranca->daPessoa($bia) as $cobranca) {
        if ($cobranca->estado() === 'vencida') {
            $s->cobranca->baixar((int) $cobranca->mensalidade()->id(), ['forma' => 'pix']);
        }
    }

    afirmarIgual(['em_dia', 0, 0], $situacao($bia), 'pagou as vencidas: em dia, mesmo com uma a vencer em aberto');
    $casos++;

    $s->calendario->avancarPara('2026-12-21');
    afirmarIgual(['atrasado', 1, 4500], $situacao($bia), 'o dia passa e ninguém mexe no banco: a situação muda sozinha');
    $casos++;

    afirmarIgual(
        ['Ana Clara' => 'atrasado', 'Bia Prado' => 'atrasado', 'Caio Lima' => 'sem_adesao'],
        array_column(
            array_map(static fn ($f): array => [$f->pessoa()->nome(), $f->situacao()->codigo()], $s->quadro->fichas()),
            1,
            0,
        ),
        'a lista de fichas calcula a mesma situação da ficha individual',
    );
    $casos++;

    $s->adesao->desligar($ana);
    afirmarIgual(['desligado', 3, 13500], $situacao($ana), 'desligado devendo: desligado, e a dívida continua na ficha');
    $casos++;

    $comHistorico = capturar(static fn () => $s->quadro->excluir($ana));
    afirmarIgual(
        'pessoa_com_mensalidades',
        $comHistorico instanceof RegraVioladaException ? $comHistorico->codigo() : $comHistorico::class,
        'pessoa com mensalidade lançada não pode ser excluída',
    );
    $casos++;
    afirmar('e continua cadastrada, com a adesão', $s->pessoas->buscar($ana) !== null && $s->adesoes->daPessoa($ana) !== null);
    $casos++;

    foreach ($s->cobranca->daPessoa($ana) as $cobranca) {
        $s->cobranca->cancelar((int) $cobranca->mensalidade()->id());
    }

    $s->quadro->excluir($ana);
    afirmarIgual(null, $s->pessoas->buscar($ana), 'canceladas as mensalidades, a exclusão passa');
    $casos++;

    return $casos;
}
