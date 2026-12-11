<?php

declare(strict_types=1);

namespace App\Amostra;

use App\Domain\Competencia;
use App\Domain\Mensalidade;
use App\Servicos;

/**
 * Carrega os dados de demonstração — só quando o banco está vazio.
 *
 * Tudo passa pelos serviços, como se alguém tivesse digitado: as regras de
 * validação, lançamento e baixa valem para a demonstração também, e aqui não
 * há uma linha de SQL. As datas são relativas a hoje, então a demonstração
 * sempre mostra os últimos seis meses, com gente em dia e gente atrasada.
 */
final class Semeador
{
    private const MESES_DE_HISTORICO = 6;
    /** Dia do mês usado como data de adesão dos sócios de demonstração. */
    private const DIA_DA_ADESAO = 3;

    /**
     * @return bool true se carregou; false se o banco já tinha pessoa ou plano
     */
    public static function semear(Servicos $servicos): bool
    {
        if ($servicos->cadastro()->listar() !== [] || $servicos->catalogo()->listar() !== []) {
            return false;
        }

        $hoje = $servicos->calendario()->hoje();
        $mesAtual = Competencia::daData($hoje);

        $planos = [];

        foreach (DadosDeAmostra::PLANOS as $nome => $valor) {
            $planos[$nome] = (int) $servicos->catalogo()->criar(['nome' => $nome, 'valor_centavos' => $valor])->id();
        }

        $socios = [];

        foreach (DadosDeAmostra::PESSOAS as $dados) {
            $pessoaId = (int) $servicos->cadastro()->criar([
                'nome' => $dados['nome'],
                'cpf' => self::cpfCompleto($dados['cpf']),
                'rg' => $dados['rg'],
                'nome_genitora' => $dados['genitora'],
            ])->id();

            if (!isset($dados['plano'])) {
                continue;
            }

            $servicos->adesao()->registrar($pessoaId, [
                'plano_id' => $planos[$dados['plano']],
                'dia_vencimento' => $dados['dia'],
                'desde' => self::mesesAtras($mesAtual, $dados['meses'])->vencimento(self::DIA_DA_ADESAO),
                'email' => $dados['email'],
            ]);

            $socios[$pessoaId] = $dados;
        }

        foreach (self::ultimosMeses($mesAtual) as $competencia) {
            $servicos->cobranca()->lancar(['competencia' => $competencia->texto()]);
        }

        $baixas = 0;

        foreach ($socios as $pessoaId => $dados) {
            $baixas = self::pagar($servicos, $pessoaId, $dados, $hoje, $baixas);

            if ($dados['paga'] === DadosDeAmostra::DESLIGADO) {
                $servicos->adesao()->desligar($pessoaId);
            }
        }

        return true;
    }

    /**
     * Dá baixa em tudo o que já venceu, menos nas últimas parcelas de quem
     * deve. A baixa vai com a data do vencimento e alterna a forma.
     *
     * @param array<string, mixed> $dados
     * @return int quantas baixas já foram feitas (para alternar a forma)
     */
    private static function pagar(Servicos $servicos, int $pessoaId, array $dados, string $hoje, int $baixas): int
    {
        $emDia = $dados['paga'] === DadosDeAmostra::EM_DIA;

        // Quem está em dia paga inclusive a que vence hoje. Quem deve só é
        // considerado nas que já venceram (antes de hoje), para que as
        // parcelas deixadas sem pagar sejam mesmo parcelas em atraso.
        // daPessoa devolve da mais nova para a mais antiga: as primeiras da
        // lista são justamente as últimas que venceram.
        $jaVenceram = array_values(array_filter(
            $servicos->cobranca()->daPessoa($pessoaId),
            static fn ($cobranca): bool => $emDia
                ? $cobranca->mensalidade()->vencimento() <= $hoje
                : $cobranca->mensalidade()->vencimento() < $hoje,
        ));

        $semPagar = $emDia ? 0 : (int) $dados['parcelas'];

        foreach (array_slice($jaVenceram, $semPagar) as $cobranca) {
            $servicos->cobranca()->baixar((int) $cobranca->mensalidade()->id(), [
                'paga_em' => $cobranca->mensalidade()->vencimento(),
                'forma' => Mensalidade::FORMAS[$baixas % count(Mensalidade::FORMAS)],
            ]);
            $baixas++;
        }

        return $baixas;
    }

    /**
     * @return list<Competencia> do mais antigo para o atual
     */
    private static function ultimosMeses(Competencia $mesAtual): array
    {
        $meses = [];

        for ($atras = self::MESES_DE_HISTORICO - 1; $atras >= 0; $atras--) {
            $meses[] = self::mesesAtras($mesAtual, $atras);
        }

        return $meses;
    }

    private static function mesesAtras(Competencia $competencia, int $quantos): Competencia
    {
        for ($indice = 0; $indice < $quantos; $indice++) {
            $competencia = $competencia->anterior();
        }

        return $competencia;
    }

    /** Acrescenta os dois dígitos verificadores a uma base de nove dígitos. */
    private static function cpfCompleto(string $base): string
    {
        $primeiro = self::digitoVerificador($base);

        return $base . $primeiro . self::digitoVerificador($base . $primeiro);
    }

    private static function digitoVerificador(string $digitos): int
    {
        $soma = 0;
        $peso = strlen($digitos) + 1;

        for ($indice = 0; $indice < strlen($digitos); $indice++) {
            $soma += (int) $digitos[$indice] * ($peso - $indice);
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }
}
