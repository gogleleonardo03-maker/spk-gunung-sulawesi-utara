
<?php

// ==========================================
// 1. PENGATURAN SESSION
// ==========================================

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

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ==========================================
// 2. VALIDASI LOGIN ADMIN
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
// 3. VALIDASI SESSION TIMEOUT
// ==========================================

$batas_waktu = 3600;

if (
    !isset($_SESSION['waktu_login']) ||
    (time() - (int) $_SESSION['waktu_login']) > $batas_waktu
) {
    header("Location: logout.php");
    exit;
}

// ==========================================
// 4. VALIDASI METODE POST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ahp.php");
    exit;
}

// ==========================================
// 5. VALIDASI CSRF
// ==========================================

$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_ahp']) ||
    !hash_equals($_SESSION['csrf_ahp'], $token)
) {
    http_response_code(403);
    exit("Permintaan tidak valid. Silakan kembali ke halaman AHP.");
}

// ==========================================
// 6. KONEKSI DATABASE
// ==========================================

include 'koneksi.php';

// Aktifkan mode strict setelah koneksi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$stmt = null;

try {

    // ==========================================
    // 7. VALIDASI DATA PERBANDINGAN
    // ==========================================

    $perbandingan = $_POST['perbandingan'] ?? [];

    if (!is_array($perbandingan)) {
        throw new Exception("Format data perbandingan tidak valid.");
    }

    $query = mysqli_query(
        $conn,
        "SELECT id_kriteria
         FROM kriteria
         ORDER BY id_kriteria ASC"
    );

    $ids = [];

    while ($data = mysqli_fetch_assoc($query)) {
        $ids[] = (int) $data['id_kriteria'];
    }

    mysqli_free_result($query);

    $jumlah = count($ids);

    if ($jumlah < 2) {
        throw new Exception("Minimal tersedia dua kriteria.");
    }

    $jumlah_diharapkan = ($jumlah * ($jumlah - 1)) / 2;

    if (count($perbandingan) !== $jumlah - 1) {
        throw new Exception("Jumlah data perbandingan tidak sesuai.");
    }

    $jumlah_diterima = 0;

    for ($i = 0; $i < $jumlah; $i++) {

        for ($j = $i + 1; $j < $jumlah; $j++) {

            $id1 = $ids[$i];
            $id2 = $ids[$j];

            if (
                !isset($perbandingan[$id1]) ||
                !is_array($perbandingan[$id1]) ||
                !array_key_exists($id2, $perbandingan[$id1])
            ) {
                throw new Exception("Data perbandingan belum lengkap.");
            }

            $nilai = $perbandingan[$id1][$id2];

            if (
                !is_string($nilai) ||
                !preg_match('/^[1-9]$/', $nilai)
            ) {
                throw new Exception(
                    "Nilai perbandingan harus berupa bilangan bulat 1 sampai 9."
                );
            }

            $jumlah_diterima++;
        }
    }

    if ($jumlah_diterima !== $jumlah_diharapkan) {
        throw new Exception("Jumlah perbandingan tidak sesuai.");
    }

    // ==========================================
    // 8. TRANSAKSI PENYIMPANAN
    // ==========================================

    mysqli_begin_transaction($conn);

    try {

        // Hapus perbandingan lama
        mysqli_query(
            $conn,
            "DELETE FROM perbandingan_ahp"
        );

        // Hapus bobot AHP lama
        mysqli_query(
            $conn,
            "DELETE FROM bobot_ahp"
        );

        // Hapus hasil TOPSIS lama
        mysqli_query(
            $conn,
            "DELETE FROM hasil_topsis"
        );

        // Siapkan penyimpanan perbandingan baru
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO perbandingan_ahp
            (id_kriteria_1, id_kriteria_2, nilai)
            VALUES (?, ?, ?)"
        );

        for ($i = 0; $i < $jumlah; $i++) {

            for ($j = $i + 1; $j < $jumlah; $j++) {

                $id1 = $ids[$i];
                $id2 = $ids[$j];

                $nilai = (float) $perbandingan[$id1][$id2];

                mysqli_stmt_bind_param(
                    $stmt,
                    "iid",
                    $id1,
                    $id2,
                    $nilai
                );

                mysqli_stmt_execute($stmt);
            }
        }

        mysqli_stmt_close($stmt);
        $stmt = null;

        mysqli_commit($conn);

        // Perbarui token CSRF
        $_SESSION['csrf_ahp'] = bin2hex(random_bytes(32));

        // Buat token baru untuk perhitungan AHP
        $_SESSION['csrf_hitung_ahp'] = bin2hex(random_bytes(32));

        // Buat token baru untuk perhitungan TOPSIS
        $_SESSION['csrf_hitung_topsis'] = bin2hex(random_bytes(32));

        // ==========================================
        // 9. TAMPILAN BERHASIL
        // ==========================================

        ?>

        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Perbandingan AHP Tersimpan</title>
            <link rel="stylesheet" href="style.css">
        </head>
        <body>

        <section class="tentang">

            <h2>Perbandingan AHP Berhasil Disimpan!</h2>

            <p>
                Seluruh perbandingan berhasil disimpan.
                Bobot AHP lama dan hasil TOPSIS lama telah dibatalkan.
            </p>

            <p>
                Silakan hitung kembali bobot AHP sebelum
                menjalankan perhitungan TOPSIS.
            </p>

            <a href="ahp.php" class="btn">
                Kembali ke Pengaturan AHP
            </a>

            <a href="dashboard_admin.php" class="btn">
                Ke Dashboard Admin
            </a>

        </section>

        </body>
        </html>

        <?php

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        throw $e;
    }

} catch (Throwable $e) {

    if ($stmt !== null) {
        mysqli_stmt_close($stmt);
    }

    error_log("Kesalahan penyimpanan AHP: " . $e->getMessage());

    http_response_code(500);

    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Gagal Menyimpan AHP</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>

    <section class="tentang">

        <h2>Gagal Menyimpan Perbandingan AHP</h2>

        <p>
            Terjadi kesalahan saat menyimpan data.
            Silakan periksa kembali dan coba lagi.
        </p>

        <a href="ahp.php" class="btn">
            Kembali ke Pengaturan AHP
        </a>

        <a href="dashboard_admin.php" class="btn">
            Dashboard Admin
        </a>

    </section>

    </body>
    </html>

    <?php
}

?>
