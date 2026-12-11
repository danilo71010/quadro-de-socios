<?php

declare(strict_types=1);

namespace App\Tempo;

/**
 * De onde os serviços tiram o dia de hoje.
 * "Atrasado" depende da data; pedindo o dia a esta interface, e não a date(),
 * a regra pode ser testada com um dia escolhido.
 */
interface Calendario
{
    /** O dia de hoje no formato AAAA-MM-DD. */
    public function hoje(): string;
}
