import { el, trocar } from '../base/dom.js';
import { formatarCpf } from '../formato/cpf.js';
import {
  contarPorSituacao, emOrdemAlfabetica, filtrarFichas, numeroDeMatricula, resumoDaDivida, SITUACOES,
} from '../regras/situacao.js';
import { carimbo } from './pecas.js';

/**
 * O quadro: a coluna da esquerda, sempre à vista, com um cartão por pessoa.
 * Guarda só o que é dele (filtro e busca); a lista vem de fora, em mostrar().
 */

function cartao(ficha, aberta, aoAbrir) {
  const adesao = ficha.adesao;
  const divida = resumoDaDivida(ficha.situacao);

  return el('a', {
    classe: `cartao cartao--${ficha.situacao.codigo}`,
    href: `?pessoa=${ficha.id}`,
    'aria-current': aberta ? 'true' : null,
    ao: {
      click: (evento) => {
        // Ctrl, Shift ou botão do meio: o navegador abre o endereço em outra aba.
        if (evento.ctrlKey || evento.metaKey || evento.shiftKey || (evento.button ?? 0) !== 0) {
          return;
        }

        evento.preventDefault();
        aoAbrir(ficha.id);
      },
    },
  },
  el('span', { classe: 'cartao__topo' },
    el('span', { classe: 'cartao__nome', texto: ficha.nome }),
    carimbo(ficha.situacao.codigo)),
  el('span', { classe: 'cartao__linha', texto: `CPF ${formatarCpf(ficha.cpf)}` }),
  el('span', {
    classe: 'cartao__linha',
    texto: adesao === null ? 'ainda não é sócio' : `${numeroDeMatricula(adesao.matricula)} · ${adesao.plano_nome}`,
  }),
  divida !== '' && el('span', { classe: 'cartao__divida', texto: divida }));
}

export function criarQuadro({ aoAbrir, aoNova }) {
  const filtro = { situacao: 'todos', busca: '' };
  let fichas = [];
  let aberta = null;

  // Os botões de filtro nascem uma vez só: redesenhar a cada clique tiraria o
  // foco de quem navega pelo teclado.
  const botoes = [['todos', 'Todos'], ...SITUACOES.map(([codigo, , plural]) => [codigo, plural])].map(([codigo, rotulo]) => {
    const conta = el('span', { classe: 'filtro__conta', texto: 0 });
    const botao = el('button', {
      type: 'button',
      classe: `filtro filtro--${codigo}`,
      dados: { situacao: codigo },
      'aria-pressed': 'false',
      ao: {
        click: () => {
          filtro.situacao = codigo;
          desenhar();
        },
      },
    }, rotulo, conta);

    return { codigo, botao, conta };
  });

  const filtros = el('div', { classe: 'quadro__filtros', role: 'group', 'aria-label': 'Filtrar por situação' },
    botoes.map((item) => item.botao));
  const resumo = el('p', { classe: 'quadro__resumo' });
  const lista = el('div', { classe: 'quadro__lista' });

  const busca = el('input', {
    type: 'search',
    classe: 'quadro__busca',
    placeholder: 'Buscar por nome, CPF ou matrícula',
    'aria-label': 'Buscar pessoa por nome, CPF ou matrícula',
    ao: {
      input: () => {
        filtro.busca = busca.value;
        desenhar();
      },
    },
  });

  const elemento = el('aside', { classe: 'quadro', 'aria-label': 'Quadro de pessoas' },
    el('div', { classe: 'quadro__topo' },
      el('h2', { classe: 'quadro__titulo', texto: 'Quadro' }),
      el('button', { type: 'button', classe: 'botao botao--principal quadro__nova', texto: '+ Nova pessoa', ao: { click: aoNova } })),
    busca,
    filtros,
    resumo,
    lista);

  function desenhar() {
    const contagem = contarPorSituacao(fichas);
    const visiveis = filtrarFichas(fichas, filtro);

    botoes.forEach(({ codigo, botao, conta }) => {
      conta.textContent = String(contagem[codigo]);
      botao.setAttribute('aria-pressed', String(filtro.situacao === codigo));
    });

    if (fichas.length === 0) {
      resumo.textContent = '';
      trocar(lista, el('p', { classe: 'quadro__vazio', texto: 'Ninguém cadastrado ainda. Comece por "Nova pessoa".' }));

      return;
    }

    resumo.textContent = visiveis.length === fichas.length
      ? `${fichas.length} ${fichas.length === 1 ? 'pessoa' : 'pessoas'}`
      : `${visiveis.length} de ${fichas.length} pessoas`;

    trocar(lista, visiveis.length === 0
      ? el('p', { classe: 'quadro__vazio', texto: 'Nenhuma pessoa encontrada com este filtro.' })
      : visiveis.map((ficha) => cartao(ficha, ficha.id === aberta, aoAbrir)));
  }

  /** Recebe a lista inteira e quem está com a ficha aberta (id ou null). */
  function mostrar(novasFichas, idAberto) {
    fichas = emOrdemAlfabetica(novasFichas);
    aberta = idAberto;
    desenhar();
  }

  return { elemento, mostrar };
}
