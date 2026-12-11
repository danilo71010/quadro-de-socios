import { el, trocar } from '../base/dom.js';
import { reais } from '../formato/dinheiro.js';
import { colunasDosMeses, fatiasDoQuadro, percentual, tamanhoDasBarras } from '../regras/balanco.js';
import { calendario, eloDaFicha, tentar } from './pecas.js';

/**
 * O balanço: o resumo da secretaria num mês. Quantos sócios em cada situação,
 * o caixa do mês como um livro-caixa, os últimos meses lado a lado, os sócios
 * por plano e quem mais deve. Os números vêm prontos da API.
 */

function parcelas(quantas) {
  return quantas === 1 ? '1 parcela' : `${quantas} parcelas`;
}

export function criarBalanco({ servidor, avisar, aoIr }) {
  const elemento = el('div', { classe: 'secao' });
  let desenhado = false;
  let visita = 0;

  function bloco(titulo, ...conteudo) {
    return el('section', { classe: 'bloco' }, el('h3', { classe: 'bloco__titulo', texto: titulo }), conteudo);
  }

  function quadroSocial(socios) {
    const fatias = fatiasDoQuadro(socios);
    const total = fatias.reduce((soma, fatia) => soma + fatia.quantos, 0);

    return bloco('Quadro social',
      el('p', { classe: 'bloco__nota', texto: `${total} ${total === 1 ? 'pessoa' : 'pessoas'} no quadro.` }),
      el('div', { classe: 'faixa', 'aria-hidden': 'true' },
        fatias.filter((fatia) => fatia.quantos > 0).map((fatia) => el('span', {
          classe: `faixa__parte faixa__parte--${fatia.codigo}`,
          style: `flex-grow: ${fatia.quantos}`,
        }))),
      el('ul', { classe: 'legenda' }, fatias.map((fatia) => el('li', { classe: `legenda__item legenda__item--${fatia.codigo}` },
        el('strong', { classe: 'legenda__numero', texto: fatia.quantos }),
        el('span', { texto: `${fatia.rotulo} (${fatia.parte}%)` })))));
  }

  /** Uma linha do livro-caixa: descrição, pontilhado e valor. */
  function lancamento(descricao, centavos, classe = '') {
    return el('div', { classe: `caixa__linha ${classe}`.trim() },
      el('dt', { texto: descricao }),
      el('dd', { texto: reais(centavos) }));
  }

  function caixaDoMes(balanco) {
    const mes = balanco.do_mes;
    const entrou = percentual(mes.recebido_centavos, mes.previsto_centavos);

    return bloco('Caixa do mês',
      el('p', {
        classe: 'bloco__nota',
        texto: mes.lancadas === 0
          ? 'Nenhuma mensalidade lançada neste mês.'
          : `${mes.pagas} de ${mes.lancadas} mensalidades pagas: ${entrou}% do previsto já entrou.`,
      }),
      el('div', { classe: 'medidor', role: 'img', 'aria-label': `${entrou}% do previsto recebido` },
        el('span', { classe: 'medidor__cheio', style: `width: ${entrou}%` })),
      el('dl', { classe: 'caixa' },
        lancamento('Previsto (mensalidades lançadas)', mes.previsto_centavos),
        lancamento('Recebido', mes.recebido_centavos, 'caixa__linha--entrada'),
        lancamento('A vencer', mes.a_vencer_centavos),
        lancamento('Vencido e não pago', mes.vencido_centavos, 'caixa__linha--falta'),
        lancamento('Dívida acumulada (todos os meses)', balanco.divida_centavos, 'caixa__linha--soma')));
  }

  function ultimosMeses(meses) {
    const colunas = colunasDosMeses(meses);

    return bloco('Últimos meses',
      el('div', { classe: 'colunas', 'aria-hidden': 'true' }, colunas.map((coluna) => el('div', { classe: 'colunas__mes' },
        el('div', { classe: 'colunas__par' },
          el('span', { classe: 'colunas__barra colunas__barra--previsto', style: `height: ${coluna.previsto}%` }),
          el('span', { classe: 'colunas__barra colunas__barra--recebido', style: `height: ${coluna.recebido}%` })),
        el('span', { classe: 'colunas__rotulo', texto: coluna.rotulo })))),
      el('table', { classe: 'tabela' },
        el('thead', {}, el('tr', {},
          el('th', { scope: 'col', texto: 'Mês' }),
          el('th', { scope: 'col', classe: 'tabela__numero' },
            el('span', { classe: 'amostra amostra--previsto', 'aria-hidden': 'true' }), 'Previsto'),
          el('th', { scope: 'col', classe: 'tabela__numero' },
            el('span', { classe: 'amostra amostra--recebido', 'aria-hidden': 'true' }), 'Recebido'),
          el('th', { scope: 'col', classe: 'tabela__numero', texto: 'Entrou' }))),
        el('tbody', {}, colunas.map((coluna) => el('tr', {},
          el('th', { scope: 'row', texto: coluna.rotulo }),
          el('td', { classe: 'tabela__numero', texto: reais(coluna.previsto_centavos) }),
          el('td', { classe: 'tabela__numero', texto: reais(coluna.recebido_centavos) }),
          el('td', { classe: 'tabela__numero', texto: `${percentual(coluna.recebido_centavos, coluna.previsto_centavos)}%` }))))));
  }

  function sociosPorPlano(planos) {
    const tamanhos = tamanhoDasBarras(planos.map((plano) => plano.socios));

    return bloco('Sócios ativos por plano', planos.length === 0
      ? el('p', { classe: 'bloco__vazio', texto: 'Não há planos no catálogo.' })
      : el('ul', { classe: 'barras' }, planos.map((plano, indice) => el('li', { classe: 'barras__linha' },
        el('span', { classe: 'barras__nome', texto: plano.nome }),
        el('span', { classe: 'barras__trilho', 'aria-hidden': 'true' },
          el('span', { classe: 'barras__barra', style: `width: ${tamanhos[indice]}%` })),
        el('strong', { classe: 'barras__numero', texto: plano.socios })))));
  }

  function pendencias(devedores) {
    return bloco('Maiores pendências', devedores.length === 0
      ? el('p', { classe: 'bloco__vazio', texto: 'Ninguém com mensalidade vencida. Quadro em dia.' })
      : el('ol', { classe: 'pendencias' }, devedores.map((devedor) => el('li', { classe: 'pendencia' },
        eloDaFicha({ pessoa: devedor.pessoa_id, nome: devedor.nome, aoIr }),
        el('span', { classe: 'pendencia__parcelas', texto: parcelas(devedor.parcelas) }),
        el('strong', { classe: 'pendencia__valor', texto: reais(devedor.devido_centavos) })))));
  }

  /** Mostra o balanço do mês do endereço; sem mês, o do mês atual. */
  async function abrir({ onde }) {
    visita += 1;

    const estaVisita = visita;

    if (!desenhado) {
      trocar(elemento, el('p', { classe: 'bloco__vazio', texto: 'Fechando as contas…' }));
    }

    let balanco = null;

    const certo = await tentar({
      acao: async () => {
        balanco = await servidor.balanco(onde.mes);
      },
      avisar,
    });

    if (!certo || estaVisita !== visita) {
      return;
    }

    desenhado = true;

    trocar(elemento,
      el('header', { classe: 'secao__topo' },
        calendario({ titulo: 'Balanço de', mes: balanco.mes, onde, aoIr })),
      el('div', { classe: 'balanco' },
        quadroSocial(balanco.socios),
        caixaDoMes(balanco),
        ultimosMeses(balanco.meses),
        sociosPorPlano(balanco.planos),
        pendencias(balanco.devedores)));
  }

  return { elemento, abrir };
}
