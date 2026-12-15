<?php

namespace App\Services;

class FilenameSanitizer
{
    public static function clean(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/[^A-Za-z0-9 _.-]+/', '-', $name) ?? '';
        $name = str_replace('..', '', $name);
        $name = preg_replace('/-{2,}/', '-', $name) ?? '';
        $name = trim($name, "-. \t");

        return $name !== '' ? $name : 'laporan';
    }
}
