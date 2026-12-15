import { cpfValido, somenteDigitos } from './cpf.js';
import { hojeIso } from './formatos.js';

const NOME_MINIMO = 3;
const NOME_MAXIMO = 120;
const RG_MINIMO = 4;
const RG_MAXIMO = 20;
const EMAIL_MAXIMO = 254;
const ANO_MINIMO_NASCIMENTO = 1900;
// \p{M}: aceita acento digitado separado da letra (forma NFD), como o backend.
const PADRAO_NOME = /^\p{L}[\p{L}\p{M} '.-]*$/u;
const PADRAO_RG = /^[A-Za-z0-9./\- ]+$/;
const PADRAO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/u;
const PADRAO_DATA = /^(\d{4})-(\d{2})-(\d{2})$/;

function normalizar(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

/** Conta caracteres como o mb_strlen do PHP (code points, não UTF-16). */
function tamanho(valor) {
  return [...valor].length;
}

function validarNome(valor, rotulo) {
  if (valor === '') {
    return `O ${rotulo} é obrigatório.`;
  }

  if (tamanho(valor) < NOME_MINIMO) {
    return `O ${rotulo} deve ter no mínimo ${NOME_MINIMO} caracteres.`;
  }

  if (tamanho(valor) > NOME_MAXIMO) {
    return `O ${rotulo} deve ter no máximo ${NOME_MAXIMO} caracteres.`;
  }

  if (!PADRAO_NOME.test(valor)) {
    return `O ${rotulo} contém caracteres inválidos.`;
  }

  return null;
}

function validarCpf(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CPF é obrigatório.';
  }

  if (digitos.length !== 11) {
    return 'O CPF deve conter 11 dígitos.';
  }

  if (!cpfValido(digitos)) {
    return 'O CPF informado é inválido.';
  }

  return null;
}

function validarRg(valor) {
  if (valor === '') {
    return 'O RG é obrigatório.';
  }

  if (valor.length < RG_MINIMO || valor.length > RG_MAXIMO) {
    return `O RG deve ter entre ${RG_MINIMO} e ${RG_MAXIMO} caracteres.`;
  }

  if (!PADRAO_RG.test(valor)) {
    return 'O RG contém caracteres inválidos.';
  }

  return null;
}

function validarEmail(valor) {
  if (valor === '') {
    return 'O e-mail é obrigatório.';
  }

  if (tamanho(valor) > EMAIL_MAXIMO) {
    return `O e-mail deve ter no máximo ${EMAIL_MAXIMO} caracteres.`;
  }

  if (!PADRAO_EMAIL.test(valor)) {
    return 'O e-mail informado é inválido.';
  }

  return null;
}

function validarTelefone(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return null; // opcional
  }

  if (digitos.length !== 10 && digitos.length !== 11) {
    return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
  }

  return null;
}

function dataExiste(ano, mes, dia) {
  const data = new Date(Date.UTC(ano, mes - 1, dia));

  return data.getUTCFullYear() === ano && data.getUTCMonth() === mes - 1 && data.getUTCDate() === dia;
}

function validarDataNascimento(valor, hoje) {
  if (valor === '') {
    return 'A data de nascimento é obrigatória.';
  }

  const partes = PADRAO_DATA.exec(valor);

  if (!partes || !dataExiste(Number(partes[1]), Number(partes[2]), Number(partes[3]))) {
    return 'A data de nascimento é inválida.';
  }

  // Datas ISO de mesmo tamanho comparam corretamente como texto.
  if (valor > hoje) {
    return 'A data de nascimento não pode estar no futuro.';
  }

  if (Number(partes[1]) < ANO_MINIMO_NASCIMENTO) {
    return `A data de nascimento não pode ser anterior a ${ANO_MINIMO_NASCIMENTO}.`;
  }

  return null;
}

/**
 * Valida o formulário no navegador.
 * Devolve um objeto { campo: mensagem } — o mesmo formato usado pela API.
 * `hoje` entra por parâmetro para os testes não dependerem do relógio.
 */
export function validarPessoa(dados, { hoje = hojeIso() } = {}) {
  const erros = {};
  const validacoes = {
    nome: validarNome(normalizar(dados.nome), 'nome'),
    cpf: validarCpf(dados.cpf),
    rg: validarRg(String(dados.rg ?? '').trim()),
    nome_genitora: validarNome(normalizar(dados.nome_genitora), 'nome da genitora'),
    email: validarEmail(String(dados.email ?? '').trim().toLowerCase()),
    telefone: validarTelefone(dados.telefone),
    data_nascimento: validarDataNascimento(String(dados.data_nascimento ?? '').trim(), hoje),
  };

  Object.entries(validacoes).forEach(([campo, mensagem]) => {
    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return erros;
}
