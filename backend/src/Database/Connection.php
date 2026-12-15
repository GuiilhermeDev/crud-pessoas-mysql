<?php

declare(strict_types=1);

namespace App\Database;

use App\Config\Config;
use PDO;

final class Connection
{
    public static function create(string $dsn, string $user, string $password): PDO
    {
        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            // Sem isto, rowCount() do UPDATE conta só as linhas que MUDARAM.
            // Salvar um cadastro sem alterar nada devolveria 0 e o serviço
            // responderia 404 para uma pessoa que existe. Com FOUND_ROWS o
            // MySQL conta as linhas encontradas, como o SQLite fazia.
            PDO::MYSQL_ATTR_FOUND_ROWS => true,
            // Datas gravadas e lidas em UTC, independente do fuso do servidor.
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
    }

    /** Conexão com o banco descrito pelas variáveis de ambiente. */
    public static function fromConfig(): PDO
    {
        return self::create(Config::dsn(), Config::dbUser(), Config::dbPassword());
    }
}
