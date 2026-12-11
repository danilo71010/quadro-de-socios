import { el } from './dom.js';

/**
 * Campos de formulário com rótulo, dica e lugar para o erro. O erro de cada
 * campo é ligado a ele por aria-describedby, para o leitor de tela anunciar.
 */

let sequencia = 0;

/**
 * campo({ rotulo: 'Nome', nome: 'nome', valor: 'Ana' })
 * campo({ rotulo: 'Plano', nome: 'plano_id', opcoes: [['1', 'Individual']] })
 *
 * Devolve { nome, elemento, entrada, erro(mensagem) }.
 */
export function campo({ rotulo, nome, valor = '', dica = '', opcoes = null, tipo = 'text', ...atributos }) {
  sequencia += 1;

  const id = `campo-${nome}-${sequencia}`;
  const entrada = opcoes === null
    ? el('input', { id, name: nome, type: tipo, classe: 'campo__entrada', ...atributos })
    : el('select', { id, name: nome, classe: 'campo__entrada', ...atributos },
      opcoes.map(([chave, texto]) => el('option', { value: String(chave), texto })));

  // Depois de montado: um select só aceita valor que já esteja entre as opções.
  entrada.value = String(valor ?? '');

  const aviso = el('p', { id: `${id}-erro`, classe: 'campo__erro', hidden: true });

  const elemento = el('div', { classe: 'campo' },
    el('label', { for: id, classe: 'campo__rotulo', texto: rotulo }),
    entrada,
    dica !== '' && el('p', { classe: 'campo__dica', texto: dica }),
    aviso);

  function erro(mensagem) {
    const tem = Boolean(mensagem);

    aviso.textContent = tem ? mensagem : '';
    aviso.hidden = !tem;

    if (tem) {
      entrada.setAttribute('aria-invalid', 'true');
      entrada.setAttribute('aria-describedby', aviso.id);
    } else {
      entrada.removeAttribute('aria-invalid');
      entrada.removeAttribute('aria-describedby');
    }
  }

  return { nome, elemento, entrada, erro };
}

/** { nome_do_campo: valor digitado } */
export function lerCampos(campos) {
  return Object.fromEntries(campos.map((item) => [item.nome, item.entrada.value]));
}

/**
 * Mostra os erros ({ campo: mensagem }) nos campos certos, limpa os demais e
 * põe o cursor no primeiro com problema. Devolve true se havia algum erro.
 */
export function mostrarErros(campos, erros) {
  let primeiro = null;

  campos.forEach((item) => {
    const mensagem = erros[item.nome] ?? '';

    item.erro(mensagem);

    if (mensagem !== '' && primeiro === null) {
      primeiro = item;
    }
  });

  primeiro?.entrada.focus();

  return primeiro !== null;
}
