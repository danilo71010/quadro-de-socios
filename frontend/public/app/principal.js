import { criarAvisos } from './base/avisos.js';
import { el, trocar } from './base/dom.js';
import { lerEndereco, montarEndereco } from './base/endereco.js';
import { criarCliente } from './base/servidor.js';
import { dataBr, diaDeHoje } from './formato/datas.js';
import { criarBalanco } from './secoes/balanco.js';
import { criarCobranca } from './secoes/cobranca.js';
import { criarFicha } from './secoes/ficha.js';
import { criarPasta } from './secoes/pasta.js';
import { criarPlanos } from './secoes/planos.js';
import { criarQuadro } from './secoes/quadro.js';

/**
 * O arranque do site. Guarda o que a tela inteira compartilha (fichas, planos
 * e o que está aberto), busca os dados na API e entrega para cada seção.
 * As seções não se conhecem: tudo passa por aqui.
 */

const servidor = criarCliente();
const hoje = diaDeHoje();
const avisos = criarAvisos();

const estado = {
  fichas: [],
  planos: [],
  onde: lerEndereco(globalThis.location.search),
};

const quadro = criarQuadro({
  aoAbrir: (id) => irPara({ aba: 'ficha', pessoa: id }),
  aoNova: () => irPara({ aba: 'ficha', pessoa: 'nova' }),
});

const secoes = {
  ficha: criarFicha({ servidor, hoje, avisar: avisos.dizer, aoMudar: aposGravar }),
  cobranca: criarCobranca({ servidor, avisar: avisos.dizer, aoMudar: aposGravar, aoIr: irPara }),
  planos: criarPlanos({ servidor, avisar: avisos.dizer, aoMudar: aposGravar }),
  balanco: criarBalanco({ servidor, avisar: avisos.dizer, aoIr: irPara }),
};

const pasta = criarPasta({
  abas: [['ficha', 'Ficha'], ['cobranca', 'Cobrança'], ['planos', 'Planos'], ['balanco', 'Balanço']],
  enderecoDaAba: (aba) => montarEndereco({ ...estado.onde, aba }),
  aoTrocar: (aba) => irPara({ aba }),
});

function enderecoAtual() {
  return `${globalThis.location.pathname}${montarEndereco(estado.onde)}`;
}

function desenhar() {
  const { aba } = estado.onde;
  const aberta = estado.fichas.find((ficha) => ficha.id === estado.onde.pessoa);

  globalThis.document.title = aberta ? `${aberta.nome} — Quadro de Sócios` : 'Quadro de Sócios';

  quadro.mostrar(estado.fichas, estado.onde.pessoa);
  pasta.mostrar(aba, secoes[aba].elemento);
  secoes[aba].abrir({ fichas: estado.fichas, planos: estado.planos, onde: estado.onde });
}

/** Muda o que está aberto, registrando no histórico do navegador. */
function irPara(mudanca) {
  estado.onde = { ...estado.onde, ...mudanca };
  globalThis.history.pushState(null, '', enderecoAtual());
  desenhar();

  // Em tela estreita o quadro fica em cima: leva a vista até a pasta.
  if (globalThis.matchMedia('(max-width: 900px)').matches) {
    pasta.elemento.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

async function buscarTudo() {
  const [fichas, planos] = await Promise.all([servidor.fichas(), servidor.planos()]);

  estado.fichas = fichas;
  estado.planos = planos;
}

/**
 * Chamado pelas seções depois de gravar algo. Busca tudo de novo (a situação
 * de um sócio pode ter mudado) e ajusta a ficha aberta, se for o caso.
 */
async function aposGravar(pessoa = estado.onde.pessoa) {
  try {
    await buscarTudo();
  } catch (erro) {
    avisos.dizer(erro.message, 'ruim');

    return;
  }

  if (pessoa !== estado.onde.pessoa) {
    estado.onde = { ...estado.onde, pessoa };
    globalThis.history.replaceState(null, '', enderecoAtual());
  }

  desenhar();
}

async function ligar() {
  const mesa = globalThis.document.querySelector('#mesa');

  globalThis.document.querySelector('#hoje').textContent = `Hoje é ${dataBr(hoje)}`;
  globalThis.document.body.append(avisos.elemento);

  trocar(mesa, el('p', { classe: 'mesa__espera', texto: 'Abrindo o quadro…' }));

  try {
    await buscarTudo();
  } catch (erro) {
    trocar(mesa, el('div', { classe: 'mesa__pane', role: 'alert' },
      el('h2', { texto: 'O quadro não abriu' }),
      el('p', { texto: erro.message }),
      el('button', { type: 'button', classe: 'botao botao--principal', texto: 'Tentar de novo', ao: { click: ligar } })));

    return;
  }

  trocar(mesa, quadro.elemento, pasta.elemento);
  desenhar();
}

globalThis.addEventListener('popstate', () => {
  estado.onde = lerEndereco(globalThis.location.search);
  desenhar();
});

ligar();
