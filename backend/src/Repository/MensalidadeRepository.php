<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Mensalidade;

/**
 * Contrato de persistência das mensalidades.
 * Cada adesão tem no máximo uma mensalidade por competência.
 */
interface MensalidadeRepository
{
    /**
     * @return Mensalidade[] por competência e, no mesmo mês, por ordem de lançamento
     */
    public function todas(): array;

    public function buscar(int $id): ?Mensalidade;

    /**
     * @return Mensalidade[] da mais nova para a mais antiga
     */
    public function daAdesao(int $adesaoId): array;

    /**
     * @return Mensalidade[] por ordem de lançamento
     */
    public function daCompetencia(string $competencia): array;

    /**
     * @return Mensalidade[] as que ainda não foram pagas, vencidas ou não
     */
    public function emAberto(): array;

    public function criar(Mensalidade $mensalidade): Mensalidade;

    /**
     * Grava a baixa ou o estorno. Valor, vencimento e competência não mudam.
     *
     * @return bool true quando a mensalidade existia
     */
    public function atualizar(Mensalidade $mensalidade): bool;

    /**
     * @return bool true quando a mensalidade existia e foi removida
     */
    public function remover(int $id): bool;
}
