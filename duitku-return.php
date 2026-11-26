<?php
/** Return pelanggan setelah kembali dari halaman/aplikasi pembayaran Duitku. */
require_once __DIR__ . '/../auth.php';
wajibRole('pelanggan');
require_once __DIR__ . '/duitku-payment-helper.php';

try {
    $config = tmDuitkuGetConfig();
    $pdo = tmDuitkuGetPdo();

    $idUser = (int)($_SESSION['user_id'] ?? 0);
    $stmtUser = $pdo->prepare(
        "SELECT id_pelanggan FROM users WHERE id = ? AND role = 'pelanggan' LIMIT 1"
    );
    $stmtUser->execute([$idUser]);
    $idPelanggan = (int)$stmtUser->fetchColumn();
    if ($idPelanggan <= 0) {
        http_response_code(403);
        exit('Akun pelanggan tidak valid.');
    }

    $idTransaksi = (int)($_GET['id'] ?? 0);
    $stmtTrx = $pdo->prepare(
        'SELECT id_transaksi, total_belanja, status_pesanan, duitku_order_id, duitku_reference
         FROM tbl_transaksi WHERE id_transaksi = ? AND id_pelanggan = ? LIMIT 1'
    );
    $stmtTrx->execute([$idTransaksi, $idPelanggan]);
    $trx = $stmtTrx->fetch();
    if (!$trx) {
        http_response_code(404);
        exit('Transaksi tidak ditemukan.');
    }

    // Cek status langsung ke server Duitku agar tetap dapat sinkron saat callback tidak bisa
    // menjangkau localhost (misalnya pengembangan XAMPP tanpa URL publik).
    if ($trx['status_pesanan'] !== 'Lunas' && !empty($trx['duitku_order_id'])) {
        $merchantCode = trim((string)$config['merchant_code']);
        $apiKey = trim((string)$config['api_key']);
        $sandbox = !empty($config['sandbox']);
        $signature = hash_hmac('sha256', $merchantCode . $trx['duitku_order_id'], $apiKey);
        $payload = [
            'merchantcode' => $merchantCode,
            'merchantOrderId' => (string)$trx['duitku_order_id'],
            'signature' => $signature,
        ];
        $endpoint = $sandbox
            ? 'https://sandbox.duitku.com/webapi/api/merchant/transactionStatus'
            : 'https://passport.duitku.com/webapi/api/merchant/transactionStatus';

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
        ]);
        $body = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body !== false && $httpCode >= 200 && $httpCode < 300) {
            $statusResponse = json_decode($body, true);
            if (is_array($statusResponse)
                && (string)($statusResponse['merchantOrderId'] ?? '') === (string)$trx['duitku_order_id']
                && (string)($statusResponse['statusCode'] ?? '') === '00'
                && isset($statusResponse['amount'])) {
                tmDuitkuMarkPaid(
                    $pdo,
                    (string)$trx['duitku_order_id'],
                    (string)$statusResponse['amount'],
                    (string)($statusResponse['reference'] ?? $trx['duitku_reference'] ?? '')
                );
            }
        } elseif ($body === false) {
            error_log('[TamtoyMart Duitku Return] Status check error: ' . $curlError);
        }
    }

    $stmtFinal = $pdo->prepare(
        'SELECT status_pesanan FROM tbl_transaksi WHERE id_transaksi = ? AND id_pelanggan = ? LIMIT 1'
    );
    $stmtFinal->execute([$idTransaksi, $idPelanggan]);
    $statusFinal = (string)$stmtFinal->fetchColumn();

    if ($statusFinal === 'Lunas') {
        unset($_SESSION['duitku_custom_payment']);
        header('Location: index.php?halaman=struk&id=' . $idTransaksi);
        exit;
    }

    if (in_array($statusFinal, ['Gagal', 'Kedaluwarsa', 'Expired', 'Dibatalkan'], true)) {
        unset($_SESSION['duitku_custom_payment']);
        header('Location: index.php?halaman=riwayat&status=pembayaran_gagal');
        exit;
    }

    // Belum ada konfirmasi sukses dari server Duitku. Jangan menganggap pembayaran lunas.
    header('Location: index.php?halaman=riwayat&status=menunggu_konfirmasi');
    exit;
} catch (Throwable $e) {
    error_log('[TamtoyMart Duitku Return] ' . $e->getMessage());
    header('Location: index.php?halaman=riwayat&status=cek_pembayaran');
    exit;
}
