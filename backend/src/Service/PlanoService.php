<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Plano;
use App\Domain\PlanoValidator;
use App\Exception\NotFoundException;
use App\Exception\RegraVioladaException;
use App\Exception\ValidationException;
use App\Repository\AdesaoRepository;
use App\Repository\PlanoRepository;

/** Regras do catálogo de planos. Não conhece HTTP. */
final class PlanoService
{
    public function __construct(
        private readonly PlanoRepository $planos,
        private readonly PlanoValidator $validador,
        private readonly AdesaoRepository $adesoes,
    ) {
    }

    /**
     * @return Plano[]
     */
    public function listar(): array
    {
        return $this->planos->todos();
    }

    public function buscar(int $id): Plano
    {
        return $this->planos->buscar($id) ?? throw new NotFoundException('Plano não encontrado.');
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function criar(array $dados): Plano
    {
        $validos = $this->validar($dados, null);

        return $this->planos->criar(new Plano(null, $validos['nome'], $validos['valor_centavos']));
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados): Plano
    {
        $this->buscar($id);

        $validos = $this->validar($dados, $id);
        $plano = new Plano($id, $validos['nome'], $validos['valor_centavos']);

        if (!$this->planos->atualizar($plano)) {
            throw new NotFoundException('Plano não encontrado.');
        }

        return $plano;
    }

    /**
     * Quantos sócios ativos cada plano tem; plano sem ninguém aparece com zero.
     *
     * @return array<int, int> id do plano => sócios ativos
     */
    public function sociosPorPlano(): array
    {
        $contagem = [];

        foreach ($this->planos->todos() as $plano) {
            $contagem[(int) $plano->id()] = 0;
        }

        foreach ($this->adesoes->todas() as $adesao) {
            if ($adesao->ativa() && isset($contagem[$adesao->planoId()])) {
                $contagem[$adesao->planoId()]++;
            }
        }

        return $contagem;
    }

    public function remover(int $id): void
    {
        $this->buscar($id);

        // Conta também os desligados: a adesão deles ainda aponta para o plano.
        if ($this->adesoes->contarDoPlano($id) > 0) {
            throw new RegraVioladaException(
                'plano_em_uso',
                'Este plano está em uso e não pode ser excluído. Troque o plano dos sócios antes.',
            );
        }

        if (!$this->planos->remover($id)) {
            throw new NotFoundException('Plano não encontrado.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array{nome: string, valor_centavos: int}
     */
    private function validar(array $dados, ?int $idIgnorado): array
    {
        $resultado = $this->validador->validar($dados);

        if (!isset($resultado->erros()['nome'])) {
            $mesmoNome = $this->planos->buscarPorNome($resultado->dados()['nome']);

            if ($mesmoNome !== null && $mesmoNome->id() !== $idIgnorado) {
                $resultado = $resultado->comErro('nome', 'Já existe um plano com este nome.');
            }
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->errosNaOrdem(['nome', 'valor_centavos']));
        }

        return $resultado->dados();
    }
}
