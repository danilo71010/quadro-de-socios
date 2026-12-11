<?php

declare(strict_types=1);

use App\Service\AdesaoService;
use App\Service\CobrancaService;
use App\Service\PessoaService;
use App\Service\PlanoService;
use App\Service\QuadroService;
use App\Servicos;

/**
 * A secretaria inteira montada com os dublês: os mesmos serviços da API
 * (saem de App\Servicos), sem banco e com o calendário parado em um dia.
 */
final class SecretariaDeTeste
{
    public readonly PessoaRepositoryEmMemoria $pessoas;
    public readonly PlanosEmMemoria $planos;
    public readonly AdesoesEmMemoria $adesoes;
    public readonly MensalidadesEmMemoria $mensalidades;
    public readonly CalendarioFixo $calendario;
    public readonly Servicos $servicos;
    public readonly PessoaService $cadastro;
    public readonly PlanoService $catalogo;
    public readonly AdesaoService $adesao;
    public readonly QuadroService $quadro;
    public readonly CobrancaService $cobranca;

    public function __construct(string $hoje = '2026-12-10')
    {
        $this->pessoas = new PessoaRepositoryEmMemoria();
        $this->planos = new PlanosEmMemoria();
        $this->adesoes = new AdesoesEmMemoria();
        $this->mensalidades = new MensalidadesEmMemoria();
        $this->calendario = new CalendarioFixo($hoje);

        $this->servicos = new Servicos(
            $this->pessoas,
            $this->planos,
            $this->adesoes,
            $this->mensalidades,
            $this->calendario,
        );

        $this->cadastro = $this->servicos->cadastro();
        $this->catalogo = $this->servicos->catalogo();
        $this->adesao = $this->servicos->adesao();
        $this->quadro = $this->servicos->quadro();
        $this->cobranca = $this->servicos->cobranca();
    }

    /** Cadastra uma pessoa com um dos CPFs válidos de teste e devolve o id. */
    public function pessoa(string $nome, string $cpf): int
    {
        return (int) $this->cadastro->criar(dadosValidos(['nome' => $nome, 'cpf' => $cpf]))->id();
    }

    public function plano(string $nome, int $valorCentavos): int
    {
        return (int) $this->catalogo->criar(['nome' => $nome, 'valor_centavos' => $valorCentavos])->id();
    }
}
