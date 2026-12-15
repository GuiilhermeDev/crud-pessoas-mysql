<?php

declare(strict_types=1);

/**
 * Suíte de unidade: nada de rede, nada de Apache, nada de banco em arquivo.
 *
 *   php backend/tests/unidade.php
 *   docker compose --profile testes run --rm unidade
 *
 * Cada grupo devolve quantos casos rodou; o contrato roda duas vezes, uma
 * contra o MySQL de testes (banco crud_pessoas_teste, recriado a cada uso) e
 * outra contra o dublê.
 */

use App\Config\Config;
use App\Database\Connection;
use App\Database\Schema;

require __DIR__ . '/assertivas.php';
require_once dirname(__DIR__) . '/src/autoload.php';
require_once __DIR__ . '/repositorioEmMemoria.php';
require_once __DIR__ . '/contrato.php';

foreach (glob(__DIR__ . '/grupos/*.php') ?: [] as $arquivo) {
    require_once $arquivo;
}

/**
 * MySQL de testes com o mesmo esquema do container, zerado a cada chamada:
 * apaga as tabelas e aplica database/schema.sql de novo.
 *
 * Usa o banco de DB_NAME (crud_pessoas_teste no serviço "unidade" do compose)
 * e se recusa a rodar contra o banco principal, para nunca apagar dados reais.
 */
function bancoDeTeste(): PDO
{
    afirmar(
        'os testes de unidade só rodam num banco cujo nome termina em _teste (DB_NAME=' . Config::dbName() . ')',
        str_ends_with(Config::dbName(), '_teste'),
    );
    afirmar('database/schema.sql precisa existir', is_file(Schema::arquivo()));

    $pdo = Connection::fromConfig();
    $pdo->exec('DROP TABLE IF EXISTS enderecos, pessoas');
    Schema::aplicar($pdo);

    return $pdo;
}

$testes = [
    'cpf' => 'testeCpf',
    'validação' => 'testeValidacao',
    'resultado' => 'testeResultado',
    'rotas' => 'testeRotas',
    'serviço' => 'testeServico',
    'erros' => 'testeErros',
    'endereço' => 'testeEndereco',
    'contrato: MySQL' => static fn (): int
        => contrato(new App\Repository\PdoPessoaRepository(bancoDeTeste()), 'mysql'),
    'contrato: memória' => static fn (): int => contrato(new PessoaRepositoryEmMemoria(), 'memória'),
    'MySQL: acentos e endereços' => 'testeMysql',
];

$inicio = hrtime(true);
$falhas = 0;
$casos = 0;

foreach ($testes as $nome => $funcao) {
    try {
        $quantos = $funcao();
        $casos += $quantos;
        echo "ok    $nome ($quantos casos)\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA $nome\n      "
            . str_replace("\n", "\n      ", $erro->getMessage()) . "\n";
    }
}

$duracao = (hrtime(true) - $inicio) / 1e6;

echo "\n" . count($testes) . " grupos, $casos casos, $falhas falha(s) em "
    . number_format($duracao, 1, ',', '.') . " ms\n";

exit($falhas === 0 ? 0 : 1);
