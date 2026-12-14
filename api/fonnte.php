<?php
$configFile = __DIR__ . '/../config/fonnte_config.php';
if (file_exists($configFile)) {
    require_once $configFile;
} else {
    define('FONNTE_TOKEN', '');
    define('ADMIN_WHATSAPP', '');
    define('FONNTE_ENDPOINT', 'https://api.fonnte.com/send');
    define('FONNTE_TEST_MODE', true);
}

/**
 * Normalisasi nomor HP ke format internasional 628xxx
 */
function formatNomorWa(string $nomor): string {
    $clean = preg_replace('/[^0-9]/', '', $nomor);
    if (str_starts_with($clean, '0')) {
        $clean = '62' . substr($clean, 1);
    } elseif (str_starts_with($clean, '8')) {
        $clean = '62' . $clean;
    }
    return $clean;
}

/**
 * Mengecek apakah token Fonnte sudah dikonfigurasi secara valid
 */
function isFonnteConfigured(): bool {
    if (defined('FONNTE_TEST_MODE') && FONNTE_TEST_MODE === true) {
        return false;
    }
    $token = defined('FONNTE_TOKEN') ? trim((string)FONNTE_TOKEN) : '';
    if ($token === '' || $token === 'MASUKKAN_TOKEN_FONNTE_ANDA_DI_SINI') {
        return false;
    }
    return true;
}

/**
 * Fungsi Reusable Pengiriman Pesan WhatsApp melalui Fonnte API (PHP cURL)
 * Mengembalikan array terstruktur: ['success' => bool, 'mode' => 'live'|'test', 'target' => string, 'detail' => string]
 */
function kirimWhatsApp(string $targetNomor, string $pesan): array {
    $target = formatNomorWa($targetNomor);

    if ($target === '' || strlen($target) < 9) {
        return [
            'success' => false,
            'mode'    => isFonnteConfigured() ? 'live' : 'test',
            'target'  => $targetNomor,
            'detail'  => "Nomor tujuan WhatsApp tidak valid ({$targetNomor})."
        ];
    }

    // Jika Fonnte belum dikonfigurasi, jalankan Mode Pengujian agar aplikasi tetap berjalan normal
    // tanpa menganggap pesan terkirim ke jaringan WhatsApp sungguhan.
    if (!isFonnteConfigured()) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logEntry = "[" . date('Y-m-d H:i:s') . "] [MODE PENGUJIAN - SIMULASI] Tujuan: {$target}
Pesan:
{$pesan}
" . str_repeat('-', 50) . "
";
        @file_put_contents($logDir . '/wa_test.log', $logEntry, FILE_APPEND);

        return [
            'success' => false,
            'mode'    => 'test',
            'target'  => $target,
            'detail'  => "Mode Pengujian Aktif (Token Fonnte belum diatur di config/fonnte_config.php). Pesan ke {$target} disimulasikan & dicatat di logs/wa_test.log (tidak dikirim ke WA sungguhan)."
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'success' => false,
            'mode'    => 'live',
            'target'  => $target,
            'detail'  => 'Ekstensi PHP cURL tidak aktif di XAMPP. Aktifkan extension=curl pada php.ini.'
        ];
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => FONNTE_ENDPOINT,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_POSTFIELDS     => [
            'target'      => $target,
            'message'     => $pesan,
            'countryCode' => '62',
        ],
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . FONNTE_TOKEN
        ],
    ]);

    $response = curl_exec($curl);
    $curlErr  = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($curlErr) {
        return [
            'success' => false,
            'mode'    => 'live',
            'target'  => $target,
            'detail'  => "Gagal terhubung ke Fonnte API (cURL Error): {$curlErr}"
        ];
    }

    $decoded = json_decode((string)$response, true);

    // Fonnte mengembalikan JSON dengan key 'status' => true jika berhasil
    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded) && !empty($decoded['status'])) {
        $reason = $decoded['detail'] ?? ($decoded['reason'] ?? 'Pesan berhasil diproses oleh Fonnte.');
        return [
            'success' => true,
            'mode'    => 'live',
            'target'  => $target,
            'detail'  => "WhatsApp terkirim ke {$target} ({$reason})."
        ];
    }

    $apiReason = is_array($decoded)
        ? ($decoded['reason'] ?? ($decoded['detail'] ?? 'Token tidak valid atau perangkat belum terhubung.'))
        : "HTTP {$httpCode}";

    return [
        'success' => false,
        'mode'    => 'live',
        'target'  => $target,
        'detail'  => "Gagal mengirim WhatsApp ke {$target}: {$apiReason}"
    ];
}

/**
 * Helper untuk merangkum status pengiriman WA menjadi teks informasi yang jelas bagi pengguna
 */
function formatRingkasanWa(array $hasilWa, string $labelPenerima = ''): string {
    $prefix = $labelPenerima !== '' ? "[{$labelPenerima}] " : '';
    if ($hasilWa['success']) {
        return $prefix . "BERHASIL: " . $hasilWa['detail'];
    }
    if ($hasilWa['mode'] === 'test') {
        return $prefix . "BELUM TERKIRIM (MODE PENGUJIAN): " . $hasilWa['detail'];
    }
    return $prefix . "GAGAL TERKIRIM: " . $hasilWa['detail'];
}
