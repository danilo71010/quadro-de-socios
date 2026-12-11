import { criarCliente, enderecoDaApi, ErroDaApi } from '../../public/app/base/servidor.js';
import { afirmar, afirmarContem, afirmarIgual, capturar } from '../assertivas.js';

/**
 * O site procura a API no mesmo host em que a página foi aberta.
 * Página em 127.0.0.1 chamando "localhost" trava em algumas máquinas Windows
 * (o nome resolve primeiro para IPv6 e a API só escuta em IPv4).
 */
export function testeServidor() {
  let casos = 0;

  afirmarIgual(
    'http://127.0.0.1:8081',
    enderecoDaApi({ protocol: 'http:', hostname: '127.0.0.1' }),
    'página em 127.0.0.1 chama a API em 127.0.0.1',
  );
  casos += 1;

  afirmarIgual(
    'http://localhost:8081',
    enderecoDaApi({ protocol: 'http:', hostname: 'localhost' }),
    'página em localhost chama a API em localhost',
  );
  casos += 1;

  afirmarIgual(
    'https://secretaria.exemplo.com:8081',
    enderecoDaApi({ protocol: 'https:', hostname: 'secretaria.exemplo.com' }),
    'o protocolo da página é mantido',
  );
  casos += 1;

  afirmarIgual('http://127.0.0.1:8081', enderecoDaApi(undefined), 'sem página (testes), usa 127.0.0.1');
  casos += 1;

  afirmarIgual(
    'http://127.0.0.1:8081',
    enderecoDaApi({ protocol: 'file:', hostname: '' }),
    'arquivo aberto direto do disco também cai em 127.0.0.1',
  );
  casos += 1;

  return casos;
}

const BASE = 'http://api.teste';

/** Resposta mínima no formato do fetch; corpo ausente simula resposta que não é JSON. */
function resposta(corpo, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: async () => {
      if (corpo === undefined) {
        throw new SyntaxError('Unexpected token < in JSON at position 0');
      }

      return corpo;
    },
  };
}

/** Para pedir ao cliente de teste uma resposta cujo corpo não é JSON. */
const SEM_JSON = Symbol('sem json');

/** Cliente que anota cada pedido e responde sempre a mesma coisa. */
function clienteQueAnota(corpo = { data: {} }, status = 200) {
  const pedidos = [];

  const cliente = criarCliente({
    base: BASE,
    buscar: async (url, opcoes) => {
      pedidos.push({
        verbo: opcoes.method,
        caminho: url.replace(BASE, ''),
        corpo: opcoes.body === undefined ? null : JSON.parse(opcoes.body),
        cabecalhos: opcoes.headers,
      });

      return resposta(corpo === SEM_JSON ? undefined : corpo, status);
    },
  });

  return { cliente, pedidos };
}

/**
 * Cliente da API: cada operação da secretaria vira o verbo e o caminho certos,
 * e todo erro chega como ErroDaApi. O fetch entra por parâmetro: nada aqui
 * abre conexão.
 */
export async function testeCliente() {
  let casos = 0;

  const rotas = [
    ['fichas', [], 'GET', '/pessoas', null],
    ['ficha', [7], 'GET', '/pessoas/7', null],
    ['cadastrar', [{ nome: 'Ana' }], 'POST', '/pessoas', { nome: 'Ana' }],
    ['corrigir', [7, { nome: 'Ana' }], 'PUT', '/pessoas/7', { nome: 'Ana' }],
    ['aderir', [7, { plano_id: 2, dia_vencimento: 10 }], 'PUT', '/pessoas/7/adesao', { plano_id: 2, dia_vencimento: 10 }],
    ['desligar', [7], 'POST', '/pessoas/7/adesao/desligamento', null],
    ['readmitir', [7], 'DELETE', '/pessoas/7/adesao/desligamento', null],
    ['parcelasDaPessoa', [7], 'GET', '/pessoas/7/mensalidades', null],
    ['lancar', ['2026-12'], 'POST', '/mensalidades/lancamento', { competencia: '2026-12' }],
    ['baixar', [31, { forma: 'pix' }], 'PUT', '/mensalidades/31/pagamento', { forma: 'pix' }],
    ['estornar', [31], 'DELETE', '/mensalidades/31/pagamento', null],
    ['planos', [], 'GET', '/planos', null],
    ['criarPlano', [{ nome: 'Jovem', valor_centavos: 2500 }], 'POST', '/planos', { nome: 'Jovem', valor_centavos: 2500 }],
    ['alterarPlano', [3, { nome: 'Jovem', valor_centavos: 3000 }], 'PUT', '/planos/3', { nome: 'Jovem', valor_centavos: 3000 }],
    ['balanco', ['2026-11'], 'GET', '/balanco?mes=2026-11', null],
    ['balanco', [], 'GET', '/balanco', null],
  ];

  for (const [operacao, argumentos, verbo, caminho, corpo] of rotas) {
    const { cliente, pedidos } = clienteQueAnota();
    await cliente[operacao](...argumentos);

    afirmarIgual({ verbo, caminho, corpo }, {
      verbo: pedidos[0].verbo,
      caminho: pedidos[0].caminho,
      corpo: pedidos[0].corpo,
    }, `${operacao} faz ${verbo} ${caminho}`);
    casos += 1;
  }

  for (const [operacao, argumentos, caminho] of [
    ['excluir', [7], '/pessoas/7'],
    ['cancelar', [31], '/mensalidades/31'],
    ['excluirPlano', [3], '/planos/3'],
  ]) {
    const { cliente, pedidos } = clienteQueAnota(SEM_JSON, 204);
    const devolvido = await cliente[operacao](...argumentos);

    afirmarIgual(`DELETE ${caminho}`, `${pedidos[0].verbo} ${pedidos[0].caminho}`, `${operacao} faz DELETE ${caminho}`);
    casos += 1;
    afirmarIgual(null, devolvido, `e ${operacao} devolve null no 204, sem tentar ler JSON`);
    casos += 1;
  }

  const comCorpo = clienteQueAnota();
  await comCorpo.cliente.cadastrar({ nome: 'Ana' });
  afirmarIgual('application/json', comCorpo.pedidos[0].cabecalhos['Content-Type'], 'pedido com corpo avisa que é JSON');
  casos += 1;
  afirmarIgual('application/json', comCorpo.pedidos[0].cabecalhos.Accept, 'e todo pedido aceita JSON');
  casos += 1;

  const semCorpo = clienteQueAnota();
  await semCorpo.cliente.desligar(7);
  afirmarIgual(undefined, semCorpo.pedidos[0].cabecalhos['Content-Type'], 'pedido sem corpo não manda Content-Type');
  casos += 1;

  const lista = clienteQueAnota({ data: [{ id: 1, nome: 'Maria' }], meta: { total: 1 } });
  afirmarIgual([{ id: 1, nome: 'Maria' }], await lista.cliente.fichas(), 'fichas devolve só a lista');
  casos += 1;

  const doMes = clienteQueAnota({ data: [{ id: 31 }], meta: { competencia: '2026-12', total: 1 } });
  afirmarIgual(
    { competencia: '2026-12', parcelas: [{ id: 31 }] },
    await doMes.cliente.parcelasDoMes(),
    'parcelasDoMes devolve as parcelas e o mês que a API escolheu',
  );
  casos += 1;
  afirmarIgual('/mensalidades', doMes.pedidos[0].caminho, 'sem mês, pergunta o mês atual');
  casos += 1;

  await doMes.cliente.parcelasDoMes('2026-10');
  afirmarIgual('/mensalidades?competencia=2026-10', doMes.pedidos[1].caminho, 'com mês, manda a competência');
  casos += 1;

  const recusa = clienteQueAnota({
    error: {
      code: 'validation_error',
      message: 'Existem campos inválidos na requisição.',
      fields: { cpf: 'Já existe uma pessoa cadastrada com este CPF.' },
    },
  }, 422);
  const invalido = await capturar(() => recusa.cliente.cadastrar({}));

  afirmar('422 vira ErroDaApi', invalido instanceof ErroDaApi, `recebi ${invalido?.constructor?.name}`);
  casos += 1;
  afirmarIgual(422, invalido.status, 'com o status');
  casos += 1;
  afirmarIgual('validation_error', invalido.codigo, 'o código');
  casos += 1;
  afirmarIgual({ cpf: 'Já existe uma pessoa cadastrada com este CPF.' }, invalido.campos, 'e os erros por campo');
  casos += 1;

  const regra = clienteQueAnota({
    error: { code: 'plano_em_uso', message: 'Há sócios neste plano; ele não pode ser excluído.' },
  }, 409);
  const violada = await capturar(() => regra.cliente.excluirPlano(3));

  afirmarIgual(409, violada.status, 'regra violada chega com 409');
  casos += 1;
  afirmarIgual('plano_em_uso', violada.codigo, 'com o código da regra');
  casos += 1;
  afirmarIgual('Há sócios neste plano; ele não pode ser excluído.', violada.message, 'a mensagem pronta para a tela');
  casos += 1;
  afirmarIgual({}, violada.campos, 'e sem erros por campo');
  casos += 1;

  const pagina = clienteQueAnota(SEM_JSON, 200);
  const quebrada = await capturar(() => pagina.cliente.fichas());

  afirmar('2xx sem JSON vira ErroDaApi', quebrada instanceof ErroDaApi, `recebi ${quebrada?.constructor?.name}`);
  casos += 1;
  afirmarContem('não é JSON', quebrada.message, 'com uma mensagem que explica o problema');
  casos += 1;

  const pane = clienteQueAnota(SEM_JSON, 500);
  const generico = await capturar(() => pane.cliente.fichas());

  afirmarIgual(500, generico.status, 'erro sem corpo JSON preserva o status');
  casos += 1;
  afirmarIgual('Erro inesperado (HTTP 500).', generico.message, 'e usa a mensagem genérica');
  casos += 1;

  const semRede = criarCliente({
    base: BASE,
    buscar: async () => {
      throw new TypeError('fetch failed');
    },
  });
  const fora = await capturar(() => semRede.fichas());

  afirmarIgual(0, fora.status, 'falha de rede vira ErroDaApi com status 0');
  casos += 1;
  afirmarContem('Não foi possível falar com a API', fora.message, 'com uma mensagem que diz o que conferir');
  casos += 1;

  return casos;
}
