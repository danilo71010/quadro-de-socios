<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Plano;
use PDO;

final class PdoPlanoRepository implements PlanoRepository
{
    private const COLUNAS = 'id, nome, valor_centavos';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        $consulta = $this->pdo->query('SELECT ' . self::COLUNAS . ' FROM planos ORDER BY nome COLLATE NOCASE, id');

        return array_map([$this, 'montar'], $consulta->fetchAll());
    }

    public function buscar(int $id): ?Plano
    {
        return $this->um('SELECT ' . self::COLUNAS . ' FROM planos WHERE id = :id', ['id' => $id]);
    }

    public function buscarPorNome(string $nome): ?Plano
    {
        // A coluna é COLLATE NOCASE: a comparação já ignora a caixa.
        return $this->um('SELECT ' . self::COLUNAS . ' FROM planos WHERE nome = :nome', ['nome' => $nome]);
    }

    public function criar(Plano $plano): Plano
    {
        $comando = $this->pdo->prepare('INSERT INTO planos (nome, valor_centavos) VALUES (:nome, :valor)');
        $comando->execute(['nome' => $plano->nome(), 'valor' => $plano->valorCentavos()]);

        return $plano->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizar(Plano $plano): bool
    {
        // Existência conferida à parte: no SQLite, UPDATE que não muda nenhum
        // valor ainda conta a linha, mas em outros bancos rowCount devolve 0.
        if ($this->buscar((int) $plano->id()) === null) {
            return false;
        }

        $comando = $this->pdo->prepare('UPDATE planos SET nome = :nome, valor_centavos = :valor WHERE id = :id');
        $comando->execute(['nome' => $plano->nome(), 'valor' => $plano->valorCentavos(), 'id' => $plano->id()]);

        return true;
    }

    public function remover(int $id): bool
    {
        $comando = $this->pdo->prepare('DELETE FROM planos WHERE id = :id');
        $comando->execute(['id' => $id]);

        return $comando->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $parametros
     */
    private function um(string $sql, array $parametros): ?Plano
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($parametros);
        $linha = $consulta->fetch();

        return $linha === false ? null : $this->montar($linha);
    }

    /**
     * @param array<string, mixed> $linha
     */
    private function montar(array $linha): Plano
    {
        return new Plano((int) $linha['id'], (string) $linha['nome'], (int) $linha['valor_centavos']);
    }
}
