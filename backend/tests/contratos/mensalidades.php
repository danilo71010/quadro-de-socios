<?php

declare(strict_types=1);

use App\Domain\Mensalidade;
use App\Repository\MensalidadeRepository;

/**
 * O contrato de MensalidadeRepository, rodado contra o SQLite e contra o dublê.
 *
 * @param array{0: int, 1: int} $adesoes matrículas que existem de verdade no lado do SQLite
 */
function contratoDeMensalidades(MensalidadeRepository $mensalidades, array $adesoes, string $onde): int
{
    $casos = 0;
    [$ana, $bia] = $adesoes;

    $competencias = static fn (array $lista): array => array_map(
        static fn (Mensalidade $m): string => $m->adesaoId() . ':' . $m->competencia(),
        $lista,
    );

    afirmarIgual([], $mensalidades->todas(), "[$onde] começa sem nenhuma mensalidade");
    $casos++;

    $novembro = $mensalidades->criar(new Mensalidade(null, $ana, '2026-11', '2026-11-10', 4500, null, null));
    afirmar("[$onde] criar devolve a mensalidade com id", $novembro->id() !== null);
    $casos++;

    $lida = $mensalidades->buscar((int) $novembro->id());
    afirmarIgual(
        [$ana, '2026-11', '2026-11-10', 4500, null, null, false],
        [$lida?->adesaoId(), $lida?->competencia(), $lida?->vencimento(), $lida?->valorCentavos(), $lida?->pagaEm(), $lida?->forma(), $lida?->paga()],
        "[$onde] buscar devolve todos os campos, em aberto",
    );
    $casos++;
    afirmarIgual(null, $mensalidades->buscar(9999), "[$onde] buscar de id ausente devolve null");
    $casos++;

    $repetida = capturar(static fn (): Mensalidade => $mensalidades->criar(
        new Mensalidade(null, $ana, '2026-11', '2026-11-20', 9900, null, null),
    ));
    afirmar("[$onde] a mesma adesão não tem duas mensalidades no mesmo mês", $repetida instanceof PDOException, 'recebi ' . $repetida::class);
    $casos++;

    $dezembro = $mensalidades->criar(new Mensalidade(null, $ana, '2026-12', '2026-12-10', 4500, null, null));
    $outubroDaBia = $mensalidades->criar(new Mensalidade(null, $bia, '2026-10', '2026-10-05', 8000, null, null));
    $mensalidades->criar(new Mensalidade(null, $bia, '2026-11', '2026-11-05', 8000, null, null));

    afirmarIgual(
        ["$bia:2026-10", "$ana:2026-11", "$bia:2026-11", "$ana:2026-12"],
        $competencias($mensalidades->todas()),
        "[$onde] todas vem por competência e, no mesmo mês, por ordem de lançamento",
    );
    $casos++;
    afirmarIgual(
        ["$ana:2026-12", "$ana:2026-11"],
        $competencias($mensalidades->daAdesao($ana)),
        "[$onde] daAdesao traz só as do sócio, da mais nova para a mais antiga",
    );
    $casos++;
    afirmarIgual([], $mensalidades->daAdesao(9999), "[$onde] daAdesao sem mensalidade devolve lista vazia");
    $casos++;
    afirmarIgual(
        ["$ana:2026-11", "$bia:2026-11"],
        $competencias($mensalidades->daCompetencia('2026-11')),
        "[$onde] daCompetencia traz só as do mês",
    );
    $casos++;

    $paga = $novembro->baixar('2026-11-08', 'pix');
    afirmarIgual(true, $mensalidades->atualizar($paga), "[$onde] atualizar de mensalidade existente devolve true");
    $casos++;

    $relida = $mensalidades->buscar((int) $novembro->id());
    afirmarIgual(
        ['2026-11-08', 'pix', true, 4500, '2026-11-10'],
        [$relida?->pagaEm(), $relida?->forma(), $relida?->paga(), $relida?->valorCentavos(), $relida?->vencimento()],
        "[$onde] e grava a baixa sem mexer em valor e vencimento",
    );
    $casos++;
    afirmarIgual(
        ["$bia:2026-10", "$bia:2026-11", "$ana:2026-12"],
        $competencias($mensalidades->emAberto()),
        "[$onde] emAberto deixa de fora a que foi paga",
    );
    $casos++;

    $mensalidades->atualizar($paga->estornar());
    afirmarIgual(
        [null, null],
        [$mensalidades->buscar((int) $novembro->id())?->pagaEm(), $mensalidades->buscar((int) $novembro->id())?->forma()],
        "[$onde] estornar limpa data e forma",
    );
    $casos++;

    afirmarIgual(
        false,
        $mensalidades->atualizar(new Mensalidade(9999, $ana, '2026-01', '2026-01-10', 100, null, null)),
        "[$onde] atualizar de id ausente devolve false",
    );
    $casos++;

    afirmarIgual(true, $mensalidades->remover((int) $outubroDaBia->id()), "[$onde] remover de id existente devolve true");
    $casos++;
    afirmarIgual(false, $mensalidades->remover((int) $outubroDaBia->id()), "[$onde] remover repetido devolve false");
    $casos++;
    afirmarIgual(3, count($mensalidades->todas()), "[$onde] e sobram as outras três");
    $casos++;
    afirmar("[$onde] a de dezembro continua lá", $mensalidades->buscar((int) $dezembro->id()) !== null);
    $casos++;

    return $casos;
}
