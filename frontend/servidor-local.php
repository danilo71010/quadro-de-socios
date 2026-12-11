<?php

declare(strict_types=1);

/**
 * Servidor do site para rodar sem Docker:
 *
 *   php -S 127.0.0.1:8080 frontend/servidor-local.php
 *
 * Entrega os arquivos de public/ com "Cache-Control: no-cache", igual ao
 * Apache do container. Sem esse cabeçalho o navegador segura JavaScript
 * antigo depois de uma alteração.
 */

const TIPOS = [
    'html' => 'text/html; charset=utf-8',
    'css' => 'text/css; charset=utf-8',
    'js' => 'text/javascript; charset=utf-8',
    'json' => 'application/json; charset=utf-8',
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'ico' => 'image/x-icon',
];

$raiz = realpath(__DIR__ . '/public');
$caminho = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));

if ($caminho === '' || str_ends_with($caminho, '/')) {
    $caminho .= 'index.html';
}

$arquivo = realpath($raiz . $caminho);

// realpath resolve "..": o arquivo pedido tem que continuar dentro de public/.
if ($arquivo === false || !str_starts_with($arquivo, $raiz . DIRECTORY_SEPARATOR) || !is_file($arquivo)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Arquivo não encontrado.';

    return;
}

$extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));

header('Content-Type: ' . (TIPOS[$extensao] ?? 'application/octet-stream'));
header('Cache-Control: no-cache');
readfile($arquivo);
