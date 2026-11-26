<?php
/** Callback resmi Duitku API V2. Simpan di folder pelanggan/. */
require_once __DIR__ . '/duitku-payment-helper.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('METHOD NOT ALLOWED');
    }

    $config = tmDuitkuGetConfig();
    $merchantCode = trim((string)($config['merchant_code'] ?? ''));
    $apiKey = trim((string)($config['api_key'] ?? ''));

    $callbackMerchant = trim((string)($_POST['merchantCode'] ?? ''));
    $amount = trim((string)($_POST['amount'] ?? ''));
    $orderId = trim((string)($_POST['merchantOrderId'] ?? ''));
    $resultCode = trim((string)($_POST['resultCode'] ?? ''));
    $signature = strtolower(trim((string)($_POST['signature'] ?? '')));
    $reference = trim((string)($_POST['reference'] ?? ''));

    if ($callbackMerchant === '' || $amount === '' || $orderId === '' || $signature === '') {
        http_response_code(400);
        exit('INVALID CALLBACK DATA');
    }
    if (!hash_equals($merchantCode, $callbackMerchant)) {
        http_response_code(403);
        exit('INVALID MERCHANT');
    }

    // Rumus callback API Duitku: HMAC_SHA256(merchantCode + amount + merchantOrderId, apiKey).
    $expected = hash_hmac('sha256', $callbackMerchant . $amount . $orderId, $apiKey);
    if (!hash_equals($expected, $signature)) {
        http_response_code(403);
        exit('INVALID SIGNATURE');
    }

    if ($resultCode === '00') {
        $pdo = tmDuitkuGetPdo();
        tmDuitkuMarkPaid($pdo, $orderId, $amount, $reference);
        http_response_code(200);
        exit('SUCCESS');
    }

    // Kode 01 adalah pembayaran gagal menurut spesifikasi callback Duitku.
    if ($resultCode === '01') {
        $pdo = tmDuitkuGetPdo();
        $stmt = $pdo->prepare(
            "UPDATE tbl_transaksi
             SET status_pesanan = 'Gagal'
             WHERE duitku_order_id = ? AND status_pesanan = 'Menunggu Pembayaran'"
        );
        $stmt->execute([$orderId]);
        http_response_code(200);
        exit('SUCCESS');
    }

    // Status lain tidak dianggap lunas. Callback valid tetap direspons agar tidak diproses sebagai pembayaran sukses.
    http_response_code(200);
    exit('SUCCESS');
} catch (Throwable $e) {
    error_log('[TamtoyMart Duitku Callback] ' . $e->getMessage());
    http_response_code(500);
    exit('CALLBACK PROCESSING ERROR');
}
