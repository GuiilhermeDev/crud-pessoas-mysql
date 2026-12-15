<?php

declare(strict_types=1);

use App\Domain\Endereco;
use App\Repository\PdoEnderecoRepository;
use App\Repository\PdoPessoaRepository;

/**
 * O que só o banco de verdade garante: ordenação com acentos (collation
 * utf8mb4_unicode_ci), chave estrangeira e ON DELETE CASCADE dos endereços.
 */
function testeMysql(): int
{
    $casos = 0;
    $pdo = bancoDeTeste();
    $pessoas = new PdoPessoaRepository($pdo);
    $enderecos = new PdoEnderecoRepository($pdo);

    $pessoas->criar(novaPessoa(null, 'Zeca Prado', '52998224725', 'SP-1', 'Rita Prado'));
    $alvaro = $pessoas->criar(novaPessoa(null, 'Álvaro Souza', '11144477735', 'MG-1', 'Ana Lima'));
    $pessoas->criar(novaPessoa(null, 'bruno Lima', '12345678909', 'RJ-2', 'Bia Lima'));

    // Erro corrigido: com COLLATE NOCASE (SQLite), "Álvaro" ficava depois de "Zeca".
    afirmarIgual(
        ['Álvaro Souza', 'bruno Lima', 'Zeca Prado'],
        array_map(static fn ($p): string => $p->nome(), $pessoas->todos()),
        'ordena por nome ignorando acentos e maiúsculas',
    );
    $casos++;

    $endereco = $enderecos->criar(new Endereco(
        null,
        (int) $alvaro->id(),
        '01310100',
        'Avenida Paulista',
        '1578',
        '',
        'Bela Vista',
        'São Paulo',
        'SP',
    ));
    afirmarIgual(
        'Álvaro Souza',
        $enderecos->buscar((int) $endereco->id())?->pessoaNome(),
        'endereço lido traz o nome da pessoa (JOIN)',
    );
    $casos++;
    afirmarIgual('', $enderecos->buscar((int) $endereco->id())?->complemento(), 'complemento vazio volta como ""');
    $casos++;

    $orfao = capturar(static fn () => $enderecos->criar(new Endereco(
        null,
        999,
        '01310100',
        'Rua X',
        '1',
        '',
        'Centro',
        'Cidade',
        'SP',
    )));
    afirmar(
        'a chave estrangeira recusa endereço de pessoa inexistente',
        $orfao instanceof PDOException && str_starts_with((string) $orfao->getCode(), '23'),
        'recebi ' . $orfao::class,
    );
    $casos++;

    $pessoas->remover((int) $alvaro->id());
    afirmarIgual([], $enderecos->todos(), 'apagar a pessoa apaga os endereços dela (ON DELETE CASCADE)');
    $casos++;

    return $casos;
}
