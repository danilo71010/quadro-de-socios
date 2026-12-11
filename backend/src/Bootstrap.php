<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\PessoaController;
use App\Controller\PlanoController;
use App\Database\Connection;
use App\Domain\PessoaValidator;
use App\Domain\PlanoValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoPessoaRepository;
use App\Repository\PdoPlanoRepository;
use App\Service\PessoaService;
use App\Service\PlanoService;
use PDO;
use Throwable;

/**
 * Composition root: monta as dependências e orquestra o ciclo
 * requisição → roteamento → resposta.
 * Mapeamento de erros e rotas ficam em ErrorHandler e Routes.
 */
final class Bootstrap
{
    private ?PDO $pdo = null;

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
            'pessoas' => fn (): PessoaController => new PessoaController($this->pessoaService()),
            'planos' => fn (): PlanoController => new PlanoController($this->planoService()),
        ]);

        return $router;
    }

    private function pessoaService(): PessoaService
    {
        return new PessoaService(new PdoPessoaRepository($this->pdo()), new PessoaValidator());
    }

    private function planoService(): PlanoService
    {
        return new PlanoService(new PdoPlanoRepository($this->pdo()), new PlanoValidator());
    }

    /** Uma conexão por requisição, aberta só quando alguém precisa dela. */
    private function pdo(): PDO
    {
        return $this->pdo ??= Connection::create(Config::dbPath());
    }
}
