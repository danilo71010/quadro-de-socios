<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Plano;

/** Contrato de persistência do catálogo de planos. */
interface PlanoRepository
{
    /**
     * @return Plano[] em ordem de nome, sem diferenciar maiúsculas
     */
    public function todos(): array;

    public function buscar(int $id): ?Plano;

    /** Busca sem diferenciar maiúsculas: "individual" acha "Individual". */
    public function buscarPorNome(string $nome): ?Plano;

    public function criar(Plano $plano): Plano;

    /**
     * @return bool true quando o plano existia e foi alterado
     */
    public function atualizar(Plano $plano): bool;

    /**
     * @return bool true quando o plano existia e foi removido
     */
    public function remover(int $id): bool;
}
