<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Adesao;
use App\Domain\Ficha;
use App\Domain\Pessoa;
use App\Domain\Plano;
use App\Domain\SituacaoDoSocio;
use App\Exception\NotFoundException;
use App\Repository\AdesaoRepository;
use App\Repository\PessoaRepository;
use App\Repository\PlanoRepository;

/**
 * O quadro de sócios: junta cadastro, adesão, plano e situação em fichas.
 * É leitura composta — quem altera cada parte são os serviços próprios.
 */
final class QuadroService
{
    public function __construct(
        private readonly PessoaRepository $pessoas,
        private readonly AdesaoRepository $adesoes,
        private readonly PlanoRepository $planos,
    ) {
    }

    /**
     * @return Ficha[] em ordem de nome
     */
    public function fichas(): array
    {
        $planos = [];

        foreach ($this->planos->todos() as $plano) {
            $planos[(int) $plano->id()] = $plano;
        }

        $adesoes = [];

        foreach ($this->adesoes->todas() as $adesao) {
            $adesoes[$adesao->pessoaId()] = $adesao;
        }

        return array_map(
            function (Pessoa $pessoa) use ($adesoes, $planos): Ficha {
                $adesao = $adesoes[(int) $pessoa->id()] ?? null;

                return $this->montar($pessoa, $adesao, $adesao === null ? null : ($planos[$adesao->planoId()] ?? null));
            },
            $this->pessoas->todos(),
        );
    }

    public function ficha(int $pessoaId): Ficha
    {
        $pessoa = $this->pessoas->buscar($pessoaId) ?? throw new NotFoundException('Pessoa não encontrada.');
        $adesao = $this->adesoes->daPessoa($pessoaId);

        return $this->montar($pessoa, $adesao, $adesao === null ? null : $this->planos->buscar($adesao->planoId()));
    }

    /**
     * Exclui a pessoa e, junto, a adesão dela. A ordem importa: a adesão
     * aponta para a pessoa, então sai primeiro.
     */
    public function excluir(int $pessoaId): void
    {
        if ($this->pessoas->buscar($pessoaId) === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        $adesao = $this->adesoes->daPessoa($pessoaId);

        if ($adesao !== null) {
            $this->adesoes->remover((int) $adesao->id());
        }

        if (!$this->pessoas->remover($pessoaId)) {
            throw new NotFoundException('Pessoa não encontrada.');
        }
    }

    private function montar(Pessoa $pessoa, ?Adesao $adesao, ?Plano $plano): Ficha
    {
        return new Ficha($pessoa, $adesao, $plano, SituacaoDoSocio::avaliar($adesao));
    }
}
