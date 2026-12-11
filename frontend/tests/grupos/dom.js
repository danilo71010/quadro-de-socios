import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

import { botaoQueConfirma, el, trocar, usarDocumento } from '../../public/app/base/dom.js';
import { afirmar, afirmarIgual } from '../assertivas.js';
import { documentoFalso } from '../documentoFalso.js';

/**
 * A fábrica de elementos: toda a tela passa por aqui, sempre com
 * createElement e textContent.
 */
export function testeDom() {
  let casos = 0;

  usarDocumento(documentoFalso());

  const nota = el('p', { classe: 'nota', texto: 'Olá' });
  afirmarIgual('P', nota.tagName, 'cria o elemento pedido');
  casos += 1;
  afirmarIgual('nota', nota.className, 'com a classe');
  casos += 1;
  afirmarIgual('Olá', nota.textContent, 'e o texto');
  casos += 1;

  const marcado = el('p', { texto: '<b>negrito</b>' });
  afirmarIgual('<b>negrito</b>', marcado.textContent, 'texto com sinais de HTML continua sendo texto');
  casos += 1;
  afirmarIgual(0, marcado.children.length, 'e não vira elemento nenhum');
  casos += 1;

  const caixa = el('div', {}, el('span', { texto: 'a' }), 'b', null, false, undefined, [el('i', { texto: 'c' })]);
  afirmarIgual(3, caixa.children.length, 'junta filhos, textos e listas; ignora o que é vazio');
  casos += 1;
  afirmarIgual('abc', caixa.textContent, 'na ordem em que vieram');
  casos += 1;

  const semOpcoes = el('ul', el('li', { texto: 'um' }), el('li', { texto: 'dois' }));
  afirmarIgual(2, semOpcoes.children.length, 'as opções podem ser omitidas');
  casos += 1;

  const elo = el('a', { href: '?pessoa=1', 'aria-current': 'true', dados: { situacao: 'em_dia' } });
  afirmarIgual('?pessoa=1', elo.getAttribute('href'), 'o resto vira atributo');
  casos += 1;
  afirmarIgual('true', elo.getAttribute('aria-current'), 'inclusive os de acessibilidade');
  casos += 1;
  afirmarIgual('em_dia', elo.getAttribute('data-situacao'), 'e os dados viram data-*');
  casos += 1;

  const entrada = el('input', { value: 'x', disabled: true, hidden: true, type: 'text' });
  afirmarIgual('x', entrada.value, 'value vai como propriedade');
  casos += 1;
  afirmarIgual(true, entrada.disabled, 'disabled também');
  casos += 1;
  afirmarIgual(true, entrada.hidden, 'e hidden');
  casos += 1;
  afirmarIgual('text', entrada.getAttribute('type'), 'o tipo segue como atributo');
  casos += 1;

  const ausente = el('a', { href: null, title: undefined, download: false });
  afirmarIgual({}, ausente.atributos, 'atributo nulo, indefinido ou falso não é escrito');
  casos += 1;

  let cliques = 0;
  const botao = el('button', { ao: { click: () => { cliques += 1; } } });
  botao.disparar('click');
  afirmarIgual(1, cliques, 'liga os ouvintes de evento');
  casos += 1;

  trocar(caixa, el('em', { texto: 'novo' }));
  afirmarIgual('novo', caixa.textContent, 'trocar substitui todo o conteúdo');
  casos += 1;

  let confirmados = 0;
  const excluir = botaoQueConfirma({
    rotulo: 'Excluir',
    pergunta: 'Excluir mesmo?',
    aoConfirmar: () => { confirmados += 1; },
  });

  afirmarIgual('Excluir', excluir.textContent, 'o botão de confirmar começa com o rótulo');
  casos += 1;
  excluir.disparar('click');
  afirmarIgual('Excluir mesmo?', excluir.textContent, 'o primeiro clique só pergunta');
  casos += 1;
  afirmarIgual(0, confirmados, 'e não faz nada ainda');
  casos += 1;
  excluir.disparar('blur');
  afirmarIgual('Excluir', excluir.textContent, 'sair do botão desiste');
  casos += 1;
  excluir.disparar('click');
  excluir.disparar('click');
  afirmarIgual(1, confirmados, 'o segundo clique seguido confirma');
  casos += 1;
  afirmarIgual('Excluir', excluir.textContent, 'e o botão volta ao começo');
  casos += 1;

  return casos;
}

function arquivosDe(pasta) {
  return readdirSync(pasta, { withFileTypes: true }).flatMap((item) => {
    const caminho = join(pasta, item.name);

    return item.isDirectory() ? arquivosDe(caminho) : [caminho];
  });
}

/**
 * Regra do projeto: a tela é montada só com createElement e textContent.
 * Este grupo lê todos os arquivos do site e recusa qualquer atalho que
 * transforme texto em HTML.
 */
export function testeSemHtmlEmTexto() {
  let casos = 0;

  const raiz = fileURLToPath(new URL('../../public', import.meta.url));
  const proibidos = ['innerHTML', 'outerHTML', 'insertAdjacentHTML', 'document.write', 'DOMParser', 'srcdoc'];
  const arquivos = arquivosDe(raiz).filter((caminho) => /\.(js|html|css)$/.test(caminho));

  afirmar('há arquivos do site para conferir', arquivos.length > 5, `achei ${arquivos.length}`);
  casos += 1;

  arquivos.forEach((caminho) => {
    const conteudo = readFileSync(caminho, 'utf8');
    const achados = proibidos.filter((palavra) => conteudo.includes(palavra));

    afirmarIgual([], achados, `${caminho.replace(raiz, 'public')} não transforma texto em HTML`);
    casos += 1;
  });

  return casos;
}
