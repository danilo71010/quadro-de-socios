<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Adesao;
use PDO;

final class PdoAdesaoRepository implements AdesaoRepository
{
    private const COLUNAS = 'id, pessoa_id, plano_id, desde, dia_vencimento, email, desligada_em';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todas(): array
    {
        $consulta = $this->pdo->query('SELECT ' . self::COLUNAS . ' FROM adesoes ORDER BY id');

        return array_map([$this, 'montar'], $consulta->fetchAll());
    }

    public function buscar(int $id): ?Adesao
    {
        return $this->uma('SELECT ' . self::COLUNAS . ' FROM adesoes WHERE id = :id', ['id' => $id]);
    }

    public function daPessoa(int $pessoaId): ?Adesao
    {
        return $this->uma('SELECT ' . self::COLUNAS . ' FROM adesoes WHERE pessoa_id = :pessoa', ['pessoa' => $pessoaId]);
    }

    public function contarDoPlano(int $planoId): int
    {
        $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM adesoes WHERE plano_id = :plano');
        $consulta->execute(['plano' => $planoId]);

        return (int) $consulta->fetchColumn();
    }

    public function criar(Adesao $adesao): Adesao
    {
        $comando = $this->pdo->prepare(
            'INSERT INTO adesoes (pessoa_id, plano_id, desde, dia_vencimento, email, desligada_em)
             VALUES (:pessoa, :plano, :desde, :dia, :email, :desligada)',
        );
        $comando->execute($this->parametros($adesao) + ['pessoa' => $adesao->pessoaId(), 'desde' => $adesao->desde()]);

        return $adesao->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Adesao $adesao): bool
    {
        if ($this->buscar((int) $adesao->id()) === null) {
            return false;
        }

        // pessoa_id e desde ficam de fora: a adesão não muda de dono nem de data.
        $comando = $this->pdo->prepare(
            'UPDATE adesoes
                SET plano_id = :plano, dia_vencimento = :dia, email = :email, desligada_em = :desligada
              WHERE id = :id',
        );
        $comando->execute($this->parametros($adesao) + ['id' => $adesao->id()]);

        return true;
    }

    public function remover(int $id): bool
    {
        $comando = $this->pdo->prepare('DELETE FROM adesoes WHERE id = :id');
        $comando->execute(['id' => $id]);

        return $comando->rowCount() > 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function parametros(Adesao $adesao): array
    {
        return [
            'plano' => $adesao->planoId(),
            'dia' => $adesao->diaVencimento(),
            'email' => $adesao->email(),
            'desligada' => $adesao->desligadaEm(),
        ];
    }

    /**
     * @param array<string, mixed> $parametros
     */
    private function uma(string $sql, array $parametros): ?Adesao
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);
        $linha = $consulta->fetch();

        return $linha === false ? null : $this->montar($linha);
    }

    /**
     * @param array<string, mixed> $linha
     */
    private function montar(array $linha): Adesao
    {
        return new Adesao(
            (int) $linha['id'],
            (int) $linha['pessoa_id'],
            (int) $linha['plano_id'],
            (string) $linha['desde'],
            (int) $linha['dia_vencimento'],
            $linha['email'] === null ? null : (string) $linha['email'],
            $linha['desligada_em'] === null ? null : (string) $linha['desligada_em'],
        );
    }
}
