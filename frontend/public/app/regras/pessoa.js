import { cpfValido, somenteDigitos } from '../formato/cpf.js';

/**
 * Conferência do cadastro antes de mandar para a API, com as mesmas regras
 * e as mesmas mensagens de lá. É conveniência: quem decide é a API.
 */

const NOME_MINIMO = 3;
const NOME_MAXIMO = 120;
const RG_MINIMO = 4;
const RG_MAXIMO = 20;
const PADRAO_NOME = /^[\p{L}][\p{L} '.-]*$/u;
const PADRAO_RG = /^[A-Za-z0-9./\- ]+$/;

function semEspacosSobrando(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

function conferirNome(valor, rotulo) {
  if (valor === '') {
    return `O ${rotulo} é obrigatório.`;
  }

  if (valor.length < NOME_MINIMO) {
    return `O ${rotulo} deve ter no mínimo ${NOME_MINIMO} caracteres.`;
  }

  if (valor.length > NOME_MAXIMO) {
    return `O ${rotulo} deve ter no máximo ${NOME_MAXIMO} caracteres.`;
  }

  return PADRAO_NOME.test(valor) ? null : `O ${rotulo} contém caracteres inválidos.`;
}

function conferirCpf(valor) {
  const digitos = somenteDigitos(valor);

  if (digitos === '') {
    return 'O CPF é obrigatório.';
  }

  if (digitos.length !== 11) {
    return 'O CPF deve conter 11 dígitos.';
  }

  return cpfValido(digitos) ? null : 'O CPF informado é inválido.';
}

function conferirRg(valor) {
  if (valor === '') {
    return 'O RG é obrigatório.';
  }

  if (valor.length < RG_MINIMO || valor.length > RG_MAXIMO) {
    return `O RG deve ter entre ${RG_MINIMO} e ${RG_MAXIMO} caracteres.`;
  }

  return PADRAO_RG.test(valor) ? null : 'O RG contém caracteres inválidos.';
}

/** Tira do objeto as conferências que passaram (null). */
export function apenasErros(conferencias) {
  return Object.fromEntries(Object.entries(conferencias).filter(([, mensagem]) => mensagem !== null));
}

/** Devolve { campo: mensagem }, no mesmo formato dos erros da API. */
export function validarPessoa(dados) {
  return apenasErros({
    nome: conferirNome(semEspacosSobrando(dados.nome), 'nome'),
    cpf: conferirCpf(dados.cpf),
    rg: conferirRg(String(dados.rg ?? '').trim()),
    nome_genitora: conferirNome(semEspacosSobrando(dados.nome_genitora), 'nome da genitora'),
  });
}
