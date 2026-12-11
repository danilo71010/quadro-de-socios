<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Adesao;
use App\Domain\Cobranca;
use App\Domain\Competencia;
use App\Domain\DataCivil;
use App\Domain\Mensalidade;
use App\Exception\NotFoundException;
use App\Exception\RegraVioladaException;
use App\Exception\ValidationException;
use App\Repository\AdesaoRepository;
use App\Repository\MensalidadeRepository;
use App\Repository\PessoaRepository;
use App\Repository\PlanoRepository;
use App\Tempo\Calendario;

/**
 * Regras das mensalidades: lançar o mês, dar baixa, estornar e cancelar.
 * Não conhece HTTP.
 */
final class CobrancaService
{
    public function __construct(
        private readonly MensalidadeRepository $mensalidades,
        private readonly AdesaoRepository $adesoes,
        private readonly PlanoRepository $planos,
        private readonly PessoaRepository $pessoas,
        private readonly Calendario $calendario,
    ) {
    }

    /**
     * Lança a mensalidade de um mês para todo sócio ativo que já tinha aderido
     * até o fim daquele mês. Quem já tem mensalidade no mês é pulado: lançar
     * duas vezes dá no mesmo que lançar uma.
     *
     * @param array<string, mixed> $dados
     * @return array{competencia: string, criadas: int, existentes: int}
     */
    public function lancar(array $dados): array
    {
        $competencia = $this->competencia($dados['competencia'] ?? null);
        $limite = Competencia::daData($this->calendario->hoje())->seguinte();

        if ($competencia->depoisDe($limite)) {
            throw new ValidationException(['competencia' => 'Só é possível lançar até o mês que vem.']);
        }

        $jaLancadas = [];

        foreach ($this->mensalidades->daCompetencia($competencia->texto()) as $mensalidade) {
            $jaLancadas[$mensalidade->adesaoId()] = true;
        }

        $valores = [];

        foreach ($this->planos->todos() as $plano) {
            $valores[(int) $plano->id()] = $plano->valorCentavos();
        }

        $criadas = 0;

        foreach ($this->adesoes->todas() as $adesao) {
            if (!$this->entraNoLancamento($adesao, $competencia) || isset($jaLancadas[(int) $adesao->id()])) {
                continue;
            }

            $this->mensalidades->criar(new Mensalidade(
                null,
                (int) $adesao->id(),
                $competencia->texto(),
                $competencia->vencimento($adesao->diaVencimento()),
                $valores[$adesao->planoId()],
                null,
                null,
            ));
            $criadas++;
        }

        return ['competencia' => $competencia->texto(), 'criadas' => $criadas, 'existentes' => count($jaLancadas)];
    }

    /** O mês em que estamos, no formato AAAA-MM. */
    public function competenciaAtual(): string
    {
        return Competencia::daData($this->calendario->hoje())->texto();
    }

    /**
     * @return Cobranca[] as mensalidades do mês, em ordem de nome; sem mês, o atual
     */
    public function daCompetencia(?string $competencia): array
    {
        $mes = $this->competencia($competencia ?? $this->competenciaAtual());

        $pessoaPorAdesao = [];

        foreach ($this->adesoes->todas() as $adesao) {
            $pessoaPorAdesao[(int) $adesao->id()] = $adesao->pessoaId();
        }

        $nomes = [];

        foreach ($this->pessoas->todos() as $pessoa) {
            $nomes[(int) $pessoa->id()] = $pessoa->nome();
        }

        $hoje = $this->calendario->hoje();

        $cobrancas = array_map(
            static function (Mensalidade $mensalidade) use ($pessoaPorAdesao, $nomes, $hoje): Cobranca {
                $pessoaId = $pessoaPorAdesao[$mensalidade->adesaoId()];

                return new Cobranca($mensalidade, $pessoaId, $nomes[$pessoaId], $mensalidade->estadoEm($hoje));
            },
            $this->mensalidades->daCompetencia($mes->texto()),
        );

        usort($cobrancas, static fn (Cobranca $a, Cobranca $b): int
            => [mb_strtolower($a->pessoaNome()), $a->mensalidade()->id()] <=> [mb_strtolower($b->pessoaNome()), $b->mensalidade()->id()]);

        return $cobrancas;
    }

    /**
     * @return Cobranca[] as mensalidades da pessoa, da mais nova para a mais antiga
     */
    public function daPessoa(int $pessoaId): array
    {
        $pessoa = $this->pessoas->buscar($pessoaId) ?? throw new NotFoundException('Pessoa não encontrada.');
        $adesao = $this->adesoes->daPessoa($pessoaId);

        if ($adesao === null) {
            return [];
        }

        $hoje = $this->calendario->hoje();

        return array_map(
            static fn (Mensalidade $mensalidade): Cobranca
                => new Cobranca($mensalidade, $pessoaId, $pessoa->nome(), $mensalidade->estadoEm($hoje)),
            $this->mensalidades->daAdesao((int) $adesao->id()),
        );
    }

    /**
     * @param array<string, mixed> $dados forma (obrigatória) e paga_em (padrão: hoje)
     */
    public function baixar(int $id, array $dados): Cobranca
    {
        $mensalidade = $this->buscar($id);
        $hoje = $this->calendario->hoje();

        $pagaEm = is_string($dados['paga_em'] ?? null) && trim($dados['paga_em']) !== '' ? trim($dados['paga_em']) : $hoje;
        $forma = is_string($dados['forma'] ?? null) ? trim($dados['forma']) : '';

        $erros = array_filter([
            'paga_em' => $this->validarDataDoPagamento($pagaEm, $hoje),
            'forma' => in_array($forma, Mensalidade::FORMAS, true) ? null : 'Escolha a forma de pagamento.',
        ]);

        if ($erros !== []) {
            throw new ValidationException($erros);
        }

        if ($mensalidade->paga()) {
            throw new RegraVioladaException('mensalidade_ja_paga', 'Esta mensalidade já foi paga.');
        }

        return $this->gravar($mensalidade->baixar($pagaEm, $forma));
    }

    public function estornar(int $id): Cobranca
    {
        $mensalidade = $this->buscar($id);

        if (!$mensalidade->paga()) {
            throw new RegraVioladaException('mensalidade_nao_paga', 'Esta mensalidade não tem baixa para estornar.');
        }

        return $this->gravar($mensalidade->estornar());
    }

    public function cancelar(int $id): void
    {
        if ($this->buscar($id)->paga()) {
            throw new RegraVioladaException(
                'mensalidade_paga',
                'Mensalidade paga não pode ser cancelada. Estorne a baixa antes.',
            );
        }

        if (!$this->mensalidades->remover($id)) {
            throw new NotFoundException('Mensalidade não encontrada.');
        }
    }

    private function entraNoLancamento(Adesao $adesao, Competencia $competencia): bool
    {
        return $adesao->ativa() && $adesao->desde() <= $competencia->ultimoDia();
    }

    private function competencia(mixed $texto): Competencia
    {
        $competencia = is_string($texto) ? Competencia::de(trim($texto)) : null;

        return $competencia ?? throw new ValidationException(['competencia' => 'Informe o mês no formato AAAA-MM.']);
    }

    private function validarDataDoPagamento(string $pagaEm, string $hoje): ?string
    {
        if (!DataCivil::valida($pagaEm)) {
            return 'A data do pagamento deve estar no formato AAAA-MM-DD.';
        }

        return $pagaEm > $hoje ? 'A data do pagamento não pode ser futura.' : null;
    }

    private function buscar(int $id): Mensalidade
    {
        return $this->mensalidades->buscar($id) ?? throw new NotFoundException('Mensalidade não encontrada.');
    }

    private function gravar(Mensalidade $mensalidade): Cobranca
    {
        if (!$this->mensalidades->atualizar($mensalidade)) {
            throw new NotFoundException('Mensalidade não encontrada.');
        }

        $adesao = $this->adesoes->buscar($mensalidade->adesaoId());
        $pessoa = $adesao === null ? null : $this->pessoas->buscar($adesao->pessoaId());

        return new Cobranca(
            $mensalidade,
            (int) $pessoa?->id(),
            (string) $pessoa?->nome(),
            $mensalidade->estadoEm($this->calendario->hoje()),
        );
    }
}
