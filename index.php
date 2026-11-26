
<?php
require_once __DIR__ . '/../auth.php';
wajibRole('pelanggan');

/* =====================================================
   1. KONEKSI DATABASE
===================================================== */

$host = 'localhost';
$dbname = 'db_toko_pulih';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal.');
}

/* =====================================================
   2. HELPER
===================================================== */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function redirectHalaman($halaman = 'dashboard')
{
    header("Location: index.php?halaman=" . urlencode($halaman));
    exit;
}

function flash($pesan, $jenis = 'success')
{
    $_SESSION['flash_pelanggan'] = [
        'pesan' => $pesan,
        'jenis' => $jenis
    ];
}

function getFlash()
{
    $data = $_SESSION['flash_pelanggan'] ?? null;
    unset($_SESSION['flash_pelanggan']);
    return $data;
}

/* =====================================================
   3. CSRF TOKEN
===================================================== */

if (empty($_SESSION['csrf_pelanggan'])) {
    $_SESSION['csrf_pelanggan'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_pelanggan'];

/* =====================================================
   4. DATA AKUN PELANGGAN
===================================================== */

$idUser = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.username,
        u.nama,
        u.id_pelanggan,
        p.nama_pelanggan,
        p.kota
    FROM users u
    LEFT JOIN tbl_pelanggan p
        ON u.id_pelanggan = p.id_pelanggan
    WHERE u.id = ?
      AND u.role = 'pelanggan'
    LIMIT 1
");

$stmt->execute([$idUser]);
$akun = $stmt->fetch();

if (!$akun || empty($akun['id_pelanggan'])) {
    die('Data pelanggan belum terhubung dengan akun.');
}

$idPelanggan = (int)$akun['id_pelanggan'];
$namaPelanggan = $akun['nama_pelanggan'] ?: $akun['nama'];
$inisial = strtoupper(substr($namaPelanggan, 0, 1));

/* =====================================================
   5. DETEKSI KOLOM DATABASE
===================================================== */

$kolomTransaksi = $pdo->query("
    SHOW COLUMNS FROM tbl_transaksi
")->fetchAll(PDO::FETCH_COLUMN);

$kolomProduk = $pdo->query("
    SHOW COLUMNS FROM tbl_produk
")->fetchAll(PDO::FETCH_COLUMN);

$kolomTransaksi = array_flip($kolomTransaksi);
$kolomProduk = array_flip($kolomProduk);

/* =====================================================
   6. KERANJANG SESSION
===================================================== */

if (!isset($_SESSION['keranjang_pelanggan'])) {
    $_SESSION['keranjang_pelanggan'] = [];
}

/* =====================================================
   7. PROSES FORM
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_pelanggan'] ?? '',
        $_POST['csrf'] ?? ''
    )) {
        flash('Permintaan tidak valid. Silakan coba kembali.', 'error');
        redirectHalaman('dashboard');
    }

    $aksi = $_POST['aksi'] ?? '';
    $halamanKembaliDefault = in_array($aksi, [
        'update_keranjang',
        'hapus_keranjang',
        'kosongkan_keranjang'
    ], true) ? 'keranjang' : 'produk';
    $halamanKembali = in_array(
        $_POST['halaman_kembali'] ?? '',
        ['checkout', 'produk', 'keranjang'],
        true
    ) ? $_POST['halaman_kembali'] : $halamanKembaliDefault;

    /* TAMBAH KE KERANJANG */

    if ($aksi === 'tambah_keranjang') {

        $idProduk = (int)($_POST['id_produk'] ?? 0);
        $jumlah = (int)($_POST['jumlah'] ?? 1);

        if ($idProduk <= 0 || $jumlah <= 0) {
            flash('Jumlah produk tidak valid.', 'error');
            redirectHalaman($halamanKembali);
        }

        $stmt = $pdo->prepare("
            SELECT id_produk, nama_produk, harga, stok
            FROM tbl_produk
            WHERE id_produk = ?
            LIMIT 1
        ");

        $stmt->execute([$idProduk]);
        $item = $stmt->fetch();

        if (!$item) {
            flash('Produk tidak ditemukan.', 'error');
            redirectHalaman($halamanKembali);
        }

        if ($item['stok'] <= 0) {
            flash('Stok produk sedang habis.', 'error');
            redirectHalaman($halamanKembali);
        }

        $jumlahSekarang = $_SESSION['keranjang_pelanggan'][$idProduk] ?? 0;
        $jumlahBaru = $jumlahSekarang + $jumlah;

        if ($jumlahBaru > (int)$item['stok']) {
            flash('Jumlah melebihi stok yang tersedia.', 'error');
            redirectHalaman($halamanKembali);
        }

        $_SESSION['keranjang_pelanggan'][$idProduk] = $jumlahBaru;

        flash('Produk berhasil ditambahkan ke keranjang.');
        redirectHalaman($halamanKembali);
    }

    /* UPDATE JUMLAH KERANJANG */

    if ($aksi === 'update_keranjang') {

        foreach ($_POST['jumlah'] ?? [] as $id => $jumlah) {

            $id = (int)$id;
            $jumlah = (int)$jumlah;

            if ($id <= 0) {
                continue;
            }

            if ($jumlah <= 0) {
                unset($_SESSION['keranjang_pelanggan'][$id]);
                continue;
            }

            $stmt = $pdo->prepare("
                SELECT stok
                FROM tbl_produk
                WHERE id_produk = ?
            ");

            $stmt->execute([$id]);
            $produkCek = $stmt->fetch();

            if ($produkCek) {
                $_SESSION['keranjang_pelanggan'][$id] =
                    min($jumlah, (int)$produkCek['stok']);
            } else {
                unset($_SESSION['keranjang_pelanggan'][$id]);
            }
        }

        flash('Keranjang berhasil diperbarui.');
        redirectHalaman($halamanKembali);
    }

    /* HAPUS ITEM KERANJANG */

    if ($aksi === 'hapus_keranjang') {

        $idProduk = (int)($_POST['id_produk'] ?? 0);

        unset($_SESSION['keranjang_pelanggan'][$idProduk]);

        flash('Produk dihapus dari keranjang.');
        redirectHalaman($halamanKembali);
    }

    /* KOSONGKAN KERANJANG */

    if ($aksi === 'kosongkan_keranjang') {

        $_SESSION['keranjang_pelanggan'] = [];

        flash('Keranjang berhasil dikosongkan.');
        redirectHalaman($halamanKembali);
    }

    /* =================================================
       CHECKOUT
    ================================================= */

    if ($aksi === 'checkout') {

        $keranjang = $_SESSION['keranjang_pelanggan'];

        if (empty($keranjang)) {
            flash('Keranjang belanja masih kosong.', 'error');
            redirectHalaman('keranjang');
        }

        $metode = $_POST['metode_pembayaran'] ?? '';
        $metodeValid = ['Tunai', 'Duitku'];
        if (!in_array($metode, $metodeValid, true)) {
            flash('Metode pembayaran tidak valid.', 'error');
            redirectHalaman('keranjang');
        }

        $uangDiterima = (float)($_POST['uang_diterima'] ?? 0);
        $emailPembeli = trim($_POST['email_pembeli'] ?? '');
        $teleponPembeli = preg_replace('/[^0-9+]/', '', trim($_POST['telepon_pembeli'] ?? ''));
        $online = $metode !== 'Tunai';
        $paymentMethod = strtoupper(trim($_POST['payment_method_duitku'] ?? 'NQ'));
        $kanalDuitku = [
            'NQ' => 'Nobu QRIS', 'SQ' => 'Nusapay QRIS', 'SP' => 'ShopeePay QRIS',
            'BC' => 'BCA Virtual Account', 'M2' => 'Mandiri Virtual Account',
            'I1' => 'BNI Virtual Account', 'BR' => 'BRI Virtual Account',
            'B1' => 'CIMB Niaga Virtual Account', 'BT' => 'Permata Virtual Account',
            'DA' => 'DANA', 'OV' => 'OVO'
        ];
        if ($online && !isset($kanalDuitku[$paymentMethod])) {
            flash('Silakan pilih kanal pembayaran Duitku yang tersedia.', 'error');
            redirectHalaman('keranjang');
        }

        if ($online) {
            if (!filter_var($emailPembeli, FILTER_VALIDATE_EMAIL)) {
                flash('Masukkan alamat email yang valid untuk pembayaran Duitku.', 'error');
                redirectHalaman('keranjang');
            }
            if (strlen(preg_replace('/\D/', '', $teleponPembeli)) < 9) {
                flash('Masukkan nomor HP yang valid untuk pembayaran Duitku.', 'error');
                redirectHalaman('keranjang');
            }
        }

        try {
            $pdo->beginTransaction();
            $detailBelanja = [];
            $totalBelanja = 0;

            foreach ($keranjang as $idProduk => $jumlah) {
                $idProduk = (int)$idProduk;
                $jumlah = (int)$jumlah;
                if ($jumlah <= 0) throw new Exception('Jumlah produk tidak valid.');

                $stmt = $pdo->prepare("SELECT id_produk, nama_produk, harga, stok FROM tbl_produk WHERE id_produk = ? FOR UPDATE");
                $stmt->execute([$idProduk]);
                $produkCek = $stmt->fetch();
                if (!$produkCek) throw new Exception('Ada produk yang sudah tidak tersedia.');
                if ((int)$produkCek['stok'] < $jumlah) {
                    throw new Exception('Stok ' . $produkCek['nama_produk'] . ' tidak mencukupi. Stok tersedia: ' . $produkCek['stok']);
                }

                // Duitku mengharuskan paymentAmount sama persis dengan
                // jumlah seluruh (price x quantity) pada itemDetails.
                // Harga item Duitku berupa integer, jadi bulatkan harga satuan
                // SEBELUM menghitung total dan menyimpan detail transaksi online.
                $hargaSatuan = $online
                    ? (int)round((float)$produkCek['harga'])
                    : (float)$produkCek['harga'];

                if ($online && $hargaSatuan <= 0) {
                    throw new Exception('Harga produk tidak valid untuk pembayaran Duitku.');
                }

                $subtotal = $hargaSatuan * $jumlah;
                $totalBelanja += $subtotal;
                $detailBelanja[] = [
                    'id_produk' => $idProduk,
                    'nama_produk' => $produkCek['nama_produk'],
                    'jumlah' => $jumlah,
                    'harga' => $hargaSatuan,
                    'subtotal' => $subtotal
                ];
            }

            // Duitku Sandbox mensyaratkan nominal pembayaran minimal Rp10.000.
            // Validasi dilakukan sebelum transaksi lokal dibuat agar tidak meninggalkan
            // transaksi Menunggu Pembayaran ketika gateway pasti menolak nominalnya.
            if ($online && $totalBelanja < 10000) {
                throw new Exception('Minimal pembayaran online melalui Duitku adalah Rp10.000. Tambahkan produk ke keranjang atau gunakan pembayaran Tunai.');
            }

            if (!$online && $uangDiterima < $totalBelanja) {
                throw new Exception('Uang yang dibayarkan belum mencukupi.');
            }

            $kembalian = $online ? 0 : $uangDiterima - $totalBelanja;
            $statusAwal = $online ? 'Menunggu Pembayaran' : 'Lunas';
            $orderId = 'TM-' . date('YmdHis') . '-' . $idPelanggan . '-' . bin2hex(random_bytes(3));

            $kolomInsert = ['tanggal', 'id_pelanggan', 'total_belanja'];
            $nilaiInsert = [date('Y-m-d'), $idPelanggan, $totalBelanja];
            $tambahan = [
                'metode_pembayaran' => $metode,
                'uang_diterima' => $online ? 0 : $uangDiterima,
                'kembalian' => $kembalian,
                'status_pesanan' => $statusAwal,
                'duitku_order_id' => $online ? $orderId : null
            ];
            foreach ($tambahan as $kolom => $nilai) {
                if (isset($kolomTransaksi[$kolom])) {
                    $kolomInsert[] = $kolom;
                    $nilaiInsert[] = $nilai;
                }
            }

            $sqlInsert = 'INSERT INTO tbl_transaksi (' . implode(', ', $kolomInsert) . ') VALUES (' . implode(', ', array_fill(0, count($nilaiInsert), '?')) . ')';
            $stmt = $pdo->prepare($sqlInsert);
            $stmt->execute($nilaiInsert);
            $idTransaksi = (int)$pdo->lastInsertId();

            $stmtDetail = $pdo->prepare("INSERT INTO tbl_detail_transaksi (id_transaksi, id_produk, nama_produk, jumlah, harga) VALUES (?, ?, ?, ?, ?)");
            foreach ($detailBelanja as $detail) {
                $stmtDetail->execute([$idTransaksi, $detail['id_produk'], $detail['nama_produk'], $detail['jumlah'], $detail['harga']]);
            }

            // Pembelian tunai langsung lunas sehingga stok langsung dikurangi.
            // Pembelian Duitku baru mengurangi stok setelah callback pembayaran sukses.
            if (!$online) {
                $stmtStok = $pdo->prepare("UPDATE tbl_produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?");
                foreach ($detailBelanja as $detail) {
                    $stmtStok->execute([$detail['jumlah'], $detail['id_produk'], $detail['jumlah']]);
                    if ($stmtStok->rowCount() !== 1) throw new Exception('Gagal memperbarui stok produk.');
                }
            }

            $pdo->commit();

            if (!$online) {
                $_SESSION['keranjang_pelanggan'] = [];
                flash('Pembelian tunai berhasil dicatat.');
                header('Location: index.php?halaman=struk&id=' . $idTransaksi);
                exit;
            }

            // Buat invoice Duitku setelah transaksi lokal tersimpan.
            $configPath = __DIR__ . '/../config/duitku.php';
            if (!is_file($configPath)) throw new Exception('File config/duitku.php belum tersedia.');
            $duitku = require $configPath;
            $merchantCode = trim($duitku['merchant_code'] ?? '');
            $apiKey = trim($duitku['api_key'] ?? '');
            $baseUrl = rtrim(trim($duitku['base_url'] ?? ''), '/');
            $sandbox = !empty($duitku['sandbox']);
            if ($merchantCode === '' || $apiKey === '' || $baseUrl === '') {
                throw new Exception('Lengkapi merchant_code, api_key, dan base_url pada config/duitku.php.');
            }
            if (!function_exists('curl_init')) throw new Exception('Ekstensi cURL PHP belum aktif di XAMPP.');

            // Format rincian Duitku dibuat sebagai subtotal per baris.
            // Setiap item dikirim dengan quantity = 1 agar jumlah seluruh
            // nilai price selalu identik dengan paymentAmount, termasuk saat
            // pembeli membeli lebih dari satu unit produk yang sama.
            $paymentAmount = 0;
            $itemDetails = [];

            foreach ($detailBelanja as $detail) {
                $hargaSatuan = (int)$detail['harga'];
                $jumlahItem = (int)$detail['jumlah'];
                $subtotalItem = $hargaSatuan * $jumlahItem;

                if ($hargaSatuan <= 0 || $jumlahItem <= 0 || $subtotalItem <= 0) {
                    throw new Exception('Harga atau jumlah produk tidak valid untuk Duitku.');
                }

                $namaItemDuitku = (string)$detail['nama_produk'];
                if ($jumlahItem > 1) {
                    $namaItemDuitku .= ' (' . $jumlahItem . ' pcs)';
                }

                $itemDetails[] = [
                    'name' => mb_substr($namaItemDuitku, 0, 50),
                    'price' => $subtotalItem,
                    'quantity' => 1
                ];

                $paymentAmount += $subtotalItem;
            }

            if ($paymentAmount < 10000) {
                throw new Exception('Minimal pembayaran online melalui Duitku adalah Rp10.000.');
            }

            if ($paymentAmount !== (int)$totalBelanja || array_sum(array_column($itemDetails, 'price')) !== $paymentAmount) {
                throw new Exception('Total pembayaran tidak sama dengan rincian produk. Silakan ulangi checkout.');
            }

            // Duitku API V2 menggunakan HMAC-SHA256:
            // merchantCode + merchantOrderId + paymentAmount.
            $signature = hash_hmac('sha256', $merchantCode . $orderId . $paymentAmount, $apiKey);
            $alamatPelanggan = [
                'firstName' => mb_substr($namaPelanggan, 0, 50),
                'lastName' => '',
                'address' => 'Pelanggan TamtoyMart',
                'city' => $akun['kota'] ?: 'Indonesia',
                'postalCode' => '00000',
                'phone' => $teleponPembeli,
                'countryCode' => 'ID'
            ];
            $payload = [
                'merchantCode' => $merchantCode,
                'paymentAmount' => $paymentAmount,
                'paymentMethod' => $paymentMethod,
                'merchantOrderId' => $orderId,
                'productDetails' => 'Pembelian TamtoyMart #' . $idTransaksi,
                'email' => $emailPembeli,
                'phoneNumber' => $teleponPembeli,
                'customerVaName' => mb_substr($namaPelanggan, 0, 20),
                'itemDetails' => $itemDetails,
                'customerDetail' => [
                    'firstName' => mb_substr($namaPelanggan, 0, 50),
                    'lastName' => '',
                    'email' => $emailPembeli,
                    'phoneNumber' => $teleponPembeli,
                    'billingAddress' => $alamatPelanggan,
                    'shippingAddress' => $alamatPelanggan
                ],
                'callbackUrl' => $baseUrl . '/pelanggan/duitku-callback.php',
                'returnUrl' => $baseUrl . '/pelanggan/duitku-return.php?id=' . $idTransaksi,
                'signature' => $signature,
                'expiryPeriod' => 60
            ];

            $endpoint = $sandbox
                ? 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry'
                : 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry';
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 25
            ]);
            $responseBody = curl_exec($ch);
            $curlError = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($responseBody === false) {
                throw new Exception('Tidak dapat menghubungi Duitku: ' . $curlError);
            }
            $response = json_decode($responseBody, true);
            if ($httpCode < 200 || $httpCode >= 300 || !is_array($response)
                || ($response['statusCode'] ?? '') !== '00' || empty($response['reference'])) {
                $pesanGateway = $response['statusMessage'] ?? ('HTTP ' . $httpCode . ' - ' . substr($responseBody, 0, 300));
                throw new Exception('Duitku gagal membuat tagihan: ' . $pesanGateway);
            }

            $stmt = $pdo->prepare("UPDATE tbl_transaksi SET duitku_reference = ? WHERE id_transaksi = ? AND id_pelanggan = ?");
            $stmt->execute([$response['reference'], $idTransaksi, $idPelanggan]);

            // Detail pembayaran disimpan sementara di session; email/HP tidak masuk database.
            $_SESSION['duitku_custom_payment'] = [
                'id_pelanggan' => $idPelanggan,
                'id_transaksi' => $idTransaksi,
                'order_id' => $orderId,
                'reference' => (string)$response['reference'],
                'amount' => $paymentAmount,
                'payment_method' => $paymentMethod,
                'payment_name' => $kanalDuitku[$paymentMethod],
                'va_number' => (string)($response['vaNumber'] ?? ''),
                'qr_string' => (string)($response['qrString'] ?? ''),
                'app_url' => (string)($response['appUrl'] ?? $response['AppUrl'] ?? ''),
                'payment_url' => (string)($response['paymentUrl'] ?? ''),
                'created_at' => time()
            ];
            $_SESSION['keranjang_pelanggan'] = [];
            flash('Tagihan berhasil dibuat. Selesaikan pembayaran pada panel pembayaran TamtoyMart.');
            header('Location: index.php?halaman=keranjang#pembayaranTamtoy');
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (isset($idTransaksi) && $idTransaksi > 0 && isset($online) && $online) {
                try {
                    $stmt = $pdo->prepare("UPDATE tbl_transaksi SET status_pesanan = 'Gagal' WHERE id_transaksi = ? AND id_pelanggan = ? AND status_pesanan = 'Menunggu Pembayaran'");
                    $stmt->execute([$idTransaksi, $idPelanggan]);
                } catch (Throwable $ignored) {}
            }
            flash($e->getMessage(), 'error');
            redirectHalaman('keranjang');
        }
    }
}

/* =====================================================
   8. HALAMAN AKTIF
===================================================== */

$halaman = $_GET['halaman'] ?? 'dashboard';

$halamanValid = [
    'dashboard',
    'produk',
    'keranjang',
    'checkout',
    'riwayat',
    'profil',
    'struk'
];

if (!in_array($halaman, $halamanValid, true)) {
    $halaman = 'dashboard';
}

$pesanFlash = getFlash();

/* =====================================================
   9. STATISTIK
===================================================== */

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_belanja), 0) AS total_belanja
    FROM tbl_transaksi
    WHERE id_pelanggan = ?
      AND status_pesanan = 'Lunas'
");

$stmt->execute([$idPelanggan]);
$statistik = $stmt->fetch();

$totalTransaksi = (int)$statistik['total_transaksi'];
$totalBelanja = (float)$statistik['total_belanja'];

/* =====================================================
   10. RIWAYAT TRANSAKSI
===================================================== */

$stmt = $pdo->prepare("
    SELECT *
    FROM tbl_transaksi
    WHERE id_pelanggan = ?
    ORDER BY tanggal DESC, id_transaksi DESC
");

$stmt->execute([$idPelanggan]);
$transaksi = $stmt->fetchAll();

/* =====================================================
   11. DATA PRODUK
===================================================== */

$stmt = $pdo->query("
    SELECT
        p.*,
        k.nama_kategori
    FROM tbl_produk p
    LEFT JOIN tbl_kategori k
        ON p.id_kategori = k.id_kategori
    ORDER BY p.id_produk DESC
");

$produk = $stmt->fetchAll();

/* =====================================================
   12. DATA KERANJANG
===================================================== */

$keranjang = [];
$totalKeranjang = 0;
$totalItem = 0;

foreach ($_SESSION['keranjang_pelanggan'] as $id => $jumlah) {

    $stmt = $pdo->prepare("
        SELECT
            p.*,
            k.nama_kategori
        FROM tbl_produk p
        LEFT JOIN tbl_kategori k
            ON p.id_kategori = k.id_kategori
        WHERE p.id_produk = ?
    ");

    $stmt->execute([(int)$id]);
    $item = $stmt->fetch();

    if (!$item) {
        unset($_SESSION['keranjang_pelanggan'][$id]);
        continue;
    }

    $item['jumlah_beli'] = (int)$jumlah;
    $item['subtotal'] = (float)$item['harga'] * (int)$jumlah;

    $keranjang[] = $item;
    $totalKeranjang += $item['subtotal'];
    $totalItem += (int)$jumlah;
}

/* =====================================================
   13. DETAIL STRUK
===================================================== */

$dataStruk = null;
$detailStruk = [];

if ($halaman === 'struk') {

    $idStruk = (int)($_GET['id'] ?? 0);

    $stmt = $pdo->prepare("
        SELECT *
        FROM tbl_transaksi
        WHERE id_transaksi = ?
          AND id_pelanggan = ?
        LIMIT 1
    ");

    $stmt->execute([$idStruk, $idPelanggan]);
    $dataStruk = $stmt->fetch();

    if ($dataStruk) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM tbl_detail_transaksi
            WHERE id_transaksi = ?
        ");

        $stmt->execute([$idStruk]);
        $detailStruk = $stmt->fetchAll();

    } else {

        flash('Transaksi tidak ditemukan.', 'error');
        redirectHalaman('riwayat');
    }
}

/* =====================================================
   14. HELPER MENU
===================================================== */

function menuAktif($nama, $halaman)
{
    return $nama === $halaman ? 'active' : '';
}

$duitkuPaymentView = $_SESSION['duitku_custom_payment'] ?? null;
if (is_array($duitkuPaymentView) && (int)($duitkuPaymentView['id_pelanggan'] ?? 0) !== $idPelanggan) {
    $duitkuPaymentView = null;
}

/*
 * Jangan tampilkan panel pembayaran jika transaksi sudah Lunas.
 * Status dibaca dari database, bukan dari callback JavaScript/browser.
 * Setelah lunas, hapus data panel dari session dan arahkan ke struk.
 */
if (is_array($duitkuPaymentView) && (int)($duitkuPaymentView['id_transaksi'] ?? 0) > 0) {
    $idTransaksiPanel = (int)$duitkuPaymentView['id_transaksi'];
    $stmtStatusPanel = $pdo->prepare("SELECT status_pesanan FROM tbl_transaksi WHERE id_transaksi = ? AND id_pelanggan = ? LIMIT 1");
    $stmtStatusPanel->execute([$idTransaksiPanel, $idPelanggan]);
    $statusPanel = $stmtStatusPanel->fetchColumn();

    if ($statusPanel === 'Lunas') {
        unset($_SESSION['duitku_custom_payment']);
        header('Location: index.php?halaman=struk&id=' . $idTransaksiPanel);
        exit;
    }

    // Transaksi gagal/kedaluwarsa tidak perlu terus menampilkan instruksi bayar.
    if (in_array((string)$statusPanel, ['Gagal', 'Kedaluwarsa', 'Expired', 'Dibatalkan'], true)) {
        unset($_SESSION['duitku_custom_payment']);
        $duitkuPaymentView = null;
    }
}

$duitkuConfigView = [];
$configDuitkuViewPath = __DIR__ . '/../config/duitku.php';
if (is_file($configDuitkuViewPath)) {
    $configSementara = require $configDuitkuViewPath;
    if (is_array($configSementara)) {
        $duitkuConfigView = $configSementara;
    }
}
// Duitku API V2: pembayaran dirender oleh halaman TamtoyMart sendiri.

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>TamtoyMart | Customer Portal</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">


<style>

:root {
    --primary: #3978d7;
    --primary-dark: #2861ba;
    --blue-light: #eaf2ff;
    --background: #f5f8fd;
    --white: #fff;
    --text: #24334b;
    --muted: #8794a9;
    --border: #e8edf5;
    --green: #19a879;
    --red: #dc626d;
    --shadow: 0 5px 20px rgba(40,76,130,.06);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Inter, sans-serif;
    background: var(--background);
    color: var(--text);
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 245px;
    background: white;
    border-right: 1px solid var(--border);
    padding: 28px 18px;
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 10;
    display: flex;
    flex-direction: column;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px;
    margin-bottom: 38px;
}

.brand-icon {
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: var(--primary);
    color: white;
    display: grid;
    place-items: center;
    font-size: 21px;
    font-weight: 800;
}

.brand h2 {
    font-size: 18px;
    font-weight: 800;
}

.brand span {
    font-size: 11px;
    color: var(--muted);
}

.menu-label {
    font-size: 10px;
    color: #a0aabd;
    font-weight: 700;
    letter-spacing: 1.2px;
    padding: 0 12px;
    margin-bottom: 12px;
}

.menu {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 14px;
    border-radius: 10px;
    text-decoration: none;
    color: #77849a;
    font-size: 13px;
    font-weight: 600;
    transition: .2s;
}

.menu a:hover,
.menu a.active {
    background: var(--blue-light);
    color: var(--primary);
}

.menu-icon {
    width: 20px;
    text-align: center;
    font-size: 17px;
}

.cart-count {
    margin-left: auto;
    background: var(--primary);
    color: white;
    font-size: 10px;
    border-radius: 20px;
    padding: 3px 7px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 20px;
}

.sidebar-bottom a {
    display: block;
    padding: 12px;
    text-decoration: none;
    color: var(--red);
    font-size: 13px;
    font-weight: 600;
    border-radius: 10px;
    background: #fff1f2;
}

/* MAIN */

.main {
    margin-left: 245px;
    width: calc(100% - 245px);
    padding: 30px 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.topbar h1 {
    font-size: 23px;
    font-weight: 800;
}

.topbar p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 6px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 11px;
    background: white;
    padding: 9px 15px;
    border-radius: 12px;
    border: 1px solid var(--border);
}

.avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    color: var(--primary);
    background: var(--blue-light);
    font-weight: 800;
}

.user-info strong {
    font-size: 12px;
}

.user-info small {
    display: block;
    font-size: 10px;
    color: var(--muted);
    margin-top: 3px;
}

/* WELCOME */

.welcome {
    background: linear-gradient(120deg, #3978d7, #679be8);
    color: white;
    border-radius: 17px;
    padding: 28px 30px;
    margin-bottom: 23px;
    position: relative;
    overflow: hidden;
}

.welcome small {
    font-size: 11px;
    opacity: .85;
}

.welcome h2 {
    font-size: 23px;
    margin: 10px 0;
}

.welcome p {
    font-size: 12px;
    opacity: .9;
}

/* CARD */

.content-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 16px;
    box-shadow: var(--shadow);
    padding: 24px;
    margin-bottom: 22px;
}

.section-heading {
    margin-bottom: 20px;
}

.section-heading h2 {
    font-size: 16px;
    font-weight: 800;
}

.section-heading p {
    font-size: 11px;
    color: var(--muted);
    margin-top: 6px;
}

/* STATISTIK */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 24px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 15px;
    padding: 21px;
    box-shadow: var(--shadow);
}

.stat-title {
    font-size: 12px;
    color: var(--muted);
    font-weight: 600;
}

.stat-card h2 {
    font-size: 23px;
    margin-top: 13px;
}

.stat-card small {
    font-size: 11px;
    color: var(--muted);
}

/* TABEL */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 620px;
}

th {
    text-align: left;
    padding: 14px 13px;
    background: #f7f9fd;
    color: #8290a5;
    font-size: 10px;
    text-transform: uppercase;
}

td {
    padding: 15px 13px;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
    color: #59677d;
}

.transaction-id {
    color: var(--primary);
    font-weight: 700;
}

.payment {
    display: inline-block;
    padding: 6px 10px;
    background: var(--blue-light);
    color: var(--primary);
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

/* PRODUK */

.search {
    width: 100%;
    max-width: 350px;
    padding: 12px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    font-family: inherit;
    font-size: 12px;
    margin-bottom: 20px;
}

.search:focus,
.input:focus,
select:focus {
    border-color: var(--primary);
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 18px;
}

.product-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    overflow: hidden;
    transition: .2s;
}

.product-card:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow);
}

.product-image {
    height: 165px;
    background: #edf3fc;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a2b7;
    font-size: 11px;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-info {
    padding: 16px;
}

.category {
    display: inline-block;
    padding: 5px 9px;
    background: var(--blue-light);
    color: var(--primary);
    border-radius: 20px;
    font-size: 10px;
}

.product-info h3 {
    font-size: 13px;
    margin: 12px 0 8px;
}

.product-price {
    color: var(--primary);
    font-size: 16px;
    font-weight: 800;
}

.product-stock {
    font-size: 11px;
    color: var(--muted);
    margin-top: 9px;
}

.stock-habis {
    color: var(--red);
}

.btn {
    display: inline-block;
    border: none;
    cursor: pointer;
    border-radius: 8px;
    padding: 10px 14px;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s;
}

.btn-primary {
    background: var(--primary);
    color: white;
}

.btn-primary:hover {
    background: var(--primary-dark);
}

.btn-light {
    background: var(--blue-light);
    color: var(--primary);
}

.btn-danger {
    background: #fff0f1;
    color: var(--red);
}

.btn:disabled {
    opacity: .5;
    cursor: not-allowed;
}

.add-form {
    margin-top: 14px;
    display: flex;
    gap: 8px;
}

.add-form input {
    width: 58px;
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 8px;
    text-align: center;
}

/* FORM */

.input-group {
    margin-bottom: 17px;
}

.input-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.input,
select {
    width: 100%;
    padding: 12px 13px;
    border: 1px solid var(--border);
    border-radius: 9px;
    outline: none;
    font-family: inherit;
    font-size: 12px;
    background: white;
}

.checkout-workspace {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 300px;
    align-items: start;
    gap: 16px;
}

.checkout-catalog,
.checkout-sidebar {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 18px;
    box-shadow: var(--shadow);
}

.checkout-sidebar {
    position: sticky;
    top: 18px;
}

.checkout-search {
    display: grid;
    grid-template-columns: 1fr;
    margin: 15px 0;
}

.checkout-search input {
    width: 100%;
    min-width: 0;
    padding: 11px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    outline: none;
    font: inherit;
    font-size: 12px;
}

.checkout-search input:focus {
    border-color: var(--primary);
}

.checkout-product-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.checkout-product-grid .product-image {
    height: 300px;
    background: #f0f5fc;
}

.checkout-product-grid .product-image img {
    object-fit: contain;
}

.checkout-product-grid .product-info {
    padding: 12px;
}

.checkout-product-grid .product-info h3 {
    min-height: 30px;
    line-height: 1.4;
}

.checkout-product-grid .add-form {
    margin-top: 10px;
}

.checkout-product-grid .add-form .btn {
    flex: 1;
    white-space: nowrap;
}

.checkout-panel-heading {
    margin-bottom: 15px;
}

.checkout-panel-heading h2 {
    font-size: 15px;
    margin-bottom: 5px;
}

.checkout-panel-heading p,
.checkout-cart-count {
    color: var(--muted);
    font-size: 10px;
}

.checkout-cart-list {
    display: grid;
    gap: 9px;
    max-height: 260px;
    overflow-y: auto;
    margin: 13px 0;
}

.checkout-cart-item {
    border: 1px solid var(--border);
    border-radius: 9px;
    padding: 10px;
}

.checkout-cart-item-head,
.checkout-qty-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.checkout-cart-item-name {
    font-size: 11px;
    font-weight: 700;
    line-height: 1.4;
}

.checkout-cart-item-price {
    margin-top: 4px;
    color: var(--muted);
    font-size: 10px;
}

.checkout-qty-row {
    justify-content: flex-start;
    margin-top: 9px;
}

.checkout-qty-row form {
    margin: 0;
}

.checkout-qty-row button {
    width: 26px;
    height: 26px;
    padding: 0;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: #f7f9fc;
    color: var(--text);
    cursor: pointer;
    font-weight: 700;
}

.checkout-qty-row .checkout-subtotal {
    margin-left: auto;
    color: var(--primary);
    font-size: 10px;
    font-weight: 800;
}

.checkout-empty {
    padding: 20px 10px;
    border: 1px dashed #d5dfed;
    border-radius: 9px;
    color: var(--muted);
    text-align: center;
    font-size: 10px;
}

.checkout-total {
    margin: 12px 0;
    padding: 13px;
    border: 1px solid #dceaff;
    border-radius: 10px;
    background: #f0f6ff;
}

.checkout-total small,
.checkout-change small {
    color: var(--muted);
    font-size: 10px;
}

.checkout-total strong,
.checkout-change strong {
    display: block;
    margin-top: 5px;
    color: var(--primary);
    font-size: 20px;
}

.checkout-payment-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 7px;
}

.checkout-payment-option {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    padding: 9px 7px;
    border: 1px solid var(--border);
    border-radius: 8px;
    cursor: pointer;
}

.checkout-payment-option:has(input:checked) {
    border-color: var(--primary);
    background: var(--blue-light);
}

.checkout-payment-option input {
    margin: 2px 0 0;
    accent-color: var(--primary);
}

.checkout-payment-option strong {
    display: block;
    font-size: 9px;
}

.checkout-payment-option small {
    display: block;
    margin-top: 3px;
    color: var(--muted);
    font-size: 8px;
}

.checkout-change {
    margin-bottom: 12px;
    padding: 11px;
    border: 1px solid #d4f1e2;
    border-radius: 9px;
    background: #effaf5;
}

.checkout-change strong {
    color: #159568;
    font-size: 16px;
}

.checkout-qris {
    margin-bottom: 12px;
    padding: 13px;
    border: 1px solid #dceaff;
    border-radius: 10px;
    background: #f7faff;
    text-align: center;
}

.checkout-qris h3 {
    margin-bottom: 5px;
    color: var(--primary-dark);
    font-size: 12px;
}

.checkout-qris p {
    color: #7185a2;
    font-size: 9px;
    line-height: 1.5;
}

.checkout-qris img {
    display: block;
    width: 100%;
    max-width: 190px;
    max-height: 190px;
    object-fit: contain;
    margin: 10px auto;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #fff;
}

.checkout-qris strong {
    display: block;
    margin: 7px 0;
    color: var(--primary);
    font-size: 17px;
}

.checkout-submit {
    width: 100%;
    margin-top: 4px;
    padding: 12px;
}

@media(max-width: 800px) {
    .checkout-workspace {
        grid-template-columns: 1fr;
    }

    .checkout-sidebar {
        position: static;
    }
}

.summary-line {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 12px;
    margin-bottom: 13px;
    color: #65738a;
}

.summary-total {
    border-top: 1px solid var(--border);
    padding-top: 15px;
    margin-top: 15px;
    font-size: 16px;
    font-weight: 800;
    color: var(--primary);
}

/* PROFIL */

.profile {
    display: flex;
    align-items: center;
    gap: 17px;
}

.profile-avatar {
    width: 65px;
    height: 65px;
    border-radius: 17px;
    background: var(--blue-light);
    color: var(--primary);
    display: grid;
    place-items: center;
    font-size: 25px;
    font-weight: 800;
}

.profile h3 {
    font-size: 15px;
    margin-bottom: 6px;
}

.profile p {
    color: var(--muted);
    font-size: 11px;
    line-height: 1.9;
}

.account-badge {
    display: inline-block;
    margin-top: 7px;
    background: #e9f9f2;
    color: #13865f;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 700;
}

/* PESAN */

.alert {
    padding: 14px 17px;
    border-radius: 10px;
    font-size: 12px;
    margin-bottom: 20px;
}

.alert.success {
    background: #e9f9f2;
    color: #13865f;
}

.alert.error {
    background: #fff0f1;
    color: #c34c5b;
}

.empty {
    text-align: center;
    padding: 40px 15px;
    color: var(--muted);
}

.empty h3 {
    font-size: 14px;
    color: var(--text);
    margin-bottom: 7px;
}

.empty p {
    font-size: 11px;
}

/* STRUK */

.receipt {
    max-width: 650px;
    margin: auto;
}

.receipt-header {
    text-align: center;
    border-bottom: 1px dashed #dce4ef;
    padding-bottom: 20px;
    margin-bottom: 20px;
}

.receipt-header h2 {
    color: var(--primary);
    margin-bottom: 7px;
}

.receipt-info {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    font-size: 12px;
    margin-bottom: 12px;
}

.receipt-total {
    border-top: 1px dashed #dce4ef;
    padding-top: 15px;
    margin-top: 15px;
}

.footer {
    text-align: center;
    color: #a0aabd;
    font-size: 10px;
    padding: 10px;
}

/* RESPONSIVE */

@media(max-width: 1050px) {
    .product-grid {
        grid-template-columns: repeat(2, minmax(0,1fr));
    }
}

@media(max-width: 900px) {
    .sidebar {
        width: 75px;
        padding: 22px 10px;
    }

    .brand {
        justify-content: center;
        padding: 0;
    }

    .brand-text,
    .menu-label,
    .menu-text {
        display: none;
    }

    .menu a {
        justify-content: center;
        padding: 14px 8px;
    }

    .cart-count {
        position: absolute;
        margin-left: 22px;
        margin-top: -22px;
    }

    .main {
        margin-left: 75px;
        width: calc(100% - 75px);
        padding: 25px 20px;
    }
}

@media(max-width: 650px) {
    .main {
        padding: 20px 13px;
    }

    .topbar {
        align-items: flex-start;
    }

    .topbar h1 {
        font-size: 19px;
    }

    .user-info {
        padding: 7px;
    }

    .user-info div:last-child {
        display: none;
    }

    .welcome {
        padding: 23px 20px;
    }

    .welcome h2 {
        font-size: 19px;
    }

    .stats {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .content-card {
        padding: 17px;
    }

    .product-grid {
        grid-template-columns: 1fr;
    }

    .profile {
        align-items: flex-start;
    }
}

@media print {
    body {
        background: white;
    }

    .sidebar,
    .topbar,
    .no-print,
    .footer {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
        width: 100%;
    }

    .content-card {
        border: none;
        box-shadow: none;
    }
}

</style>
</head>

<body>

<div class="layout">

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="brand">
        <div class="brand-icon">T</div>
        <div class="brand-text">
            <h2>TamtoyMart</h2>
            <span>Customer Portal</span>
        </div>
    </div>

    <div class="menu-label">MENU PELANGGAN</div>

    <nav class="menu">

        <a href="index.php?halaman=dashboard"
           class="<?= menuAktif('dashboard', $halaman) ?>">
            <span class="menu-icon">⌂</span>
            <span class="menu-text">Dashboard</span>
        </a>

        <a href="index.php?halaman=produk"
           class="<?= menuAktif('produk', $halaman) ?>">
            <span class="menu-icon">▦</span>
            <span class="menu-text">Produk</span>
        </a>

        <a href="index.php?halaman=keranjang"
           class="<?= menuAktif('keranjang', $halaman) ?>">
            <span class="menu-icon">🛒</span>
            <span class="menu-text">Keranjang</span>

            <?php if ($totalItem > 0): ?>
                <span class="cart-count"><?= $totalItem ?></span>
            <?php endif; ?>
        </a>

        <a href="index.php?halaman=riwayat"
           class="<?= menuAktif('riwayat', $halaman) ?>">
            <span class="menu-icon">▤</span>
            <span class="menu-text">Riwayat Transaksi</span>
        </a>

        <a href="index.php?halaman=profil"
           class="<?= menuAktif('profil', $halaman) ?>">
            <span class="menu-icon">♙</span>
            <span class="menu-text">Profil Saya</span>
        </a>

    </nav>

    <div class="sidebar-bottom">
        <a href="../logout.php">↪ Keluar</a>
    </div>

</aside>

<!-- MAIN -->

<main class="main">

<header class="topbar">

    <div>
        <h1>
            <?php
            $judul = [
                'dashboard' => 'Dashboard Pelanggan',
                'produk' => 'Katalog Produk',
                'keranjang' => 'Keranjang Belanja',
                'checkout' => 'Transaksi Penjualan',
                'riwayat' => 'Riwayat Transaksi',
                'profil' => 'Profil Saya',
                'struk' => 'Struk Pembelian'
            ];

            echo e($judul[$halaman]);
            ?>
        </h1>

        <p>
            <?= in_array($halaman, ['keranjang', 'checkout'], true)
                ? 'Pilih produk, atur keranjang, dan selesaikan pembayaran.'
                : 'Selamat datang di halaman pelanggan TamtoyMart.' ?>
        </p>
    </div>

    <div class="user-info">
        <div class="avatar"><?= e($inisial) ?></div>
        <div>
            <strong><?= e($namaPelanggan) ?></strong>
            <small>Pelanggan</small>
        </div>
    </div>

</header>

<?php if ($pesanFlash): ?>

    <div class="alert <?= e($pesanFlash['jenis']) ?>">
        <?= e($pesanFlash['pesan']) ?>
    </div>

<?php endif; ?>

<?php if ($halaman === 'keranjang' && is_array($duitkuPaymentView) && (int)($duitkuPaymentView['id_transaksi'] ?? 0) > 0): ?>
    <section class="content-card" id="pembayaranTamtoy" style="border:1px solid #cfe0ff;background:#fff;max-width:760px;margin-bottom:22px;">
        <div class="section-heading">
            <h2>Instruksi Pembayaran</h2>
            <p>Pembayaran dibuat langsung melalui Duitku API V2 dan ditampilkan di TamtoyMart.</p>
        </div>
        <div style="display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;padding:14px;background:#f5f8fd;border-radius:12px;">
            <div><small style="color:#8794a9;display:block;">Nomor Transaksi</small><strong><?= e($duitkuPaymentView['order_id']) ?></strong></div>
            <div><small style="color:#8794a9;display:block;">Metode Pembayaran</small><strong><?= e($duitkuPaymentView['payment_name']) ?></strong></div>
            <div><small style="color:#8794a9;display:block;">Total Pembayaran</small><strong style="color:#2861ba;font-size:20px;"><?= rupiah($duitkuPaymentView['amount']) ?></strong></div>
        </div>
        <?php if (!empty($duitkuPaymentView['qr_string'])): ?>
            <div style="text-align:center;padding:22px 10px;">
                <h3 style="font-size:15px;margin-bottom:12px;">Scan QRIS untuk Membayar</h3>
                <div id="duitkuQrCode" style="display:inline-flex;justify-content:center;align-items:center;background:#fff;padding:12px;border:1px solid #e8edf5;border-radius:12px;min-width:220px;min-height:220px;"></div>
                <p style="font-size:12px;color:#8794a9;margin-top:12px;">Buka aplikasi pembayaran yang mendukung QRIS, lalu scan kode di atas.</p>
            </div>
        <?php elseif (!empty($duitkuPaymentView['va_number'])): ?>
            <div style="padding:22px 10px;text-align:center;">
                <small style="color:#8794a9;">Nomor Virtual Account</small>
                <div style="font-size:23px;font-weight:800;letter-spacing:1px;margin:9px 0;" id="duitkuVaNumber"><?= e($duitkuPaymentView['va_number']) ?></div>
                <button type="button" class="btn btn-light" onclick="salinNomorVA()">Salin Nomor VA</button>
                <p style="font-size:12px;color:#8794a9;margin-top:12px;">Selesaikan pembayaran melalui kanal bank yang dipilih.</p>
            </div>
        <?php elseif (!empty($duitkuPaymentView['app_url'])): ?>
            <div style="padding:22px 10px;text-align:center;">
                <p style="font-size:13px;margin-bottom:12px;">Lanjutkan pembayaran melalui aplikasi yang dipilih.</p>
                <a class="btn btn-primary" href="<?= e($duitkuPaymentView['app_url']) ?>" target="_blank" rel="noopener noreferrer">Buka Aplikasi Pembayaran</a>
            </div>
        <?php else: ?>
            <div style="padding:20px;background:#fff8e8;border-radius:10px;margin-top:16px;font-size:13px;">
                Detail pembayaran belum tersedia dari respons Duitku untuk kanal ini.
                <?php if (!empty($duitkuPaymentView['payment_url'])): ?>
                    <p style="margin-top:10px;"><a href="<?= e($duitkuPaymentView['payment_url']) ?>" target="_blank" rel="noopener noreferrer">Buka instruksi pembayaran Duitku</a></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:15px;">
            <a href="duitku-return.php?id=<?= (int)$duitkuPaymentView['id_transaksi'] ?>" class="btn btn-primary">Saya Sudah Bayar — Periksa Status</a>
            <a href="index.php?halaman=riwayat" class="btn btn-light">Lihat Riwayat</a>
            <button type="button" class="btn btn-light" onclick="tutupPanelPembayaran()">Tutup Panel</button>
        </div>
        <p style="font-size:11px;color:#8794a9;margin-top:12px;">Status pesanan hanya berubah menjadi Lunas setelah notifikasi pembayaran resmi Duitku diterima dan diverifikasi server.</p>
    </section>
<?php endif; ?>

<?php if (!empty($duitkuConfigView['sandbox']) && in_array($halaman, ['keranjang', 'checkout'], true)): ?>
    <section class="content-card" id="duitkuDemoPanel" style="margin-top:18px;border:1px solid #e2eaf6;">
        <details>
            <summary style="cursor:pointer;font-weight:700;color:#2861ba;">Buka Demo Transaction Area Duitku (Sandbox)</summary>
            <div class="section-heading" style="margin-top:16px;">
                <p>Area simulasi khusus Sandbox. Gunakan Order ID transaksi TamtoyMart; untuk kanal QRIS, gunakan Duitku Reference.</p>
            </div>
            <div style="width:100%;height:560px;overflow:hidden;border:1px solid #e8edf5;border-radius:10px;background:#fff;">
                <iframe
                    src="https://sandbox.duitku.com/payment/demo/demosuccesstransaction.aspx"
                    title="Demo Transaction Area Duitku Sandbox"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    style="display:block;width:100%;height:100%;border:0;"
                    allow="payment *">
                </iframe>
            </div>
            <p style="font-size:12px;color:#8794a9;margin-top:10px;">
                Jika area demo tidak tampil, buka <a href="https://sandbox.duitku.com/payment/demo/demosuccesstransaction.aspx" target="_blank" rel="noopener noreferrer">Demo Duitku di tab baru</a>.
                Simulasi hanya untuk pengujian Sandbox dan tidak menggantikan callback pembayaran resmi.
            </p>
        </details>
    </section>
<?php endif; ?>


<!-- =========================================
     DASHBOARD
========================================= -->

<?php if ($halaman === 'dashboard'): ?>

    <section class="welcome">
        <small>SELAMAT DATANG DI TAMTOYMART</small>

        <h2>Halo, <?= e($namaPelanggan) ?>!</h2>

        <p>
            Temukan produk favoritmu dan nikmati pengalaman
            berbelanja yang mudah di TamtoyMart.
        </p>

        <br>

        <a href="index.php?halaman=produk"
           class="btn btn-light">
            Mulai Belanja
        </a>
    </section>

    <section class="stats">

        <div class="stat-card">
            <span class="stat-title">Total Transaksi</span>
            <h2><?= number_format($totalTransaksi) ?></h2>
            <small>Seluruh pembelianmu</small>
        </div>

        <div class="stat-card">
            <span class="stat-title">Total Belanja</span>
            <h2><?= rupiah($totalBelanja) ?></h2>
            <small>Akumulasi pembelian</small>
        </div>

        <div class="stat-card">
            <span class="stat-title">Jumlah Produk</span>
            <h2><?= count($produk) ?></h2>
            <small>Produk terdaftar</small>
        </div>

    </section>

    <section class="content-card">

        <div class="section-heading">
            <h2>Transaksi Terbaru</h2>
            <p>Aktivitas pembelian terakhir.</p>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>Total Belanja</th>
                        <th>Pembayaran</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($transaksi): ?>

                    <?php foreach (array_slice($transaksi, 0, 5) as $row): ?>

                        <tr>
                            <td class="transaction-id">
                                #<?= e($row['id_transaksi']) ?>
                            </td>

                            <td>
                                <?= date('d-m-Y', strtotime($row['tanggal'])) ?>
                            </td>

                            <td>
                                <strong><?= rupiah($row['total_belanja']) ?></strong>
                            </td>

                            <td>
                                <span class="payment">
                                    <?= e($row['metode_pembayaran'] ?? 'Belum diisi') ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4">
                            <div class="empty">
                                <h3>Belum Ada Transaksi</h3>
                                <p>Mulai belanja untuk melihat riwayat pembelianmu.</p>
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>


<!-- =========================================
     PRODUK
========================================= -->

<?php elseif ($halaman === 'produk'): ?>

    <section class="welcome">
        <small>KOLEKSI PRODUK</small>
        <h2>Temukan Produk Favoritmu</h2>
        <p>Pilih produk yang ingin kamu beli dan masukkan ke keranjang.</p>
    </section>

    <section class="content-card">

        <div class="section-heading">
            <h2>Semua Produk</h2>
            <p><?= count($produk) ?> produk tersedia di TamtoyMart.</p>
        </div>

        <input
            type="search"
            id="cariProduk"
            class="search"
            placeholder="Cari nama produk..."
        >

        <div class="product-grid" id="productGrid">

            <?php if ($produk): ?>

                <?php foreach ($produk as $p): ?>

                    <article class="product-card"
                             data-nama="<?= e(strtolower($p['nama_produk'])) ?>">

                        <div class="product-image">

                            <?php
                            $fileGambar = $p['gambar'] ?? '';
                            $pathGambar = __DIR__ . '/../assets/img/produk/' . $fileGambar;
                            ?>

                            <?php if ($fileGambar && is_file($pathGambar)): ?>

                                <img
                                    src="../assets/img/produk/<?= rawurlencode($fileGambar) ?>"
                                    alt="<?= e($p['nama_produk']) ?>"
                                >

                            <?php else: ?>

                                Tidak ada gambar produk

                            <?php endif; ?>

                        </div>

                        <div class="product-info">

                            <span class="category">
                                <?= e($p['nama_kategori'] ?? 'Tanpa kategori') ?>
                            </span>

                            <h3><?= e($p['nama_produk']) ?></h3>

                            <div class="product-price">
                                <?= rupiah($p['harga']) ?>
                            </div>

                            <div class="product-stock <?= (int)$p['stok'] < 1 ? 'stock-habis' : '' ?>">
                                <?php if ((int)$p['stok'] > 0): ?>
                                    Stok tersedia: <?= (int)$p['stok'] ?>
                                <?php else: ?>
                                    Stok habis
                                <?php endif; ?>
                            </div>

                            <?php if ((int)$p['stok'] > 0): ?>

                                <form method="POST"
                                      action="index.php?halaman=produk"
                                      class="add-form">

                                    <input type="hidden" name="csrf"
                                           value="<?= e($csrf) ?>">

                                    <input type="hidden" name="aksi"
                                           value="tambah_keranjang">

                                    <input type="hidden" name="id_produk"
                                           value="<?= (int)$p['id_produk'] ?>">

                                    <input
                                        type="number"
                                        name="jumlah"
                                        value="1"
                                        min="1"
                                        max="<?= (int)$p['stok'] ?>"
                                        required
                                    >

                                    <button class="btn btn-primary" type="submit">
                                        + Keranjang
                                    </button>

                                </form>

                            <?php else: ?>

                                <button class="btn btn-danger" disabled>
                                    Stok Habis
                                </button>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty">
                    <h3>Belum Ada Produk</h3>
                    <p>Produk belum tersedia saat ini.</p>
                </div>

            <?php endif; ?>

        </div>

        <div class="empty" id="hasilKosong" style="display:none;">
            <h3>Produk Tidak Ditemukan</h3>
            <p>Coba gunakan kata pencarian lainnya.</p>
        </div>

    </section>


<!-- =========================================
     KERANJANG
========================================= -->

<?php elseif (in_array($halaman, ['keranjang', 'checkout'], true)): ?>

    <div class="checkout-workspace">
        <section class="checkout-catalog">
            <div class="checkout-panel-heading">
                <h2>Pilih Produk</h2>
                <p>Cari produk lalu klik tombol tambah ke keranjang.</p>
            </div>

            <div class="checkout-search">
                <input type="search" id="cariProduk" placeholder="Cari nama produk...">
            </div>

            <div class="product-grid checkout-product-grid" id="productGrid">
                <?php if ($produk): ?>
                    <?php foreach ($produk as $p): ?>
                        <article class="product-card checkout-product-card"
                                 data-nama="<?= e(strtolower($p['nama_produk'])) ?>">
                            <div class="product-image">
                                <?php
                                $fileGambar = $p['gambar'] ?? '';
                                $pathGambar = __DIR__ . '/../assets/img/produk/' . $fileGambar;
                                ?>
                                <?php if ($fileGambar && is_file($pathGambar)): ?>
                                    <img src="../assets/img/produk/<?= rawurlencode($fileGambar) ?>"
                                         alt="<?= e($p['nama_produk']) ?>">
                                <?php else: ?>
                                    Tidak ada gambar produk
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <h3><?= e($p['nama_produk']) ?></h3>
                                <div class="product-price"><?= rupiah($p['harga']) ?></div>
                                <div class="product-stock <?= (int)$p['stok'] < 1 ? 'stock-habis' : '' ?>">
                                    Stok: <?= (int)$p['stok'] ?>
                                </div>
                                <?php if ((int)$p['stok'] > 0): ?>
                                    <form method="POST" action="index.php?halaman=keranjang"
                                          class="add-form"
                                          id="formTambah-<?= (int)$p['id_produk'] ?>">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="aksi" value="tambah_keranjang">
                                        <input type="hidden" name="halaman_kembali" value="keranjang">
                                        <input type="hidden" name="id_produk" value="<?= (int)$p['id_produk'] ?>">
                                        <input type="hidden" name="jumlah" value="1">
                                        <button class="btn btn-primary" type="submit">+ Keranjang</button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn btn-danger" style="width:100%;" disabled>
                                        Stok Habis
                                    </button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty">
                        <h3>Belum Ada Produk</h3>
                        <p>Produk belum tersedia saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="empty" id="hasilKosong" style="display:none;">
                <h3>Produk Tidak Ditemukan</h3>
                <p>Coba gunakan kata pencarian lainnya.</p>
            </div>
        </section>

        <aside class="checkout-sidebar">
            <div class="checkout-panel-heading">
                <h2>Keranjang Belanja</h2>
                <span class="checkout-cart-count"><?= count($keranjang) ?> jenis produk • <?= $totalItem ?> item</span>
            </div>

            <div class="input-group">
                <label for="namaPelangganCheckout">Nama Pelanggan</label>
                <input class="input" id="namaPelangganCheckout"
                       value="<?= e($namaPelanggan) ?>" readonly>
            </div>

            <div class="checkout-cart-list">
                <?php if ($keranjang): ?>
                    <?php foreach ($keranjang as $item): ?>
                        <article class="checkout-cart-item">
                            <div class="checkout-cart-item-head">
                                <div>
                                    <div class="checkout-cart-item-name"><?= e($item['nama_produk']) ?></div>
                                    <div class="checkout-cart-item-price"><?= rupiah($item['harga']) ?> / item</div>
                                </div>
                                <form method="POST" action="index.php?halaman=keranjang">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="aksi" value="hapus_keranjang">
                                    <input type="hidden" name="halaman_kembali" value="keranjang">
                                    <input type="hidden" name="id_produk" value="<?= (int)$item['id_produk'] ?>">
                                    <button type="submit" class="btn btn-danger"
                                            style="padding:5px 8px;font-size:9px;">Hapus</button>
                                </form>
                            </div>
                            <div class="checkout-qty-row">
                                <form method="POST" action="index.php?halaman=keranjang">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="aksi" value="update_keranjang">
                                    <input type="hidden" name="halaman_kembali" value="keranjang">
                                    <button type="submit" name="jumlah[<?= (int)$item['id_produk'] ?>]"
                                            value="<?= max(0, (int)$item['jumlah_beli'] - 1) ?>"
                                            aria-label="Kurangi jumlah">−</button>
                                </form>
                                <span><?= (int)$item['jumlah_beli'] ?></span>
                                <form method="POST" action="index.php?halaman=keranjang">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="aksi" value="update_keranjang">
                                    <input type="hidden" name="halaman_kembali" value="keranjang">
                                    <button type="submit" name="jumlah[<?= (int)$item['id_produk'] ?>]"
                                            value="<?= (int)$item['jumlah_beli'] + 1 ?>"
                                            aria-label="Tambah jumlah"
                                            <?= (int)$item['jumlah_beli'] >= (int)$item['stok'] ? 'disabled' : '' ?>>+</button>
                                </form>
                                <span class="checkout-subtotal"><?= rupiah($item['subtotal']) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="checkout-empty">Keranjang masih kosong.<br>Pilih produk di sebelah kiri.</div>
                <?php endif; ?>
            </div>

            <div class="checkout-total">
                <small>Total Pembayaran</small>
                <strong><?= rupiah($totalKeranjang) ?></strong>
            </div>

            <form method="POST" action="index.php?halaman=keranjang" id="formCheckout">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="aksi" value="checkout">

                <div class="input-group">
                    <label>Metode Pembayaran</label>
                    <div class="checkout-payment-options">
                        <label class="checkout-payment-option">
                            <input type="radio" name="metode_pembayaran" value="Tunai" checked>
                            <span><strong>Tunai</strong><small>Bayar langsung</small></span>
                        </label>
                        <label class="checkout-payment-option">
                            <input type="radio" name="metode_pembayaran" value="Duitku">
                            <span><strong>Duitku</strong><small>Transfer Bank, QRIS, atau E-Wallet</small></span>
                        </label>
                    </div>
                </div>

                <div id="duitkuContact" style="display:none;">
                    <div class="input-group">
                        <label for="paymentMethodDuitku">Pilih Kanal Pembayaran</label>
                        <select name="payment_method_duitku" id="paymentMethodDuitku" class="input">
                            <option value="NQ" selected>Nobu QRIS</option>
                            <option value="SQ">Nusapay QRIS</option>
                            <option value="SP">ShopeePay QRIS</option>
                            <option value="BC">BCA Virtual Account</option>
                            <option value="M2">Mandiri Virtual Account</option>
                            <option value="I1">BNI Virtual Account</option>
                            <option value="BR">BRI Virtual Account</option>
                            <option value="B1">CIMB Niaga Virtual Account</option>
                            <option value="BT">Permata Virtual Account</option>
                            <option value="DA">DANA</option>
                            <option value="OV">OVO</option>
                        </select>
                    </div>
                    <div class="input-group">
                        <label for="emailPembeli">Email untuk pembayaran Duitku</label>
                        <input type="email" name="email_pembeli" id="emailPembeli" class="input"
                               placeholder="contoh@email.com" autocomplete="email">
                    </div>
                    <div class="input-group">
                        <label for="teleponPembeli">Nomor HP</label>
                        <input type="tel" name="telepon_pembeli" id="teleponPembeli" class="input"
                               placeholder="08xxxxxxxxxx" autocomplete="tel">
                    </div>
                    <div class="checkout-empty" style="margin-bottom:12px;">
                        Email dan nomor HP hanya dikirim ke Duitku untuk membuat tagihan, tidak disimpan ke database TamtoyMart. Kanal yang muncul bergantung pada aktivasi akun Sandbox Duitku.
                    </div>
                </div>

                <div id="uangGroup">
                    <div class="input-group">
                        <label for="uangDiterima">Uang Diterima</label>
                        <input type="number" name="uang_diterima" id="uangDiterima"
                               class="input" min="<?= (float)$totalKeranjang ?>" step="1"
                               placeholder="Masukkan nominal uang" <?= $keranjang ? 'required' : 'disabled' ?>>
                    </div>
                    <div class="checkout-change">
                        <small>Kembalian</small>
                        <strong id="kembalianDisplay">Rp 0</strong>
                    </div>
                </div>
                <div id="nonTunaiNotice" class="checkout-empty" style="display:none;margin-bottom:12px;">
Setelah tagihan dibuat, instruksi QRIS atau Virtual Account akan tampil langsung di halaman TamtoyMart.
                </div>

                <button type="submit" id="btnCheckout" class="btn btn-primary checkout-submit"
                        <?= !$keranjang ? 'disabled' : '' ?>>
                    Lanjutkan ke Pembayaran
                </button>
            </form>
        </aside>
    </div>


<!-- =========================================
     RIWAYAT
========================================= -->

<?php elseif ($halaman === 'riwayat'): ?>

    <section class="content-card">

        <div class="section-heading">
            <h2>Riwayat Transaksi</h2>
            <p>Semua pembelian yang tercatat pada akunmu.</p>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Tanggal</th>
                        <th>Total Belanja</th>
                        <th>Metode Pembayaran</th>
                        <th>Status</th>
                        <th>Struk</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($transaksi): ?>

                    <?php foreach ($transaksi as $row): ?>

                        <tr>

                            <td class="transaction-id">
                                #<?= e($row['id_transaksi']) ?>
                            </td>

                            <td>
                                <?= date('d-m-Y', strtotime($row['tanggal'])) ?>
                            </td>

                            <td>
                                <strong><?= rupiah($row['total_belanja']) ?></strong>
                            </td>

                            <td>
                                <span class="payment">
                                    <?= e($row['metode_pembayaran'] ?? 'Belum diisi') ?>
                                </span>
                            </td>
                            <td><?= e($row['status_pesanan'] ?? '—') ?></td>

                            <td>
                                <a class="btn btn-light"
                                   href="index.php?halaman=struk&id=<?= (int)$row['id_transaksi'] ?>">
                                    Lihat Struk
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <h3>Belum Ada Transaksi</h3>
                                <p>Riwayat pembelianmu akan muncul di sini.</p>
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>


<!-- =========================================
     PROFIL
========================================= -->

<?php elseif ($halaman === 'profil'): ?>

    <section class="content-card">

        <div class="section-heading">
            <h2>Informasi Profil</h2>
            <p>Informasi akun pelanggan yang sedang login.</p>
        </div>

        <div class="profile">

            <div class="profile-avatar">
                <?= e($inisial) ?>
            </div>

            <div>

                <h3><?= e($namaPelanggan) ?></h3>

                <p>
                    Username: <?= e($akun['username']) ?><br>
                    Nama: <?= e($namaPelanggan) ?><br>
                    Kota: <?= e($akun['kota'] ?: 'Belum diisi') ?><br>
                    ID Pelanggan: #<?= e($idPelanggan) ?>
                </p>

                <span class="account-badge">
                    Akun Pelanggan Aktif
                </span>

            </div>

        </div>

    </section>

    <section class="content-card">

        <div class="section-heading">
            <h2>Ringkasan Akun</h2>
            <p>Informasi aktivitas belanjamu.</p>
        </div>

        <div class="stats">

            <div class="stat-card">
                <span class="stat-title">Total Transaksi</span>
                <h2><?= number_format($totalTransaksi) ?></h2>
            </div>

            <div class="stat-card">
                <span class="stat-title">Total Belanja</span>
                <h2><?= rupiah($totalBelanja) ?></h2>
            </div>

            <div class="stat-card">
                <span class="stat-title">ID Pelanggan</span>
                <h2>#<?= e($idPelanggan) ?></h2>
            </div>

        </div>

    </section>


<!-- =========================================
     STRUK
========================================= -->

<?php elseif ($halaman === 'struk'): ?>

    <section class="content-card receipt">

        <div class="receipt-header">
            <h2>TamtoyMart</h2>
            <p style="font-size:12px;color:#8794a9;">
                Bukti Pembelian Pelanggan
            </p>
        </div>

        <div class="receipt-info">
            <span>Nomor Transaksi</span>
            <strong>#<?= e($dataStruk['id_transaksi']) ?></strong>
        </div>

        <div class="receipt-info">
            <span>Tanggal</span>
            <strong><?= date('d-m-Y', strtotime($dataStruk['tanggal'])) ?></strong>
        </div>

        <div class="receipt-info">
            <span>Pelanggan</span>
            <strong><?= e($namaPelanggan) ?></strong>
        </div>

        <div class="receipt-info">
            <span>Metode Pembayaran</span>
            <strong><?= e($dataStruk['metode_pembayaran'] ?? 'Belum diisi') ?></strong>
        </div>

        <br>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($detailStruk as $detail): ?>

                    <tr>

                        <td><?= e($detail['nama_produk']) ?></td>

                        <td><?= rupiah($detail['harga']) ?></td>

                        <td><?= (int)$detail['jumlah'] ?></td>

                        <td>
                            <?= rupiah($detail['harga'] * $detail['jumlah']) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="receipt-total">

            <div class="receipt-info">
                <span>Total Belanja</span>
                <strong><?= rupiah($dataStruk['total_belanja']) ?></strong>
            </div>

            <div class="receipt-info">
                <span>Uang Diterima</span>
                <strong><?= rupiah($dataStruk['uang_diterima'] ?? $dataStruk['total_belanja']) ?></strong>
            </div>

            <div class="receipt-info">
                <span>Kembalian</span>
                <strong><?= rupiah($dataStruk['kembalian'] ?? 0) ?></strong>
            </div>

        </div>

        <div style="text-align:center;margin-top:25px;color:#8794a9;font-size:11px;">
            Terima kasih telah berbelanja di TamtoyMart.
        </div>

        <div class="no-print" style="display:flex;gap:10px;margin-top:25px;">

            <button onclick="window.print()"
                    class="btn btn-primary"
                    style="flex:1;">
                Cetak Struk
            </button>

            <a href="index.php?halaman=riwayat"
               class="btn btn-light"
               style="flex:1;text-align:center;">
                Kembali
            </a>

        </div>

    </section>

<?php endif; ?>


<div class="footer">
    © <?= date('Y') ?> TamtoyMart Customer Portal
</div>

</main>
</div>

<script>

/* PENCARIAN PRODUK */

const cariProduk = document.getElementById('cariProduk');

if (cariProduk) {

    cariProduk.addEventListener('input', function() {

        const keyword = this.value.toLowerCase();
        const cards = document.querySelectorAll('.product-card');

        let jumlahTampil = 0;

        cards.forEach(card => {

            const nama = card.dataset.nama || '';
            const cocok = nama.includes(keyword);

            card.style.display = cocok ? '' : 'none';

            if (cocok) {
                jumlahTampil++;
            }

        });

        const kosong = document.getElementById('hasilKosong');

        if (kosong) {
            kosong.style.display = jumlahTampil === 0 ? 'block' : 'none';
        }

    });

}

/* HAPUS ITEM KERANJANG */

function hapusItem(id) {

    if (confirm('Hapus produk ini dari keranjang?')) {

        const form = document.getElementById('hapus-' + id);

        if (form) {
            form.submit();
        }

    }

}

/* METODE PEMBAYARAN DAN KEMBALIAN */

const pilihanMetode = document.querySelectorAll('input[name="metode_pembayaran"]');
const uangGroup = document.getElementById('uangGroup');
const uangInput = document.getElementById('uangDiterima');
const kembalianDisplay = document.getElementById('kembalianDisplay');
const nonTunaiNotice = document.getElementById('nonTunaiNotice');
const duitkuContact = document.getElementById('duitkuContact');
const emailPembeli = document.getElementById('emailPembeli');
const teleponPembeli = document.getElementById('teleponPembeli');
const paymentMethodDuitku = document.getElementById('paymentMethodDuitku');
const totalCheckout = <?= json_encode((float)$totalKeranjang) ?>;

function metodeTerpilih() {
    const pilihan = document.querySelector('input[name="metode_pembayaran"]:checked');
    return pilihan ? pilihan.value : '';
}
function formatRupiahCheckout(nilai) {
    return 'Rp ' + Number(nilai).toLocaleString('id-ID');
}
function hitungKembalianCheckout() {
    if (!uangInput || !kembalianDisplay) return;
    const selisih = Number(uangInput.value || 0) - totalCheckout;
    kembalianDisplay.textContent = selisih >= 0 ? formatRupiahCheckout(selisih) : 'Kurang ' + formatRupiahCheckout(Math.abs(selisih));
}
function aturPembayaran() {
    if (!uangGroup || !uangInput) return;
    const tunai = metodeTerpilih() === 'Tunai';
    uangGroup.style.display = tunai ? 'block' : 'none';
    uangInput.required = tunai && <?= $keranjang ? 'true' : 'false' ?>;
    uangInput.disabled = !tunai || <?= $keranjang ? 'false' : 'true' ?>;
    if (nonTunaiNotice) nonTunaiNotice.style.display = tunai ? 'none' : 'block';
    if (duitkuContact) duitkuContact.style.display = tunai ? 'none' : 'block';
    if (emailPembeli) emailPembeli.required = !tunai && <?= $keranjang ? 'true' : 'false' ?>;
    if (teleponPembeli) teleponPembeli.required = !tunai && <?= $keranjang ? 'true' : 'false' ?>;
    if (paymentMethodDuitku) paymentMethodDuitku.required = !tunai && <?= $keranjang ? 'true' : 'false' ?>;
    if (!tunai) {
        uangInput.value = '';
        if (kembalianDisplay) kembalianDisplay.textContent = 'Rp 0';
    } else {
        hitungKembalianCheckout();
    }
}
pilihanMetode.forEach(input => input.addEventListener('change', aturPembayaran));
if (uangInput) uangInput.addEventListener('input', hitungKembalianCheckout);
aturPembayaran();

/* VALIDASI CHECKOUT */

const formCheckout = document.getElementById('formCheckout');

if (formCheckout) {

    formCheckout.addEventListener('submit', function(event) {

        if (!metodeTerpilih()) {
            event.preventDefault();
            alert('Silakan pilih metode pembayaran.');
            return;
        }

        if (metodeTerpilih() === 'Tunai' &&
            (!uangInput.value || Number(uangInput.value) < totalCheckout)) {
            event.preventDefault();
            alert('Uang yang dibayarkan belum mencukupi.');
            return;
        }
        if (metodeTerpilih() !== 'Tunai') {
            if (!emailPembeli || !emailPembeli.value.trim() || !emailPembeli.checkValidity()) {
                event.preventDefault(); alert('Masukkan email yang valid untuk pembayaran Duitku.'); return;
            }
            if (!teleponPembeli || teleponPembeli.value.replace(/\D/g, '').length < 9) {
                event.preventDefault(); alert('Masukkan nomor HP yang valid.'); return;
            }
        }

        if (!confirm('Apakah kamu yakin ingin menyelesaikan pembelian?')) {
            event.preventDefault();
        }

    });

}

/* PEMBAYARAN CUSTOM TAMTOYMART - DUITKU API V2 */
const duitkuQrString = <?= json_encode(is_array($duitkuPaymentView) ? ($duitkuPaymentView['qr_string'] ?? '') : '', JSON_UNESCAPED_SLASHES) ?>;
const duitkuQrContainer = document.getElementById('duitkuQrCode');

if (duitkuQrString && duitkuQrContainer) {
    const qrScript = document.createElement('script');
    qrScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
    qrScript.onload = function () {
        new QRCode(duitkuQrContainer, {
            text: duitkuQrString,
            width: 210,
            height: 210,
            correctLevel: QRCode.CorrectLevel.M
        });
    };
    qrScript.onerror = function () {
        duitkuQrContainer.textContent = 'QRIS gagal dimuat. Muat ulang halaman.';
    };
    document.head.appendChild(qrScript);
}

function salinNomorVA() {
    const nomor = document.getElementById('duitkuVaNumber');
    if (!nomor) return;
    const nilai = nomor.textContent.trim();
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(nilai).then(() => alert('Nomor Virtual Account berhasil disalin.'));
    } else {
        const temp = document.createElement('textarea');
        temp.value = nilai;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        temp.remove();
        alert('Nomor Virtual Account disalin.');
    }
}

function tutupPanelPembayaran() {
    const panel = document.getElementById('pembayaranTamtoy');
    if (panel) panel.style.display = 'none';
}

</script>

</body>
</html>
