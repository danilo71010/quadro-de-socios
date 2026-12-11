<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Plano;

/** Converte o plano no contrato JSON da API. */
final class PlanoPresenter
{
    /**
     * @return array{id: int|null, nome: string, valor_centavos: int}
     */
    public static function toArray(Plano $plano): array
    {
        return [
            'id' => $plano->id(),
            'nome' => $plano->nome(),
            'valor_centavos' => $plano->valorCentavos(),
        ];
    }
}
