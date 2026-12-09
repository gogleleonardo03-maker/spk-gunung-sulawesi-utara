
<?php
session_start();

include 'koneksi.php';

// Jika admin sudah login
if (
    isset($_SESSION['id_admin']) &&
    (int) $_SESSION['id_admin'] > 0
) {
    header("Location: dashboard_admin.php");
    exit;
}

$pesan = '';

// ==========================================
// 1. BATAS PERCOBAAN LOGIN
// ==========================================

if (!isset($_SESSION['percobaan_login'])) {
    $_SESSION['percobaan_login'] = 0;
}

// ==========================================
// 2. PROSES LOGIN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($_SESSION['percobaan_login'] >= 5) {

        $pesan = "Terlalu banyak percobaan login. Silakan coba kembali dengan membuka sesi browser baru.";

    } else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validasi input
        if (
            !is_string($username) ||
            !is_string($password) ||
            $username === '' ||
            $password === ''
        ) {

            $pesan = "Username dan password wajib diisi.";

        } elseif (
            strlen($username) > 50 ||
            strlen($password) > 255
        ) {

            $pesan = "Username atau password tidak valid.";

        } else {

            try {

                // ==========================================
                // 3. MENCARI ADMIN
                // ==========================================

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id_admin, username, password
                     FROM admin
                     WHERE username = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "s",
                    $username
                );

                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                $admin = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                // ==========================================
                // 4. MEMERIKSA PASSWORD
                // ==========================================

                if (
                    $admin &&
                    password_verify(
                        $password,
                        $admin['password']
                    )
                ) {

                    // Perbarui ID session
                    session_regenerate_id(true);

                    // Simpan identitas admin
                    $_SESSION['id_admin'] =
                        (int) $admin['id_admin'];

                    $_SESSION['username_admin'] =
                        $admin['username'];

                    // Reset percobaan login
                    $_SESSION['percobaan_login'] = 0;

                    // Waktu login
                    $_SESSION['waktu_login'] = time();

                    header("Location: dashboard_admin.php");
                    exit;

                } else {

                    $_SESSION['percobaan_login']++;

                    $sisa = 5 - $_SESSION['percobaan_login'];

                    if ($sisa > 0) {

                        $pesan = "Username atau password salah. Sisa percobaan: " . $sisa;

                    } else {

                        $pesan = "Terlalu banyak percobaan login. Silakan coba kembali dengan sesi browser baru.";
                    }
                }

            } catch (Throwable $e) {

                error_log($e->getMessage());

                $pesan = "Terjadi kesalahan pada sistem login. Silakan coba kembali.";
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

    <title>Login Admin - SPK Gunung Sulawesi Utara</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<section class="tentang">

    <h2>Login Administrator</h2>

    <p>
        Masuk untuk mengelola sistem
        SPK Gunung Sulawesi Utara.
    </p>

</section>

<section class="gunung">

    <div class="gunung-card">

        <?php if ($pesan !== '') { ?>

            <p style="color: red;">

                <?php
                echo htmlspecialchars(
                    $pesan,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

            </p>

        <?php } ?>

        <form method="POST" action="login.php">

            <label>Username</label>

            <input
                type="text"
                name="username"
                maxlength="50"
                required
                autocomplete="username"
                placeholder="Masukkan username"
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                maxlength="255"
                required
                autocomplete="current-password"
                placeholder="Masukkan password"
            >

            <button type="submit" class="btn">
                Login
            </button>

        </form>

        <p>
            <a href="index.php">Kembali ke Beranda</a>
        </p>

    </div>

</section>

</body>

</html>
