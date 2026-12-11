import { testeBalanco, testeRegrasDoPlano } from './grupos/balanco.js';
import { testeCobrancaDoMes, testeParcelas } from './grupos/cobranca.js';
import { testeCpf, testeMascaraDeCpf } from './grupos/cpf.js';
import { testeDom, testeSemHtmlEmTexto } from './grupos/dom.js';
import { testeEndereco } from './grupos/endereco.js';
import { testeDatas, testeDinheiro } from './grupos/formatos.js';
import { testeQuadro } from './grupos/quadro.js';
import { testeRegrasDaAdesao, testeRegrasDaPessoa, testeSituacao } from './grupos/regras.js';
import { testeSecaoDeBalanco, testeSecaoDeCobranca, testeSecaoDePlanos } from './grupos/secoes.js';
import { testeCliente, testeServidor } from './grupos/servidor.js';

/**
 * Suíte do site: módulos puros e montagem de tela sobre um documento falso.
 * Sem navegador e sem rede.
 *
 *   docker compose --profile testes run --rm frontend-testes
 *   node tests/rodar.js            (para quem tem Node instalado)
 *
 * Cada grupo devolve quantos casos rodou; o processo sai com código != 0
 * se algum grupo falhar.
 */

const testes = [
  ['dinheiro', testeDinheiro],
  ['datas', testeDatas],
  ['cpf', testeCpf],
  ['máscara de cpf', testeMascaraDeCpf],
  ['regras da pessoa', testeRegrasDaPessoa],
  ['regras da adesão', testeRegrasDaAdesao],
  ['situação', testeSituacao],
  ['parcelas', testeParcelas],
  ['cobrança do mês', testeCobrancaDoMes],
  ['regras do plano', testeRegrasDoPlano],
  ['balanço', testeBalanco],
  ['endereço', testeEndereco],
  ['servidor', testeServidor],
  ['cliente da api', testeCliente],
  ['dom', testeDom],
  ['quadro', testeQuadro],
  ['seção de cobrança', testeSecaoDeCobranca],
  ['seção de planos', testeSecaoDePlanos],
  ['seção de balanço', testeSecaoDeBalanco],
  ['sem html em texto', testeSemHtmlEmTexto],
];

const inicio = performance.now();
let falhas = 0;
let casos = 0;

for (const [nome, funcao] of testes) {
  try {
    const quantos = await funcao();
    casos += quantos;
    console.log(`ok    ${nome} (${quantos} casos)`);
  } catch (erro) {
    falhas += 1;
    console.log(`FALHA ${nome}\n      ${String(erro.message).replaceAll('\n', '\n      ')}`);
  }
}

const duracao = (performance.now() - inicio).toFixed(1).replace('.', ',');

console.log(`\n${testes.length} grupos, ${casos} casos, ${falhas} falha(s) em ${duracao} ms`);

process.exit(falhas === 0 ? 0 : 1);
