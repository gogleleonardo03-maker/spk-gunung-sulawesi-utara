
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
// 3. VALIDASI BATAS WAKTU SESSION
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
// 4. VALIDASI METODE POST
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard_admin.php");
    exit;
}

// ==========================================
// 5. VALIDASI TOKEN CSRF
// ==========================================

$token_dikirim = $_POST['csrf_token'] ?? '';

if (
    !is_string($token_dikirim) ||
    empty($_SESSION['csrf_hitung_ahp']) ||
    !hash_equals(
        $_SESSION['csrf_hitung_ahp'],
        $token_dikirim
    )
) {
    http_response_code(403);
    exit("Permintaan tidak valid. Silakan kembali ke dashboard admin.");
}

// Token hanya digunakan sekali
unset($_SESSION['csrf_hitung_ahp']);

// ==========================================
// 6. KONEKSI DATABASE
// ==========================================

include 'koneksi.php';

mysqli_report(
    MYSQLI_REPORT_ERROR |
    MYSQLI_REPORT_STRICT
);

try {

    // ==========================================
    // 7. MENGAMBIL DATA KRITERIA
    // ==========================================

    $query = mysqli_query(
        $conn,
        "SELECT id_kriteria, kode_kriteria, nama_kriteria, jenis
         FROM kriteria
         ORDER BY id_kriteria ASC"
    );

    $kriteria = [];

    while ($row = mysqli_fetch_assoc($query)) {
        $kriteria[] = $row;
    }

    mysqli_free_result($query);

    $n = count($kriteria);

    if ($n < 2 || $n > 10) {
        throw new Exception(
            "Jumlah kriteria harus antara 2 sampai 10."
        );
    }

    // ==========================================
    // 8. MEMBUAT INDEKS KRITERIA
    // ==========================================

    $ids = [];

    foreach ($kriteria as $i => $item) {

        $id = (int) $item['id_kriteria'];

        if ($id <= 0 || isset($ids[$id])) {
            throw new Exception("ID kriteria tidak valid.");
        }

        $ids[$id] = $i;
    }

    // ==========================================
    // 9. MEMBUAT MATRIKS PERBANDINGAN
    // ==========================================

    $matriks = array_fill(
        0,
        $n,
        array_fill(0, $n, 0)
    );

    for ($i = 0; $i < $n; $i++) {
        $matriks[$i][$i] = 1;
    }

    $query_banding = mysqli_query(
        $conn,
        "SELECT id_kriteria_1, id_kriteria_2, nilai
         FROM perbandingan_ahp"
    );

    $jumlah_banding = mysqli_num_rows($query_banding);

    $jumlah_seharusnya = ($n * ($n - 1)) / 2;

    if ($jumlah_banding !== $jumlah_seharusnya) {
        throw new Exception(
            "Jumlah perbandingan AHP tidak lengkap."
        );
    }

    $pasangan_ditemukan = [];

    while ($row = mysqli_fetch_assoc($query_banding)) {

        $id1 = (int) $row['id_kriteria_1'];
        $id2 = (int) $row['id_kriteria_2'];
        $nilai = (float) $row['nilai'];

        // Memastikan ID tersedia
        if (
            !isset($ids[$id1]) ||
            !isset($ids[$id2])
        ) {
            throw new Exception(
                "ID kriteria pada perbandingan tidak valid."
            );
        }

        $i = $ids[$id1];
        $j = $ids[$id2];

        // Memastikan urutan pasangan benar
        if ($i >= $j) {
            throw new Exception(
                "Urutan pasangan perbandingan tidak valid."
            );
        }

        // Memastikan tidak ada pasangan ganda
        $kunci = $id1 . '_' . $id2;

        if (isset($pasangan_ditemukan[$kunci])) {
            throw new Exception(
                "Ditemukan pasangan perbandingan ganda."
            );
        }

        // Memvalidasi nilai perbandingan
        if (
            !is_finite($nilai) ||
            $nilai < 1 ||
            $nilai > 9 ||
            floor($nilai) != $nilai
        ) {
            throw new Exception(
                "Nilai perbandingan harus bilangan bulat 1 sampai 9."
            );
        }

        $pasangan_ditemukan[$kunci] = true;

        // Mengisi matriks
        $matriks[$i][$j] = $nilai;

        // Mengisi nilai kebalikan
        $matriks[$j][$i] = 1 / $nilai;
    }

    mysqli_free_result($query_banding);

    // ==========================================
    // 10. MEMASTIKAN SEMUA PASANGAN TERISI
    // ==========================================

    for ($i = 0; $i < $n; $i++) {

        for ($j = $i + 1; $j < $n; $j++) {

            $id1 = (int) $kriteria[$i]['id_kriteria'];
            $id2 = (int) $kriteria[$j]['id_kriteria'];

            $kunci = $id1 . '_' . $id2;

            if (!isset($pasangan_ditemukan[$kunci])) {
                throw new Exception(
                    "Masih ada pasangan perbandingan yang belum tersedia."
                );
            }
        }
    }

    // ==========================================
    // 11. MENGHITUNG GEOMETRIC MEAN
    // ==========================================

    $geomean = [];
    $total_geomean = 0;

    for ($i = 0; $i < $n; $i++) {

        $produk = 1;

        for ($j = 0; $j < $n; $j++) {
            $produk *= $matriks[$i][$j];
        }

        $geomean[$i] = pow($produk, 1 / $n);

        if (!is_finite($geomean[$i])) {
            throw new Exception(
                "Hasil geometric mean tidak valid."
            );
        }

        $total_geomean += $geomean[$i];
    }

    if (
        $total_geomean <= 0 ||
        !is_finite($total_geomean)
    ) {
        throw new Exception(
            "Total geometric mean tidak valid."
        );
    }

    // ==========================================
    // 12. MENGHITUNG BOBOT PRIORITAS
    // ==========================================

    $bobot = [];

    for ($i = 0; $i < $n; $i++) {

        $bobot[$i] = $geomean[$i] / $total_geomean;

        if (
            !is_finite($bobot[$i]) ||
            $bobot[$i] <= 0
        ) {
            throw new Exception(
                "Bobot prioritas tidak valid."
            );
        }
    }

    // ==========================================
    // 13. MENGHITUNG LAMBDA MAKSIMUM
    // ==========================================

    $lambda_total = 0;

    for ($i = 0; $i < $n; $i++) {

        $jumlah = 0;

        for ($j = 0; $j < $n; $j++) {

            $jumlah += (
                $matriks[$i][$j] *
                $bobot[$j]
            );
        }

        $lambda_total += (
            $jumlah / $bobot[$i]
        );
    }

    $lambda_max = $lambda_total / $n;

    if (!is_finite($lambda_max)) {
        throw new Exception(
            "Nilai lambda maksimum tidak valid."
        );
    }

    // ==========================================
    // 14. MENGHITUNG CI DAN CR
    // ==========================================

    $CI = ($lambda_max - $n) / ($n - 1);

    $CI = max(0, $CI);

    $RI = [
        1 => 0,
        2 => 0,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49
    ];

    if (!isset($RI[$n])) {
        throw new Exception(
            "Nilai RI belum tersedia."
        );
    }

    $CR = (
        $RI[$n] == 0
        ? 0
        : $CI / $RI[$n]
    );

    if (!is_finite($CR)) {
        throw new Exception(
            "Nilai CR tidak valid."
        );
    }

    // ==========================================
    // 15. MENENTUKAN KONSISTENSI
    // ==========================================

    $konsisten = ($CR <= 0.10);

    // ==========================================
    // 16. MENYIMPAN HASIL DENGAN TRANSAKSI
    // ==========================================

    mysqli_begin_transaction($conn);

    try {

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

        // Simpan bobot jika matriks konsisten
        if ($konsisten) {

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO bobot_ahp
                (id_kriteria, bobot)
                VALUES (?, ?)"
            );

            foreach ($kriteria as $i => $item) {

                $id = (int) $item['id_kriteria'];

                $nilai_bobot = $bobot[$i];

                mysqli_stmt_bind_param(
                    $stmt,
                    "id",
                    $id,
                    $nilai_bobot
                );

                mysqli_stmt_execute($stmt);
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_commit($conn);

    } catch (Throwable $e) {

        mysqli_rollback($conn);

        throw $e;
    }

    // ==========================================
    // 17. MEMBUAT TOKEN CSRF BARU
    // ==========================================

    $_SESSION['csrf_hitung_ahp'] = bin2hex(random_bytes(32));

    $_SESSION['csrf_hitung_topsis'] = bin2hex(random_bytes(32));

} catch (Throwable $e) {

    error_log(
        "Kesalahan perhitungan AHP: " .
        $e->getMessage()
    );

    http_response_code(500);

    exit(
        "Terjadi kesalahan dalam perhitungan AHP. " .
        "Silakan periksa data dan konfigurasi sistem."
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hasil Perhitungan AHP</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="navbar">

    <div class="logo">
        GUNUNG<span>SULUT</span>
    </div>

    <nav>
        <a href="index.php">Beranda</a>
        <a href="ahp.php">Perhitungan AHP</a>
        <a href="hasil.php">Hasil</a>
        <a href="dashboard_admin.php">Dashboard Admin</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<section class="tentang">

    <h2>Hasil Perhitungan AHP</h2>

    <p>
        Bobot prioritas setiap kriteria berdasarkan metode
        Analytical Hierarchy Process (AHP).
    </p>

</section>

<section class="gunung">

    <div class="gunung-card">

        <h3>Bobot Prioritas Kriteria</h3>

        <?php foreach ($kriteria as $i => $item) { ?>

            <p>

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $item['kode_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    echo " - ";

                    echo htmlspecialchars(
                        $item['nama_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </strong>:

                <?php echo number_format($bobot[$i], 6); ?>

            </p>

        <?php } ?>

        <hr>

        <p>
            <strong>Total Bobot:</strong>
            <?php echo number_format(array_sum($bobot), 6); ?>
        </p>

    </div>

    <div class="gunung-card">

        <h3>Uji Konsistensi AHP</h3>

        <p>
            Lambda Maksimum:
            <?php echo number_format($lambda_max, 6); ?>
        </p>

        <p>
            Consistency Index (CI):
            <?php echo number_format($CI, 6); ?>
        </p>

        <p>
            Consistency Ratio (CR):
            <?php echo number_format($CR, 6); ?>
        </p>

        <h3>
            <?php
            echo $konsisten
                ? "Matriks Konsisten"
                : "Matriks Belum Konsisten";
            ?>
        </h3>

        <p>
            <?php
            if ($konsisten) {

                echo "CR tidak lebih dari 0,10. Bobot berhasil disimpan ke database. Hasil TOPSIS lama telah dihapus. Silakan hitung TOPSIS kembali.";

            } else {

                echo "CR lebih dari 0,10. Perbaiki perbandingan AHP. Bobot dan hasil TOPSIS lama telah dihapus agar tidak digunakan.";

            }
            ?>
        </p>

        <a href="dashboard_admin.php" class="btn">
            Kembali ke Dashboard Admin
        </a>

    </div>

</section>

<footer>

    <p>
        © 2026 SPK Gunung Sulawesi Utara | Metode AHP-TOPSIS
    </p>

</footer>

</body>

</html>