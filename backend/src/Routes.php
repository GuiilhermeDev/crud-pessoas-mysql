<?php

declare(strict_types=1);

namespace App;

use App\Controller\EnderecoController;
use App\Controller\PessoaController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

/**
 * Tabela de rotas da API.
 * Separada do Bootstrap para que um novo endpoint não exija
 * editar a composição de dependências.
 *
 * Os controllers entram como fábricas (callable): só são construídos quando
 * uma rota deles casa. /health e caminhos inexistentes não abrem conexão com
 * o banco.
 */
final class Routes
{
    /**
     * @param callable(): PessoaController   $pessoas
     * @param callable(): EnderecoController $enderecos
     */
    public static function register(Router $router, callable $pessoas, callable $enderecos): void
    {
        $router->get('/health', static fn (): Response => Response::json(['status' => 'ok']));

        self::recurso($router, '/pessoas', $pessoas);
        self::recurso($router, '/enderecos', $enderecos);
    }

    /**
     * As cinco rotas de um CRUD: listar, criar, buscar, atualizar e remover.
     *
     * @param callable(): (PessoaController|EnderecoController) $controller
     */
    private static function recurso(Router $router, string $base, callable $controller): void
    {
        $router->get($base, static fn (): Response => $controller()->index());
        $router->post($base, static fn (Request $request): Response => $controller()->store($request));

        $router->get(
            $base . '/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->show((int) $params['id']),
        );
        $router->put(
            $base . '/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->update($request, (int) $params['id']),
        );
        $router->delete(
            $base . '/{id:int}',
            static fn (Request $request, array $params): Response => $controller()->destroy((int) $params['id']),
        );
    }
}
