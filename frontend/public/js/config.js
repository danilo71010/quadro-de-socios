import { enderecoDaApi } from '../app/base/servidor.js';

/**
 * Endereço da API: mesmo host da página, porta 8081.
 * Fica declarado em um lugar só.
 */
export const API_BASE_URL = enderecoDaApi(globalThis.location);
