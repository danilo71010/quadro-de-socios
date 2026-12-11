# Etapa 6 — Site: quadro e ficha

Site reescrito: uma tela, duas colunas, visual de papel e tinta.

## Testes primeiro
- `formato/`: dinheiro (centavos ↔ `R$ 1.234,56`), datas (`AAAA-MM-DD` ↔ `10/12/2026`, nome do mês).
- `regras/`: validação de pessoa e de adesão; rótulo, contagem e filtro por situação; busca sem
  diferenciar acento, por nome, CPF ou matrícula.
- `base/endereco.js`: ler e escrever `?aba=` e `?pessoa=`.
- `base/servidor.js`: cliente HTTP com `fetch` injetado (sucesso, 422 com campos, 409, sem rede).
- `base/dom.js` com um documento falso: monta elemento, texto e filhos sem `innerHTML`.
- Nenhum arquivo do site contém `innerHTML`.

## Código
- `index.html` vira só a moldura; `estilo/` com o tema; `app/` com `base/`, `formato/`, `regras/`
  e `secoes/` (`quadro.js`, `ficha.js`).
- Ficha: formulário da pessoa, adesão (aderir, alterar, desligar, readmitir) e mensalidades com
  baixa, estorno e cancelamento.

## Pronto quando
Suítes verdes; no navegador: cadastrar, aderir, dar baixa, filtrar e buscar.
