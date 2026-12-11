<?php

declare(strict_types=1);

use App\Exception\HttpException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Routes;

/**
 * O roteador e a tabela de rotas, sem servidor HTTP.
 *
 * Dois pontos fixados aqui: (1) {id:int} recusa valor não numérico antes de
 * qualquer consulta; (2) o controller é uma fábrica, então /health e 404 não
 * constroem o controller nem abrem conexão com o banco.
 */

function pedidoDeTeste(string $metodo, string $caminho): Request
{
    $_SERVER['REQUEST_METHOD'] = $metodo;
    $_SERVER['REQUEST_URI'] = $caminho;
    $_SERVER['CONTENT_TYPE'] = 'application/json';

    return Request::fromGlobals();
}

function testeRotas(): int
{
    $casos = 0;
    $construcoes = 0;

    $router = new Router();

    $fabrica = static function () use (&$construcoes): never {
        $construcoes++;

        throw new RuntimeException('a fábrica não deveria ser chamada');
    };

    // Uma fábrica por controller; todas contam no mesmo contador.
    Routes::register($router, array_fill_keys(Routes::CONTROLLERS, $fabrica));

    $health = $router->dispatch(pedidoDeTeste('GET', '/health'));
    afirmarIgual(200, $health->status, '/health responde 200');
    $casos++;
    afirmarIgual(0, $construcoes, '/health não constrói o controller nem abre PDO');
    $casos++;

    $ausente = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas/abc')));
    afirmar(
        'id não numérico não casa com {id:int}',
        $ausente instanceof HttpException
            && $ausente->status() === 404
            && $ausente->errorCode() === 'route_not_found',
        'recebi ' . $ausente::class,
    );
    $casos++;
    afirmarIgual(0, $construcoes, 'e o controller segue sem ser construído');
    $casos++;

    $disparou = capturar(static fn (): Response => $router->dispatch(pedidoDeTeste('GET', '/pessoas')));
    afirmar(
        'a fábrica é chamada quando a rota casa',
        $disparou instanceof RuntimeException,
        'recebi ' . $disparou::class,
    );
    $casos++;
    afirmarIgual(1, $construcoes, 'uma única vez por requisição');
    $casos++;

    $rotas = [
        ['GET', '/planos'], ['DELETE', '/planos/3'],
        ['PUT', '/pessoas/3/adesao'], ['POST', '/pessoas/3/adesao/desligamento'],
        ['DELETE', '/pessoas/3/adesao/desligamento'],
        ['GET', '/mensalidades'], ['POST', '/mensalidades/lancamento'],
        ['GET', '/pessoas/3/mensalidades'], ['PUT', '/mensalidades/3/pagamento'],
        ['DELETE', '/mensalidades/3/pagamento'], ['DELETE', '/mensalidades/3'],
        ['GET', '/balanco'],
    ];

    foreach ($rotas as [$metodo, $caminho]) {
        $antes = $construcoes;
        capturar(static fn (): Response => $router->dispatch(pedidoDeTeste($metodo, $caminho)));
        afirmarIgual($antes + 1, $construcoes, "$metodo $caminho constrói o controller dele");
        $casos++;
    }

    $faltando = capturar(static function (): void {
        Routes::register(new Router(), []);
    });
    afirmar(
        'registrar as rotas sem as fábricas falha na hora, não na primeira requisição',
        $faltando instanceof InvalidArgumentException,
        'recebi ' . $faltando::class,
    );
    $casos++;

    $tipoInvalido = capturar(static function (): void {
        (new Router())->get('/x/{id:uuid}', static fn (): Response => Response::json([]));
    });
    afirmar(
        'tipo de parâmetro desconhecido falha no registro da rota',
        $tipoInvalido instanceof InvalidArgumentException,
        'recebi ' . $tipoInvalido::class,
    );
    $casos++;

    unset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['CONTENT_TYPE']);

    return $casos;
}
