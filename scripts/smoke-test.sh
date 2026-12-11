#!/usr/bin/env bash
#
# Teste de fumaça do Quadro de Sócios: percorre o caminho principal da
# secretaria pela API, de ponta a ponta, e limpa o que criou.
#
#   plano -> pessoa -> adesão -> lançamento do mês -> baixa -> balanço
#
# Uso: ./scripts/smoke-test.sh          (com o sistema no ar)
# Variáveis opcionais: API_URL  (padrão http://127.0.0.1:8081)
#                      SITE_URL (padrão http://127.0.0.1:8080)
#
# Usa só curl, sed e grep (sem jq). Os endereços são 127.0.0.1 e os corpos
# não têm acento de propósito: no Git Bash do Windows, "localhost" e texto
# acentuado na linha de comando são fontes conhecidas de falha falsa.

set -uo pipefail

API_URL="${API_URL:-http://127.0.0.1:8081}"
SITE_URL="${SITE_URL:-http://127.0.0.1:8080}"

falhas=0
status=''
corpo=''

conferir() {
  local descricao="$1" esperado="$2" obtido="$3"

  if [ "$obtido" = "$esperado" ]; then
    printf '  [OK]    %s\n' "$descricao"
  else
    printf '  [FALHA] %s: esperado "%s", obtido "%s"\n' "$descricao" "$esperado" "$obtido"
    falhas=$((falhas + 1))
  fi
}

# pedir VERBO CAMINHO [CORPO]  ->  preenche $status e $corpo
pedir() {
  local verbo="$1" caminho="$2" resposta

  if [ $# -ge 3 ]; then
    resposta=$(curl -s -w '\n%{http_code}' -X "$verbo" "$API_URL$caminho" \
      -H 'Content-Type: application/json' -d "$3")
  else
    resposta=$(curl -s -w '\n%{http_code}' -X "$verbo" "$API_URL$caminho")
  fi

  status=$(printf '%s\n' "$resposta" | tail -n 1)
  corpo=$(printf '%s\n' "$resposta" | sed '$d')
}

# Primeiro valor numérico de uma chave no JSON de $corpo.
numero() {
  printf '%s' "$corpo" | sed -n "s/.*\"$1\":\([0-9][0-9]*\).*/\1/p" | head -n 1
}

# Primeiro valor de texto de uma chave no JSON de $corpo.
texto() {
  printf '%s' "$corpo" | sed -n "s/.*\"$1\":\"\([^\"]*\)\".*/\1/p" | head -n 1
}

digito_do_cpf() {
  local numeros="$1" peso=$((${#1} + 1)) soma=0 indice resto

  for ((indice = 0; indice < ${#numeros}; indice++)); do
    soma=$((soma + ${numeros:indice:1} * peso))
    peso=$((peso - 1))
  done

  resto=$((soma % 11))
  if [ "$resto" -lt 2 ]; then echo 0; else echo $((11 - resto)); fi
}

# CPF válido e diferente a cada rodada, para o teste poder ser repetido.
cpf_valido() {
  local base cpf

  base=$(printf '%09d' $(((RANDOM * 32768 + RANDOM) % 999999999)))
  cpf="${base}$(digito_do_cpf "$base")"
  echo "${cpf}$(digito_do_cpf "$cpf")"
}

echo "== 1. Sistema no ar =="
pedir GET /health
conferir 'GET /health responde 200' '200' "$status"

cabecalhos=$(curl -s -o /dev/null -D - "$SITE_URL/" | tr -d '\r' | tr '[:upper:]' '[:lower:]')
conferir 'o site responde 200' '1' "$(printf '%s\n' "$cabecalhos" | head -n 1 | grep -c ' 200')"
conferir 'o site manda Cache-Control: no-cache' '1' "$(printf '%s\n' "$cabecalhos" | grep -c '^cache-control: no-cache')"

origem=$(curl -s -o /dev/null -D - -X OPTIONS "$API_URL/pessoas" \
  -H "Origin: $SITE_URL" -H 'Access-Control-Request-Method: POST' \
  | tr -d '\r' | tr '[:upper:]' '[:lower:]' | sed -n 's/^access-control-allow-origin: //p')
conferir 'a API aceita pedidos vindos do site (CORS)' "$SITE_URL" "$origem"

echo "== 2. Plano =="
sufixo=$((RANDOM % 9000 + 1000))
pedir POST /planos "{\"nome\":\"Plano de Fumaca $sufixo\",\"valor_centavos\":5000}"
conferir 'POST /planos cria o plano' '201' "$status"
plano=$(numero id)

pedir POST /planos '{"nome":"Plano sem valor"}'
conferir 'plano sem valor mensal e recusado' '422' "$status"

echo "== 3. Pessoa =="
cpf=$(cpf_valido)
pessoa_json="{\"nome\":\"Maria da Fumaca\",\"cpf\":\"$cpf\",\"rg\":\"MG-12.345.678\",\"nome_genitora\":\"Ana da Fumaca\"}"

pedir POST /pessoas "$pessoa_json"
conferir 'POST /pessoas cadastra a pessoa' '201' "$status"
pessoa=$(numero id)
conferir 'a pessoa nasce sem adesao' 'sem_adesao' "$(texto codigo)"

pedir POST /pessoas "$pessoa_json"
conferir 'CPF repetido e recusado' '422' "$status"

pedir POST /pessoas '{"nome":"Joao Souza","cpf":"111.111.111-11","rg":"MG-1234567","nome_genitora":"Rita Souza"}'
conferir 'CPF com digito errado e recusado' '422' "$status"

if [ -z "$plano" ] || [ -z "$pessoa" ]; then
  echo '  [FALHA] sem plano ou pessoa criados, nao ha como continuar.'
  exit 1
fi

echo "== 4. Adesao =="
pedir PUT "/pessoas/$pessoa/adesao" "{\"plano_id\":$plano,\"dia_vencimento\":28,\"email\":\"maria.fumaca@exemplo.com\"}"
conferir 'PUT /pessoas/{id}/adesao torna a pessoa socia' '200' "$status"
conferir 'a socia nova esta em dia' 'em_dia' "$(texto codigo)"
matricula=$(numero matricula)
conferir 'e recebe um numero de matricula' '1' "$([ -n "$matricula" ] && echo 1 || echo 0)"

pedir PUT "/pessoas/$pessoa/adesao" "{\"plano_id\":$plano,\"dia_vencimento\":31}"
conferir 'dia de vencimento 31 e recusado' '422' "$status"

pedir DELETE "/planos/$plano"
conferir 'plano com socio nao pode ser excluido' '409' "$status"

echo "== 5. Lancamento do mes =="
pedir GET /balanco
conferir 'GET /balanco responde 200' '200' "$status"
mes=$(texto mes)

pedir POST /mensalidades/lancamento "{\"competencia\":\"$mes\"}"
conferir "POST /mensalidades/lancamento de $mes" '200' "$status"

pedir POST /mensalidades/lancamento "{\"competencia\":\"$mes\"}"
conferir 'lancar de novo nao cria nada' '0' "$(numero criadas)"

pedir GET "/pessoas/$pessoa/mensalidades"
conferir 'a socia tem a mensalidade do mes' '200' "$status"
mensalidade=$(numero id)
conferir 'no valor do plano' '5000' "$(numero valor_centavos)"

echo "== 6. Baixa =="
pedir PUT "/mensalidades/$mensalidade/pagamento" '{"forma":"pix"}'
conferir 'PUT /mensalidades/{id}/pagamento da baixa' '200' "$status"
conferir 'a mensalidade fica paga' 'paga' "$(texto estado)"

pedir PUT "/mensalidades/$mensalidade/pagamento" '{"forma":"pix"}'
conferir 'baixa repetida e recusada' '409' "$status"

pedir PUT "/mensalidades/$mensalidade/pagamento" '{"forma":"cheque"}'
conferir 'forma de pagamento desconhecida e recusada' '422' "$status"

pedir DELETE "/mensalidades/$mensalidade"
conferir 'mensalidade paga nao pode ser cancelada' '409' "$status"

pedir DELETE "/pessoas/$pessoa"
conferir 'pessoa com mensalidade nao pode ser excluida' '409' "$status"

echo "== 7. Balanco =="
pedir GET "/balanco?mes=$mes"
conferir 'GET /balanco?mes= responde 200' '200' "$status"
conferir 'do mes pedido' "$mes" "$(texto mes)"

pedir GET '/balanco?mes=2026-13'
conferir 'mes que nao existe e recusado' '422' "$status"

echo "== 8. Limpeza =="
pedir DELETE "/mensalidades/$mensalidade/pagamento"
conferir 'estorno da baixa' '200' "$status"

pedir DELETE "/mensalidades/$mensalidade"
conferir 'cancelamento do lancamento' '204' "$status"

pedir DELETE "/pessoas/$pessoa"
conferir 'exclusao da pessoa (e da adesao dela)' '204' "$status"

pedir GET "/pessoas/$pessoa"
conferir 'a pessoa nao existe mais' '404' "$status"

pedir DELETE "/planos/$plano"
conferir 'exclusao do plano' '204' "$status"

echo
if [ "$falhas" -eq 0 ]; then
  echo 'Tudo certo: o caminho principal funciona de ponta a ponta.'
else
  echo "Houve $falhas falha(s)."
  exit 1
fi
