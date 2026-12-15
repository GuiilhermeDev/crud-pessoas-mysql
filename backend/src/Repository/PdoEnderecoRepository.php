<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Endereco;
use PDO;

final class PdoEnderecoRepository implements EnderecoRepository
{
    private const SELECT = 'SELECT e.id, e.pessoa_id, e.cep, e.logradouro, e.numero, e.complemento,
                                   e.bairro, e.cidade, e.uf, p.nome AS pessoa_nome
                              FROM enderecos e
                              JOIN pessoas p ON p.id = e.pessoa_id';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        $statement = $this->pdo->query(self::SELECT . ' ORDER BY p.nome, e.id');

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function buscar(int $id): ?Endereco
    {
        $statement = $this->pdo->prepare(self::SELECT . ' WHERE e.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Endereco $endereco): Endereco
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO enderecos (pessoa_id, cep, logradouro, numero, complemento, bairro, cidade, uf)
             VALUES (:pessoa_id, :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :uf)',
        );
        $statement->execute($this->toParameters($endereco));

        return $endereco->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Endereco $endereco): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE enderecos
                SET pessoa_id = :pessoa_id,
                    cep = :cep,
                    logradouro = :logradouro,
                    numero = :numero,
                    complemento = :complemento,
                    bairro = :bairro,
                    cidade = :cidade,
                    uf = :uf
              WHERE id = :id',
        );
        $statement->execute($this->toParameters($endereco) + ['id' => $endereco->id()]);

        return $statement->rowCount() > 0;
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM enderecos WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @return array<string, int|string|null>
     */
    private function toParameters(Endereco $endereco): array
    {
        return [
            'pessoa_id' => $endereco->pessoaId(),
            'cep' => $endereco->cep(),
            'logradouro' => $endereco->logradouro(),
            'numero' => $endereco->numero(),
            'complemento' => $endereco->complemento() === '' ? null : $endereco->complemento(),
            'bairro' => $endereco->bairro(),
            'cidade' => $endereco->cidade(),
            'uf' => $endereco->uf(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Endereco
    {
        return new Endereco(
            (int) $row['id'],
            (int) $row['pessoa_id'],
            (string) $row['cep'],
            (string) $row['logradouro'],
            (string) $row['numero'],
            (string) ($row['complemento'] ?? ''),
            (string) $row['bairro'],
            (string) $row['cidade'],
            (string) $row['uf'],
            isset($row['pessoa_nome']) ? (string) $row['pessoa_nome'] : null,
        );
    }
}
