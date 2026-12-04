<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    'initial_admin_password' => env('INITIAL_ADMIN_PASSWORD'),

    'bulk_export_excel_limit' => (int) env('BULK_EXPORT_EXCEL_LIMIT', 250),

    'bulk_export_pdf_limit' => (int) env('BULK_EXPORT_PDF_LIMIT', 100),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'Asia/Jakarta',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'key_fingerprint' => env('APP_KEY_FINGERPRINT'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'import_max_rows' => (int) env('IMPORT_MAX_ROWS', 10000),

    /*
    |--------------------------------------------------------------------------
    | Binary eksternal (Python dan Microsoft Office desktop)
    |--------------------------------------------------------------------------
    |
    | Dibaca lewat config (bukan env() runtime) supaya tetap benar setelah
    | `config:cache`, dan supaya web request maupun queue worker memakai
    | binary yang sama persis untuk konversi Excel ke PDF.
    |
    */

    'python_bin' => (string) env('PYTHON_BIN', 'python'),

    // Engine konversi Excel->PDF. Production MARS memakai Microsoft Excel desktop.
    'pdf_engine' => (string) env('PDF_ENGINE', 'excel'),

    // Nama printer yang dipaksa saat export PDF. Kosong = pakai printer default
    // sistem, sama seperti export manual Excel (pagination mengikuti driver).
    'pdf_printer' => (string) env('MARS_PDF_PRINTER', ''),

    // 1 = koreksi margin otomatis bila kolom terpotong printer.
    // 0 = pertahankan PageSetup Excel apa adanya agar identik dengan Excel.
    'pdf_fit_width' => (string) env('MARS_PDF_FIT_WIDTH', '0'),

    // Jumlah file per instance Excel pada export massal. Instance didaur ulang
    // agar memory Excel tidak menumpuk selama proses panjang.
    'pdf_batch_chunk' => (string) env('MARS_PDF_BATCH_CHUNK', '15'),

    // Jumlah proses Excel paralel untuk bulk PDF ('auto' = min(3, max(1, CPU - 1))).
    'pdf_workers' => (string) env('MARS_PDF_WORKERS', 'auto'),

    // Batas waktu (detik) sekali konversi Office sebelum watchdog menghentikan
    // Excel/Word yang menggantung.
    'pdf_timeout' => (string) env('MARS_PDF_TIMEOUT', '180'),

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
