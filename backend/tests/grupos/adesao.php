<?php

declare(strict_types=1);

use App\Domain\Adesao;
use App\Domain\AdesaoValidator;
use App\Domain\SituacaoDoSocio;
use App\Exception\NotFoundException;
use App\Exception\RegraVioladaException;
use App\Exception\ValidationException;

function testeValidacaoDeAdesao(): int
{
    $casos = 0;
    $validador = new AdesaoValidator();
    $hoje = '2026-12-10';

    $certa = $validador->validar(
        ['plano_id' => 2, 'dia_vencimento' => '10', 'desde' => '2026-03-15', 'email' => ' Ana@Exemplo.com '],
        $hoje,
    );
    afirmarIgual(true, $certa->valido(), 'adesão completa passa');
    $casos++;
    afirmarIgual(
        ['plano_id' => 2, 'dia_vencimento' => 10, 'desde' => '2026-03-15', 'email' => 'ana@exemplo.com'],
        $certa->dados(),
        'com números inteiros e e-mail em minúsculas',
    );
    $casos++;

    $minima = $validador->validar(['plano_id' => 1, 'dia_vencimento' => 5], $hoje);
    afirmarIgual(
        ['desde' => '2026-12-10', 'email' => null],
        ['desde' => $minima->dados()['desde'], 'email' => $minima->dados()['email']],
        'sem data, a adesão é de hoje; sem e-mail, fica null',
    );
    $casos++;

    $recusas = [
        ['plano_id', [], 'Escolha um plano.'],
        ['plano_id', ['plano_id' => 'abc'], 'Escolha um plano.'],
        ['plano_id', ['plano_id' => 0], 'Escolha um plano.'],
        ['dia_vencimento', [], 'O dia de vencimento é obrigatório.'],
        ['dia_vencimento', ['dia_vencimento' => 0], 'O dia de vencimento deve ficar entre 1 e 28.'],
        ['dia_vencimento', ['dia_vencimento' => 29], 'O dia de vencimento deve ficar entre 1 e 28.'],
        ['dia_vencimento', ['dia_vencimento' => 'dez'], 'O dia de vencimento deve ficar entre 1 e 28.'],
        ['desde', ['desde' => '15/03/2026'], 'A data de adesão deve estar no formato AAAA-MM-DD.'],
        ['desde', ['desde' => '2026-02-30'], 'A data de adesão deve estar no formato AAAA-MM-DD.'],
        ['desde', ['desde' => '2026-12-11'], 'A data de adesão não pode ser futura.'],
        ['email', ['email' => 'ana@'], 'O e-mail informado é inválido.'],
        ['email', ['email' => str_repeat('a', 115) . '@exemplo.com'], 'O e-mail deve ter no máximo 120 caracteres.'],
    ];

    foreach ($recusas as [$campo, $dados, $mensagem]) {
        afirmarIgual(
            $mensagem,
            $validador->validar($dados, $hoje)->erros()[$campo] ?? '',
            $campo . ' ' . json_encode($dados, JSON_UNESCAPED_UNICODE) . ": $mensagem",
        );
        $casos++;
    }

    afirmarIgual(
        true,
        $validador->validar(['plano_id' => 1, 'dia_vencimento' => 28, 'desde' => $hoje], $hoje)->valido(),
        'dia 28 e data de hoje são aceitos',
    );
    $casos++;

    return $casos;
}

function testeSituacaoDoSocio(): int
{
    $casos = 0;
    $ativa = new Adesao(1, 1, 1, '2026-01-01', 10, null, null);
    $desligada = $ativa->desligar('2026-11-30');

    $leitura = static fn (SituacaoDoSocio $s): array => [$s->codigo(), $s->parcelasVencidas(), $s->devidoCentavos()];

    afirmarIgual(['sem_adesao', 0, 0], $leitura(SituacaoDoSocio::avaliar(null)), 'quem não aderiu está sem adesão');
    $casos++;
    afirmarIgual(['em_dia', 0, 0], $leitura(SituacaoDoSocio::avaliar($ativa)), 'sócio sem nada vencido está em dia');
    $casos++;
    afirmarIgual(
        ['atrasado', 2, 9000],
        $leitura(SituacaoDoSocio::avaliar($ativa, 2, 9000)),
        'com parcelas vencidas está atrasado, e a situação diz quantas e quanto',
    );
    $casos++;
    afirmarIgual(
        ['desligado', 1, 4500],
        $leitura(SituacaoDoSocio::avaliar($desligada, 1, 4500)),
        'desligado continua desligado mesmo devendo, mas a dívida aparece',
    );
    $casos++;

    return $casos;
}

function testeServicoDeAdesao(): int
{
    $casos = 0;
    $s = new SecretariaDeTeste('2026-12-10');
    $ana = $s->pessoa('Ana Clara', '111.444.777-35');
    $individual = $s->plano('Individual', 4500);
    $familiar = $s->plano('Familiar', 8000);

    $adesao = $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 10, 'email' => 'ana@exemplo.com']);
    afirmarIgual(
        [1, $ana, $individual, '2026-12-10', 10, 'ana@exemplo.com', true],
        [$adesao->id(), $adesao->pessoaId(), $adesao->planoId(), $adesao->desde(), $adesao->diaVencimento(), $adesao->email(), $adesao->ativa()],
        'registrar cria a adesão com matrícula e data de hoje',
    );
    $casos++;

    $trocada = $s->adesao->registrar($ana, ['plano_id' => $familiar, 'dia_vencimento' => 20, 'desde' => '2020-01-01']);
    afirmarIgual(
        [1, $familiar, 20, null, '2026-12-10'],
        [$trocada->id(), $trocada->planoId(), $trocada->diaVencimento(), $trocada->email(), $trocada->desde()],
        'registrar de novo troca plano, dia e e-mail; matrícula e data de adesão ficam',
    );
    $casos++;
    afirmarIgual(1, count($s->adesoes->todas()), 'e continua existindo uma adesão só');
    $casos++;

    $semPlano = capturar(static fn () => $s->adesao->registrar($ana, ['plano_id' => 999, 'dia_vencimento' => 10]));
    afirmarIgual(
        ['plano_id' => 'O plano escolhido não existe.'],
        $semPlano instanceof ValidationException ? $semPlano->fields() : [],
        'plano inexistente vira erro no campo plano_id',
    );
    $casos++;

    $invalida = capturar(static fn () => $s->adesao->registrar($ana, ['dia_vencimento' => 40, 'email' => 'x']));
    afirmarIgual(
        ['plano_id', 'dia_vencimento', 'email'],
        $invalida instanceof ValidationException ? array_keys($invalida->fields()) : [],
        'campos inválidos chegam todos juntos',
    );
    $casos++;

    afirmar(
        'registrar adesão de pessoa inexistente vira NotFoundException',
        capturar(static fn () => $s->adesao->registrar(999, ['plano_id' => $individual, 'dia_vencimento' => 10])) instanceof NotFoundException,
    );
    $casos++;

    $desligada = $s->adesao->desligar($ana);
    afirmarIgual(['2026-12-10', false], [$desligada->desligadaEm(), $desligada->ativa()], 'desligar grava o dia de hoje');
    $casos++;

    $deNovo = capturar(static fn () => $s->adesao->desligar($ana));
    afirmar('desligar quem já está desligado é regra violada', $deNovo instanceof RegraVioladaException, 'recebi ' . $deNovo::class);
    $casos++;
    afirmarIgual('adesao_ja_desligada', $deNovo instanceof RegraVioladaException ? $deNovo->codigo() : '', 'com o código da regra');
    $casos++;

    $readmitida = $s->adesao->readmitir($ana);
    afirmarIgual([null, true, 1], [$readmitida->desligadaEm(), $readmitida->ativa(), $readmitida->id()], 'readmitir reativa a mesma matrícula');
    $casos++;

    $ativa = capturar(static fn () => $s->adesao->readmitir($ana));
    afirmarIgual('adesao_ativa', $ativa instanceof RegraVioladaException ? $ativa->codigo() : '', 'readmitir quem está ativo é regra violada');
    $casos++;

    $bia = $s->pessoa('Bia Prado', '529.982.247-25');
    afirmar(
        'desligar quem nunca aderiu vira NotFoundException',
        capturar(static fn () => $s->adesao->desligar($bia)) instanceof NotFoundException,
    );
    $casos++;

    $antiga = $s->adesao->registrar($bia, ['plano_id' => $individual, 'dia_vencimento' => 5, 'desde' => '2024-02-29']);
    afirmarIgual('2024-02-29', $antiga->desde(), 'na primeira adesão a data pode ser antiga (sócio que já existia)');
    $casos++;

    return $casos;
}

function testePlanoEmUso(): int
{
    $casos = 0;
    $s = new SecretariaDeTeste();
    $ana = $s->pessoa('Ana Clara', '111.444.777-35');
    $bia = $s->pessoa('Bia Prado', '529.982.247-25');
    $individual = $s->plano('Individual', 4500);
    $familiar = $s->plano('Familiar', 8000);

    $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 10]);
    $s->adesao->registrar($bia, ['plano_id' => $individual, 'dia_vencimento' => 10]);
    $s->adesao->desligar($bia);

    $porPlano = $s->catalogo->sociosPorPlano();
    ksort($porPlano); // a ordem das chaves segue a do catálogo (nome); aqui só o conteúdo importa

    afirmarIgual(
        [$individual => 1, $familiar => 0],
        $porPlano,
        'sociosPorPlano conta só os ativos, e traz zero para plano vazio',
    );
    $casos++;

    $emUso = capturar(static fn () => $s->catalogo->remover($individual));
    afirmar('plano com adesão não pode ser excluído', $emUso instanceof RegraVioladaException, 'recebi ' . $emUso::class);
    $casos++;
    afirmarIgual('plano_em_uso', $emUso instanceof RegraVioladaException ? $emUso->codigo() : '', 'com o código plano_em_uso');
    $casos++;
    afirmarIgual(2, count($s->catalogo->listar()), 'e o plano continua no catálogo');
    $casos++;

    $s->catalogo->remover($familiar);
    afirmarIgual(1, count($s->catalogo->listar()), 'plano sem ninguém é excluído normalmente');
    $casos++;

    return $casos;
}

function testeQuadro(): int
{
    $casos = 0;
    $s = new SecretariaDeTeste();
    $zeca = $s->pessoa('Zeca Prado', '529.982.247-25');
    $ana = $s->pessoa('Ana Clara', '111.444.777-35');
    $caio = $s->pessoa('Caio Lima', '123.456.789-09');
    $individual = $s->plano('Individual', 4500);

    $s->adesao->registrar($ana, ['plano_id' => $individual, 'dia_vencimento' => 10]);
    $s->adesao->registrar($caio, ['plano_id' => $individual, 'dia_vencimento' => 10]);
    $s->adesao->desligar($caio);

    $fichas = $s->quadro->fichas();
    afirmarIgual(
        [['Ana Clara', 'em_dia'], ['Caio Lima', 'desligado'], ['Zeca Prado', 'sem_adesao']],
        array_map(static fn ($ficha): array => [$ficha->pessoa()->nome(), $ficha->situacao()->codigo()], $fichas),
        'fichas vêm em ordem de nome, cada uma com a situação',
    );
    $casos++;
    afirmarIgual(
        ['Individual', 4500, 1],
        [$fichas[0]->plano()?->nome(), $fichas[0]->plano()?->valorCentavos(), $fichas[0]->adesao()?->id()],
        'a ficha do sócio traz o plano e a matrícula',
    );
    $casos++;
    afirmarIgual([null, null], [$fichas[2]->adesao(), $fichas[2]->plano()], 'a de quem não aderiu traz adesão e plano nulos');
    $casos++;

    afirmarIgual('Ana Clara', $s->quadro->ficha($ana)->pessoa()->nome(), 'ficha busca uma pessoa só');
    $casos++;
    afirmar('ficha de pessoa inexistente vira NotFoundException', capturar(static fn () => $s->quadro->ficha(999)) instanceof NotFoundException);
    $casos++;

    $s->quadro->excluir($ana);
    afirmarIgual([null, null], [$s->pessoas->buscar($ana), $s->adesoes->daPessoa($ana)], 'excluir leva a pessoa e a adesão dela');
    $casos++;
    $s->quadro->excluir($zeca);
    afirmarIgual(1, count($s->quadro->fichas()), 'excluir quem não aderiu também funciona');
    $casos++;
    afirmar('excluir pessoa inexistente vira NotFoundException', capturar(static fn () => $s->quadro->excluir(999)) instanceof NotFoundException);
    $casos++;

    return $casos;
}
