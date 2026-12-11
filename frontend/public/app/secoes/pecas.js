import { mostrarErros } from '../base/campos.js';
import { botaoQueConfirma, el } from '../base/dom.js';
import { mesCurto } from '../formato/datas.js';
import { reais } from '../formato/dinheiro.js';
import { descricaoDaParcela, FORMAS, rotuloDoEstado } from '../regras/cobranca.js';
import { rotuloDaSituacao } from '../regras/situacao.js';

/** Peças que mais de uma seção usa. */

/** O carimbo com a situação do sócio. */
export function carimbo(codigo, grande = false) {
  return el('span', {
    classe: `carimbo carimbo--${codigo}${grande ? ' carimbo--grande' : ''}`,
    texto: rotuloDaSituacao(codigo),
  });
}

/**
 * Roda uma ação que fala com a API. Se a API recusar, os erros por campo vão
 * para o formulário (quando há um) e a mensagem vai para o aviso.
 * Devolve true quando deu certo.
 */
export async function tentar({ acao, avisar, campos = [], sucesso = '' }) {
  try {
    await acao();
  } catch (erro) {
    if (erro.name !== 'ErroDaApi') {
      throw erro;
    }

    mostrarErros(campos, erro.campos);
    avisar(erro.message, 'ruim');

    return false;
  }

  if (sucesso !== '') {
    avisar(sucesso, 'bom');
  }

  return true;
}

/**
 * Uma mensalidade, com o que dá para fazer com ela: dar baixa (escolhendo a
 * forma), estornar a baixa ou cancelar o lançamento.
 *
 * `quem` é opcional: na cobrança do mês, a linha mostra de quem é a parcela.
 */
export function linhaDaParcela(parcela, { aoBaixar, aoEstornar, aoCancelar, quem = null }) {
  const forma = el('select', { classe: 'parcela__forma', 'aria-label': 'Forma de pagamento' },
    FORMAS.map(([codigo, rotulo]) => el('option', { value: codigo, texto: rotulo })));

  const acoes = parcela.estado === 'paga'
    ? [
      botaoQueConfirma({
        rotulo: 'Estornar',
        pergunta: 'Estornar a baixa?',
        classe: 'botao botao--discreto',
        aoConfirmar: () => aoEstornar(parcela),
      }),
    ]
    : [
      forma,
      el('button', {
        type: 'button',
        classe: 'botao botao--principal',
        texto: 'Dar baixa',
        ao: { click: () => aoBaixar(parcela, forma.value) },
      }),
      botaoQueConfirma({
        rotulo: 'Cancelar',
        pergunta: 'Cancelar o lançamento?',
        classe: 'botao botao--discreto',
        aoConfirmar: () => aoCancelar(parcela),
      }),
    ];

  return el('li', { classe: `parcela parcela--${parcela.estado}` },
    el('div', { classe: 'parcela__oque' },
      quem ?? el('strong', { classe: 'parcela__mes', texto: mesCurto(parcela.competencia) }),
      el('span', { classe: 'parcela__quando', texto: descricaoDaParcela(parcela) })),
    el('span', { classe: `selo selo--${parcela.estado}`, texto: rotuloDoEstado(parcela.estado) }),
    el('strong', { classe: 'parcela__valor', texto: reais(parcela.valor_centavos) }),
    el('div', { classe: 'parcela__acoes' }, acoes));
}
