# Etapa 1 — Base

Preparar o terreno sem mudar o que o sistema faz.

## Testes primeiro
- `tests/grupos/calendario.php`: o calendário do sistema devolve `AAAA-MM-DD`; o calendário fixo
  dos testes devolve a data que recebeu.
- `tests/grupos/pedido.php`: `Request` lê `?chave=valor` do endereço; chave ausente devolve o padrão.
- `tests/grupos/competencia.php`: aceita `2026-12`, recusa `2026-13`; calcula vencimento, último
  dia e mês anterior (inclusive virada de ano).
- Site, `tests/grupos/servidor.js`: o endereço da API usa o host da página e a porta 8081.

## Código
- `src/Tempo/Calendario.php` (interface) e `CalendarioDoSistema.php`.
- `src/Domain/Competencia.php`.
- `Request::query()`.
- Banco passa a se chamar `socios.sqlite`; projeto do compose `quadro-de-socios`, com volume próprio.
- Site: `Cache-Control: no-cache` no Apache e no servidor local (`frontend/servidor-local.php`).
- `iniciar.ps1` em 127.0.0.1.

## Pronto quando
Suítes verdes; o CRUD original abre em http://127.0.0.1:8080 e grava.
