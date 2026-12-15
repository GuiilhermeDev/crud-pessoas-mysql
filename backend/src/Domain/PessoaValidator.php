<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Validação de campos independente de HTTP e de banco de dados.
 * Devolve os dados normalizados e os erros por campo dentro de um
 * ValidationResult, sem arrays soltos.
 *
 * As mesmas regras (e as mesmas mensagens) existem no frontend, em
 * frontend/public/js/validador.js.
 */
final class PessoaValidator implements PessoaValidatorInterface
{
    private const NOME_MINIMO = 3;
    private const NOME_MAXIMO = 120;
    private const RG_MINIMO = 4;
    private const RG_MAXIMO = 20;
    private const EMAIL_MAXIMO = 254;
    private const ANO_MINIMO_NASCIMENTO = 1900;

    /**
     * Letras (\p{L}) seguidas de letras, marcas combinantes (\p{M}), espaço,
     * apóstrofo, ponto e hífen. O \p{M} aceita "José" digitado com o acento
     * separado da letra (forma NFD, comum ao colar texto do macOS).
     */
    private const PADRAO_NOME = "/^\\p{L}[\\p{L}\\p{M} '.-]*$/u";

    public function __construct(private readonly ?DateTimeImmutable $hoje = null)
    {
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [
            'nome' => Texto::colapsarEspacos(Texto::campo($dados, 'nome')),
            'cpf' => Texto::somenteDigitos(Texto::campo($dados, 'cpf')),
            'rg' => Texto::campo($dados, 'rg'),
            'nome_genitora' => Texto::colapsarEspacos(Texto::campo($dados, 'nome_genitora')),
            'email' => mb_strtolower(Texto::campo($dados, 'email')),
            'telefone' => Texto::somenteDigitos(Texto::campo($dados, 'telefone')),
            'data_nascimento' => Texto::campo($dados, 'data_nascimento'),
        ];

        $erros = array_filter(
            [
                'nome' => $this->validarNome($normalizados['nome'], 'nome'),
                'cpf' => $this->validarCpf(new Cpf($normalizados['cpf'])),
                'rg' => $this->validarRg($normalizados['rg']),
                'nome_genitora' => $this->validarNome($normalizados['nome_genitora'], 'nome da genitora'),
                'email' => $this->validarEmail($normalizados['email']),
                'telefone' => $this->validarTelefone($normalizados['telefone']),
                'data_nascimento' => $this->validarDataNascimento($normalizados['data_nascimento']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    private function validarNome(string $nome, string $rotulo): ?string
    {
        if ($nome === '') {
            return sprintf('O %s é obrigatório.', $rotulo);
        }

        if (mb_strlen($nome) < self::NOME_MINIMO) {
            return sprintf('O %s deve ter no mínimo %d caracteres.', $rotulo, self::NOME_MINIMO);
        }

        if (mb_strlen($nome) > self::NOME_MAXIMO) {
            return sprintf('O %s deve ter no máximo %d caracteres.', $rotulo, self::NOME_MAXIMO);
        }

        if (preg_match(self::PADRAO_NOME, $nome) !== 1) {
            return sprintf('O %s contém caracteres inválidos.', $rotulo);
        }

        return null;
    }

    private function validarCpf(Cpf $cpf): ?string
    {
        if ($cpf->digitos() === '') {
            return 'O CPF é obrigatório.';
        }

        if (strlen($cpf->digitos()) !== 11) {
            return 'O CPF deve conter 11 dígitos.';
        }

        if (!$cpf->valido()) {
            return 'O CPF informado é inválido.';
        }

        return null;
    }

    private function validarRg(string $rg): ?string
    {
        if ($rg === '') {
            return 'O RG é obrigatório.';
        }

        if (mb_strlen($rg) < self::RG_MINIMO || mb_strlen($rg) > self::RG_MAXIMO) {
            return sprintf('O RG deve ter entre %d e %d caracteres.', self::RG_MINIMO, self::RG_MAXIMO);
        }

        if (preg_match('#^[A-Za-z0-9./\- ]+$#', $rg) !== 1) {
            return 'O RG contém caracteres inválidos.';
        }

        return null;
    }

    private function validarEmail(string $email): ?string
    {
        if ($email === '') {
            return 'O e-mail é obrigatório.';
        }

        if (mb_strlen($email) > self::EMAIL_MAXIMO) {
            return sprintf('O e-mail deve ter no máximo %d caracteres.', self::EMAIL_MAXIMO);
        }

        // Mesma regra do frontend: algo@dominio.tld, sem espaços.
        if (preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/u', $email) !== 1) {
            return 'O e-mail informado é inválido.';
        }

        return null;
    }

    /** Telefone é opcional; quando vem, precisa ter DDD + 8 ou 9 dígitos. */
    private function validarTelefone(string $telefone): ?string
    {
        if ($telefone === '') {
            return null;
        }

        $tamanho = strlen($telefone);

        if ($tamanho !== 10 && $tamanho !== 11) {
            return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
        }

        return null;
    }

    private function validarDataNascimento(string $data): ?string
    {
        if ($data === '') {
            return 'A data de nascimento é obrigatória.';
        }

        $utc = new DateTimeZone('UTC');
        $nascimento = DateTimeImmutable::createFromFormat('!Y-m-d', $data, $utc);

        // createFromFormat aceita 2024-02-31 (vira 02/03); a volta para texto
        // denuncia a data que não existe no calendário.
        if ($nascimento === false || $nascimento->format('Y-m-d') !== $data) {
            return 'A data de nascimento é inválida.';
        }

        $hoje = $this->hoje ?? new DateTimeImmutable('today', $utc);

        if ($nascimento > $hoje) {
            return 'A data de nascimento não pode estar no futuro.';
        }

        if ((int) $nascimento->format('Y') < self::ANO_MINIMO_NASCIMENTO) {
            return sprintf('A data de nascimento não pode ser anterior a %d.', self::ANO_MINIMO_NASCIMENTO);
        }

        return null;
    }
}
