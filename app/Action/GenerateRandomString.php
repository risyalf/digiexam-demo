<?php

namespace App\Action;

class GenerateRandomString
{
    public const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    public const NUMBERS = '0123456789';

    public static function execute(int $length = 6, bool $withNumbers = false): string
    {
        $characters = self::LETTERS . ($withNumbers ? self::NUMBERS : '');
        $token = '';
        $maxIndex = strlen($characters) - 1;

        for ($i = 0; $i < $length; $i++) {
            $token .= $characters[random_int(0, $maxIndex)];
        }

        return $token;
    }

    public static function letters(int $length = 6): string
    {
        return self::execute($length, false);
    }

    public static function alphanumeric(int $length = 6): string
    {
        return self::execute($length, true);
    }
}
