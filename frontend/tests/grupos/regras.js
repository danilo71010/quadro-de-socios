import { validarAdesao } from '../../public/app/regras/adesao.js';
import { validarPessoa } from '../../public/app/regras/pessoa.js';
import {
  contarPorSituacao, emOrdemAlfabetica, filtrarFichas, numeroDeMatricula, resumoDaDivida, rotuloDaSituacao,
} from '../../public/app/regras/situacao.js';
import { afirmarIgual } from '../assertivas.js';

function pessoaValida(troca = {}) {
  return {
    nome: 'Maria da Silva',
    cpf: '111.444.777-35',
    rg: 'MG-1234',
    nome_genitora: 'Ana Lima',
    ...troca,
  };
}

/**
 * Validação do cadastro: mesmas regras e mesmas mensagens da API.
 * Se as duas camadas divergirem, o usuário vê o erro só depois do envio.
 */
export function testeRegrasDaPessoa() {
  let casos = 0;

  afirmarIgual({}, validarPessoa(pessoaValida()), 'aceita os quatro campos válidos');
  casos += 1;
  afirmarIgual({}, validarPessoa(pessoaValida({
    nome: '  Maria   da   Silva  ',
    nome_genitora: ' Ana\tLima ',
  })), 'colapsa espaços repetidos nos nomes');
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
  ];

  recusas.forEach(([descricao, troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarPessoa(pessoaValida(troca)), `recusa ${descricao}`);
    casos += 1;
  });

  afirmarIgual(
    ['nome', 'cpf', 'rg', 'nome_genitora'],
    Object.keys(validarPessoa({ nome: '', cpf: '', rg: '', nome_genitora: '' })),
    'devolve um erro por campo, todos os quatro',
  );
  casos += 1;

  return casos;
}

/** Validação da adesão, espelhando a API. "Hoje" entra por parâmetro. */
export function testeRegrasDaAdesao() {
  let casos = 0;
  const hoje = '2026-12-10';
  const certa = { plano_id: '2', dia_vencimento: '10', desde: '2026-03-15', email: 'ana@exemplo.com' };

  afirmarIgual({}, validarAdesao(certa, hoje), 'aceita a adesão completa');
  casos += 1;
  afirmarIgual({}, validarAdesao({ ...certa, email: '', desde: '' }, hoje), 'e-mail e data são opcionais');
  casos += 1;

  const recusas = [
    [{ plano_id: '' }, 'plano_id', 'Escolha um plano.'],
    [{ dia_vencimento: '' }, 'dia_vencimento', 'O dia de vencimento é obrigatório.'],
    [{ dia_vencimento: '0' }, 'dia_vencimento', 'O dia de vencimento deve ficar entre 1 e 28.'],
    [{ dia_vencimento: '29' }, 'dia_vencimento', 'O dia de vencimento deve ficar entre 1 e 28.'],
    [{ dia_vencimento: '10,5' }, 'dia_vencimento', 'O dia de vencimento deve ficar entre 1 e 28.'],
    [{ desde: '2026-12-11' }, 'desde', 'A data de adesão não pode ser futura.'],
    [{ desde: '15/03/2026' }, 'desde', 'A data de adesão deve estar no formato AAAA-MM-DD.'],
    [{ email: 'ana@' }, 'email', 'O e-mail informado é inválido.'],
    [{ email: 'sem arroba' }, 'email', 'O e-mail informado é inválido.'],
  ];

  recusas.forEach(([troca, campo, mensagem]) => {
    afirmarIgual({ [campo]: mensagem }, validarAdesao({ ...certa, ...troca }, hoje), `${campo}: ${mensagem}`);
    casos += 1;
  });

  return casos;
}

function ficha(id, nome, cpf, codigo, extras = {}) {
  return {
    id,
    nome,
    cpf,
    adesao: codigo === 'sem_adesao' ? null : { matricula: id + 100, plano_nome: 'Individual' },
    situacao: { codigo, parcelas_vencidas: 0, devido_centavos: 0, ...extras },
  };
}

/** Situação: rótulos, contagem para os filtros, busca e resumo da dívida. */
export function testeSituacao() {
  let casos = 0;

  const fichas = [
    ficha(1, 'Ana Clara', '11144477735', 'em_dia'),
    ficha(2, 'José Antônio Brandão', '52998224725', 'atrasado', { parcelas_vencidas: 2, devido_centavos: 9000 }),
    ficha(3, 'Íris Conceição', '12345678909', 'desligado'),
    ficha(4, 'Zeca Prado', '39053344705', 'sem_adesao'),
    ficha(5, 'Joana Reis', '98765432100', 'em_dia'),
  ];

  afirmarIgual('Em dia', rotuloDaSituacao('em_dia'), 'rótulo de em_dia');
  casos += 1;
  afirmarIgual('Sem adesão', rotuloDaSituacao('sem_adesao'), 'rótulo de sem_adesao');
  casos += 1;
  afirmarIgual('', rotuloDaSituacao('inventada'), 'código desconhecido não ganha rótulo');
  casos += 1;

  afirmarIgual(
    { todos: 5, em_dia: 2, atrasado: 1, desligado: 1, sem_adesao: 1 },
    contarPorSituacao(fichas),
    'conta as fichas por situação, com o total',
  );
  casos += 1;
  afirmarIgual(
    { todos: 0, em_dia: 0, atrasado: 0, desligado: 0, sem_adesao: 0 },
    contarPorSituacao([]),
    'lista vazia conta zero em tudo',
  );
  casos += 1;

  const nomes = (filtro) => filtrarFichas(fichas, filtro).map((item) => item.nome);

  afirmarIgual(5, nomes({ situacao: 'todos', busca: '' }).length, 'sem filtro, vêm todas');
  casos += 1;
  afirmarIgual(['Ana Clara', 'Joana Reis'], nomes({ situacao: 'em_dia', busca: '' }), 'filtro por situação');
  casos += 1;
  afirmarIgual(['José Antônio Brandão'], nomes({ situacao: 'todos', busca: 'jose antonio' }), 'busca ignora acento e caixa');
  casos += 1;
  afirmarIgual(['Íris Conceição'], nomes({ situacao: 'todos', busca: 'CONCEICAO' }), 'inclusive ç e til');
  casos += 1;
  afirmarIgual(['José Antônio Brandão', 'Joana Reis'], nomes({ situacao: 'todos', busca: 'jo' }), 'busca por trecho do nome');
  casos += 1;
  afirmarIgual(['José Antônio Brandão'], nomes({ situacao: 'todos', busca: '529.982' }), 'busca por CPF, com ou sem pontuação');
  casos += 1;
  afirmarIgual(['Íris Conceição'], nomes({ situacao: 'todos', busca: '103' }), 'busca pelo número de matrícula');
  casos += 1;
  afirmarIgual([], nomes({ situacao: 'atrasado', busca: 'ana' }), 'filtro e busca valem juntos');
  casos += 1;
  afirmarIgual(5, nomes({ situacao: 'todos', busca: '   ' }).length, 'busca só com espaços não filtra nada');
  casos += 1;

  afirmarIgual(
    ['Ana Clara', 'Íris Conceição', 'Joana Reis', 'José Antônio Brandão', 'Zeca Prado'],
    emOrdemAlfabetica(fichas).map((item) => item.nome),
    'ordem alfabética do português: Í fica junto do I, não depois do Z',
  );
  casos += 1;
  afirmarIgual('Ana Clara', fichas[0].nome, 'sem mexer na lista recebida');
  casos += 1;

  afirmarIgual('nº 0007', numeroDeMatricula(7), 'matrícula com quatro dígitos');
  casos += 1;
  afirmarIgual('nº 12345', numeroDeMatricula(12345), 'matrícula grande não é cortada');
  casos += 1;

  afirmarIgual('', resumoDaDivida({ parcelas_vencidas: 0, devido_centavos: 0 }), 'quem não deve não tem resumo de dívida');
  casos += 1;
  afirmarIgual('deve R$ 45,00 (1 parcela)', resumoDaDivida({ parcelas_vencidas: 1, devido_centavos: 4500 }), 'uma parcela, no singular');
  casos += 1;
  afirmarIgual('deve R$ 90,00 (2 parcelas)', resumoDaDivida({ parcelas_vencidas: 2, devido_centavos: 9000 }), 'duas parcelas, no plural');
  casos += 1;

  return casos;
}
