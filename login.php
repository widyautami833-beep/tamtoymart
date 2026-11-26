
<?php
session_start();

/* KONEKSI DATABASE */
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=db_toko_pulih;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal.");
}

/* REDIRECT ROLE */
function redirectRole($role)
{
    $role = strtolower(trim($role));

    switch ($role) {
        case 'admin':
            header("Location: /sistem-penjualan/index.php");
            exit;

        case 'kasir':
            header("Location: /sistem-penjualan/kasir/index.php");
            exit;

        case 'pelanggan':
            header("Location: /sistem-penjualan/pelanggan/index.php");
            exit;

        default:
            session_unset();
            session_destroy();
            header("Location: /sistem-penjualan/login.php");
            exit;
    }
}

/* JIKA SUDAH LOGIN */
if (!empty($_SESSION['user_id'])) {
    redirectRole($_SESSION['role'] ?? '');
}

$error = '';
$success = '';
$activeForm = 'login';

/* PROSES FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? 'login';

    /* =========================
       PROSES LOGIN
    ========================= */
    if ($action === 'login') {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = "Username dan password wajib diisi!";
        } else {

            $stmt = $pdo->prepare("
                SELECT id, username, password, nama, role
                FROM users
                WHERE username = ?
                LIMIT 1
            ");

            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                $role = strtolower(trim($user['role']));

                if (in_array($role, ['admin', 'kasir', 'pelanggan'], true)) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['role'] = $role;

                    redirectRole($role);

                } else {
                    $error = "Role akun tidak ditemukan!";
                }

            } else {
                $error = "Username atau password salah!";
            }
        }
    }

    /* =========================
       PROSES DAFTAR
    ========================= */
    elseif ($action === 'register') {

        $activeForm = 'register';

        $nama = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        if ($nama === '' || $username === '' || $password === '' || $konfirmasi === '') {
            $error = "Semua kolom wajib diisi!";
        } elseif (strlen($username) < 4) {
            $error = "Username minimal 4 karakter!";
        } elseif (strlen($password) < 8) {
            $error = "Password minimal 8 karakter!";
        } elseif ($password !== $konfirmasi) {
            $error = "Konfirmasi password tidak cocok!";
        } else {

            $cek = $pdo->prepare("
                SELECT id FROM users WHERE username = ? LIMIT 1
            ");
            $cek->execute([$username]);

            if ($cek->fetch()) {
                $error = "Username sudah digunakan!";
            } else {

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (username, password, nama, role)
                    VALUES (?, ?, ?, 'pelanggan')
                ");

                $stmt->execute([
                    $username,
                    $hash,
                    $nama
                ]);

                $activeForm = 'login';
                $success = "Pendaftaran berhasil! Silakan login menggunakan akun baru.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk & Daftar | TamtoyMart</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: Inter, Arial, sans-serif;
    background: linear-gradient(135deg,#eaf2ff,#dceaff,#f5f8fc);
    padding: 20px;
}

.login-container {
    width: 100%;
    max-width: 440px;
    background: white;
    padding: 38px;
    border-radius: 20px;
    box-shadow: 0 15px 45px rgba(35,76,130,.12);
}

.logo {
    text-align: center;
    font-size: 29px;
    font-weight: 800;
    color: #263e61;
    margin-bottom: 8px;
}

.logo span {
    color: #4788df;
}

.subtitle {
    text-align: center;
    color: #8794a7;
    font-size: 12px;
    margin-bottom: 28px;
}

.tabs {
    display: flex;
    background: #f0f5fc;
    padding: 5px;
    border-radius: 10px;
    margin-bottom: 27px;
}

.tab {
    flex: 1;
    padding: 12px;
    border: none;
    background: transparent;
    color: #7d8ca2;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.tab.active {
    background: white;
    color: #3978d5;
    box-shadow: 0 2px 8px #243e6012;
}

h2 {
    color: #26364b;
    font-size: 21px;
    margin: 0 0 8px;
}

.description {
    color: #8794a7;
    font-size: 12px;
    margin-bottom: 24px;
    line-height: 1.6;
}

.form-group {
    margin-bottom: 17px;
}

label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #53647a;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #e1e8f1;
    border-radius: 9px;
    outline: none;
    font-size: 13px;
    font-family: inherit;
    transition: .2s;
}

input:focus {
    border-color: #4788df;
    box-shadow: 0 0 0 3px #4788df18;
}

.submit-btn {
    width: 100%;
    padding: 14px;
    background: #3978d5;
    border: none;
    border-radius: 9px;
    color: white;
    font-weight: 700;
    cursor: pointer;
    font-size: 13px;
    margin-top: 5px;
}

.submit-btn:hover {
    background: #2865bd;
}

.error {
    background: #fff0f0;
    color: #c33c3c;
    padding: 12px;
    border-radius: 8px;
    font-size: 12px;
    margin-bottom: 18px;
    line-height: 1.5;
}

.success {
    background: #eaf9f0;
    color: #16834b;
    padding: 12px;
    border-radius: 8px;
    font-size: 12px;
    margin-bottom: 18px;
    line-height: 1.5;
}

.footer {
    text-align: center;
    color: #a0aaba;
    font-size: 10px;
    margin-top: 28px;
}

.form-content {
    display: none;
}

.form-content.active {
    display: block;
}

@media(max-width:480px) {
    .login-container {
        padding: 27px 22px;
    }
}
</style>
</head>

<body>

<div class="login-container">

    <div class="logo">Store<span>Flow</span></div>
    <div class="subtitle">Sistem Informasi Penjualan TamtoyMart</div>

    <div class="tabs">
        <button type="button" class="tab <?= $activeForm === 'login' ? 'active' : '' ?>" onclick="showForm('login')">
            Masuk
        </button>

        <button type="button" class="tab <?= $activeForm === 'register' ? 'active' : '' ?>" onclick="showForm('register')">
            Daftar
        </button>
    </div>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <!-- FORM LOGIN -->
    <div id="loginForm" class="form-content <?= $activeForm === 'login' ? 'active' : '' ?>">

        <h2>Selamat Datang!</h2>
        <p class="description">
            Masuk menggunakan akun untuk melanjutkan ke TamtoyMart.
        </p>

        <form method="POST">
            <input type="hidden" name="action" value="login">

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="submit-btn">
                Masuk ke Dashboard
            </button>
        </form>

    </div>

    <!-- FORM DAFTAR -->
    <div id="registerForm" class="form-content <?= $activeForm === 'register' ? 'active' : '' ?>">

        <h2>Buat Akun Baru</h2>
        <p class="description">
            Daftarkan akun untuk mulai berbelanja di TamtoyMart.
        </p>

        <form method="POST">
            <input type="hidden" name="action" value="register">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama lengkap"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Buat username"
                    minlength="4"
                    maxlength="100"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input
                    type="password"
                    name="konfirmasi_password"
                    placeholder="Ulangi password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="submit-btn">
                Daftar Sekarang
            </button>
        </form>

    </div>

    <div class="footer">
        © 2026 TamtoyMart. All rights reserved.
    </div>

</div>

<script>
function showForm(form) {
    document.getElementById('loginForm').classList.toggle('active', form === 'login');
    document.getElementById('registerForm').classList.toggle('active', form === 'register');

    document.querySelectorAll('.tab').forEach((tab, index) => {
        tab.classList.toggle(
            'active',
            (index === 0 && form === 'login') ||
            (index === 1 && form === 'register')
        );
    });
}
</script>

</body>
</html>
