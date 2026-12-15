<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Endereco;

final class EnderecoPresenter
{
    /**
     * @return array<string, int|string|null>
     */
    public static function toArray(Endereco $endereco): array
    {
        return [
            'id' => $endereco->id(),
            'pessoa_id' => $endereco->pessoaId(),
            'pessoa_nome' => $endereco->pessoaNome(),
            'cep' => $endereco->cep(),
            'logradouro' => $endereco->logradouro(),
            'numero' => $endereco->numero(),
            'complemento' => $endereco->complemento(),
            'bairro' => $endereco->bairro(),
            'cidade' => $endereco->cidade(),
            'uf' => $endereco->uf(),
        ];
    }
}
