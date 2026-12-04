<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default hash driver that will be used to hash
    | passwords for your application. By default, the bcrypt algorithm is
    | used; however, you remain free to modify this option if you wish.
    |
    | Supported: "bcrypt", "argon", "argon2id"
    |
    */

    'driver' => env('HASH_DRIVER', 'bcrypt'),

    /*
    |--------------------------------------------------------------------------
    | Bcrypt Options
    |--------------------------------------------------------------------------
    |
    | Cost 12 (default Laravel) butuh ~280ms per cek di mesin lokal; cost 10
    | ~80ms dan masih memenuhi rekomendasi OWASP (>= 10).
    | Hash lama (cost 12) tetap terverifikasi dan di-rehash otomatis saat login
    | berikutnya (lihat AuthController), sehingga user tidak merasakan perubahan.
    |
    */

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Argon Options
    |--------------------------------------------------------------------------
    */

    'argon' => [
        'memory' => env('ARGON_MEMORY', 65536),
        'time' => env('ARGON_TIME', 4),
        'threads' => env('ARGON_THREADS', 1),
    ],

];
