<?php

declare(strict_types=1);

use App\Domain\PessoaValidator;
use App\Domain\ValidationResult;

/** "Hoje" fixo: os testes não dependem da data em que rodam. */
function validadorDeTeste(): PessoaValidator
{
    return new PessoaValidator(new DateTimeImmutable('2026-12-15', new DateTimeZone('UTC')));
}

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function dadosValidos(array $troca = []): array
{
    return $troca + [
        'nome' => 'Maria da Silva',
        'cpf' => '111.444.777-35',
        'rg' => 'MG-1234',
        'nome_genitora' => 'Ana Lima',
        'email' => 'maria@exemplo.com',
        'telefone' => '(11) 98765-4321',
        'data_nascimento' => '1990-05-20',
    ];
}

function testeValidacao(): int
{
    $casos = 0;
    $validador = validadorDeTeste();

    $resultado = $validador->validar(dadosValidos());
    afirmarIgual(true, $resultado->valido(), 'aceita os sete campos válidos');
    $casos++;
    afirmarIgual([], $resultado->erros(), 'sem erro quando aceita');
    $casos++;
    afirmarIgual('11144477735', $resultado->dados()['cpf'], 'normaliza o CPF para dígitos');
    $casos++;
    afirmarIgual('11987654321', $resultado->dados()['telefone'], 'normaliza o telefone para dígitos');
    $casos++;
    afirmarIgual(
        'maria@exemplo.com',
        $validador->validar(dadosValidos(['email' => ' Maria@Exemplo.COM ']))->dados()['email'],
        'normaliza o e-mail para minúsculas, sem espaços',
    );
    $casos++;
    afirmarIgual(true, $validador->validar(dadosValidos(['telefone' => '']))->valido(), 'telefone é opcional');
    $casos++;
    afirmarIgual(
        true,
        $validador->validar(dadosValidos(['nome' => "Jose\u{0301} Conceic\u{0327}a\u{0303}o"]))->valido(),
        'aceita nome com acento combinante (NFD)',
    );
    $casos++;
    afirmarIgual(
        true,
        $validador->validar(dadosValidos(['data_nascimento' => '2026-12-15']))->valido(),
        'aceita nascimento hoje',
    );
    $casos++;

    $espacos = $validador->validar(dadosValidos([
        'nome' => '  Maria   da   Silva  ',
        'nome_genitora' => " Ana\tLima ",
    ]));
    afirmarIgual(
        ['Maria da Silva', 'Ana Lima'],
        [$espacos->dados()['nome'], $espacos->dados()['nome_genitora']],
        'colapsa espaços repetidos nos nomes',
    );
    $casos++;

    $recusas = [
        'nome vazio' => [['nome' => ''], 'O nome é obrigatório.'],
        'nome curto' => [['nome' => 'Jo'], 'O nome deve ter no mínimo 3 caracteres.'],
        'nome com número' => [['nome' => 'Maria 2'], 'O nome contém caracteres inválidos.'],
        'nome longo demais' => [['nome' => str_repeat('a', 121)], 'O nome deve ter no máximo 120 caracteres.'],
        'cpf vazio' => [['cpf' => ''], 'O CPF é obrigatório.'],
        'cpf curto' => [['cpf' => '123'], 'O CPF deve conter 11 dígitos.'],
        'cpf com verificador errado' => [['cpf' => '111.444.777-36'], 'O CPF informado é inválido.'],
        'rg vazio' => [['rg' => ''], 'O RG é obrigatório.'],
        'rg curto' => [['rg' => '123'], 'O RG deve ter entre 4 e 20 caracteres.'],
        'rg com símbolo' => [['rg' => 'MG@1234'], 'O RG contém caracteres inválidos.'],
        'genitora vazia' => [['nome_genitora' => ''], 'O nome da genitora é obrigatório.'],
        'genitora curta' => [['nome_genitora' => 'Al'], 'O nome da genitora deve ter no mínimo 3 caracteres.'],
        'e-mail vazio' => [['email' => ''], 'O e-mail é obrigatório.'],
        'e-mail sem arroba' => [['email' => 'maria.exemplo.com'], 'O e-mail informado é inválido.'],
        'e-mail sem domínio' => [['email' => 'maria@exemplo'], 'O e-mail informado é inválido.'],
        'telefone curto' => [['telefone' => '98765-4321'], 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
        'nascimento vazio' => [['data_nascimento' => ''], 'A data de nascimento é obrigatória.'],
        'nascimento fora do formato' => [['data_nascimento' => '20/05/1990'], 'A data de nascimento é inválida.'],
        'nascimento inexistente' => [['data_nascimento' => '2023-02-29'], 'A data de nascimento é inválida.'],
        'nascimento no futuro' => [['data_nascimento' => '2026-12-16'], 'A data de nascimento não pode estar no futuro.'],
        'nascimento antes de 1900' => [['data_nascimento' => '1899-12-31'], 'A data de nascimento não pode ser anterior a 1900.'],
    ];

    foreach ($recusas as $descricao => [$troca, $mensagem]) {
        $erros = $validador->validar(dadosValidos($troca))->erros();
        afirmarIgual([$mensagem], array_values($erros), "recusa $descricao com a mensagem certa");
        $casos++;
    }

    $naoTexto = $validador->validar(dadosValidos(['nome' => ['Maria']]));
    afirmarIgual('O nome é obrigatório.', $naoTexto->erros()['nome'] ?? '', 'campo que não é texto conta como vazio');
    $casos++;

    $tudoErrado = $validador->validar(['nome' => '', 'cpf' => '', 'rg' => '', 'nome_genitora' => '']);
    afirmarIgual(
        ['nome', 'cpf', 'rg', 'nome_genitora', 'email', 'data_nascimento'],
        array_keys($tudoErrado->erros()),
        'devolve um erro por campo obrigatório (telefone é opcional)',
    );
    $casos++;

    return $casos;
}

function testeResultado(): int
{
    $casos = 0;

    $limpo = new ValidationResult(['nome' => 'Maria']);
    afirmarIgual(true, $limpo->valido(), 'resultado sem erro é válido');
    $casos++;

    $comFalha = $limpo->comErro('cpf', 'O CPF é obrigatório.');
    afirmarIgual(true, $limpo->valido(), 'comErro devolve nova instância e não altera a original');
    $casos++;
    afirmarIgual(false, $comFalha->valido(), 'o novo resultado é inválido');
    $casos++;
    afirmarIgual(['nome' => 'Maria'], $comFalha->dados(), 'e preserva os dados normalizados');
    $casos++;

    $segunda = $comFalha->comErro('cpf', 'outra mensagem');
    afirmarIgual(
        'O CPF é obrigatório.',
        $segunda->erros()['cpf'] ?? '',
        'acrescentar erro ao mesmo campo não sobrescreve o primeiro',
    );
    $casos++;

    return $casos;
}
