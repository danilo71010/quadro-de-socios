<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A ficha de uma pessoa no quadro: o cadastro, a adesão (se houver), o plano
 * dessa adesão e a situação calculada.
 */
final class Ficha
{
    public function __construct(
        private readonly Pessoa $pessoa,
        private readonly ?Adesao $adesao,
        private readonly ?Plano $plano,
        private readonly SituacaoDoSocio $situacao,
    ) {
    }

    public function pessoa(): Pessoa
    {
        return $this->pessoa;
    }

    public function adesao(): ?Adesao
    {
        return $this->adesao;
    }

    public function plano(): ?Plano
    {
        return $this->plano;
    }

    public function situacao(): SituacaoDoSocio
    {
        return $this->situacao;
    }
}
