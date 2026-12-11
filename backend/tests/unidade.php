<?php

declare(strict_types=1);

/**
 * Suíte de unidade: nada de rede, nada de Apache, nada de banco em arquivo.
 *
 *   php backend/tests/unidade.php
 *   docker compose --profile testes run --rm unidade
 *
 * Cada grupo devolve quantos casos rodou; o contrato roda duas vezes, uma
 * contra o SQLite em memória e outra contra o dublê.
 */

require __DIR__ . '/assertivas.php';
require_once dirname(__DIR__) . '/src/autoload.php';
require_once __DIR__ . '/repositorioEmMemoria.php';
require_once __DIR__ . '/calendarioFixo.php';
require_once __DIR__ . '/secretariaDeTeste.php';
require_once __DIR__ . '/contrato.php';

// memoria/ tem os dublês, contratos/ o contrato de cada repositório novo.
foreach (['memoria', 'contratos', 'grupos'] as $pasta) {
    foreach (glob(__DIR__ . "/$pasta/*.php") ?: [] as $arquivo) {
        require_once $arquivo;
    }
}

/** SQLite em memória com o mesmo esquema do container: contrato sem arquivo. */
function bancoEmMemoria(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $esquema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
    afirmar('database/schema.sql precisa existir', $esquema !== false);
    $pdo->exec($esquema);

    return $pdo;
}

/**
 * No SQLite a chave estrangeira é conferida: as pessoas e os planos que o
 * contrato usa precisam existir no mesmo banco.
 *
 * @return array{0: PDO, 1: array{0: int, 1: int, 2: int}, 2: array{0: int, 1: int}}
 */
function bancoComPessoasEPlanos(): array
{
    $pdo = bancoEmMemoria();
    $pessoas = new App\Repository\PdoPessoaRepository($pdo);
    $planos = new App\Repository\PdoPlanoRepository($pdo);

    $ids = [];

    foreach (['11144477735', '52998224725', '12345678909'] as $indice => $cpf) {
        $ids[] = (int) $pessoas->criar(
            new App\Domain\Pessoa(null, "Pessoa $indice", new App\Domain\Cpf($cpf), 'MG-1', 'Ana Lima'),
        )->id();
    }

    return [
        $pdo,
        $ids,
        [
            (int) $planos->criar(new App\Domain\Plano(null, 'Individual', 4500))->id(),
            (int) $planos->criar(new App\Domain\Plano(null, 'Familiar', 8000))->id(),
        ],
    ];
}

function contratoDeAdesoesNoSqlite(): int
{
    [$pdo, $pessoas, $planos] = bancoComPessoasEPlanos();

    return contratoDeAdesoes(new App\Repository\PdoAdesaoRepository($pdo), $pessoas, $planos, 'sqlite');
}

function contratoDeMensalidadesNoSqlite(): int
{
    [$pdo, $pessoas, $planos] = bancoComPessoasEPlanos();
    $adesoes = new App\Repository\PdoAdesaoRepository($pdo);

    $matriculas = array_map(
        static fn (int $pessoa): int => (int) $adesoes->criar(
            new App\Domain\Adesao(null, $pessoa, $planos[0], '2026-01-01', 10, null, null),
        )->id(),
        [$pessoas[0], $pessoas[1]],
    );

    return contratoDeMensalidades(new App\Repository\PdoMensalidadeRepository($pdo), $matriculas, 'sqlite');
}

$testes = [
    'calendário' => 'testeCalendario',
    'competência' => 'testeCompetencia',
    'pedido' => 'testePedido',
    'cpf' => 'testeCpf',
    'validação' => 'testeValidacao',
    'resultado' => 'testeResultado',
    'rotas' => 'testeRotas',
    'serviço' => 'testeServico',
    'erros' => 'testeErros',
    'contrato: SQLite' => static fn (): int
        => contrato(new App\Repository\PdoPessoaRepository(bancoEmMemoria()), 'sqlite'),
    'contrato: memória' => static fn (): int => contrato(new PessoaRepositoryEmMemoria(), 'memória'),
    'plano: validação' => 'testeValidacaoDePlano',
    'plano: serviço' => 'testeServicoDePlanos',
    'planos: SQLite' => static fn (): int
        => contratoDePlanos(new App\Repository\PdoPlanoRepository(bancoEmMemoria()), 'sqlite'),
    'planos: memória' => static fn (): int => contratoDePlanos(new PlanosEmMemoria(), 'memória'),
    'plano em uso' => 'testePlanoEmUso',
    'adesão: validação' => 'testeValidacaoDeAdesao',
    'adesão: serviço' => 'testeServicoDeAdesao',
    'situação' => 'testeSituacaoDoSocio',
    'quadro' => 'testeQuadro',
    'adesões: SQLite' => 'contratoDeAdesoesNoSqlite',
    'adesões: memória' => static fn (): int
        => contratoDeAdesoes(new AdesoesEmMemoria(), [1, 2, 3], [1, 2], 'memória'),
    'mensalidade' => 'testeMensalidade',
    'lançamento' => 'testeLancamento',
    'baixa' => 'testeBaixa',
    'atraso' => 'testeAtraso',
    'mensalidades: SQLite' => 'contratoDeMensalidadesNoSqlite',
    'mensalidades: memória' => static fn (): int
        => contratoDeMensalidades(new MensalidadesEmMemoria(), [1, 2], 'memória'),
    'balanço' => 'testeBalanco',
    'demonstração' => 'testeAmostra',
    'demonstração no SQLite' => 'testeAmostraNoSqlite',
];

$inicio = hrtime(true);
$falhas = 0;
$casos = 0;

foreach ($testes as $nome => $funcao) {
    try {
        $quantos = $funcao();
        $casos += $quantos;
        echo "ok    $nome ($quantos casos)\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA $nome\n      "
            . str_replace("\n", "\n      ", $erro->getMessage()) . "\n";
    }
}

$duracao = (hrtime(true) - $inicio) / 1e6;

echo "\n" . count($testes) . " grupos, $casos casos, $falhas falha(s) em "
    . number_format($duracao, 1, ',', '.') . " ms\n";

exit($falhas === 0 ? 0 : 1);
