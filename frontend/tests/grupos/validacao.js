import { validarPessoa } from '../../public/js/validador.js';
import { afirmarIgual } from '../assertivas.js';

// "Hoje" fixo: os testes não dependem da data em que rodam.
const HOJE = { hoje: '2026-12-15' };

function dadosValidos(troca = {}) {
  return {
    nome: 'Maria da Silva',
    cpf: '111.444.777-35',
    rg: 'MG-1234',
    nome_genitora: 'Ana Lima',
    email: 'maria@exemplo.com',
    telefone: '(11) 98765-4321',
    data_nascimento: '1990-05-20',
    ...troca,
  };
}

function validar(dados) {
  return validarPessoa(dados, HOJE);
}

/**
 * Validação do formulário: mesmas regras e mesmas mensagens do backend.
 * Se as duas camadas divergirem, o usuário vê o erro só depois do POST.
 */
export function testeValidacao() {
  let casos = 0;

  afirmarIgual({}, validar(dadosValidos()), 'aceita os sete campos válidos');
  casos += 1;
  afirmarIgual({}, validar(dadosValidos({
    nome: '  Maria   da   Silva  ',
    nome_genitora: ' Ana\tLima ',
  })), 'colapsa espaços repetidos nos nomes');
  casos += 1;
  afirmarIgual({}, validar(dadosValidos({ telefone: '' })), 'telefone é opcional');
  casos += 1;
  afirmarIgual({}, validar(dadosValidos({ email: ' Maria@Exemplo.COM ' })), 'e-mail com maiúsculas e espaços é aceito');
  casos += 1;
  afirmarIgual({}, validar(dadosValidos({ nome: 'Jose\u0301 Conceic\u0327a\u0303o' })), 'aceita nome com acento combinante (NFD)');
  casos += 1;
  afirmarIgual({}, validar(dadosValidos({ data_nascimento: '2026-12-15' })), 'aceita nascimento hoje');
  casos += 1;

  const recusas = [
    ['nome vazio', { nome: '' }, 'nome', 'O nome é obrigatório.'],
    ['nome curto', { nome: 'Jo' }, 'nome', 'O nome deve ter no mínimo 3 caracteres.'],
    ['nome com número', { nome: 'Maria 2' }, 'nome', 'O nome contém caracteres inválidos.'],
    ['nome longo demais', { nome: 'a'.repeat(121) }, 'nome', 'O nome deve ter no máximo 120 caracteres.'],
    ['cpf vazio', { cpf: '' }, 'cpf', 'O CPF é obrigatório.'],
    ['cpf curto', { cpf: '123' }, 'cpf', 'O CPF deve conter 11 dígitos.'],
    ['cpf com verificador errado', { cpf: '111.444.777-36' }, 'cpf', 'O CPF informado é inválido.'],
    ['rg vazio', { rg: '' }, 'rg', 'O RG é obrigatório.'],
    ['rg curto', { rg: '123' }, 'rg', 'O RG deve ter entre 4 e 20 caracteres.'],
    ['rg com símbolo', { rg: 'MG@1234' }, 'rg', 'O RG contém caracteres inválidos.'],
    ['genitora vazia', { nome_genitora: '' }, 'nome_genitora', 'O nome da genitora é obrigatório.'],
    ['genitora curta', { nome_genitora: 'Al' }, 'nome_genitora', 'O nome da genitora deve ter no mínimo 3 caracteres.'],
    ['e-mail vazio', { email: '' }, 'email', 'O e-mail é obrigatório.'],
    ['e-mail sem arroba', { email: 'maria.exemplo.com' }, 'email', 'O e-mail informado é inválido.'],
    ['e-mail sem domínio', { email: 'maria@exemplo' }, 'email', 'O e-mail informado é inválido.'],
    ['telefone curto', { telefone: '98765-4321' }, 'telefone', 'O telefone deve ter 10 ou 11 dígitos, com DDD.'],
    ['nascimento vazio', { data_nascimento: '' }, 'data_nascimento', 'A data de nascimento é obrigatória.'],
    ['nascimento fora do formato', { data_nascimento: '20/05/1990' }, 'data_nascimento', 'A data de nascimento é inválida.'],
    ['nascimento inexistente', { data_nascimento: '2023-02-29' }, 'data_nascimento', 'A data de nascimento é inválida.'],
    ['nascimento no futuro', { data_nascimento: '2026-12-16' }, 'data_nascimento', 'A data de nascimento não pode estar no futuro.'],
    ['nascimento antes de 1900', { data_nascimento: '1899-12-31' }, 'data_nascimento', 'A data de nascimento não pode ser anterior a 1900.'],
  ];

  recusas.forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validar(dadosValidos(troca)), `recusa ${descricao}`);
    casos += 1;
  });

  const tudoErrado = validar({ nome: '', cpf: '', rg: '', nome_genitora: '' });

  afirmarIgual(
    ['nome', 'cpf', 'rg', 'nome_genitora', 'email', 'data_nascimento'],
    Object.keys(tudoErrado),
    'devolve um erro por campo obrigatório (telefone é opcional)',
  );
  casos += 1;

  return casos;
}
