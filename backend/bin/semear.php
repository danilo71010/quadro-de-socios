<?php

declare(strict_types=1);

use App\Amostra\Semeador;
use App\Config\Config;
use App\Database\Connection;
use App\Servicos;

/**
 * Carrega os dados de demonstração se o banco estiver vazio.
 * Roda depois de bin/init-db.php, na subida do container e no iniciar.ps1.
 * Em um banco que já tem pessoa ou plano, não faz nada.
 */

require dirname(__DIR__) . '/src/autoload.php';

$carregou = Semeador::semear(Servicos::comBanco(Connection::create(Config::dbPath())));

fwrite(STDOUT, $carregou
    ? '[semear] Dados de demonstração carregados.' . PHP_EOL
    : '[semear] O banco já tem dados; nada foi carregado.' . PHP_EOL);
