# Sobe o sistema sem Docker, usando o servidor embutido do PHP.
#   API:  http://127.0.0.1:8081
#   Site: http://127.0.0.1:8080
# Uso: abra o PowerShell na pasta do projeto e rode  .\iniciar.ps1
# Para parar: feche a janela da API e aperte Ctrl+C nesta.

$raiz = $PSScriptRoot

# Cria o banco SQLite (backend/var/socios.sqlite) se ainda não existir.
php "$raiz\backend\bin\init-db.php"

# Dados de demonstração: só entram se o banco estiver vazio.
php "$raiz\backend\bin\semear.php"

# A API fica em uma janela separada; o site fica nesta.
Start-Process php -ArgumentList "-S", "127.0.0.1:8081", "-t", "`"$raiz\backend\public`"", "`"$raiz\backend\public\index.php`""

Write-Host "API em http://127.0.0.1:8081  |  Site em http://127.0.0.1:8080"
php -S 127.0.0.1:8080 "$raiz\frontend\servidor-local.php"
