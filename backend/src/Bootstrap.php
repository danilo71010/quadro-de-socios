<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\AdesaoController;
use App\Controller\BalancoController;
use App\Controller\CobrancaController;
use App\Controller\PessoaController;
use App\Controller\PlanoController;
use App\Database\Connection;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use Throwable;

/**
 * Composition root: orquestra o ciclo requisição → roteamento → resposta.
 * A montagem dos serviços fica em Servicos; o mapeamento de erros e as rotas,
 * em ErrorHandler e Routes.
 */
final class Bootstrap
{
    private ?Servicos $servicos = null;

    public function __construct(private readonly ErrorHandler $errorHandler = new ErrorHandler())
    {
    }

    public function handle(): Response
    {
        $request = Request::fromGlobals();
        $corsHeaders = (new Cors(Config::corsAllowedOrigins()))->headersFor($request);

        try {
            $response = $request->method() === 'OPTIONS'
                ? Response::noContent() // resposta ao preflight do navegador
                : $this->router()->dispatch($request);
        } catch (Throwable $exception) {
            $response = $this->errorHandler->toResponse($exception);
        }

        return $response->withHeaders($corsHeaders);
    }

    private function router(): Router
    {
        $router = new Router();

        // As fábricas adiam a criação do controller (e da conexão PDO) até que
        // uma rota dele seja realmente despachada.
        Routes::register($router, [
            'pessoas' => fn (): PessoaController
                => new PessoaController($this->servicos()->cadastro(), $this->servicos()->quadro()),
            'planos' => fn (): PlanoController => new PlanoController($this->servicos()->catalogo()),
            'adesoes' => fn (): AdesaoController
                => new AdesaoController($this->servicos()->adesao(), $this->servicos()->quadro()),
            'cobranca' => fn (): CobrancaController => new CobrancaController($this->servicos()->cobranca()),
            'balanco' => fn (): BalancoController => new BalancoController($this->servicos()->balanco()),
        ]);

        return $router;
    }

    /** Abre a conexão na primeira vez que um controller precisa de um serviço. */
    private function servicos(): Servicos
    {
        return $this->servicos ??= Servicos::comBanco(Connection::create(Config::dbPath()));
    }
}
