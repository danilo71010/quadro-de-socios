<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/autoload.php';

use App\Domain\Plano;
use App\Repository\PlanoRepository;

/**
 * Dublê de PlanoRepository: a mesma coleção, sem SQL.
 * Copia do banco só o que a interface promete: ordem por nome sem diferenciar
 * maiúsculas e nome único.
 */
final class PlanosEmMemoria implements PlanoRepository
{
    /** @var array<int, Plano> */
    private array $planos = [];

    private int $proximoId = 1;

    public function todos(): array
    {
        $planos = array_values($this->planos);

        usort($planos, static function (Plano $a, Plano $b): int {
            $porNome = strcasecmp($a->nome(), $b->nome());

            return $porNome !== 0 ? $porNome : (int) $a->id() <=> (int) $b->id();
        });

        return $planos;
    }

    public function buscar(int $id): ?Plano
    {
        return $this->planos[$id] ?? null;
    }

    public function buscarPorNome(string $nome): ?Plano
    {
        foreach ($this->planos as $plano) {
            if (mb_strtolower($plano->nome()) === mb_strtolower($nome)) {
                return $plano;
            }
        }

        return null;
    }

    public function criar(Plano $plano): Plano
    {
        $this->recusarNomeRepetido($plano->nome());

        $gravado = $plano->comId($this->proximoId++);
        $this->planos[(int) $gravado->id()] = $gravado;

        return $gravado;
    }

    public function atualizar(Plano $plano): bool
    {
        $id = (int) $plano->id();

        if (!isset($this->planos[$id])) {
            return false;
        }

        $this->recusarNomeRepetido($plano->nome(), $id);
        $this->planos[$id] = $plano;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->planos[$id])) {
            return false;
        }

        unset($this->planos[$id]);

        return true;
    }

    private function recusarNomeRepetido(string $nome, int $ignorarId = 0): void
    {
        $existente = $this->buscarPorNome($nome);

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new PDOException('UNIQUE constraint failed: planos.nome', 23000);
        }
    }
}
