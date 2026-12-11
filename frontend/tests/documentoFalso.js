/**
 * Um "document" de mentira, só com o que o site usa para montar a tela:
 * createElement, append, textContent, atributos, classes e eventos.
 *
 * Serve para testar os módulos que desenham sem abrir navegador. De
 * propósito não existe innerHTML aqui: se algum módulo tentar usar, o texto
 * não aparece na árvore e o teste falha.
 */

class ElementoFalso {
  constructor(tag) {
    this.tagName = tag.toUpperCase();
    this.children = [];
    this.atributos = {};
    this.ouvintes = {};
    this.dataset = {};
    this.className = '';
    this.proprio = '';
    this.hidden = false;
    this.disabled = false;
    this.value = '';
  }

  get textContent() {
    return this.proprio + this.children.map((filho) => filho.textContent).join('');
  }

  set textContent(texto) {
    this.children = [];
    this.proprio = String(texto);
  }

  append(...filhos) {
    filhos.forEach((filho) => {
      this.children.push(typeof filho === 'string' ? { textContent: filho, children: [] } : filho);
    });
  }

  replaceChildren(...filhos) {
    this.children = [];
    this.proprio = '';
    this.append(...filhos);
  }

  setAttribute(nome, valor) {
    this.atributos[nome] = String(valor);
  }

  getAttribute(nome) {
    return this.atributos[nome] ?? null;
  }

  removeAttribute(nome) {
    delete this.atributos[nome];
  }

  addEventListener(tipo, ouvinte) {
    (this.ouvintes[tipo] ??= []).push(ouvinte);
  }

  /**
   * Dispara o evento como o navegador faria; devolve o evento entregue.
   * `evento.feito` é uma promessa que termina quando os ouvintes assíncronos
   * terminam, para o teste poder esperar por eles.
   */
  disparar(tipo, extras = {}) {
    const evento = { type: tipo, target: this, evitado: false, preventDefault() { this.evitado = true; }, ...extras };

    evento.feito = Promise.all((this.ouvintes[tipo] ?? []).map((ouvinte) => ouvinte(evento)));

    return evento;
  }

  focus() {}

  scrollIntoView() {}
}

export function documentoFalso() {
  return { createElement: (tag) => new ElementoFalso(tag) };
}

/** Todos os elementos da árvore (o próprio incluído) que passam no teste. */
export function achar(raiz, teste) {
  const achados = teste(raiz) ? [raiz] : [];

  (raiz.children ?? []).forEach((filho) => {
    if (filho.tagName) {
      achados.push(...achar(filho, teste));
    }
  });

  return achados;
}

export function comClasse(raiz, classe) {
  return achar(raiz, (elemento) => String(elemento.className).split(' ').includes(classe));
}

export function comTag(raiz, tag) {
  return achar(raiz, (elemento) => elemento.tagName === tag.toUpperCase());
}
