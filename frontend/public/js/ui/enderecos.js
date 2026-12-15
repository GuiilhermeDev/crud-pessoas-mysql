import { formatarCep } from '../formatos.js';
import { UFS } from '../validadorEndereco.js';
import { aplicarMascara } from './formulario.js';

/**
 * Apresentação da página de endereços: formulário, select de pessoas e tabela.
 * Mesmo padrão de ui/formulario.js e ui/tabela.js, para o segundo cadastro.
 */

const CAMPOS = ['pessoa_id', 'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'cidade', 'uf'];

function elemento(seletor) {
  return document.querySelector(seletor);
}

function campos() {
  return Object.fromEntries(CAMPOS.map((campo) => [campo, elemento(`#${campo}`)]));
}

export function preencherUfs() {
  const select = elemento('#uf');

  UFS.forEach((uf) => {
    select.append(new Option(uf, uf));
  });
}

/** Preenche o select de pessoas, mantendo a escolha atual quando possível. */
export function preencherPessoas(pessoas) {
  const select = elemento('#pessoa_id');
  const atual = select.value;

  select.replaceChildren(new Option(pessoas.length > 0 ? 'Selecione a pessoa' : 'Nenhuma pessoa cadastrada', ''));
  pessoas.forEach((pessoa) => {
    select.append(new Option(pessoa.nome, String(pessoa.id)));
  });
  select.value = atual;

  elemento('#sem-pessoas').hidden = pessoas.length > 0;
  elemento('#botao-salvar').disabled = pessoas.length === 0;
}

export function obterDadosFormulario() {
  return Object.fromEntries(Object.entries(campos()).map(([campo, entrada]) => [campo, entrada.value]));
}

export function obterIdEmEdicao() {
  const valor = elemento('#endereco-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparFormulario() {
  elemento('#form-endereco').reset();
  elemento('#endereco-id').value = '';
  limparErros();
  elemento('#titulo-formulario').textContent = 'Novo endereço';
  elemento('#botao-salvar').textContent = 'Cadastrar';
  elemento('#botao-cancelar').hidden = true;
}

export function iniciarEdicao(endereco) {
  const entradas = campos();

  elemento('#endereco-id').value = String(endereco.id);
  CAMPOS.forEach((campo) => {
    entradas[campo].value = String(endereco[campo] ?? '');
  });
  entradas.cep.value = formatarCep(endereco.cep);
  limparErros();

  elemento('#titulo-formulario').textContent = `Editar endereço #${endereco.id}`;
  elemento('#botao-salvar').textContent = 'Salvar alterações';
  elemento('#botao-cancelar').hidden = false;

  elemento('#form-endereco').scrollIntoView({ behavior: 'smooth', block: 'start' });
  entradas.pessoa_id.focus({ preventScroll: true });
}

export function mostrarErros(erros) {
  const entradas = campos();
  limparErros();
  let primeiroCampo = null;

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const textoErro = document.querySelector(`[data-erro-de="${campo}"]`);

    if (textoErro) {
      textoErro.textContent = mensagem;
      textoErro.hidden = false;
    }

    if (entradas[campo]) {
      entradas[campo].classList.add('campo-invalido');
      entradas[campo].setAttribute('aria-invalid', 'true');
      primeiroCampo ??= entradas[campo];
    }
  });

  primeiroCampo?.focus();
}

export function limparErros() {
  Object.values(campos()).forEach((entrada) => {
    entrada.classList.remove('campo-invalido');
    entrada.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-de]').forEach((textoErro) => {
    textoErro.textContent = '';
    textoErro.hidden = true;
  });
}

function limparErroCampo(campo) {
  const entrada = campos()[campo];
  const textoErro = document.querySelector(`[data-erro-de="${campo}"]`);

  entrada.classList.remove('campo-invalido');
  entrada.removeAttribute('aria-invalid');

  if (textoErro) {
    textoErro.textContent = '';
    textoErro.hidden = true;
  }
}

export function configurarEventos({ aoSubmeter, aoCancelar }) {
  const entradas = campos();

  elemento('#form-endereco').addEventListener('submit', aoSubmeter);
  elemento('#botao-cancelar').addEventListener('click', aoCancelar);
  entradas.cep.addEventListener('input', () => aplicarMascara(entradas.cep, formatarCep));

  Object.entries(entradas).forEach(([campo, entrada]) => {
    const evento = entrada.tagName === 'SELECT' ? 'change' : 'input';
    entrada.addEventListener(evento, () => limparErroCampo(campo));
  });
}

export function definirEnvioEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

/* ---------- Tabela ---------- */

function totalColunas() {
  return document.querySelectorAll('#tabela-enderecos thead th').length || 1;
}

function linhaDeAviso(texto) {
  const linha = document.createElement('tr');
  const celula = document.createElement('td');
  celula.colSpan = totalColunas();
  celula.className = 'tabela-carregando';
  celula.textContent = texto;
  linha.append(celula);
  elemento('#corpo-tabela').replaceChildren(linha);

  elemento('#estado-vazio').hidden = true;
  elemento('#contador').textContent = '';
}

export function exibirCarregando() {
  linhaDeAviso('Carregando endereços...');
}

export function exibirFalhaAoCarregar() {
  linhaDeAviso('Não foi possível carregar os endereços.');
}

function celula(texto) {
  const td = document.createElement('td');
  td.textContent = texto ?? '';

  return td;
}

function botao(texto, rotulo, classe, aoClicar) {
  const elementoBotao = document.createElement('button');
  elementoBotao.type = 'button';
  elementoBotao.className = classe;
  elementoBotao.textContent = texto;
  elementoBotao.setAttribute('aria-label', rotulo);
  elementoBotao.addEventListener('click', aoClicar);

  return elementoBotao;
}

export function descreverEndereco(endereco) {
  const base = `${endereco.logradouro}, ${endereco.numero}`;

  return endereco.complemento ? `${base} — ${endereco.complemento}` : base;
}

export function renderizarTabela(enderecos, { aoEditar, aoRemover }) {
  const linhas = enderecos.map((endereco) => {
    const linha = document.createElement('tr');
    const acoes = document.createElement('td');
    const grupo = document.createElement('div');
    grupo.className = 'grupo-acoes';
    grupo.append(
      botao('Editar', `Editar endereço de ${endereco.pessoa_nome}`, 'botao-acao', () => aoEditar(endereco.id)),
      botao(
        'Excluir',
        `Excluir endereço de ${endereco.pessoa_nome}`,
        'botao-acao botao-acao--perigo',
        () => aoRemover(endereco),
      ),
    );
    acoes.append(grupo);

    linha.append(
      celula(endereco.pessoa_nome),
      celula(formatarCep(endereco.cep)),
      celula(descreverEndereco(endereco)),
      celula(endereco.bairro),
      celula(`${endereco.cidade}/${endereco.uf}`),
      acoes,
    );

    return linha;
  });

  elemento('#corpo-tabela').replaceChildren(...linhas);
  elemento('#estado-vazio').hidden = enderecos.length > 0;
  elemento('#contador').textContent = enderecos.length === 1
    ? '1 endereço cadastrado.'
    : `${enderecos.length} endereços cadastrados.`;
}
