<?php
/**
 * Salin file ini menjadi config/fonnte_config.php dan isi token asli Anda.
 * File config/fonnte_config.php otomatis diabaikan oleh .gitignore.
 */
define('FONNTE_TOKEN', 'MASUKKAN_TOKEN_FONNTE_ANDA_DI_SINI');
define('ADMIN_WHATSAPP', '6281234567890'); // Format internasional tanpa tanda + (contoh: 62812xxxx)
define('FONNTE_ENDPOINT', 'https://api.fonnte.com/send');

// Set true untuk memaksa mode simulasi pengujian tanpa mengirim ke server Fonnte
define('FONNTE_TEST_MODE', false);
