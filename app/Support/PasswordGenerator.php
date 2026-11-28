<?php

namespace App\Support;

/**
 * Genera contrasenas que cumplen Password::defaults() (H3):
 * mayusculas, minusculas, numeros y simbolos. Los simbolos se limitan a
 * los que no causan problemas al copiarlos en una terminal o formulario.
 */
class PasswordGenerator
{
    private const SETS = [
        'abcdefghijkmnopqrstuvwxyz',
        'ABCDEFGHJKLMNPQRSTUVWXYZ',
        '23456789',
        '#%+-_=@',
    ];

    public static function make(int $length = 16): string
    {
        $chars = [];
        foreach (self::SETS as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }

        $all = implode('', self::SETS);
        while (count($chars) < $length) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Mezcla criptograficamente segura (Fisher-Yates con random_int)
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
