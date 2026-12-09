
<?php

$is_https = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $is_https,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// ==========================================
// 1. VALIDASI LOGIN ADMIN
// ==========================================

if (
    !isset($_SESSION['id_admin']) ||
    !isset($_SESSION['username_admin']) ||
    !is_numeric($_SESSION['id_admin']) ||
    (int) $_SESSION['id_admin'] <= 0
) {
    header("Location: login.php");
    exit;
}

// ==========================================
// 2. BATAS WAKTU SESSION
// ==========================================

$batas_waktu = 3600;

if (
    !isset($_SESSION['waktu_login']) ||
    (time() - (int) $_SESSION['waktu_login']) > $batas_waktu
) {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax'
            ]
        );
    }

    session_destroy();

    header("Location: login.php");
    exit;
}

// ==========================================
// 3. TOKEN CSRF AHP
// ==========================================

if (empty($_SESSION['csrf_hitung_ahp'])) {
    $_SESSION['csrf_hitung_ahp'] = bin2hex(random_bytes(32));
}

// ==========================================
// 4. TOKEN CSRF TOPSIS
// ==========================================

if (empty($_SESSION['csrf_hitung_topsis'])) {
    $_SESSION['csrf_hitung_topsis'] = bin2hex(random_bytes(32));
}

// ==========================================
// 5. DATA ADMIN
// ==========================================

$username = htmlspecialchars(
    (string) $_SESSION['username_admin'],
    ENT_QUOTES,
    'UTF-8'
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - SPK Gunung Sulawesi Utara</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="navbar">

    <div class="logo">
        GUNUNG<span>SULUT</span>
    </div>

    <nav>

        <a href="index.php">Lihat Website</a>

        <a href="hasil.php">Hasil TOPSIS</a>

        <a href="logout.php">Logout</a>

    </nav>

</header>

<section class="tentang">

    <h2>Dashboard Administrator</h2>

    <p>
        Selamat datang, <?php echo $username; ?>!
    </p>

    <p>
        Kelola perhitungan dan pengaturan
        Sistem Pendukung Keputusan Gunung Sulawesi Utara.
    </p>

</section>

<section class="gunung">

    <div class="gunung-card">

        <h3>Pengaturan AHP</h3>

        <p>
            Mengatur perbandingan tingkat kepentingan
            enam kriteria menggunakan metode AHP.
        </p>

        <a href="ahp.php" class="btn">
            Kelola AHP
        </a>

    </div>

    <div class="gunung-card">

        <h3>Perhitungan Bobot AHP</h3>

        <p>
            Menghitung bobot prioritas dan
            memeriksa konsistensi matriks AHP.
        </p>

        <form method="POST" action="hitung_ahp.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION['csrf_hitung_ahp'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <button type="submit" class="btn">
                Hitung AHP
            </button>

        </form>

    </div>

    <div class="gunung-card">

        <h3>Perhitungan TOPSIS</h3>

        <p>
            Menghitung nilai preferensi dan
            menentukan peringkat gunung terbaik.
        </p>

        <form method="POST" action="hitung_topsis.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION['csrf_hitung_topsis'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <button type="submit" class="btn">
                Hitung TOPSIS
            </button>

        </form>

    </div>

    <div class="gunung-card">

        <h3>Hasil Perangkingan</h3>

        <p>
            Melihat hasil perangkingan gunung
            berdasarkan metode AHP-TOPSIS.
        </p>

        <a href="hasil.php" class="btn">
            Lihat Hasil
        </a>

    </div>

</section>

<footer>

    <p>
        © 2026 SPK Gunung Sulawesi Utara |
        Dashboard Admin
    </p>

</footer>

</body>

</html>
