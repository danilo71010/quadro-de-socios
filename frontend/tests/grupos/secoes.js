import { usarDocumento } from '../../public/app/base/dom.js';
import { ErroDaApi } from '../../public/app/base/servidor.js';
import { criarBalanco } from '../../public/app/secoes/balanco.js';
import { criarCobranca } from '../../public/app/secoes/cobranca.js';
import { criarPlanos } from '../../public/app/secoes/planos.js';
import { afirmarContem, afirmarIgual } from '../assertivas.js';
import { comClasse, comTag, documentoFalso } from '../documentoFalso.js';

/** Servidor de mentira: anota as chamadas e responde o que o teste mandar. */
function servidorQueAnota(respostas = {}) {
  const chamadas = [];

  const servidor = new Proxy({}, {
    get: (_, operacao) => async (...argumentos) => {
      chamadas.push([operacao, ...argumentos]);

      const resposta = respostas[operacao];

      if (resposta instanceof Error) {
        throw resposta;
      }

      return typeof resposta === 'function' ? resposta(...argumentos) : resposta ?? null;
    },
  });

  return { servidor, chamadas };
}

function botao(raiz, texto) {
  return comTag(raiz, 'button').find((item) => item.textContent === texto);
}

/** O catálogo de planos: mostrar, criar com valor em reais e recusas da API. */
export async function testeSecaoDePlanos() {
  let casos = 0;

  usarDocumento(documentoFalso());

  const catalogo = [
    { id: 1, nome: 'Individual', valor_centavos: 4500, socios: 4 },
    { id: 2, nome: 'Estudante', valor_centavos: 2500, socios: 1 },
    { id: 3, nome: 'Benemérito', valor_centavos: 20000, socios: 0 },
  ];

  const avisos = [];
  let mudancas = 0;
  const { servidor, chamadas } = servidorQueAnota({
    excluirPlano: new ErroDaApi('Há sócios neste plano; ele não pode ser excluído.', 409, 'plano_em_uso'),
  });
  const secao = criarPlanos({ servidor, avisar: (texto, tom) => avisos.push([texto, tom]), aoMudar: () => { mudancas += 1; } });

  secao.abrir({ planos: catalogo });

  const etiquetas = comClasse(secao.elemento, 'plano');
  afirmarIgual(3, etiquetas.length, 'uma etiqueta por plano');
  casos += 1;
  afirmarContem('R$ 45,00', etiquetas[0].textContent, 'com o valor em reais');
  casos += 1;
  afirmarContem('4 sócios', etiquetas[0].textContent, 'quantos sócios estão nele');
  casos += 1;
  afirmarContem('1 sócio', etiquetas[1].textContent, 'no singular quando é um');
  casos += 1;
  afirmarContem('nenhum sócio', etiquetas[2].textContent, 'e por extenso quando não há');
  casos += 1;

  const novo = comClasse(secao.elemento, 'plano-novo')[0];
  const [nome, valor] = comTag(novo, 'input');

  nome.value = 'Jovem';
  valor.value = 'trinta';
  await novo.disparar('submit').feito;
  afirmarIgual([], chamadas, 'valor que não é dinheiro nem chega à API');
  casos += 1;
  afirmarContem('Escreva o valor em reais, como 45,00.', novo.textContent, 'e o erro aparece no campo');
  casos += 1;

  valor.value = '30,00';
  const envio = novo.disparar('submit');
  await envio.feito;
  afirmarIgual(true, envio.evitado, 'o formulário não recarrega a página');
  casos += 1;
  afirmarIgual([['criarPlano', { nome: 'Jovem', valor_centavos: 3000 }]], chamadas, 'criar manda o valor em centavos');
  casos += 1;
  afirmarIgual([['Plano criado.', 'bom']], avisos, 'avisa que deu certo');
  casos += 1;
  afirmarIgual(1, mudancas, 'e pede para a tela buscar os dados de novo');
  casos += 1;

  const excluir = botao(etiquetas[0], 'Excluir');
  excluir.disparar('click');
  await excluir.disparar('click').feito;
  afirmarIgual(['excluirPlano', 1], chamadas[1], 'excluir, depois de confirmado, chama a API');
  casos += 1;
  afirmarIgual(['Há sócios neste plano; ele não pode ser excluído.', 'ruim'], avisos[1], 'a recusa da API vira aviso');
  casos += 1;
  afirmarIgual(1, mudancas, 'e nada é recarregado');
  casos += 1;

  botao(etiquetas[1], 'Alterar').disparar('click');
  const edicao = comClasse(secao.elemento, 'plano--editando')[0];
  const [nomeAtual, valorAtual] = comTag(edicao, 'input');
  afirmarIgual(['Estudante', '25,00'], [nomeAtual.value, valorAtual.value], 'alterar abre o formulário com os dados do plano');
  casos += 1;

  valorAtual.value = '27,50';
  await comTag(edicao, 'form')[0].disparar('submit').feito;
  afirmarIgual(['alterarPlano', 2, { nome: 'Estudante', valor_centavos: 2750 }], chamadas[2], 'salvar manda a alteração');
  casos += 1;

  return casos;
}

/** A cobrança do mês: lista com o nome de cada sócio, lançamento e baixa. */
export async function testeSecaoDeCobranca() {
  let casos = 0;

  usarDocumento(documentoFalso());

  const parcelas = [
    {
      id: 31, competencia: '2026-12', vencimento: '2026-12-10', valor_centavos: 4500, paga_em: null, forma: null,
      estado: 'a_vencer', matricula: 7, pessoa_id: 3, pessoa_nome: 'Ana Clara',
    },
    {
      id: 32, competencia: '2026-12', vencimento: '2026-12-05', valor_centavos: 8000, paga_em: null, forma: null,
      estado: 'vencida', matricula: 8, pessoa_id: 4, pessoa_nome: 'José Antônio',
    },
    {
      id: 33, competencia: '2026-12', vencimento: '2026-12-05', valor_centavos: 2500, paga_em: '2026-12-04', forma: 'pix',
      estado: 'paga', matricula: 9, pessoa_id: 5, pessoa_nome: 'Íris Conceição',
    },
  ];

  const avisos = [];
  const idas = [];
  let mudancas = 0;
  const { servidor, chamadas } = servidorQueAnota({
    parcelasDoMes: (mes) => ({ competencia: mes ?? '2026-12', parcelas }),
    lancar: (mes) => ({ competencia: mes, criadas: 2, existentes: 3 }),
  });

  const secao = criarCobranca({
    servidor,
    avisar: (texto, tom) => avisos.push([texto, tom]),
    aoMudar: () => { mudancas += 1; },
    aoIr: (destino) => idas.push(destino),
  });

  await secao.abrir({ onde: { aba: 'cobranca', pessoa: null, mes: null } });

  afirmarIgual(['parcelasDoMes', null], chamadas[0], 'sem mês no endereço, pergunta o mês atual à API');
  casos += 1;
  afirmarContem('dezembro de 2026', secao.elemento.textContent, 'e mostra o mês que a API respondeu');
  casos += 1;

  const linhas = () => comClasse(secao.elemento, 'parcela');
  afirmarIgual(3, linhas().length, 'uma linha por mensalidade do mês');
  casos += 1;
  afirmarContem('Ana Clara', linhas()[0].textContent, 'com o nome do sócio');
  casos += 1;
  afirmarContem('nº 0007', linhas()[0].textContent, 'e a matrícula');
  casos += 1;
  afirmarContem('R$ 150,00', secao.elemento.textContent, 'o cabeçalho soma o previsto');
  casos += 1;
  afirmarContem('R$ 25,00', comClasse(secao.elemento, 'cobranca__recebido')[0].textContent, 'e o recebido');
  casos += 1;

  const elo = comTag(linhas()[1], 'a')[0];
  afirmarIgual('?pessoa=4', elo.getAttribute('href'), 'o nome é o endereço da ficha');
  casos += 1;
  elo.disparar('click');
  afirmarIgual([{ aba: 'ficha', pessoa: 4 }], idas, 'e clicar abre a ficha sem recarregar');
  casos += 1;

  comClasse(secao.elemento, 'cobranca__filtro').find((item) => item.getAttribute('data-estado') === 'vencida').disparar('click');
  afirmarIgual(1, linhas().length, 'o filtro por estado deixa só as vencidas');
  casos += 1;
  afirmarContem('José Antônio', linhas()[0].textContent, 'que é a do José');
  casos += 1;

  await botao(linhas()[0], 'Dar baixa').disparar('click').feito;
  afirmarIgual(['baixar', 32, { forma: 'pix' }], chamadas[1], 'dar baixa manda a forma escolhida');
  casos += 1;
  afirmarIgual(['Baixa registrada.', 'bom'], avisos[0], 'avisa');
  casos += 1;
  afirmarIgual(1, mudancas, 'e pede os dados de novo');
  casos += 1;

  await comClasse(secao.elemento, 'cobranca__lancar')[0].disparar('click').feito;
  afirmarIgual(['lancar', '2026-12'], chamadas[2], 'lançar usa o mês que está na tela');
  casos += 1;
  afirmarIgual(['2 mensalidades lançadas para dezembro de 2026.', 'bom'], avisos[1], 'e conta o que foi lançado');
  casos += 1;

  const [anterior, seguinte] = comClasse(secao.elemento, 'calendario__passo');
  afirmarIgual('?aba=cobranca&mes=2026-11', anterior.getAttribute('href'), 'o passo para trás é o endereço do mês anterior');
  casos += 1;
  seguinte.disparar('click');
  afirmarIgual({ mes: '2027-01' }, idas[1], 'e o passo para frente vai ao mês seguinte');
  casos += 1;

  return casos;
}

/** O balanço: quadro social, caixa do mês, seis meses, planos e pendências. */
export async function testeSecaoDeBalanco() {
  let casos = 0;

  usarDocumento(documentoFalso());

  const balanco = {
    mes: '2026-12',
    hoje: '2026-12-10',
    socios: { em_dia: 9, atrasado: 4, desligado: 1, sem_adesao: 2 },
    do_mes: {
      lancadas: 14, pagas: 4, previsto_centavos: 63000, recebido_centavos: 18000, a_vencer_centavos: 37500, vencido_centavos: 7500,
    },
    divida_centavos: 31000,
    meses: [
      { competencia: '2026-11', previsto_centavos: 63000, recebido_centavos: 45000 },
      { competencia: '2026-12', previsto_centavos: 63000, recebido_centavos: 18000 },
    ],
    planos: [{ id: 1, nome: 'Individual', valor_centavos: 4500, socios: 4 }],
    devedores: [{ pessoa_id: 40, nome: 'Noêmia Lacerda', parcelas: 3, devido_centavos: 9000 }],
  };

  const idas = [];
  const { servidor, chamadas } = servidorQueAnota({ balanco });
  const secao = criarBalanco({ servidor, avisar: () => {}, aoIr: (destino) => idas.push(destino) });

  await secao.abrir({ onde: { aba: 'balanco', pessoa: null, mes: '2026-12' } });

  const texto = secao.elemento.textContent;

  afirmarIgual(['balanco', '2026-12'], chamadas[0], 'pede à API o balanço do mês do endereço');
  casos += 1;
  afirmarContem('dezembro de 2026', texto, 'mostra o mês');
  casos += 1;
  afirmarContem('16 pessoas', texto, 'o total do quadro');
  casos += 1;
  afirmarContem('R$ 630,00', texto, 'o previsto do mês');
  casos += 1;
  afirmarContem('R$ 180,00', texto, 'o recebido');
  casos += 1;
  afirmarContem('29%', texto, 'quanto do previsto já entrou');
  casos += 1;
  afirmarContem('R$ 310,00', texto, 'a dívida acumulada');
  casos += 1;
  afirmarContem('nov/2026', texto, 'os meses anteriores');
  casos += 1;
  afirmarContem('Individual', texto, 'os sócios por plano');
  casos += 1;
  afirmarIgual(2, comClasse(secao.elemento, 'colunas__mes').length, 'uma coluna por mês do período');
  casos += 1;

  const devedor = comClasse(secao.elemento, 'pendencia')[0];
  afirmarContem('Noêmia Lacerda', devedor.textContent, 'e quem mais deve');
  casos += 1;
  afirmarContem('R$ 90,00', devedor.textContent, 'com o valor');
  casos += 1;
  comTag(devedor, 'a')[0].disparar('click');
  afirmarIgual([{ aba: 'ficha', pessoa: 40 }], idas, 'clicar no devedor abre a ficha dele');
  casos += 1;

  return casos;
}
