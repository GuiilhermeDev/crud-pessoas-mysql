<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Aplica o database/schema.sql comando a comando.
 *
 * O PDO do MySQL até aceita vários comandos num exec(), mas um erro no meio
 * passa em silêncio; executar um por vez faz qualquer falha virar exceção.
 */
final class Schema
{
    public static function arquivo(): string
    {
        return dirname(__DIR__, 2) . '/database/schema.sql';
    }

    public static function aplicar(PDO $pdo, ?string $sql = null): void
    {
        $sql ??= (string) file_get_contents(self::arquivo());

        foreach (self::comandos($sql) as $comando) {
            $pdo->exec($comando);
        }
    }

    /**
     * @return list<string>
     */
    public static function comandos(string $sql): array
    {
        // Remove comentários de linha ("-- ...") antes de separar por ";".
        $semComentarios = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

        return array_values(array_filter(
            array_map('trim', explode(';', $semComentarios)),
            static fn (string $comando): bool => $comando !== '',
        ));
    }
}
