<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação de um plano, independente de HTTP e de banco.
 * Devolve nome sem espaços sobrando e valor como inteiro de centavos.
 */
final class PlanoValidator
{
    private const NOME_MINIMO = 2;
    private const NOME_MAXIMO = 60;
    private const VALOR_MINIMO = 100;
    private const VALOR_MAXIMO = 1_000_000;

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $nome = $this->nome($dados['nome'] ?? '');
        $valor = $this->centavos($dados['valor_centavos'] ?? null);

        $erros = array_filter(
            [
                'nome' => $this->validarNome($nome),
                'valor_centavos' => $this->validarValor($dados['valor_centavos'] ?? null, $valor),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult(['nome' => $nome, 'valor_centavos' => $valor ?? 0], $erros);
    }

    private function nome(mixed $valor): string
    {
        $texto = is_string($valor) ? trim($valor) : '';

        return preg_replace('/\s+/u', ' ', $texto) ?? $texto;
    }

    /** Aceita 4500 e "4500"; qualquer outra coisa (45.5, "45,00", true) não é centavo. */
    private function centavos(mixed $valor): ?int
    {
        if (is_int($valor)) {
            return $valor;
        }

        return is_string($valor) && preg_match('/^\d{1,9}$/', $valor) === 1 ? (int) $valor : null;
    }

    private function validarNome(string $nome): ?string
    {
        if ($nome === '') {
            return 'O nome do plano é obrigatório.';
        }

        if (mb_strlen($nome) < self::NOME_MINIMO || mb_strlen($nome) > self::NOME_MAXIMO) {
            return sprintf('O nome do plano deve ter entre %d e %d caracteres.', self::NOME_MINIMO, self::NOME_MAXIMO);
        }

        return null;
    }

    private function validarValor(mixed $informado, ?int $centavos): ?string
    {
        if ($informado === null || $informado === '') {
            return 'O valor mensal é obrigatório.';
        }

        if ($centavos === null || $centavos < 0) {
            return 'O valor mensal deve ser um número inteiro de centavos.';
        }

        if ($centavos < self::VALOR_MINIMO || $centavos > self::VALOR_MAXIMO) {
            return 'O valor mensal deve ficar entre R$ 1,00 e R$ 10.000,00.';
        }

        return null;
    }
}
