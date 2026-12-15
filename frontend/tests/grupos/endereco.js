import { validarEndereco } from '../../public/js/validadorEndereco.js';
import { formatarCep, formatarData, formatarTelefone } from '../../public/js/formatos.js';
import { criarEnderecosApi } from '../../public/js/api.js';
import { afirmarIgual } from '../assertivas.js';

function enderecoValido(troca = {}) {
  return {
    pessoa_id: '1',
    cep: '01310-100',
    logradouro: 'Avenida Paulista',
    numero: '1578',
    complemento: '',
    bairro: 'Bela Vista',
    cidade: 'São Paulo',
    uf: 'SP',
    ...troca,
  };
}

/** Segundo formulário (endereços) e as máscaras dos campos novos. */
export async function testeEndereco() {
  let casos = 0;

  afirmarIgual({}, validarEndereco(enderecoValido()), 'aceita um endereço completo');
  casos += 1;
  afirmarIgual({}, validarEndereco(enderecoValido({ numero: 's/n', uf: 'rj' })), 'aceita S/N e UF minúscula');
  casos += 1;

  const recusas = [
    ['sem pessoa', { pessoa_id: '' }, 'pessoa_id', 'Selecione a pessoa dona do endereço.'],
    ['cep vazio', { cep: '' }, 'cep', 'O CEP é obrigatório.'],
    ['cep curto', { cep: '0131' }, 'cep', 'O CEP deve conter 8 dígitos.'],
    ['logradouro vazio', { logradouro: '' }, 'logradouro', 'O logradouro é obrigatório.'],
    ['número vazio', { numero: '' }, 'numero', 'O número é obrigatório (use S/N se não houver).'],
    ['número com símbolo', { numero: '12#' }, 'numero', 'O número contém caracteres inválidos.'],
    ['cidade vazia', { cidade: '' }, 'cidade', 'A cidade é obrigatória.'],
    ['uf inexistente', { uf: 'XX' }, 'uf', 'A UF informada é inválida.'],
  ];

  recusas.forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarEndereco(enderecoValido(troca)), `recusa endereço com ${descricao}`);
    casos += 1;
  });

  afirmarIgual('(11) 98765-4321', formatarTelefone('11987654321'), 'formata celular');
  afirmarIgual('(11) 3456-7890', formatarTelefone('1134567890'), 'formata fixo');
  afirmarIgual('01310-100', formatarCep('01310100'), 'formata CEP');
  afirmarIgual('20/05/1990', formatarData('1990-05-20'), 'formata data sem depender do fuso');
  casos += 4;

  let pedido;
  const api = criarEnderecosApi({
    baseUrl: 'http://api.teste',
    fetchImpl: async (url, opcoes) => {
      pedido = { url, ...opcoes };
      return { ok: true, status: 201, json: async () => ({ data: { id: 3 } }) };
    },
  });
  await api.criar({ pessoa_id: 1 });
  afirmarIgual(['http://api.teste/enderecos', 'POST'], [pedido.url, pedido.method], 'cliente de endereços chama POST /enderecos');
  casos += 1;

  return casos;
}
