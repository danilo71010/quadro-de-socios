/**
 * A única porta de entrada para a tela. Todo elemento do site nasce aqui,
 * com createElement, e todo texto entra por textContent: o que vem da API
 * ou do teclado nunca é lido como marcação.
 */

let documento = globalThis.document;

/** Troca o documento usado (os testes entram com um de mentira). */
export function usarDocumento(outro) {
  documento = outro;
}

/** Estas mudam o estado do elemento; como atributo, "false" ainda valeria como ligado. */
const PROPRIEDADES = ['value', 'disabled', 'hidden', 'checked', 'selected'];

function ehListaDeOpcoes(algo) {
  return algo !== null && typeof algo === 'object' && Object.getPrototypeOf(algo) === Object.prototype;
}

/**
 * el('a', { classe: 'cartao', href: '?pessoa=1', ao: { click: abrir } }, filho, 'texto')
 *
 * Opções: `classe`, `texto`, `ao` (eventos), `dados` (data-*); o resto vira
 * atributo. Filhos nulos, falsos ou indefinidos são ignorados, o que permite
 * escrever `condicao && el(...)`.
 */
export function el(tag, opcoes = {}, ...filhos) {
  if (!ehListaDeOpcoes(opcoes)) {
    return el(tag, {}, opcoes, ...filhos);
  }

  const elemento = documento.createElement(tag);
  const { classe, texto, ao = {}, dados = {}, ...atributos } = opcoes;

  if (classe) {
    elemento.className = classe;
  }

  if (texto !== undefined && texto !== null) {
    elemento.textContent = String(texto);
  }

  Object.entries(atributos).forEach(([nome, valor]) => {
    if (PROPRIEDADES.includes(nome)) {
      elemento[nome] = valor;
    } else if (valor !== null && valor !== undefined && valor !== false) {
      elemento.setAttribute(nome, valor === true ? '' : String(valor));
    }
  });

  Object.entries(dados).forEach(([nome, valor]) => elemento.setAttribute(`data-${nome}`, String(valor)));
  Object.entries(ao).forEach(([evento, ouvinte]) => elemento.addEventListener(evento, ouvinte));

  elemento.append(...filhos.flat(Infinity).filter((filho) => filho !== null && filho !== undefined && filho !== false));

  return elemento;
}

/** Substitui todo o conteúdo do elemento pelos filhos dados. */
export function trocar(elemento, ...filhos) {
  elemento.replaceChildren(...filhos.flat(Infinity).filter((filho) => filho !== null && filho !== undefined && filho !== false));
}

/**
 * Ouvinte de clique para elos que trocam de tela sem recarregar a página.
 * Ctrl, Shift ou botão do meio ficam com o navegador, que abre o endereço
 * do elo em outra aba.
 */
export function semSair(acao) {
  return (evento) => {
    if (evento.ctrlKey || evento.metaKey || evento.shiftKey || (evento.button ?? 0) !== 0) {
      return undefined;
    }

    evento.preventDefault();

    return acao();
  };
}

/**
 * Botão para ações sem volta. O primeiro clique troca o rótulo pela
 * pergunta; o segundo confirma. Sair do botão desiste.
 */
export function botaoQueConfirma({ rotulo, pergunta, classe = 'botao botao--perigo', aoConfirmar }) {
  let perguntando = false;

  const botao = el('button', { type: 'button', classe, texto: rotulo });

  const voltar = () => {
    perguntando = false;
    botao.textContent = rotulo;
  };

  botao.addEventListener('click', () => {
    if (!perguntando) {
      perguntando = true;
      botao.textContent = pergunta;

      return undefined;
    }

    voltar();

    return aoConfirmar();
  });

  botao.addEventListener('blur', voltar);

  return botao;
}
