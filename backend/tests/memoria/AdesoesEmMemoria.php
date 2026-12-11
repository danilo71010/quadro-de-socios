<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/autoload.php';

use App\Domain\Adesao;
use App\Repository\AdesaoRepository;

/**
 * Dublê de AdesaoRepository. Imita as duas promessas do esquema: uma adesão
 * por pessoa e matrícula (o id) que nunca é reaproveitada.
 */
final class AdesoesEmMemoria implements AdesaoRepository
{
    /** @var array<int, Adesao> */
    private array $adesoes = [];

    private int $proximaMatricula = 1;

    public function todas(): array
    {
        ksort($this->adesoes);

        return array_values($this->adesoes);
    }

    public function buscar(int $id): ?Adesao
    {
        return $this->adesoes[$id] ?? null;
    }

    public function daPessoa(int $pessoaId): ?Adesao
    {
        foreach ($this->adesoes as $adesao) {
            if ($adesao->pessoaId() === $pessoaId) {
                return $adesao;
            }
        }

        return null;
    }

    public function contarDoPlano(int $planoId): int
    {
        return count(array_filter(
            $this->adesoes,
            static fn (Adesao $adesao): bool => $adesao->planoId() === $planoId,
        ));
    }

    public function criar(Adesao $adesao): Adesao
    {
        if ($this->daPessoa($adesao->pessoaId()) !== null) {
            throw new PDOException('UNIQUE constraint failed: adesoes.pessoa_id', 23000);
        }

        $gravada = $adesao->comId($this->proximaMatricula++);
        $this->adesoes[(int) $gravada->id()] = $gravada;

        return $gravada;
    }

    public function atualizar(Adesao $adesao): bool
    {
        $id = (int) $adesao->id();

        if (!isset($this->adesoes[$id])) {
            return false;
        }

        $this->adesoes[$id] = $adesao;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->adesoes[$id])) {
            return false;
        }

        unset($this->adesoes[$id]);

        return true;
    }
}
