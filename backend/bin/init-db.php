<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;
use App\Database\Schema;

require dirname(__DIR__) . '/src/autoload.php';

// O container do MySQL pode estar "de pé" antes de aceitar login; tenta por
// até 60 segundos antes de desistir.
$tentativas = 30;

for ($tentativa = 1; $tentativa <= $tentativas; $tentativa++) {
    try {
        $pdo = Connection::fromConfig();
        break;
    } catch (PDOException $erro) {
        if ($tentativa === $tentativas) {
            fwrite(STDERR, sprintf('[init-db] Sem conexão com o MySQL: %s%s', $erro->getMessage(), PHP_EOL));
            exit(1);
        }

        fwrite(STDOUT, sprintf('[init-db] Aguardando o MySQL (%d/%d)...%s', $tentativa, $tentativas, PHP_EOL));
        sleep(2);
    }
}

if (!is_file(Schema::arquivo())) {
    fwrite(STDERR, "[init-db] Arquivo database/schema.sql não encontrado." . PHP_EOL);
    exit(1);
}

Schema::aplicar($pdo);

fwrite(STDOUT, sprintf(
    '[init-db] Banco pronto em %s:%d/%s%s',
    Config::dbHost(),
    Config::dbPort(),
    Config::dbName(),
    PHP_EOL,
));
