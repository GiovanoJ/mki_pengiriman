<?php

namespace App\Support;

class Phone
{
    public static function to62(?string $phone): string
    {
        $d = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if ($d === '') {
            return '';
        }
        if (str_starts_with($d, '62')) {
            return $d;
        }
        if (str_starts_with($d, '0')) {
            return '62' . substr($d, 1);
        }

        return '62' . $d;
    }
}