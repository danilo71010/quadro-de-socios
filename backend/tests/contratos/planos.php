<?php

declare(strict_types=1);

use App\Domain\Plano;
use App\Repository\PlanoRepository;

/** O contrato de PlanoRepository, rodado contra o SQLite e contra o dublê. */
function contratoDePlanos(PlanoRepository $planos, string $onde): int
{
    $casos = 0;

    afirmarIgual([], $planos->todos(), "[$onde] o catálogo começa vazio");
    $casos++;

    $individual = $planos->criar(new Plano(null, 'Individual', 4500));
    afirmar("[$onde] criar devolve o plano com id", $individual->id() !== null);
    $casos++;
    afirmarIgual(
        ['Individual', 4500],
        [$individual->nome(), $individual->valorCentavos()],
        "[$onde] com nome e valor em centavos",
    );
    $casos++;

    $lido = $planos->buscar((int) $individual->id());
    afirmarIgual(4500, $lido?->valorCentavos(), "[$onde] buscar devolve o valor como inteiro");
    $casos++;
    afirmarIgual(null, $planos->buscar(99), "[$onde] buscar de id ausente devolve null");
    $casos++;

    afirmarIgual(
        $individual->id(),
        $planos->buscarPorNome('INDIVIDUAL')?->id(),
        "[$onde] buscarPorNome não diferencia maiúsculas",
    );
    $casos++;
    afirmarIgual(null, $planos->buscarPorNome('Familiar'), "[$onde] buscarPorNome de nome ausente devolve null");
    $casos++;

    $planos->criar(new Plano(null, 'familiar', 8000));
    $planos->criar(new Plano(null, 'Estudante', 2500));
    afirmarIgual(
        ['Estudante', 'familiar', 'Individual'],
        array_map(static fn (Plano $plano): string => $plano->nome(), $planos->todos()),
        "[$onde] todos ordena por nome sem diferenciar maiúsculas",
    );
    $casos++;

    afirmarIgual(
        true,
        $planos->atualizar(new Plano((int) $individual->id(), 'Individual', 5000)),
        "[$onde] atualizar de id existente devolve true",
    );
    $casos++;
    afirmarIgual(5000, $planos->buscar((int) $individual->id())?->valorCentavos(), "[$onde] e o valor novo fica gravado");
    $casos++;
    afirmarIgual(false, $planos->atualizar(new Plano(99, 'Fantasma', 100)), "[$onde] atualizar de id ausente devolve false");
    $casos++;

    $repetido = capturar(static fn (): Plano => $planos->criar(new Plano(null, 'ESTUDANTE', 100)));
    afirmar("[$onde] nome repetido é recusado, mesmo com outra caixa", $repetido instanceof PDOException, 'recebi ' . $repetido::class);
    $casos++;

    afirmarIgual(true, $planos->remover((int) $individual->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(false, $planos->remover((int) $individual->id()), "[$onde] remover repetido devolve false");
    $casos++;
    afirmarIgual(2, count($planos->todos()), "[$onde] e sobram os outros dois");
    $casos++;

    return $casos;
}
