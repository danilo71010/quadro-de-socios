<?php

declare(strict_types=1);

use App\Domain\PlanoValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Service\PlanoService;

function testeValidacaoDePlano(): int
{
    $casos = 0;
    $validador = new PlanoValidator();

    $certo = $validador->validar(['nome' => '  Plano   Familiar ', 'valor_centavos' => 8000]);
    afirmarIgual(true, $certo->valido(), 'nome e valor certos passam');
    $casos++;
    afirmarIgual(
        ['nome' => 'Plano Familiar', 'valor_centavos' => 8000],
        $certo->dados(),
        'com o nome sem espaços sobrando e o valor inteiro',
    );
    $casos++;

    afirmarIgual(8000, $validador->validar(['nome' => 'Familiar', 'valor_centavos' => '8000'])->dados()['valor_centavos'], 'valor em texto só com dígitos é aceito');
    $casos++;

    $recusas = [
        'O nome do plano é obrigatório.' => ['nome' => '', 'valor_centavos' => 100],
        'O nome do plano deve ter entre 2 e 60 caracteres.' => ['nome' => 'A', 'valor_centavos' => 100],
    ];

    foreach ($recusas as $mensagem => $dados) {
        afirmarIgual($mensagem, $validador->validar($dados)->erros()['nome'] ?? '', "nome: $mensagem");
        $casos++;
    }

    afirmarIgual(
        'O nome do plano deve ter entre 2 e 60 caracteres.',
        $validador->validar(['nome' => str_repeat('a', 61), 'valor_centavos' => 100])->erros()['nome'] ?? '',
        'nome com 61 caracteres é recusado',
    );
    $casos++;

    $valores = [
        'O valor mensal é obrigatório.' => [null, ''],
        'O valor mensal deve ser um número inteiro de centavos.' => [45.5, '45,00', 'abc', -100, true, [4500]],
        'O valor mensal deve ficar entre R$ 1,00 e R$ 10.000,00.' => [0, 99, 1000001],
    ];

    foreach ($valores as $mensagem => $lista) {
        foreach ($lista as $valor) {
            afirmarIgual(
                $mensagem,
                $validador->validar(['nome' => 'Plano', 'valor_centavos' => $valor])->erros()['valor_centavos'] ?? '',
                'valor ' . json_encode($valor) . ": $mensagem",
            );
            $casos++;
        }
    }

    afirmarIgual(true, $validador->validar(['nome' => 'Plano', 'valor_centavos' => 100])->valido(), 'R$ 1,00 é o menor valor aceito');
    $casos++;
    afirmarIgual(true, $validador->validar(['nome' => 'Plano', 'valor_centavos' => 1000000])->valido(), 'R$ 10.000,00 é o maior');
    $casos++;

    return $casos;
}

function testeServicoDePlanos(): int
{
    $casos = 0;
    $servico = new PlanoService(new PlanosEmMemoria(), new PlanoValidator(), new AdesoesEmMemoria());

    afirmarIgual([], $servico->listar(), 'catálogo vazio no começo');
    $casos++;

    $individual = $servico->criar(['nome' => 'Individual', 'valor_centavos' => 4500]);
    afirmarIgual([1, 'Individual', 4500], [$individual->id(), $individual->nome(), $individual->valorCentavos()], 'criar grava e devolve o plano');
    $casos++;

    $repetido = capturar(static fn () => $servico->criar(['nome' => 'individual', 'valor_centavos' => 100]));
    afirmarIgual(
        ['nome' => 'Já existe um plano com este nome.'],
        $repetido instanceof ValidationException ? $repetido->fields() : [],
        'nome repetido vira erro no campo nome',
    );
    $casos++;

    $doisErros = capturar(static fn () => $servico->criar(['nome' => 'Individual', 'valor_centavos' => 0]));
    afirmarIgual(
        ['nome', 'valor_centavos'],
        $doisErros instanceof ValidationException ? array_keys($doisErros->fields()) : [],
        'nome repetido e valor inválido chegam juntos',
    );
    $casos++;

    $alterado = $servico->atualizar(1, ['nome' => 'Individual', 'valor_centavos' => 5000]);
    afirmarIgual(5000, $alterado->valorCentavos(), 'atualizar com o próprio nome não acusa repetição');
    $casos++;

    $servico->criar(['nome' => 'Familiar', 'valor_centavos' => 8000]);
    $roubo = capturar(static fn () => $servico->atualizar(1, ['nome' => 'Familiar', 'valor_centavos' => 5000]));
    afirmar('atualizar para o nome de outro plano é recusado', $roubo instanceof ValidationException);
    $casos++;

    afirmar('buscar id ausente vira NotFoundException', capturar(static fn () => $servico->buscar(99)) instanceof NotFoundException);
    $casos++;
    afirmar(
        'atualizar id ausente responde 404 antes de validar',
        capturar(static fn () => $servico->atualizar(99, [])) instanceof NotFoundException,
    );
    $casos++;
    afirmar('remover id ausente vira NotFoundException', capturar(static fn () => $servico->remover(99)) instanceof NotFoundException);
    $casos++;

    $servico->remover(1);
    afirmarIgual(['Familiar'], array_map(static fn ($plano) => $plano->nome(), $servico->listar()), 'remover tira o plano do catálogo');
    $casos++;

    return $casos;
}
