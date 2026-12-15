<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Regras do cadastro de endereços. Mesmas regras e mensagens do frontend
 * (frontend/public/js/validadorEndereco.js).
 */
final class EnderecoValidator
{
    public const UFS = [
        'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
        'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
    ];

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $normalizados = [
            'pessoa_id' => Texto::campo($dados, 'pessoa_id'),
            'cep' => Texto::somenteDigitos(Texto::campo($dados, 'cep')),
            'logradouro' => Texto::colapsarEspacos(Texto::campo($dados, 'logradouro')),
            'numero' => mb_strtoupper(Texto::colapsarEspacos(Texto::campo($dados, 'numero'))),
            'complemento' => Texto::colapsarEspacos(Texto::campo($dados, 'complemento')),
            'bairro' => Texto::colapsarEspacos(Texto::campo($dados, 'bairro')),
            'cidade' => Texto::colapsarEspacos(Texto::campo($dados, 'cidade')),
            'uf' => mb_strtoupper(Texto::campo($dados, 'uf')),
        ];

        $erros = array_filter(
            [
                'pessoa_id' => $this->validarPessoa($normalizados['pessoa_id']),
                'cep' => $this->validarCep($normalizados['cep']),
                'logradouro' => $this->validarTexto($normalizados['logradouro'], 'O logradouro', 3, 150),
                'numero' => $this->validarNumero($normalizados['numero']),
                'complemento' => $this->validarComplemento($normalizados['complemento']),
                'bairro' => $this->validarTexto($normalizados['bairro'], 'O bairro', 2, 80),
                'cidade' => $this->validarTexto($normalizados['cidade'], 'A cidade', 2, 80),
                'uf' => $this->validarUf($normalizados['uf']),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    private function validarPessoa(string $pessoaId): ?string
    {
        if (preg_match('/^[1-9][0-9]{0,9}$/', $pessoaId) !== 1) {
            return 'Selecione a pessoa dona do endereço.';
        }

        return null;
    }

    private function validarCep(string $cep): ?string
    {
        if ($cep === '') {
            return 'O CEP é obrigatório.';
        }

        if (strlen($cep) !== 8) {
            return 'O CEP deve conter 8 dígitos.';
        }

        return null;
    }

    private function validarTexto(string $valor, string $rotulo, int $minimo, int $maximo): ?string
    {
        $genero = str_starts_with($rotulo, 'A ') ? 'obrigatória' : 'obrigatório';

        if ($valor === '') {
            return sprintf('%s é %s.', $rotulo, $genero);
        }

        if (mb_strlen($valor) < $minimo || mb_strlen($valor) > $maximo) {
            return sprintf('%s deve ter entre %d e %d caracteres.', $rotulo, $minimo, $maximo);
        }

        return null;
    }

    private function validarNumero(string $numero): ?string
    {
        if ($numero === '') {
            return 'O número é obrigatório (use S/N se não houver).';
        }

        if (mb_strlen($numero) > 10) {
            return 'O número deve ter no máximo 10 caracteres.';
        }

        if (preg_match('#^[0-9A-Z/ -]+$#', $numero) !== 1) {
            return 'O número contém caracteres inválidos.';
        }

        return null;
    }

    private function validarComplemento(string $complemento): ?string
    {
        if (mb_strlen($complemento) > 60) {
            return 'O complemento deve ter no máximo 60 caracteres.';
        }

        return null;
    }

    private function validarUf(string $uf): ?string
    {
        if ($uf === '') {
            return 'A UF é obrigatória.';
        }

        if (!in_array($uf, self::UFS, true)) {
            return 'A UF informada é inválida.';
        }

        return null;
    }
}
