<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Adesao;

/** Contrato de persistência das adesões. Cada pessoa tem no máximo uma. */
interface AdesaoRepository
{
    /**
     * @return Adesao[] em ordem de matrícula
     */
    public function todas(): array;

    /** Busca pela matrícula. */
    public function buscar(int $id): ?Adesao;

    public function daPessoa(int $pessoaId): ?Adesao;

    /** Quantas adesões (ativas ou não) apontam para o plano. */
    public function contarDoPlano(int $planoId): int;

    /** Grava e devolve a adesão com a matrícula; a matrícula nunca é reaproveitada. */
    public function criar(Adesao $adesao): Adesao;

    /**
     * @return bool true quando a adesão existia e foi alterada
     */
    public function atualizar(Adesao $adesao): bool;

    /**
     * @return bool true quando a adesão existia e foi removida
     */
    public function remover(int $id): bool;
}
