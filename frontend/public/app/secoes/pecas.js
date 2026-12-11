import { mostrarErros } from '../base/campos.js';
import { botaoQueConfirma, el, semSair } from '../base/dom.js';
import { montarEndereco } from '../base/endereco.js';
import { mesAnterior, mesCurto, mesPorExtenso, mesSeguinte } from '../formato/datas.js';
import { reais } from '../formato/dinheiro.js';
import { descricaoDaParcela, FORMAS, rotuloDoEstado } from '../regras/cobranca.js';
import { numeroDeMatricula, rotuloDaSituacao } from '../regras/situacao.js';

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

    // Erro de um campo que não está na tela (o mês do lançamento, por
    // exemplo): a mensagem dele diz mais que o aviso genérico.
    const semLugar = Object.entries(erro.campos)
      .filter(([nome]) => !campos.some((item) => item.nome === nome))
      .map(([, mensagem]) => mensagem);

    avisar(semLugar[0] ?? erro.message, 'ruim');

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

  forma.value = FORMAS[0][0];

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

/** O nome do sócio como elo para a ficha dele, com a matrícula ao lado. */
export function eloDaFicha({ pessoa, nome, matricula = null, aoIr }) {
  return el('span', { classe: 'quem' },
    el('a', {
      classe: 'quem__nome',
      href: montarEndereco({ aba: 'ficha', pessoa }),
      texto: nome,
      ao: { click: semSair(() => aoIr({ aba: 'ficha', pessoa })) },
    }),
    matricula !== null && el('span', { classe: 'quem__matricula', texto: numeroDeMatricula(matricula) }));
}

/**
 * O título de uma seção que vale para um mês, com passos para o mês
 * anterior e o seguinte. Cada passo é um endereço (?mes=...).
 */
export function calendario({ titulo, mes, onde, aoIr }) {
  const passo = (destino, texto, rotulo) => el('a', {
    classe: 'calendario__passo',
    href: montarEndereco({ ...onde, mes: destino }),
    'aria-label': `${rotulo}: ${mesPorExtenso(destino)}`,
    texto,
    ao: { click: semSair(() => aoIr({ mes: destino })) },
  });

  return el('div', { classe: 'calendario' },
    passo(mesAnterior(mes), '‹', 'Mês anterior'),
    el('h2', { classe: 'calendario__mes' },
      el('span', { classe: 'calendario__titulo', texto: titulo }),
      ' ',
      mesPorExtenso(mes)),
    passo(mesSeguinte(mes), '›', 'Mês seguinte'));
}