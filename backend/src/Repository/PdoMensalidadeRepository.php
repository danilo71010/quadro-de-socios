<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Mensalidade;
use PDO;

final class PdoMensalidadeRepository implements MensalidadeRepository
{
    private const COLUNAS = 'id, adesao_id, competencia, vencimento, valor_centavos, paga_em, forma';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todas(): array
    {
        return $this->varias('SELECT ' . self::COLUNAS . ' FROM mensalidades ORDER BY competencia, id');
    }

    public function buscar(int $id): ?Mensalidade
    {
        return $this->varias('SELECT ' . self::COLUNAS . ' FROM mensalidades WHERE id = :id', ['id' => $id])[0] ?? null;
    }

    public function daAdesao(int $adesaoId): array
    {
        return $this->varias(
            'SELECT ' . self::COLUNAS . ' FROM mensalidades WHERE adesao_id = :adesao ORDER BY competencia DESC, id DESC',
            ['adesao' => $adesaoId],
        );
    }

    public function daCompetencia(string $competencia): array
    {
        return $this->varias(
            'SELECT ' . self::COLUNAS . ' FROM mensalidades WHERE competencia = :competencia ORDER BY id',
            ['competencia' => $competencia],
        );
    }

    public function emAberto(): array
    {
        return $this->varias('SELECT ' . self::COLUNAS . ' FROM mensalidades WHERE paga_em IS NULL ORDER BY competencia, id');
    }

    public function criar(Mensalidade $mensalidade): Mensalidade
    {
        $comando = $this->pdo->prepare(
            'INSERT INTO mensalidades (adesao_id, competencia, vencimento, valor_centavos, paga_em, forma)
             VALUES (:adesao, :competencia, :vencimento, :valor, :paga_em, :forma)',
        );
        $comando->execute([
            'adesao' => $mensalidade->adesaoId(),
            'competencia' => $mensalidade->competencia(),
            'vencimento' => $mensalidade->vencimento(),
            'valor' => $mensalidade->valorCentavos(),
            'paga_em' => $mensalidade->pagaEm(),
            'forma' => $mensalidade->forma(),
        ]);

        return $mensalidade->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Mensalidade $mensalidade): bool
    {
        if ($this->buscar((int) $mensalidade->id()) === null) {
            return false;
        }

        // Só o pagamento muda: o que foi lançado (valor, vencimento) é histórico.
        $comando = $this->pdo->prepare('UPDATE mensalidades SET paga_em = :paga_em, forma = :forma WHERE id = :id');
        $comando->execute([
            'paga_em' => $mensalidade->pagaEm(),
            'forma' => $mensalidade->forma(),
            'id' => $mensalidade->id(),
        ]);

        return true;
    }

    public function remover(int $id): bool
    {
        $comando = $this->pdo->prepare('DELETE FROM mensalidades WHERE id = :id');
        $comando->execute(['id' => $id]);

        return $comando->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $parametros
     * @return list<Mensalidade>
     */
    private function varias(string $sql, array $parametros = []): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);

        return array_map(
            static fn (array $linha): Mensalidade => new Mensalidade(
                (int) $linha['id'],
                (int) $linha['adesao_id'],
                (string) $linha['competencia'],
                (string) $linha['vencimento'],
                (int) $linha['valor_centavos'],
                $linha['paga_em'] === null ? null : (string) $linha['paga_em'],
                $linha['forma'] === null ? null : (string) $linha['forma'],
            ),
            $consulta->fetchAll(),
        );
    }
}
