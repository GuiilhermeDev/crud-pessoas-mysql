<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Endereco;
use App\Domain\EnderecoValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\EnderecoRepository;
use App\Repository\PessoaRepository;

/**
 * Regras de negócio do cadastro de endereços.
 */
final class EnderecoService
{
    public const MENSAGEM_PESSOA_INEXISTENTE = 'A pessoa selecionada não existe.';

    public function __construct(
        private readonly EnderecoRepository $enderecos,
        private readonly PessoaRepository $pessoas,
        private readonly EnderecoValidator $validator,
    ) {
    }

    /**
     * @return Endereco[]
     */
    public function listar(): array
    {
        return $this->enderecos->todos();
    }

    public function buscar(int $id): Endereco
    {
        return $this->enderecos->buscar($id) ?? throw new NotFoundException('Endereço não encontrado.');
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function criar(array $dados): Endereco
    {
        $criado = $this->enderecos->criar($this->montar(null, $this->validar($dados)));

        // Relê para devolver também o nome da pessoa (vem do JOIN).
        return $this->buscar((int) $criado->id());
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados): Endereco
    {
        $this->buscar($id);

        if (!$this->enderecos->atualizar($this->montar($id, $this->validar($dados)))) {
            throw new NotFoundException('Endereço não encontrado.');
        }

        return $this->buscar($id);
    }

    public function remover(int $id): void
    {
        if (!$this->enderecos->remover($id)) {
            throw new NotFoundException('Endereço não encontrado.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, string>
     */
    private function validar(array $dados): array
    {
        $resultado = $this->validator->validar($dados);

        // A chave estrangeira também recusaria, mas com um 409 genérico; aqui o
        // usuário recebe o erro apontando o campo, como nos demais.
        if (!isset($resultado->erros()['pessoa_id'])
            && $this->pessoas->buscar((int) $resultado->dados()['pessoa_id']) === null) {
            $resultado = $resultado->comErro('pessoa_id', self::MENSAGEM_PESSOA_INEXISTENTE);
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        return $resultado->dados();
    }

    /**
     * @param array<string, string> $dados
     */
    private function montar(?int $id, array $dados): Endereco
    {
        return new Endereco(
            $id,
            (int) $dados['pessoa_id'],
            $dados['cep'],
            $dados['logradouro'],
            $dados['numero'],
            $dados['complemento'],
            $dados['bairro'],
            $dados['cidade'],
            $dados['uf'],
        );
    }
}
