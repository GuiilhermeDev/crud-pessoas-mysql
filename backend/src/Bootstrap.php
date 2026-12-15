<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use App\Controller\EnderecoController;
use App\Controller\PessoaController;
use App\Database\Connection;
use App\Domain\EnderecoValidator;
use App\Domain\PessoaValidator;
use App\Http\Cors;
use App\Http\ErrorHandler;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\PdoEnderecoRepository;
use App\Repository\PdoPessoaRepository;
use App\Service\EnderecoService;
use App\Service\PessoaService;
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

        // As fábricas adiam a criação dos controllers (e da conexão PDO) até
        // que uma rota deles seja realmente despachada.
        Routes::register(
            $router,
            fn (): PessoaController => new PessoaController(
                new PessoaService(new PdoPessoaRepository($this->pdo()), new PessoaValidator()),
            ),
            fn (): EnderecoController => new EnderecoController(
                new EnderecoService(
                    new PdoEnderecoRepository($this->pdo()),
                    new PdoPessoaRepository($this->pdo()),
                    new EnderecoValidator(),
                ),
            ),
        );

        return $router;
    }

    /** Uma única conexão por requisição, aberta só quando necessária. */
    private function pdo(): PDO
    {
        return $this->pdo ??= Connection::fromConfig();
    }
}
