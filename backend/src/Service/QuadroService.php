<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Adesao;
use App\Domain\Ficha;
use App\Domain\Mensalidade;
use App\Domain\Pessoa;
use App\Domain\Plano;
use App\Domain\SituacaoDoSocio;
use App\Exception\NotFoundException;
use App\Exception\RegraVioladaException;
use App\Repository\AdesaoRepository;
use App\Repository\MensalidadeRepository;
use App\Repository\PessoaRepository;
use App\Repository\PlanoRepository;
use App\Tempo\Calendario;

/**
 * O quadro de sócios: junta cadastro, adesão, plano e situação em fichas.
 * É leitura composta — quem altera cada parte são os serviços próprios.
 * A situação é calculada aqui, na hora, com o dia de hoje do calendário.
 */
final class QuadroService
{
    public function __construct(
        private readonly PessoaRepository $pessoas,
        private readonly AdesaoRepository $adesoes,
        private readonly PlanoRepository $planos,
        private readonly MensalidadeRepository $mensalidades,
        private readonly Calendario $calendario,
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

        // Uma leitura só das mensalidades em aberto, agrupadas por matrícula.
        $abertas = [];

        foreach ($this->mensalidades->emAberto() as $mensalidade) {
            $abertas[$mensalidade->adesaoId()][] = $mensalidade;
        }

        return array_map(
            function (Pessoa $pessoa) use ($adesoes, $planos, $abertas): Ficha {
                $adesao = $adesoes[(int) $pessoa->id()] ?? null;

                return $this->montar(
                    $pessoa,
                    $adesao,
                    $adesao === null ? null : ($planos[$adesao->planoId()] ?? null),
                    $adesao === null ? [] : ($abertas[(int) $adesao->id()] ?? []),
                );
            },
            $this->pessoas->todos(),
        );
    }

    public function ficha(int $pessoaId): Ficha
    {
        $pessoa = $this->pessoas->buscar($pessoaId) ?? throw new NotFoundException('Pessoa não encontrada.');
        $adesao = $this->adesoes->daPessoa($pessoaId);

        return $this->montar(
            $pessoa,
            $adesao,
            $adesao === null ? null : $this->planos->buscar($adesao->planoId()),
            $adesao === null ? [] : $this->mensalidades->daAdesao((int) $adesao->id()),
        );
    }

    /**
     * Exclui a pessoa e, junto, a adesão dela — desde que não haja mensalidade
     * lançada: cobrança é histórico e não some junto com o cadastro.
     * A ordem importa: a adesão aponta para a pessoa, então sai primeiro.
     */
    public function excluir(int $pessoaId): void
    {
        if ($this->pessoas->buscar($pessoaId) === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        $adesao = $this->adesoes->daPessoa($pessoaId);

        if ($adesao !== null) {
            if ($this->mensalidades->daAdesao((int) $adesao->id()) !== []) {
                throw new RegraVioladaException(
                    'pessoa_com_mensalidades',
                    'Esta pessoa tem mensalidades lançadas e não pode ser excluída. '
                        . 'Cancele as mensalidades antes, ou apenas desligue o sócio.',
                );
            }

            $this->adesoes->remover((int) $adesao->id());
        }

        if (!$this->pessoas->remover($pessoaId)) {
            throw new NotFoundException('Pessoa não encontrada.');
        }
    }

    /**
     * @param Mensalidade[] $mensalidades as da adesão (pagas ou não; as pagas não contam)
     */
    private function montar(Pessoa $pessoa, ?Adesao $adesao, ?Plano $plano, array $mensalidades): Ficha
    {
        $hoje = $this->calendario->hoje();
        $parcelas = 0;
        $devido = 0;

        foreach ($mensalidades as $mensalidade) {
            if ($mensalidade->vencidaEm($hoje)) {
                $parcelas++;
                $devido += $mensalidade->valorCentavos();
            }
        }

        return new Ficha($pessoa, $adesao, $plano, SituacaoDoSocio::avaliar($adesao, $parcelas, $devido));
    }
}
