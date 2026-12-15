<?php

declare(strict_types=1);

namespace App\Config;

/**
 * Configuração lida do ambiente (variáveis definidas no docker-compose.yml).
 * Os valores padrão servem para rodar a API fora do Docker contra um MySQL
 * local na porta publicada pelo compose (3307).
 */
final class Config
{
    public static function dbHost(): string
    {
        return self::env('DB_HOST', '127.0.0.1');
    }

    public static function dbPort(): int
    {
        return (int) self::env('DB_PORT', '3307');
    }

    public static function dbName(): string
    {
        return self::env('DB_NAME', 'crud_pessoas');
    }

    public static function dbUser(): string
    {
        return self::env('DB_USER', 'crud');
    }

    public static function dbPassword(): string
    {
        return self::env('DB_PASSWORD', 'crud_senha');
    }

    /**
     * DSN do PDO para o MySQL. charset=utf8mb4 garante acentos e emojis
     * gravados sem corromper (o "utf8" antigo do MySQL só tem 3 bytes).
     */
    public static function dsn(): string
    {
        return sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            self::dbHost(),
            self::dbPort(),
            self::dbName(),
        );
    }

    /**
     * Origens autorizadas a chamar a API pelo navegador (CORS).
     *
     * @return string[]
     */
    public static function corsAllowedOrigins(): array
    {
        $value = getenv('CORS_ALLOWED_ORIGINS');

        if (!is_string($value) || trim($value) === '') {
            return ['http://localhost:8080', 'http://127.0.0.1:8080'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    private static function env(string $nome, string $padrao): string
    {
        $valor = getenv($nome);

        return is_string($valor) && $valor !== '' ? $valor : $padrao;
    }
}
