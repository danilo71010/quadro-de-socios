<?php

declare(strict_types=1);

namespace App;

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use InvalidArgumentException;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * Cada controller entra como fábrica (callable): só é construído quando uma
 * rota dele casa. /health e caminhos inexistentes não abrem conexão com o
 * banco.
 */
final class Routes
{
    /** Nomes das fábricas que register() espera receber. */
    public const CONTROLLERS = ['pessoas', 'planos', 'adesoes'];

    /**
     * @param array<string, callable> $controllers uma fábrica por nome de CONTROLLERS
     */
    public static function register(Router $router, array $controllers): void
    {
        $faltando = array_diff(self::CONTROLLERS, array_keys($controllers));

        if ($faltando !== []) {
            throw new InvalidArgumentException('Faltou a fábrica de: ' . implode(', ', $faltando) . '.');
        }

        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        self::pessoas($router, $controllers['pessoas']);
        self::planos($router, $controllers['planos']);
        self::adesoes($router, $controllers['adesoes']);
    }

    private static function adesoes(Router $router, callable $controller): void
    {
        $router->put(
            '/pessoas/{id:int}/adesao',
            static fn (Request $request, array $params): Response => $controller()->registrar($request, (int) $params['id']),
        );
        $router->post(
            '/pessoas/{id:int}/adesao/desligamento',
            static fn (Request $request, array $params): Response => $controller()->desligar((int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}/adesao/desligamento',
            static fn (Request $request, array $params): Response => $controller()->readmitir((int) $params['id']),
        );
    }

    private static function pessoas(Router $router, callable $controller): void
    {
        $router->get('/pessoas', static fn (): Response => $controller()->index());
        $router->post('/pessoas', static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/pessoas/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
    }

    private static function planos(Router $router, callable $controller): void
    {
        $router->get('/planos', static fn (): Response => $controller()->index());
        $router->post('/planos', static fn (Request $request): Response => $controller()->store($request));

        $router->put(
            '/planos/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            '/planos/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
    }
}
