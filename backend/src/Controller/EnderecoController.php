<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Endereco;
use App\Http\EnderecoPresenter;
use App\Http\Request;
use App\Http\Response;
use App\Service\EnderecoService;

final class EnderecoController
{
    public function __construct(private readonly EnderecoService $service)
    {
    }

    public function index(): Response
    {
        $enderecos = array_map(
            static fn (Endereco $endereco): array => EnderecoPresenter::toArray($endereco),
            $this->service->listar(),
        );

        return Response::json([
            'data' => $enderecos,
            'meta' => ['total' => count($enderecos)],
        ]);
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => EnderecoPresenter::toArray($this->service->buscar($id))]);
    }

    public function store(Request $request): Response
    {
        $endereco = $this->service->criar($request->json());

        return Response::json(
            ['data' => EnderecoPresenter::toArray($endereco)],
            201,
            ['Location' => '/enderecos/' . $endereco->id()],
        );
    }

    public function update(Request $request, int $id): Response
    {
        return Response::json(['data' => EnderecoPresenter::toArray($this->service->atualizar($id, $request->json()))]);
    }

    public function destroy(int $id): Response
    {
        $this->service->remover($id);

        return Response::noContent();
    }
}
