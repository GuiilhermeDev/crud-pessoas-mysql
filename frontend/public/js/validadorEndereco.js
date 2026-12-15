import { somenteDigitos } from './cpf.js';

/** Mesmas regras e mensagens de backend/src/Domain/EnderecoValidator.php. */
export const UFS = [
  'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA',
  'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
];

function normalizar(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

function tamanho(valor) {
  return [...valor].length;
}

function validarTexto(valor, rotulo, minimo, maximo) {
  const genero = rotulo.startsWith('A ') ? 'obrigatória' : 'obrigatório';

  if (valor === '') {
    return `${rotulo} é ${genero}.`;
  }

  if (tamanho(valor) < minimo || tamanho(valor) > maximo) {
    return `${rotulo} deve ter entre ${minimo} e ${maximo} caracteres.`;
  }

  return null;
}

function validarPessoa(valor) {
  return /^[1-9][0-9]{0,9}$/.test(String(valor ?? '').trim())
    ? null
    : 'Selecione a pessoa dona do endereço.';
}

function validarCep(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CEP é obrigatório.';
  }

  return digitos.length === 8 ? null : 'O CEP deve conter 8 dígitos.';
}

function validarNumero(valor) {
  if (valor === '') {
    return 'O número é obrigatório (use S/N se não houver).';
  }

  if (tamanho(valor) > 10) {
    return 'O número deve ter no máximo 10 caracteres.';
  }

  return /^[0-9A-Z/ -]+$/.test(valor) ? null : 'O número contém caracteres inválidos.';
}

function validarUf(valor) {
  if (valor === '') {
    return 'A UF é obrigatória.';
  }

  return UFS.includes(valor) ? null : 'A UF informada é inválida.';
}

export function validarEndereco(dados) {
  const complemento = normalizar(dados.complemento);
  const validacoes = {
    pessoa_id: validarPessoa(dados.pessoa_id),
    cep: validarCep(dados.cep),
    logradouro: validarTexto(normalizar(dados.logradouro), 'O logradouro', 3, 150),
    numero: validarNumero(normalizar(dados.numero).toUpperCase()),
    complemento: tamanho(complemento) > 60 ? 'O complemento deve ter no máximo 60 caracteres.' : null,
    bairro: validarTexto(normalizar(dados.bairro), 'O bairro', 2, 80),
    cidade: validarTexto(normalizar(dados.cidade), 'A cidade', 2, 80),
    uf: validarUf(String(dados.uf ?? '').trim().toUpperCase()),
  };

  return Object.fromEntries(Object.entries(validacoes).filter(([, mensagem]) => mensagem !== null));
}
