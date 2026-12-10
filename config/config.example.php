<?php
declare(strict_types=1);

/**
 * Template Konfigurasi Produksi / Hosting.
 *
 * Cara pakai saat deploy ke server/hosting:
 * 1. Salin file ini menjadi `config/config.local.php`
 * 2. Isi kredensial database hosting Anda dan ubah APP_ENV menjadi 'production'
 * 3. Jangan commit `config/config.local.php` ke repository Git.
 */
return [
    'APP_ENV' => 'production', // 'local' atau 'production'
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'bkk_pengeluaran_obat',
    'DB_USER' => 'username_db_hosting',
    'DB_PASS' => 'password_db_hosting',
];
