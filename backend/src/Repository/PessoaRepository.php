<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Pessoa;

/**
 * Contrato de persistência. O serviço depende desta abstração — foi o que
 * permitiu trocar o SQLite pelo MySQL sem alterar as regras de negócio.
 */
interface PessoaRepository
{
    /**
     * @return Pessoa[] ordenadas por nome (sem diferenciar maiúsculas), id como desempate
     */
    public function todos(): array;

    public function buscar(int $id): ?Pessoa;

    public function buscarPorCpf(string $cpf): ?Pessoa;

    public function criar(Pessoa $pessoa): Pessoa;

    /**
     * @return bool true quando o registro existe (mesmo que nada tenha mudado)
     */
    public function atualizar(Pessoa $pessoa): bool;

    /**
     * @return bool true quando o registro existia e foi removido
     */
    public function remover(int $id): bool;
}
