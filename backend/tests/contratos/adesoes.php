<?php

declare(strict_types=1);

use App\Domain\Adesao;
use App\Repository\AdesaoRepository;

/**
 * O contrato de AdesaoRepository, rodado contra o SQLite e contra o dublê.
 *
 * $pessoas (três ids) e $planos (dois ids) precisam existir de verdade no lado
 * do SQLite, porque lá a chave estrangeira é conferida.
 *
 * @param array{0: int, 1: int, 2: int} $pessoas
 * @param array{0: int, 1: int} $planos
 */
function contratoDeAdesoes(AdesaoRepository $adesoes, array $pessoas, array $planos, string $onde): int
{
    $casos = 0;
    [$ana, $bia, $caio] = $pessoas;
    [$individual, $familiar] = $planos;

    afirmarIgual([], $adesoes->todas(), "[$onde] começa sem nenhuma adesão");
    $casos++;

    $primeira = $adesoes->criar(new Adesao(null, $ana, $individual, '2026-03-15', 10, 'ana@exemplo.com', null));
    afirmar("[$onde] criar devolve a adesão com a matrícula", $primeira->id() !== null);
    $casos++;

    $lida = $adesoes->daPessoa($ana);
    afirmarIgual(
        [$primeira->id(), $ana, $individual, '2026-03-15', 10, 'ana@exemplo.com', null, true],
        [
            $lida?->id(), $lida?->pessoaId(), $lida?->planoId(), $lida?->desde(),
            $lida?->diaVencimento(), $lida?->email(), $lida?->desligadaEm(), $lida?->ativa(),
        ],
        "[$onde] daPessoa devolve todos os campos",
    );
    $casos++;
    afirmarIgual(null, $adesoes->daPessoa($bia), "[$onde] daPessoa de quem não aderiu devolve null");
    $casos++;
    afirmarIgual($ana, $adesoes->buscar((int) $primeira->id())?->pessoaId(), "[$onde] buscar acha pela matrícula");
    $casos++;
    afirmarIgual(null, $adesoes->buscar(9999), "[$onde] buscar de matrícula ausente devolve null");
    $casos++;

    $repetida = capturar(static fn (): Adesao => $adesoes->criar(
        new Adesao(null, $ana, $familiar, '2026-04-01', 5, null, null),
    ));
    afirmar("[$onde] a mesma pessoa não adere duas vezes", $repetida instanceof PDOException, 'recebi ' . $repetida::class);
    $casos++;

    $segunda = $adesoes->criar(new Adesao(null, $bia, $individual, '2026-05-02', 20, null, null));
    afirmarIgual(null, $adesoes->daPessoa($bia)?->email(), "[$onde] e-mail não informado volta null");
    $casos++;
    afirmarIgual(
        [$primeira->id(), $segunda->id()],
        array_map(static fn (Adesao $adesao): ?int => $adesao->id(), $adesoes->todas()),
        "[$onde] todas devolve em ordem de matrícula",
    );
    $casos++;

    afirmarIgual(2, $adesoes->contarDoPlano($individual), "[$onde] contarDoPlano conta as adesões do plano");
    $casos++;
    afirmarIgual(0, $adesoes->contarDoPlano($familiar), "[$onde] e devolve zero para plano sem ninguém");
    $casos++;

    $alterada = $primeira->comCondicoes($familiar, 5, null)->desligar('2026-12-01');
    afirmarIgual(true, $adesoes->atualizar($alterada), "[$onde] atualizar de adesão existente devolve true");
    $casos++;

    $relida = $adesoes->daPessoa($ana);
    afirmarIgual(
        [$familiar, 5, null, '2026-12-01', false, '2026-03-15'],
        [
            $relida?->planoId(), $relida?->diaVencimento(), $relida?->email(),
            $relida?->desligadaEm(), $relida?->ativa(), $relida?->desde(),
        ],
        "[$onde] e grava plano, dia, e-mail e desligamento sem mexer na data de adesão",
    );
    $casos++;
    afirmarIgual(
        false,
        $adesoes->atualizar(new Adesao(9999, $caio, $individual, '2026-01-01', 1, null, null)),
        "[$onde] atualizar de matrícula ausente devolve false",
    );
    $casos++;

    afirmarIgual(true, $adesoes->remover((int) $segunda->id()), "[$onde] remover de adesão existente devolve true");
    $casos++;
    afirmarIgual(false, $adesoes->remover((int) $segunda->id()), "[$onde] remover repetido devolve false");
    $casos++;

    $terceira = $adesoes->criar(new Adesao(null, $caio, $individual, '2026-06-01', 15, null, null));
    afirmar(
        "[$onde] a matrícula de quem saiu não é reaproveitada",
        (int) $terceira->id() > (int) $segunda->id(),
        'nova ' . $terceira->id() . ', removida ' . $segunda->id(),
    );
    $casos++;

    return $casos;
}
