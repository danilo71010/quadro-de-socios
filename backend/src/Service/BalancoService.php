<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Competencia;
use App\Domain\Ficha;
use App\Domain\Mensalidade;
use App\Domain\SituacaoDoSocio;
use App\Exception\ValidationException;
use App\Repository\MensalidadeRepository;
use App\Repository\PlanoRepository;
use App\Tempo\Calendario;

/**
 * O resumo da associação: quanto estava previsto e quanto entrou, quem está
 * em dia e quem deve. Só lê; as contas são feitas aqui, com os objetos de
 * domínio, e não em SQL de relatório — assim o mesmo teste vale para o banco
 * e para os dublês.
 */
final class BalancoService
{
    private const MESES_NO_HISTORICO = 6;
    private const MAIORES_DEVEDORES = 5;

    public function __construct(
        private readonly QuadroService $quadro,
        private readonly MensalidadeRepository $mensalidades,
        private readonly PlanoRepository $planos,
        private readonly Calendario $calendario,
    ) {
    }

    /**
     * @param string|null $mes AAAA-MM; sem ele, o mês atual
     * @return array<string, mixed>
     */
    public function doMes(?string $mes): array
    {
        $hoje = $this->calendario->hoje();
        $competencia = $mes === null
            ? Competencia::daData($hoje)
            : (Competencia::de(trim($mes)) ?? throw new ValidationException(['mes' => 'Informe o mês no formato AAAA-MM.']));

        $fichas = $this->quadro->fichas();
        $porMes = $this->somarPorCompetencia($this->mensalidades->todas(), $hoje);

        return [
            'mes' => $competencia->texto(),
            'hoje' => $hoje,
            'socios' => $this->contarPorSituacao($fichas),
            'do_mes' => $porMes[$competencia->texto()] ?? self::mesVazio(),
            'divida_centavos' => array_sum(array_map(
                static fn (Ficha $ficha): int => $ficha->situacao()->devidoCentavos(),
                $fichas,
            )),
            'meses' => $this->historico($competencia, $porMes),
            'planos' => $this->sociosPorPlano($fichas),
            'devedores' => $this->devedores($fichas),
        ];
    }

    /**
     * @param Ficha[] $fichas
     * @return array<string, int>
     */
    private function contarPorSituacao(array $fichas): array
    {
        $contagem = [
            SituacaoDoSocio::EM_DIA => 0,
            SituacaoDoSocio::ATRASADO => 0,
            SituacaoDoSocio::DESLIGADO => 0,
            SituacaoDoSocio::SEM_ADESAO => 0,
        ];

        foreach ($fichas as $ficha) {
            $contagem[$ficha->situacao()->codigo()]++;
        }

        return $contagem;
    }

    /**
     * @param Mensalidade[] $mensalidades
     * @return array<string, array<string, int>> competência => totais
     */
    private function somarPorCompetencia(array $mensalidades, string $hoje): array
    {
        $porMes = [];

        foreach ($mensalidades as $mensalidade) {
            $totais = $porMes[$mensalidade->competencia()] ?? self::mesVazio();
            $valor = $mensalidade->valorCentavos();

            $totais['lancadas']++;
            $totais['previsto_centavos'] += $valor;

            if ($mensalidade->paga()) {
                $totais['pagas']++;
                $totais['recebido_centavos'] += $valor;
            } elseif ($mensalidade->vencidaEm($hoje)) {
                $totais['vencido_centavos'] += $valor;
            } else {
                $totais['a_vencer_centavos'] += $valor;
            }

            $porMes[$mensalidade->competencia()] = $totais;
        }

        return $porMes;
    }

    /**
     * @return array<string, int>
     */
    private static function mesVazio(): array
    {
        return [
            'lancadas' => 0,
            'pagas' => 0,
            'previsto_centavos' => 0,
            'recebido_centavos' => 0,
            'a_vencer_centavos' => 0,
            'vencido_centavos' => 0,
        ];
    }

    /**
     * Os últimos meses, do mais antigo para o pedido. Mês sem lançamento
     * aparece com zero, para a série não ter buraco.
     *
     * @param array<string, array<string, int>> $porMes
     * @return list<array{competencia: string, previsto_centavos: int, recebido_centavos: int}>
     */
    private function historico(Competencia $ultima, array $porMes): array
    {
        $meses = [];
        $competencia = $ultima;

        for ($indice = 0; $indice < self::MESES_NO_HISTORICO; $indice++) {
            $totais = $porMes[$competencia->texto()] ?? self::mesVazio();

            array_unshift($meses, [
                'competencia' => $competencia->texto(),
                'previsto_centavos' => $totais['previsto_centavos'],
                'recebido_centavos' => $totais['recebido_centavos'],
            ]);

            $competencia = $competencia->anterior();
        }

        return $meses;
    }

    /**
     * @param Ficha[] $fichas
     * @return list<array{id: int, nome: string, valor_centavos: int, socios: int}>
     */
    private function sociosPorPlano(array $fichas): array
    {
        $ativos = [];

        foreach ($fichas as $ficha) {
            if ($ficha->adesao()?->ativa() === true) {
                $ativos[$ficha->adesao()->planoId()] = ($ativos[$ficha->adesao()->planoId()] ?? 0) + 1;
            }
        }

        $planos = [];

        foreach ($this->planos->todos() as $plano) {
            $planos[] = [
                'id' => (int) $plano->id(),
                'nome' => $plano->nome(),
                'valor_centavos' => $plano->valorCentavos(),
                'socios' => $ativos[(int) $plano->id()] ?? 0,
            ];
        }

        return $planos;
    }

    /**
     * Quem mais deve, do maior valor para o menor (o nome desempata).
     * Inclui desligados que saíram devendo.
     *
     * @param Ficha[] $fichas
     * @return list<array{pessoa_id: int, nome: string, parcelas: int, devido_centavos: int}>
     */
    private function devedores(array $fichas): array
    {
        $devedores = [];

        foreach ($fichas as $ficha) {
            if ($ficha->situacao()->devidoCentavos() > 0) {
                $devedores[] = [
                    'pessoa_id' => (int) $ficha->pessoa()->id(),
                    'nome' => $ficha->pessoa()->nome(),
                    'parcelas' => $ficha->situacao()->parcelasVencidas(),
                    'devido_centavos' => $ficha->situacao()->devidoCentavos(),
                ];
            }
        }

        usort($devedores, static fn (array $a, array $b): int
            => [$b['devido_centavos'], $a['nome']] <=> [$a['devido_centavos'], $b['nome']]);

        return array_slice($devedores, 0, self::MAIORES_DEVEDORES);
    }
}
