# Quadro de Sócios

A secretaria de uma associação, construída a partir do CRUD de pessoas do livro
*Programação Web, Padrões e SOLID* (pasta [`livro/`](livro/)).

O cadastro do livro continua igual: **nome, CPF, RG e nome da genitora**. O que este trabalho
acrescenta é o que a secretaria faz com essas pessoas: elas aderem a um plano, recebem mensalidade
todo mês e ficam **em dia** ou **atrasadas** conforme pagam.

**Sem framework e sem dependências.** PHP 8.3, JavaScript, HTML, CSS, SQLite e Docker. Não há
Composer nem `npm install`: o `frontend/package.json` existe só para declarar `"type": "module"`.

---

## 1. O que o sistema faz

| Função | O que é |
| --- | --- |
| **Pessoas** | O CRUD do livro: cadastrar, alterar, excluir e consultar, com validação de CPF. |
| **Planos** | Catálogo com nome e valor mensal. Plano com sócio não pode ser excluído. |
| **Adesão** | Torna a pessoa sócia: plano, dia de vencimento (1 a 28), data e e-mail opcional. Gera o número de matrícula. Dá para trocar de plano, desligar e readmitir. |
| **Mensalidades** | Lança a cobrança de um mês para todos os sócios ativos de uma vez. Lançar de novo não duplica. |
| **Baixa** | Registra o pagamento (data e forma), estorna uma baixa feita por engano e cancela um lançamento não pago. |
| **Situação** | Calculada, nunca digitada: *em dia*, *atrasado* (quantas parcelas e quanto), *desligado* ou *sem adesão*. |
| **Balanço** | O resumo: quadro social, caixa do mês, últimos seis meses, sócios por plano e quem mais deve. |

A tela é uma só, em duas colunas. À esquerda fica o **quadro**: um cartão por pessoa, com o carimbo
da situação, busca (nome, CPF ou matrícula) e filtro por situação. À direita fica a **pasta**, com
quatro abas:

- **Ficha**: dados pessoais, adesão e mensalidades da pessoa escolhida no quadro.
- **Cobrança**: as mensalidades de um mês, com lançamento e baixa em sequência.
- **Planos**: o catálogo.
- **Balanço**: o resumo do mês.

O que está aberto fica no endereço (`?aba=cobranca&pessoa=7&mes=2026-11`): voltar, avançar e
recarregar funcionam, e o endereço de uma ficha pode ser guardado.

---

## 2. Como rodar

### Com Docker

```bash
docker compose up --build
```

Espere a API ficar `healthy` e abra **<http://127.0.0.1:8080>**.

| O quê | Tecnologia | Endereço |
| --- | --- | --- |
| Site | Apache `httpd:2.4-alpine` servindo arquivos estáticos | <http://127.0.0.1:8080> |
| API | Apache + PHP 8.3 (`php:8.3-apache`) | <http://127.0.0.1:8081> |
| Banco | SQLite via PDO, em volume do Docker | interno à API |

```bash
docker compose down        # para e mantém o banco
docker compose down -v     # para e apaga o banco (volta aos dados de demonstração)
docker compose logs -f backend
```

### Sem Docker (Windows, com PHP 8.3 instalado)

```powershell
.\iniciar.ps1
```

O script cria o banco em `backend/var/socios.sqlite`, carrega os dados de demonstração se ele
estiver vazio e sobe os dois servidores embutidos do PHP. À mão, são quatro comandos:

```powershell
php backend\bin\init-db.php
php backend\bin\semear.php
php -S 127.0.0.1:8081 -t backend\public backend\public\index.php
php -S 127.0.0.1:8080 frontend\servidor-local.php
```

Os dois últimos ficam rodando: use um terminal para cada. O PHP precisa da extensão `pdo_sqlite`.

### Dados de demonstração

Na primeira subida, com o banco vazio, entram 4 planos e 16 pessoas fictícias (e-mails
`@exemplo.com`), com seis meses de mensalidades: sócios em dia, atrasados, um desligado e duas
pessoas sem adesão. Se o banco já tiver qualquer pessoa ou plano, nada é carregado. As datas são
contadas a partir do dia em que o banco é criado, então sempre há mensalidade vencida e a vencer.

### Configuração

| Variável | Para quê | Padrão |
| --- | --- | --- |
| `DB_PATH` | caminho do arquivo SQLite | `backend/var/socios.sqlite` |
| `CORS_ALLOWED_ORIGINS` | origens que podem chamar a API, separadas por vírgula | `http://localhost:8080,http://127.0.0.1:8080` |

O site descobre o endereço da API sozinho: **mesmo host da página, porta 8081**. Abrindo em
`127.0.0.1:8080`, ele chama `127.0.0.1:8081`; abrindo em `localhost:8080`, chama `localhost:8081`.

---

## 3. Como o código está organizado

```
┌──────────────────────────┐       HTTP + JSON        ┌───────────────────────────────┐
│  Navegador               │   fetch() + CORS         │  API em PHP                   │
│  http://127.0.0.1:8080   │ ───────────────────────► │  http://127.0.0.1:8081        │
│  HTML + CSS + JS (ESM)   │ ◄─────────────────────── │  Router → Controller →        │
└──────────────────────────┘                          │  Service → Repository → PDO   │
                                                      └───────────────────────────────┘
```

O site não executa PHP e a API não devolve HTML. O único contrato entre os dois é o JSON da seção 4.

### API (`backend/`)

```
backend/
├── public/index.php        único ponto de entrada da web
├── bin/                    init-db.php (cria as tabelas) e semear.php (dados de demonstração)
├── database/schema.sql
├── src/
│   ├── Bootstrap.php       monta as dependências para um pedido HTTP
│   ├── Routes.php          tabela de rotas
│   ├── Servicos.php        constrói os serviços a partir das interfaces de repositório
│   ├── Http/               Router, Request, Response, Cors, ErrorHandler e os Presenters
│   ├── Controller/         Pessoa, Plano, Adesao, Cobranca, Balanco
│   ├── Service/            PessoaService, PlanoService, AdesaoService, QuadroService,
│   │                       CobrancaService, BalancoService
│   ├── Repository/         uma interface e uma implementação PDO por tabela
│   ├── Domain/             Pessoa, Cpf, Plano, Adesao, Mensalidade, Competencia,
│   │                       SituacaoDoSocio, Ficha e os validadores
│   ├── Tempo/              Calendario: de onde os serviços tiram o "hoje"
│   ├── Exception/          NotFound, Validation, RegraViolada, Http
│   └── Amostra/            dados de demonstração e o semeador
└── tests/                  ver a seção 6
```

As camadas são as do livro, e cada uma só conversa com a de baixo:

- **Router** casa verbo e caminho (`/pessoas/{id:int}`) e chama o controller.
- **Controller** traduz HTTP para chamada de serviço e o resultado para JSON. Não tem regra.
- **Service** tem as regras. Não conhece HTTP: recebe arrays e devolve objetos de domínio; quando
  algo não pode, lança exceção de domínio.
- **Repository** é o único lugar com SQL. Cada um tem uma interface, a implementação PDO e um
  dublê em memória nos testes.

O `ErrorHandler` é o único tradutor de exceção para status HTTP.

### Site (`frontend/`)

```
frontend/
├── public/
│   ├── index.html          só a moldura da página
│   ├── estilo/             tema.css (cores e peças), mesa.css (layout), secoes.css
│   └── app/
│       ├── principal.js    arranque: busca os dados e entrega para as seções
│       ├── base/           servidor.js (cliente da API), dom.js (fábrica de elementos),
│       │                   endereco.js (?aba, ?pessoa, ?mes), campos.js, avisos.js
│       ├── formato/        cpf.js, dinheiro.js, datas.js
│       ├── regras/         pessoa.js, adesao.js, plano.js, situacao.js, cobranca.js, balanco.js
│       └── secoes/         quadro.js, pasta.js, ficha.js, cobranca.js, planos.js, balanco.js
├── servidor-local.php      serve o site sem Docker, com Cache-Control: no-cache
└── tests/                  ver a seção 6
```

- `formato/` e `regras/` são funções puras: recebem dados e devolvem dados.
- `secoes/` desenha a tela. As seções não se conhecem; tudo passa pelo `principal.js`.
- **Toda a tela é montada com `createElement` e `textContent`**, pela função `el()` de
  `base/dom.js`. Nada que vem da API ou do teclado é lido como marcação. Um teste lê todos os
  arquivos do site e falha se algum tentar transformar texto em HTML.

---

## 4. A API

Corpo e resposta em JSON. Dinheiro sempre em **centavos inteiros**; datas como texto `AAAA-MM-DD`
e mês como `AAAA-MM`.

| Método | Rota | O que faz |
| --- | --- | --- |
| `GET` | `/health` | diz se a API está no ar (não abre o banco) |
| `GET` | `/pessoas` | lista as fichas, em ordem de nome |
| `POST` | `/pessoas` | cadastra uma pessoa |
| `GET` | `/pessoas/{id}` | a ficha de uma pessoa |
| `PUT` | `/pessoas/{id}` | altera os dados pessoais |
| `DELETE` | `/pessoas/{id}` | exclui (409 se houver mensalidade lançada) |
| `PUT` | `/pessoas/{id}/adesao` | adere a um plano, ou troca plano, vencimento e e-mail |
| `POST` | `/pessoas/{id}/adesao/desligamento` | desliga o sócio |
| `DELETE` | `/pessoas/{id}/adesao/desligamento` | readmite o sócio |
| `GET` | `/pessoas/{id}/mensalidades` | mensalidades da pessoa, da mais nova para a mais antiga |
| `GET` | `/planos` | catálogo, com quantos sócios ativos há em cada plano |
| `POST` | `/planos` | cria um plano |
| `PUT` | `/planos/{id}` | altera nome e valor |
| `DELETE` | `/planos/{id}` | exclui (409 se estiver em uso) |
| `GET` | `/mensalidades?competencia=AAAA-MM` | mensalidades do mês (sem o parâmetro, o mês atual) |
| `POST` | `/mensalidades/lancamento` | lança o mês para os sócios ativos |
| `PUT` | `/mensalidades/{id}/pagamento` | dá baixa |
| `DELETE` | `/mensalidades/{id}/pagamento` | estorna a baixa |
| `DELETE` | `/mensalidades/{id}` | cancela o lançamento (409 se estiver paga) |
| `GET` | `/balanco?mes=AAAA-MM` | o resumo (sem o parâmetro, o mês atual) |

### Corpos de entrada

```jsonc
// POST /pessoas e PUT /pessoas/{id}
{ "nome": "Maria da Silva", "cpf": "111.444.777-35", "rg": "MG-12.345.678", "nome_genitora": "Ana da Silva" }

// PUT /pessoas/{id}/adesao   ("desde" e "email" são opcionais; "desde" só vale na primeira vez)
{ "plano_id": 1, "dia_vencimento": 10, "desde": "2026-03-15", "email": "maria@exemplo.com" }

// POST /planos e PUT /planos/{id}
{ "nome": "Individual", "valor_centavos": 4500 }

// POST /mensalidades/lancamento
{ "competencia": "2026-12" }

// PUT /mensalidades/{id}/pagamento   (formas: pix, dinheiro, cartao, boleto; "paga_em" é opcional)
{ "forma": "pix", "paga_em": "2026-12-05" }
```

### Respostas

Tudo vem dentro de `data`; listas trazem também `meta.total`.

```jsonc
// Ficha: o que /pessoas e as rotas de adesão devolvem
{
  "id": 7,
  "nome": "Maria da Silva",
  "cpf": "11144477735",
  "rg": "MG-12.345.678",
  "nome_genitora": "Ana da Silva",
  "adesao": {                       // null para quem não é sócio
    "matricula": 3, "plano_id": 1, "plano_nome": "Individual", "valor_centavos": 4500,
    "desde": "2026-03-15", "dia_vencimento": 10, "email": "maria@exemplo.com", "desligada_em": null
  },
  "situacao": { "codigo": "atrasado", "parcelas_vencidas": 2, "devido_centavos": 9000 }
}

// Mensalidade
{
  "id": 31, "competencia": "2026-12", "vencimento": "2026-12-10", "valor_centavos": 4500,
  "paga_em": null, "forma": null, "estado": "a_vencer",      // paga | vencida | a_vencer
  "matricula": 3, "pessoa_id": 7, "pessoa_nome": "Maria da Silva"
}

// POST /mensalidades/lancamento
{ "competencia": "2026-12", "criadas": 12, "existentes": 2 }

// GET /balanco
{
  "mes": "2026-12", "hoje": "2026-12-10",
  "socios": { "em_dia": 9, "atrasado": 4, "desligado": 1, "sem_adesao": 2 },
  "do_mes": { "lancadas": 14, "pagas": 4, "previsto_centavos": 63000, "recebido_centavos": 18000,
              "a_vencer_centavos": 37500, "vencido_centavos": 7500 },
  "divida_centavos": 31000,
  "meses": [ { "competencia": "2026-07", "previsto_centavos": 51000, "recebido_centavos": 51000 } ],
  "planos": [ { "id": 1, "nome": "Individual", "valor_centavos": 4500, "socios": 4 } ],
  "devedores": [ { "pessoa_id": 7, "nome": "Maria da Silva", "parcelas": 2, "devido_centavos": 9000 } ]
}
```

### Erros

```json
{ "error": { "code": "validation_error", "message": "Existem campos inválidos na requisição.",
             "fields": { "cpf": "O CPF informado é inválido." } } }
```

| Status | Quando | `code` |
| --- | --- | --- |
| `400` | corpo que não é JSON | `invalid_json` |
| `404` | rota que não existe; registro que não existe | `route_not_found`; `not_found` |
| `405` | verbo não aceito na rota (vem com o cabeçalho `Allow`) | `method_not_allowed` |
| `409` | **regra violada**: o pedido está bem formado, mas agora não pode | o código da regra, abaixo |
| `415` | corpo sem `Content-Type: application/json` | `unsupported_media_type` |
| `422` | campo inválido; `fields` diz qual e por quê | `validation_error` |
| `500` | erro inesperado (o detalhe vai para o log, não para a resposta) | `internal_error` |

A diferença entre `422` e `409` é de propósito: `422` é "corrija o que você mandou"; `409` é "o que
você mandou está certo, mas o estado atual não permite".

| `code` do 409 | Regra |
| --- | --- |
| `plano_em_uso` | plano com sócio (mesmo desligado) não pode ser excluído |
| `pessoa_com_mensalidades` | pessoa com mensalidade lançada não pode ser excluída |
| `adesao_ja_desligada` | não se desliga quem já está desligado |
| `adesao_ativa` | não se readmite quem não está desligado |
| `mensalidade_ja_paga` | não se dá baixa duas vezes |
| `mensalidade_nao_paga` | não há baixa para estornar |
| `mensalidade_paga` | mensalidade paga não pode ser cancelada (estorne antes) |

### Regras de validação (422)

| Campo | Regra |
| --- | --- |
| `nome`, `nome_genitora` | obrigatório, 3 a 120 caracteres, só letras, espaço, `'`, `.` e `-` |
| `cpf` | obrigatório, 11 dígitos (com ou sem máscara), dígitos verificadores corretos, único |
| `rg` | obrigatório, 4 a 20 caracteres, letras, dígitos, `.`, `/`, `-` e espaço |
| plano: `nome` | obrigatório, 2 a 60 caracteres, único (sem diferenciar maiúsculas) |
| plano: `valor_centavos` | inteiro, de 100 a 1.000.000 (R$ 1,00 a R$ 10.000,00) |
| adesão: `plano_id` | um plano que exista |
| adesão: `dia_vencimento` | inteiro de 1 a 28, para existir em todo mês |
| adesão: `desde` | `AAAA-MM-DD`, não pode ser futura; sem ela, vale hoje |
| adesão: `email` | opcional; se vier, precisa ser um e-mail, com até 120 caracteres |
| lançamento: `competencia` | `AAAA-MM`, no máximo o mês que vem |
| baixa: `forma` | `pix`, `dinheiro`, `cartao` ou `boleto` |
| baixa: `paga_em` | `AAAA-MM-DD`, não pode ser futura; sem ela, vale hoje |

### Exemplos com curl

No Git Bash do Windows, use `127.0.0.1` e corpos sem acento.

```bash
curl -s http://127.0.0.1:8081/pessoas

curl -s -X POST http://127.0.0.1:8081/planos \
  -H 'Content-Type: application/json' -d '{"nome":"Jovem","valor_centavos":2500}'

curl -s -X PUT http://127.0.0.1:8081/pessoas/1/adesao \
  -H 'Content-Type: application/json' -d '{"plano_id":1,"dia_vencimento":10}'

curl -s -X POST http://127.0.0.1:8081/mensalidades/lancamento \
  -H 'Content-Type: application/json' -d '{"competencia":"2026-12"}'

curl -s -X PUT http://127.0.0.1:8081/mensalidades/1/pagamento \
  -H 'Content-Type: application/json' -d '{"forma":"pix"}'

curl -s "http://127.0.0.1:8081/balanco?mes=2026-12"
```

---

## 5. Banco de dados

SQLite, em um arquivo. O esquema está em [`backend/database/schema.sql`](backend/database/schema.sql)
e é aplicado na subida; rodar de novo não apaga nada.

| Tabela | Guarda | Detalhes |
| --- | --- | --- |
| `pessoas` | o cadastro do livro | `cpf` único |
| `planos` | o catálogo | `nome` único sem diferenciar maiúsculas; `valor_centavos` inteiro |
| `adesoes` | o vínculo de sócio | uma por pessoa; o `id` é a **matrícula** e nunca é reaproveitado |
| `mensalidades` | a cobrança de um mês | única por adesão e competência: é isso que impede lançar em dobro |

A situação do sócio **não** está em tabela nenhuma. Ela é calculada a cada consulta a partir das
mensalidades em aberto: um campo gravado estaria errado no dia seguinte ao vencimento.

O valor e o vencimento são copiados para a mensalidade no lançamento. Mudar o preço do plano
depois não altera o que já foi cobrado.

---

## 6. Testes

Três suítes, todas no mini-runner do próprio projeto (sem PHPUnit, sem Jest). Cada grupo diz
quantos casos rodou e o processo sai com código diferente de zero se algo falhar.

| Suíte | O que cobre | Com Docker | Sem Docker |
| --- | --- | --- | --- |
| **Unidade** | domínio, validadores, serviços com dublês em memória e o contrato de cada repositório contra o dublê **e** contra o SQLite | `docker compose --profile testes run --rm unidade` | `php backend/tests/unidade.php` |
| **HTTP** | a API de verdade, pedido a pedido: status, corpo, cabeçalhos, CORS | `docker compose --profile testes run --rm testes` | `php backend/tests/rodar.php` |
| **Site** | formatos, regras, endereço, cliente da API e a montagem das telas sobre um documento falso | `docker compose --profile testes run --rm frontend-testes` | `node tests/rodar.js` (em `frontend/`) |

A suíte HTTP precisa do sistema no ar (com Docker, o serviço `backend`; sem Docker, a API em
`127.0.0.1:8081`, ou outra em `APP_URL`). Ela cria e remove os próprios registros.

A suíte do site não precisa de Node instalado: o Docker roda com a imagem `node:22-alpine`, sem
`npm install`.

Na última rodada: **unidade** 31 grupos e 404 casos; **HTTP** 28 testes e 131 casos; **site** 20
grupos e 340 casos.

O que vale observar nos testes:

- **Um contrato, duas implementações.** `backend/tests/contratos/` tem uma função por repositório,
  executada contra o dublê em memória e contra o PDO. Se os dois divergirem, o teste acusa.
- **"Hoje" é injetado.** Os serviços recebem um `Calendario`; os testes usam um calendário fixo.
  Sem isso, "atrasado" dependeria do dia em que o teste roda.
- **Tela testada sem navegador.** `frontend/tests/documentoFalso.js` é um `document` de mentira que
  só tem `createElement`, `append` e `textContent`. As seções são montadas nele e conferidas.

### Teste de fumaça

Com o sistema no ar, percorre o caminho principal pela API e limpa o que criou:
plano → pessoa → adesão → lançamento → baixa → balanço.

```bash
./scripts/smoke-test.sh
```

Ele lança o mês atual; se algum sócio ativo ainda não tiver a mensalidade do mês, ela é criada
junto (é o que o lançamento faz).

---

## 7. Roteiro manual de verificação

Com o sistema no ar e os dados de demonstração, em <http://127.0.0.1:8080>:

**Quadro**

1. A página abre com o quadro à esquerda (16 pessoas) e a pasta à direita, na aba Ficha.
2. Clique em **Atrasados**: ficam só os cartões com carimbo "Atrasado", cada um dizendo quanto deve.
3. Volte para **Todos** e busque `icaro`: aparece "Ícaro Fontes Barreto" (a busca ignora acento).
4. Busque um pedaço de CPF e depois um número de matrícula: ambos encontram a pessoa.

**Ficha**

5. Clique em um cartão atrasado. A ficha abre ao lado, o endereço ganha `?pessoa=…` e o cartão
   fica marcado. Recarregue a página: a mesma ficha continua aberta.
6. Em **Mensalidades**, numa parcela vencida, escolha a forma e clique **Dar baixa**. A parcela vira
   "Paga"; quando não sobra parcela vencida, o carimbo muda para "Em dia" e o contador de
   "Atrasados" no quadro diminui.
7. Clique **Estornar** e confirme no segundo clique: a parcela volta a ficar vencida.
8. Clique **+ Nova pessoa** e envie em branco: cada campo mostra o seu erro. Preencha com um CPF
   que já existe: o erro "Já existe uma pessoa cadastrada com este CPF" vem da API e aparece no
   campo. Com um CPF novo e válido, a pessoa entra no quadro como "Sem adesão".
9. Na ficha dela, escolha plano e dia de vencimento e clique **Registrar adesão**: aparece o número
   de matrícula e o carimbo "Em dia".
10. **Desligar sócio** (dois cliques) muda o carimbo para "Desligado"; **Readmitir sócio** desfaz.

**Cobrança**

11. Na aba **Cobrança**, clique **Lançar mensalidades**: o aviso diz quantas foram criadas (a da
    pessoa nova). Clique de novo: "Nada a lançar", sem duplicar.
12. Dê baixa em uma linha: os totais **Recebido** e **Em aberto** mudam na hora.
13. Use as setas para ir ao mês seguinte e voltar; o endereço ganha `?mes=…` e o botão voltar do
    navegador desfaz. Dois meses à frente, o lançamento é recusado ("até o mês que vem").

**Planos**

14. Na aba **Planos**, crie um plano com valor `19,90`. Com valor `abc`, o campo acusa o erro.
15. Tente **Excluir** um plano com sócios: a API recusa (409) e o aviso explica. O plano novo, sem
    sócios, pode ser excluído.

**Balanço**

16. Na aba **Balanço**, confira que "Recebido" bate com as baixas feitas e que as "Maiores
    pendências" levam à ficha de cada devedor.

**Histórico protegido**

17. Tente **Excluir pessoa** em alguém com mensalidade lançada: a API recusa (409). Cancele as
    mensalidades dela (estornando as pagas) e tente de novo: a exclusão passa e leva a adesão junto.

**Teclado e tela estreita**

18. Percorra a tela com Tab: tudo que é clicável recebe foco visível.
19. Estreite a janela (menos de 900 px): o quadro vai para cima e a pasta para baixo, sem rolagem
    lateral.

---

## 8. Decisões de projeto

| Assunto | Decisão | Motivo |
| --- | --- | --- |
| Dinheiro | inteiro em centavos, na API e no banco | evita erro de arredondamento de ponto flutuante |
| Datas | texto `AAAA-MM-DD`; competência `AAAA-MM` | ordena como texto e o SQLite não tem tipo de data |
| "Hoje" | interface `Calendario`, injetada nos serviços (fuso de São Paulo) | atraso depende do dia; o teste precisa fixar a data |
| Matrícula | o próprio `id` da adesão | número nunca é reaproveitado |
| Situação | calculada no domínio a partir das mensalidades | um campo gravado ficaria errado no dia seguinte |
| Regra violada | exceção própria, traduzida para **409** com código | 422 é campo inválido; 409 é "agora não pode" |
| Balanço | calculado no serviço, com objetos de domínio | testável com os dublês, sem SQL de relatório |
| Demonstração | o semeador usa os serviços, não SQL | os dados de exemplo passam pelas mesmas regras |
| Endereço da API | mesmo host da página, porta 8081 | página em `127.0.0.1` chamando `localhost` trava no Windows |
| Cache | site servido com `Cache-Control: no-cache` | o navegador segurava JavaScript antigo depois do rebuild |
| Navegação | `?aba=`, `?pessoa=` e `?mes=` com a History API | voltar funciona e o endereço pode ser guardado |
| Confirmação | botão de dois cliques em vez de `confirm()` | a pergunta aparece no próprio botão, sem janela do navegador |

Onde os princípios do livro aparecem:

| Princípio | No código |
| --- | --- |
| **SRP** | controller traduz HTTP, serviço decide, repositório fala SQL, presenter monta o JSON; no site, `formato/` formata, `regras/` confere e `secoes/` desenha |
| **OCP** | uma regra nova é uma `RegraVioladaException` com outro código: o `ErrorHandler` e o site não mudam; uma aba nova é um arquivo em `secoes/` e o registro dela em `principal.js` e `base/endereco.js` |
| **LSP** | cada repositório tem a implementação PDO e o dublê em memória, e os dois passam pelo mesmo contrato |
| **ISP** | as interfaces de repositório têm só o que os serviços usam; `Calendario` tem um método |
| **DIP** | serviços dependem de interfaces (repositórios, `Calendario`); no site, `criarCliente({ base, buscar })` recebe o `fetch` e as seções recebem o cliente |

O planejamento do trabalho, etapa por etapa, está em [`docs/planejamento/`](docs/planejamento/).

---

## 9. Limitações

- Trabalho **didático**: não tem login, HTTPS, paginação nem controle de acesso.
- Não envia e-mail nem gera boleto ou PIX: a baixa é registrada à mão.
- Sem juros nem multa: a dívida é a soma das mensalidades vencidas.
- Uma adesão por pessoa.
- CPF e RG são dados pessoais: use só dados fictícios.

---

## 10. Solução de problemas

| Sintoma | Causa provável e o que fazer |
| --- | --- |
| "O quadro não abriu" / "Não foi possível falar com a API" | a API não está no ar ou a porta 8081 está ocupada: `docker compose ps` |
| A página abre mas fica em "Abrindo o quadro…" | página aberta em um host e API respondendo em outro; abra sempre por `http://127.0.0.1:8080` |
| Mudei o código e o navegador mostra o antigo | reconstrua (`docker compose up --build`) e recarregue; o site já manda `Cache-Control: no-cache` |
| Erro de CORS no console | a origem da página não está em `CORS_ALLOWED_ORIGINS` |
| Porta 8080 ou 8081 em uso | pare o outro programa; a porta 8081 também está em `frontend/public/app/base/servidor.js` |
| `could not find driver` sem Docker | habilite `extension=pdo_sqlite` no `php.ini` |
| Quero voltar aos dados de demonstração | Docker: `docker compose down -v && docker compose up --build`. Sem Docker: apague `backend/var/socios.sqlite` e rode `.\iniciar.ps1` |
