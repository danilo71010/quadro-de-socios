<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Plano;
use App\Domain\PlanoValidator;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\PlanoRepository;

/** Regras do catálogo de planos. Não conhece HTTP. */
final class PlanoService
{
    public function __construct(
        private readonly PlanoRepository $planos,
        private readonly PlanoValidator $validador,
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

    public function remover(int $id): void
    {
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
            throw new ValidationException($this->naOrdemDoFormulario($resultado->erros()));
        }

        return $resultado->dados();
    }

    /**
     * O erro de nome repetido é acrescentado depois do de valor; devolve os
     * campos na ordem em que aparecem na tela.
     *
     * @param array<string, string> $erros
     * @return array<string, string>
     */
    private function naOrdemDoFormulario(array $erros): array
    {
        return array_intersect_key(array_merge(['nome' => '', 'valor_centavos' => ''], $erros), $erros);
    }
}
