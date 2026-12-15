<?php

declare(strict_types=1);

/**
 * Casos do segundo cadastro (/enderecos) e do corpo JSON que não é objeto.
 */

/**
 * @param array<string, mixed> $troca
 * @return array<string, mixed>
 */
function endereco(int $pessoaId, array $troca = []): array
{
    return $troca + [
        'pessoa_id' => $pessoaId,
        'cep' => '01310-100',
        'logradouro' => 'Avenida Paulista',
        'numero' => '1578',
        'complemento' => 'Andar 5',
        'bairro' => 'Bela Vista',
        'cidade' => 'São Paulo',
        'uf' => 'SP',
    ];
}

function testeJsonNaoObjeto(): int
{
    $texto = requisitar(URL . '/pessoas', 'POST', '"Maria"', ['Content-Type' => 'application/json']);
    $lista = requisitar(URL . '/pessoas', 'POST', '[1, 2]', ['Content-Type' => 'application/json']);

    afirmarIgual(400, $texto['status'], 'JSON que é só um texto responde 400, não 422');
    afirmarIgual(400, $lista['status'], 'JSON que é uma lista responde 400');

    return 2;
}

function testeEnderecosCrud(): int
{
    $pessoaId = cadastrar(pessoa());

    $criado = api('POST', '/enderecos', endereco($pessoaId));
    $dados = corpo($criado)['data'] ?? [];
    $id = (int) ($dados['id'] ?? 0);

    afirmarIgual(201, $criado['status'], 'criar endereço responde 201');
    afirmarIgual('/enderecos/' . $id, $criado['cabecalhos']['location'] ?? '', 'com Location do recurso');
    afirmarIgual(
        ['01310100', 'Maria da Silva'],
        [$dados['cep'] ?? '', $dados['pessoa_nome'] ?? ''],
        'com CEP só em dígitos e o nome da pessoa',
    );

    $lista = corpo(api('GET', '/enderecos'));
    afirmar('o endereço aparece na listagem', in_array($id, array_column($lista['data'] ?? [], 'id'), true));

    $alterado = api('PUT', '/enderecos/' . $id, endereco($pessoaId, ['numero' => '2000']));
    afirmarIgual('2000', corpo($alterado)['data']['numero'] ?? '', 'atualizar grava o número novo');

    $removido = api('DELETE', '/enderecos/' . $id);
    afirmarIgual(204, $removido['status'], 'remover responde 204');
    afirmarIgual(404, api('GET', '/enderecos/' . $id)['status'], 'e o endereço some');

    apagar($pessoaId);

    return 7;
}

function testeEnderecosInvalidos(): int
{
    $vazio = api('POST', '/enderecos', ['pessoa_id' => '', 'cep' => '', 'logradouro' => '', 'numero' => '']);
    $campos = corpo($vazio)['error']['fields'] ?? [];

    afirmarIgual(422, $vazio['status'], 'endereço vazio responde 422');
    afirmarIgual(
        ['pessoa_id', 'cep', 'logradouro', 'numero', 'bairro', 'cidade', 'uf'],
        array_keys($campos),
        'com um erro por campo obrigatório',
    );

    $semDono = api('POST', '/enderecos', endereco(999999));
    afirmarIgual(
        'A pessoa selecionada não existe.',
        corpo($semDono)['error']['fields']['pessoa_id'] ?? '',
        'pessoa inexistente é apontada no campo pessoa_id',
    );

    return 3;
}

function testeEnderecosCascata(): int
{
    $pessoaId = cadastrar(pessoa());
    $enderecoId = (int) (corpo(api('POST', '/enderecos', endereco($pessoaId)))['data']['id'] ?? 0);

    apagar($pessoaId);

    afirmarIgual(404, api('GET', '/enderecos/' . $enderecoId)['status'], 'apagar a pessoa apaga os endereços dela');

    return 1;
}
