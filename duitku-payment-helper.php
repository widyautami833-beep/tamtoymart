<?php
/**
 * Helper konfirmasi pembayaran Duitku API V2 untuk TamtoyMart.
 * Simpan di folder pelanggan/ bersama callback dan return.
 */

function tmDuitkuGetConfig(): array
{
    $path = __DIR__ . '/../config/duitku.php';
    if (!is_file($path)) {
        throw new RuntimeException('File config/duitku.php tidak ditemukan.');
    }
    $config = require $path;
    if (!is_array($config)) {
        throw new RuntimeException('Konfigurasi Duitku tidak valid.');
    }
    foreach (['merchant_code', 'api_key'] as $key) {
        if (empty($config[$key])) {
            throw new RuntimeException('Konfigurasi Duitku ' . $key . ' belum diisi.');
        }
    }
    return $config;
}

function tmDuitkuGetPdo(): PDO
{
    return new PDO(
        'mysql:host=localhost;dbname=db_toko_pulih;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

/**
 * Tandai transaksi lunas secara idempoten dan kurangi stok satu kali.
 * Amount wajib sama dengan total_belanja pada database.
 */
function tmDuitkuMarkPaid(PDO $pdo, string $merchantOrderId, string $amount, string $reference = ''): bool
{
    if ($merchantOrderId === '' || !is_numeric($amount)) {
        throw new RuntimeException('Data transaksi dari Duitku tidak lengkap.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "SELECT id_transaksi, total_belanja, status_pesanan, duitku_reference
             FROM tbl_transaksi
             WHERE duitku_order_id = ?
             LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$merchantOrderId]);
        $trx = $stmt->fetch();
        if (!$trx) {
            throw new RuntimeException('Order ID tidak ditemukan di TamtoyMart.');
        }

        $jumlahCallback = (int) round((float) $amount);
        $jumlahDatabase = (int) round((float) $trx['total_belanja']);
        if ($jumlahCallback !== $jumlahDatabase) {
            throw new RuntimeException('Nominal callback tidak cocok dengan total transaksi.');
        }

        // Callback dapat dikirim ulang oleh Duitku. Jangan kurangi stok dua kali.
        if ($trx['status_pesanan'] === 'Lunas') {
            if ($reference !== '' && empty($trx['duitku_reference'])) {
                $updRef = $pdo->prepare('UPDATE tbl_transaksi SET duitku_reference = ? WHERE id_transaksi = ?');
                $updRef->execute([$reference, $trx['id_transaksi']]);
            }
            $pdo->commit();
            return true;
        }

        $stmtDetail = $pdo->prepare(
            'SELECT id_produk, jumlah FROM tbl_detail_transaksi WHERE id_transaksi = ?'
        );
        $stmtDetail->execute([(int) $trx['id_transaksi']]);
        $details = $stmtDetail->fetchAll();

        // Pastikan stok tersedia sebelum status diubah menjadi Lunas.
        $stmtProduk = $pdo->prepare('SELECT stok FROM tbl_produk WHERE id_produk = ? FOR UPDATE');
        foreach ($details as $detail) {
            if (empty($detail['id_produk'])) {
                continue;
            }
            $stmtProduk->execute([(int) $detail['id_produk']]);
            $stok = $stmtProduk->fetchColumn();
            if ($stok === false || (int) $stok < (int) $detail['jumlah']) {
                throw new RuntimeException('Stok produk tidak mencukupi saat konfirmasi pembayaran. Periksa transaksi ini.');
            }
        }

        $stmtKurangi = $pdo->prepare(
            'UPDATE tbl_produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?'
        );
        foreach ($details as $detail) {
            if (empty($detail['id_produk'])) {
                continue;
            }
            $qty = (int) $detail['jumlah'];
            $stmtKurangi->execute([$qty, (int) $detail['id_produk'], $qty]);
            if ($stmtKurangi->rowCount() !== 1) {
                throw new RuntimeException('Stok produk gagal diperbarui.');
            }
        }

        $sql = "UPDATE tbl_transaksi
                SET status_pesanan = 'Lunas'";
        $params = [];
        if ($reference !== '') {
            $sql .= ', duitku_reference = ?';
            $params[] = $reference;
        }
        $sql .= " WHERE id_transaksi = ? AND status_pesanan <> 'Lunas'";
        $params[] = (int) $trx['id_transaksi'];
        $upd = $pdo->prepare($sql);
        $upd->execute($params);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
