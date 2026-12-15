<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Pequenas funções de normalização compartilhadas pelos validadores.
 */
final class Texto
{
    /**
     * Lê um campo do corpo como texto aparado. Valor que não é escalar
     * (array, objeto) conta como vazio.
     *
     * @param array<string, mixed> $dados
     */
    public static function campo(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    public static function colapsarEspacos(string $valor): string
    {
        return preg_replace('/\s+/u', ' ', $valor) ?? $valor;
    }

    public static function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }
}
