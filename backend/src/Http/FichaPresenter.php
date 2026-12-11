<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Ficha;

/**
 * Converte a ficha no contrato JSON: os campos da pessoa, mais "adesao"
 * (null para quem não é sócio) e "situacao".
 */
final class FichaPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(Ficha $ficha): array
    {
        $adesao = $ficha->adesao();
        $situacao = $ficha->situacao();

        return PessoaPresenter::toArray($ficha->pessoa()) + [
            'adesao' => $adesao === null ? null : [
                'matricula' => $adesao->id(),
                'plano_id' => $adesao->planoId(),
                'plano_nome' => $ficha->plano()?->nome(),
                'valor_centavos' => $ficha->plano()?->valorCentavos(),
                'desde' => $adesao->desde(),
                'dia_vencimento' => $adesao->diaVencimento(),
                'email' => $adesao->email(),
                'desligada_em' => $adesao->desligadaEm(),
            ],
            'situacao' => [
                'codigo' => $situacao->codigo(),
                'parcelas_vencidas' => $situacao->parcelasVencidas(),
                'devido_centavos' => $situacao->devidoCentavos(),
            ],
        ];
    }
}
