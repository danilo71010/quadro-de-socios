<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Adesao;
use App\Domain\AdesaoValidator;
use App\Exception\NotFoundException;
use App\Exception\RegraVioladaException;
use App\Exception\ValidationException;
use App\Repository\AdesaoRepository;
use App\Repository\PessoaRepository;
use App\Repository\PlanoRepository;
use App\Tempo\Calendario;

/**
 * Regras da adesão: tornar a pessoa sócia, trocar as condições, desligar e
 * readmitir. Não conhece HTTP.
 */
final class AdesaoService
{
    private const ORDEM_DOS_CAMPOS = ['plano_id', 'dia_vencimento', 'desde', 'email'];

    public function __construct(
        private readonly PessoaRepository $pessoas,
        private readonly PlanoRepository $planos,
        private readonly AdesaoRepository $adesoes,
        private readonly AdesaoValidator $validador,
        private readonly Calendario $calendario,
    ) {
    }

    /**
     * Cria a adesão da pessoa ou, se ela já for sócia, troca plano, dia de
     * vencimento e e-mail. Matrícula e data de adesão não mudam depois de criadas.
     *
     * @param array<string, mixed> $dados
     */
    public function registrar(int $pessoaId, array $dados): Adesao
    {
        if ($this->pessoas->buscar($pessoaId) === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        $validos = $this->validar($dados);
        $existente = $this->adesoes->daPessoa($pessoaId);

        if ($existente === null) {
            return $this->adesoes->criar(new Adesao(
                null,
                $pessoaId,
                $validos['plano_id'],
                $validos['desde'],
                $validos['dia_vencimento'],
                $validos['email'],
                null,
            ));
        }

        return $this->gravar($existente->comCondicoes($validos['plano_id'], $validos['dia_vencimento'], $validos['email']));
    }

    public function desligar(int $pessoaId): Adesao
    {
        $adesao = $this->daPessoa($pessoaId);

        if (!$adesao->ativa()) {
            throw new RegraVioladaException('adesao_ja_desligada', 'Este sócio já está desligado.');
        }

        return $this->gravar($adesao->desligar($this->calendario->hoje()));
    }

    public function readmitir(int $pessoaId): Adesao
    {
        $adesao = $this->daPessoa($pessoaId);

        if ($adesao->ativa()) {
            throw new RegraVioladaException('adesao_ativa', 'Este sócio não está desligado.');
        }

        return $this->gravar($adesao->readmitir());
    }

    private function daPessoa(int $pessoaId): Adesao
    {
        return $this->adesoes->daPessoa($pessoaId) ?? throw new NotFoundException('Esta pessoa não é sócia.');
    }

    private function gravar(Adesao $adesao): Adesao
    {
        if (!$this->adesoes->atualizar($adesao)) {
            throw new NotFoundException('Esta pessoa não é sócia.');
        }

        return $adesao;
    }

    /**
     * @param array<string, mixed> $dados
     * @return array{plano_id: int, dia_vencimento: int, desde: string, email: string|null}
     */
    private function validar(array $dados): array
    {
        $resultado = $this->validador->validar($dados, $this->calendario->hoje());

        // Só dá para procurar o plano quando o próprio campo passou na validação.
        if (!isset($resultado->erros()['plano_id']) && $this->planos->buscar($resultado->dados()['plano_id']) === null) {
            $resultado = $resultado->comErro('plano_id', 'O plano escolhido não existe.');
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->errosNaOrdem(self::ORDEM_DOS_CAMPOS));
        }

        return $resultado->dados();
    }
}
