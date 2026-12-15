<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Endereço de uma pessoa (segundo cadastro do sistema).
 *
 * pessoaNome é só informação de leitura, preenchida pelo repositório com um
 * JOIN para a listagem mostrar de quem é o endereço; não é gravada.
 */
final class Endereco
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $pessoaId,
        private readonly string $cep,
        private readonly string $logradouro,
        private readonly string $numero,
        private readonly string $complemento,
        private readonly string $bairro,
        private readonly string $cidade,
        private readonly string $uf,
        private readonly ?string $pessoaNome = null,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function pessoaId(): int
    {
        return $this->pessoaId;
    }

    /** Só os 8 dígitos. */
    public function cep(): string
    {
        return $this->cep;
    }

    public function logradouro(): string
    {
        return $this->logradouro;
    }

    public function numero(): string
    {
        return $this->numero;
    }

    public function complemento(): string
    {
        return $this->complemento;
    }

    public function bairro(): string
    {
        return $this->bairro;
    }

    public function cidade(): string
    {
        return $this->cidade;
    }

    public function uf(): string
    {
        return $this->uf;
    }

    public function pessoaNome(): ?string
    {
        return $this->pessoaNome;
    }

    public function comId(int $id): self
    {
        return new self(
            $id,
            $this->pessoaId,
            $this->cep,
            $this->logradouro,
            $this->numero,
            $this->complemento,
            $this->bairro,
            $this->cidade,
            $this->uf,
            $this->pessoaNome,
        );
    }
}
