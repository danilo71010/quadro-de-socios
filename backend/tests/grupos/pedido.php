<?php

declare(strict_types=1);

/**
 * Leitura de ?chave=valor: a API passa a ter consultas com filtro
 * (/mensalidades?competencia=2026-12, /balanco?mes=2026-12).
 */
function testePedido(): int
{
    $casos = 0;

    $pedido = pedidoDeTeste('GET', '/mensalidades?competencia=2026-12&vazio=&nome=Jo%C3%A3o+Silva');

    afirmarIgual('/mensalidades', $pedido->path(), 'o caminho não leva a consulta junto');
    $casos++;
    afirmarIgual('2026-12', $pedido->query('competencia'), 'query devolve o valor da chave');
    $casos++;
    afirmarIgual('João Silva', $pedido->query('nome'), 'já decodificado');
    $casos++;
    afirmarIgual(null, $pedido->query('mes'), 'chave ausente devolve null');
    $casos++;
    afirmarIgual('2026-11', $pedido->query('mes', '2026-11'), 'ou o padrão informado');
    $casos++;
    afirmarIgual('padrao', $pedido->query('vazio', 'padrao'), 'chave vazia conta como ausente');
    $casos++;

    $lista = pedidoDeTeste('GET', '/balanco?mes[]=1&mes[]=2');
    afirmarIgual(null, $lista->query('mes'), 'valor que não é texto simples é ignorado');
    $casos++;

    unset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'], $_SERVER['CONTENT_TYPE']);

    return $casos;
}
