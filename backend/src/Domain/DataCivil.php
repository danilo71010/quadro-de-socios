<?php

declare(strict_types=1);

namespace App\Domain;

/** Datas no formato AAAA-MM-DD, que é como a API e o banco as guardam. */
final class DataCivil
{
    /** Formato certo e dia que existe: 2026-02-30 não passa. */
    public static function valida(string $texto): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $partes) !== 1) {
            return false;
        }

        return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
    }
}
