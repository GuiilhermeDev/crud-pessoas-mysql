import { ApiError, enderecosApi, pessoasApi } from './api.js';
import { validarEndereco } from './validadorEndereco.js';
import { exibirMensagem } from './ui/mensagens.js';
import * as ui from './ui/enderecos.js';

/**
 * Página do segundo formulário: cadastro de endereços.
 * Mesma organização de app.js (pessoas): validação no cliente, trava de
 * envio duplo e erros da API exibidos campo a campo.
 */

let enviando = false;

function tratarErro(erro, mensagemPadrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErros(erro.fields);
    exibirMensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  exibirMensagem(mensagemPadrao, 'erro');
}

async function carregarPessoas() {
  try {
    ui.preencherPessoas(await pessoasApi.listar());
  } catch (erro) {
    ui.preencherPessoas([]);
    tratarErro(erro, 'Não foi possível carregar a lista de pessoas.');
  }
}

async function carregarEnderecos() {
  ui.exibirCarregando();

  try {
    ui.renderizarTabela(await enderecosApi.listar(), { aoEditar: iniciarEdicao, aoRemover: excluirEndereco });
  } catch (erro) {
    ui.exibirFalhaAoCarregar();
    tratarErro(erro, 'Não foi possível carregar os endereços.');
  }
}

async function iniciarEdicao(id) {
  try {
    const endereco = await enderecosApi.buscar(id);
    ui.iniciarEdicao(endereco);
    exibirMensagem(`Editando o endereço de ${endereco.pessoa_nome}.`, 'info');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o endereço.');
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dados = ui.obterDadosFormulario();
  const erros = validarEndereco(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErros(erros);
    exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErros();
  const id = ui.obterIdEmEdicao();
  const corpo = { ...dados, pessoa_id: Number(dados.pessoa_id) };

  enviando = true;
  ui.definirEnvioEmAndamento(true);

  try {
    if (id === null) {
      await enderecosApi.criar(corpo);
      exibirMensagem('Endereço cadastrado com sucesso.', 'sucesso');
    } else {
      await enderecosApi.atualizar(id, corpo);
      exibirMensagem('Endereço atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    await carregarEnderecos();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o endereço.');

    if (erro instanceof ApiError && erro.status === 404 && id !== null) {
      ui.limparFormulario();
      await carregarEnderecos();
    }
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirEndereco(endereco) {
  if (!window.confirm(`Excluir o endereço "${ui.descreverEndereco(endereco)}" de ${endereco.pessoa_nome}?`)) {
    return;
  }

  try {
    await enderecosApi.remover(endereco.id);

    if (ui.obterIdEmEdicao() === endereco.id) {
      ui.limparFormulario();
    }

    exibirMensagem('Endereço excluído com sucesso.', 'sucesso');
    await carregarEnderecos();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o endereço.');
  }
}

function iniciar() {
  ui.preencherUfs();
  ui.configurarEventos({
    aoSubmeter: salvar,
    aoCancelar: () => {
      ui.limparFormulario();
      exibirMensagem('Edição cancelada.', 'info');
    },
  });
  carregarPessoas();
  carregarEnderecos();
}

iniciar();
