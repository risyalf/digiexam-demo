<?php

namespace App\Action;

class GenerateRandomString
{
    public static function execute($length = 6)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $token = '';

        for ($i = 0; $i < $length; $i++) {
            $token .= $characters[random_int(0, strlen($characters))];
        }

        return $token;
    }
}
