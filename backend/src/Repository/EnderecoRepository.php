<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Endereco;

interface EnderecoRepository
{
    /**
     * @return Endereco[] ordenados pelo nome da pessoa, depois pelo id
     */
    public function todos(): array;

    public function buscar(int $id): ?Endereco;

    public function criar(Endereco $endereco): Endereco;

    /**
     * @return bool true quando o registro existe
     */
    public function atualizar(Endereco $endereco): bool;

    /**
     * @return bool true quando o registro existia e foi removido
     */
    public function remover(int $id): bool;
}
