<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/autoload.php';

use App\Domain\Mensalidade;
use App\Repository\MensalidadeRepository;

/**
 * Dublê de MensalidadeRepository. Imita a promessa do esquema: uma
 * mensalidade por adesão e competência.
 */
final class MensalidadesEmMemoria implements MensalidadeRepository
{
    /** @var array<int, Mensalidade> */
    private array $mensalidades = [];

    private int $proximoId = 1;

    public function todas(): array
    {
        return $this->ordenadas($this->mensalidades);
    }

    public function buscar(int $id): ?Mensalidade
    {
        return $this->mensalidades[$id] ?? null;
    }

    public function daAdesao(int $adesaoId): array
    {
        return array_reverse($this->ordenadas(array_filter(
            $this->mensalidades,
            static fn (Mensalidade $m): bool => $m->adesaoId() === $adesaoId,
        )));
    }

    public function daCompetencia(string $competencia): array
    {
        return $this->ordenadas(array_filter(
            $this->mensalidades,
            static fn (Mensalidade $m): bool => $m->competencia() === $competencia,
        ));
    }

    public function emAberto(): array
    {
        return $this->ordenadas(array_filter(
            $this->mensalidades,
            static fn (Mensalidade $m): bool => !$m->paga(),
        ));
    }

    public function criar(Mensalidade $mensalidade): Mensalidade
    {
        foreach ($this->mensalidades as $existente) {
            if (
                $existente->adesaoId() === $mensalidade->adesaoId()
                && $existente->competencia() === $mensalidade->competencia()
            ) {
                throw new PDOException('UNIQUE constraint failed: mensalidades.adesao_id, mensalidades.competencia', 23000);
            }
        }

        $gravada = $mensalidade->comId($this->proximoId++);
        $this->mensalidades[(int) $gravada->id()] = $gravada;

        return $gravada;
    }

    public function atualizar(Mensalidade $mensalidade): bool
    {
        $id = (int) $mensalidade->id();

        if (!isset($this->mensalidades[$id])) {
            return false;
        }

        $this->mensalidades[$id] = $mensalidade;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->mensalidades[$id])) {
            return false;
        }

        unset($this->mensalidades[$id]);

        return true;
    }

    /**
     * @param array<int, Mensalidade> $mensalidades
     * @return list<Mensalidade> por competência e, dentro dela, por id
     */
    private function ordenadas(array $mensalidades): array
    {
        $lista = array_values($mensalidades);

        usort($lista, static fn (Mensalidade $a, Mensalidade $b): int
            => [$a->competencia(), (int) $a->id()] <=> [$b->competencia(), (int) $b->id()]);

        return $lista;
    }
}
