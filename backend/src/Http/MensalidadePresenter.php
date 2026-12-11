<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Cobranca;

/** Converte a cobrança (mensalidade + de quem + estado) no contrato JSON. */
final class MensalidadePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(Cobranca $cobranca): array
    {
        $mensalidade = $cobranca->mensalidade();

        return [
            'id' => $mensalidade->id(),
            'competencia' => $mensalidade->competencia(),
            'vencimento' => $mensalidade->vencimento(),
            'valor_centavos' => $mensalidade->valorCentavos(),
            'paga_em' => $mensalidade->pagaEm(),
            'forma' => $mensalidade->forma(),
            'estado' => $cobranca->estado(),
            'matricula' => $mensalidade->adesaoId(),
            'pessoa_id' => $cobranca->pessoaId(),
            'pessoa_nome' => $cobranca->pessoaNome(),
        ];
    }
}
