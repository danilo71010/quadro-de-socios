<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação dos dados de uma adesão. Recebe "hoje" por parâmetro: a data de
 * adesão não pode ser futura, e quem sabe que dia é hoje é o serviço.
 */
final class AdesaoValidator
{
    private const DIA_MINIMO = 1;
    /** Até 28 para o vencimento existir em todo mês, fevereiro inclusive. */
    private const DIA_MAXIMO = 28;
    private const EMAIL_MAXIMO = 120;

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados, string $hoje): ValidationResult
    {
        $plano = $this->inteiro($dados['plano_id'] ?? null);
        $dia = $this->inteiro($dados['dia_vencimento'] ?? null);
        $desde = $this->texto($dados['desde'] ?? '');
        $email = mb_strtolower($this->texto($dados['email'] ?? ''));

        if ($desde === '') {
            $desde = $hoje;
        }

        $erros = array_filter(
            [
                'plano_id' => $plano === null || $plano < 1 ? 'Escolha um plano.' : null,
                'dia_vencimento' => $this->validarDia($dados['dia_vencimento'] ?? null, $dia),
                'desde' => $this->validarDesde($desde, $hoje),
                'email' => $this->validarEmail($email),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult(
            [
                'plano_id' => $plano ?? 0,
                'dia_vencimento' => $dia ?? 0,
                'desde' => $desde,
                'email' => $email === '' ? null : $email,
            ],
            $erros,
        );
    }

    private function inteiro(mixed $valor): ?int
    {
        if (is_int($valor)) {
            return $valor;
        }

        return is_string($valor) && preg_match('/^\d{1,9}$/', $valor) === 1 ? (int) $valor : null;
    }

    private function texto(mixed $valor): string
    {
        return is_string($valor) ? trim($valor) : '';
    }

    private function validarDia(mixed $informado, ?int $dia): ?string
    {
        if ($informado === null || $informado === '') {
            return 'O dia de vencimento é obrigatório.';
        }

        if ($dia === null || $dia < self::DIA_MINIMO || $dia > self::DIA_MAXIMO) {
            return sprintf('O dia de vencimento deve ficar entre %d e %d.', self::DIA_MINIMO, self::DIA_MAXIMO);
        }

        return null;
    }

    private function validarDesde(string $desde, string $hoje): ?string
    {
        if (!DataCivil::valida($desde)) {
            return 'A data de adesão deve estar no formato AAAA-MM-DD.';
        }

        return $desde > $hoje ? 'A data de adesão não pode ser futura.' : null;
    }

    private function validarEmail(string $email): ?string
    {
        if ($email === '') {
            return null;
        }

        if (mb_strlen($email) > self::EMAIL_MAXIMO) {
            return sprintf('O e-mail deve ter no máximo %d caracteres.', self::EMAIL_MAXIMO);
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) === false ? 'O e-mail informado é inválido.' : null;
    }
}
