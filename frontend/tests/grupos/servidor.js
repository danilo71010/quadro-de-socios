import { enderecoDaApi } from '../../public/app/base/servidor.js';
import { afirmarIgual } from '../assertivas.js';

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
