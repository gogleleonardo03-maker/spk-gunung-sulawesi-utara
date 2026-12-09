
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
    (int) $_SESSION['id_admin'] <= 0 ||
    !is_string($_SESSION['username_admin'])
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
    !is_numeric($_SESSION['waktu_login']) ||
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
    empty($_SESSION['csrf_hitung_topsis']) ||
    !hash_equals(
        $_SESSION['csrf_hitung_topsis'],
        $token_dikirim
    )
) {

    http_response_code(403);

    die(
        "Permintaan tidak valid. " .
        "Silakan kembali ke dashboard admin."
    );
}

// Token hanya dapat digunakan sekali.
unset($_SESSION['csrf_hitung_topsis']);


// ==========================================
// 6. KONEKSI DATABASE
// ==========================================

include 'koneksi.php';

$transaksi_dimulai = false;
$lock_diperoleh = false;

$berhasil = false;
$pesan_error = '';

$total_responden = 0;
$gunung = [];
$kriteria = [];
$hasil = [];

try {

    // ==========================================
    // 7. MENGUNCI PROSES PENILAIAN DAN TOPSIS
    // ==========================================

    /*
     * Nama lock ini harus sama dengan yang
     * digunakan oleh proses_penilaian.php.
     *
     * Lock diperoleh sebelum membaca data agar
     * penilaian baru tidak masuk ketika proses
     * perhitungan sedang berlangsung.
     */

    $query_lock = mysqli_query(
        $conn,
        "SELECT GET_LOCK(
            'spk_penilaian_topsis',
            30
        ) AS lock_status"
    );

    $data_lock = mysqli_fetch_assoc($query_lock);

    if (
        !isset($data_lock['lock_status']) ||
        (int) $data_lock['lock_status'] !== 1
    ) {
        throw new Exception(
            "Gagal memperoleh penguncian proses TOPSIS."
        );
    }

    $lock_diperoleh = true;


    // ==========================================
    // 8. MENGAMBIL DATA KRITERIA DAN BOBOT AHP
    // ==========================================

    $query_kriteria = mysqli_query(
        $conn,
        "SELECT
            k.id_kriteria,
            k.kode_kriteria,
            k.nama_kriteria,
            k.jenis,
            b.bobot
         FROM kriteria k
         INNER JOIN bobot_ahp b
            ON k.id_kriteria = b.id_kriteria
         ORDER BY k.id_kriteria ASC"
    );

    while ($row = mysqli_fetch_assoc($query_kriteria)) {

        $row['id_kriteria'] = (int) $row['id_kriteria'];
        $row['bobot'] = (float) $row['bobot'];

        if (
            !is_finite($row['bobot']) ||
            $row['bobot'] <= 0
        ) {
            throw new Exception(
                "Bobot AHP tidak valid."
            );
        }

        if (
            $row['jenis'] !== 'benefit' &&
            $row['jenis'] !== 'cost'
        ) {
            throw new Exception(
                "Jenis kriteria tidak valid."
            );
        }

        $kriteria[] = $row;
    }

    if (empty($kriteria)) {

        throw new Exception(
            "Bobot AHP belum tersedia. Hitung AHP terlebih dahulu."
        );
    }


    // ==========================================
    // 9. MEMASTIKAN JUMLAH BOBOT LENGKAP
    // ==========================================

    $query_jumlah_kriteria = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM kriteria"
    );

    $jumlah_kriteria = (int) mysqli_fetch_assoc(
        $query_jumlah_kriteria
    )['total'];

    if (
        count($kriteria) !== $jumlah_kriteria ||
        $jumlah_kriteria === 0
    ) {
        throw new Exception(
            "Bobot AHP belum lengkap untuk semua kriteria."
        );
    }


    // ==========================================
    // 10. MEMERIKSA TOTAL BOBOT
    // ==========================================

    $total_bobot = 0;

    foreach ($kriteria as $k) {
        $total_bobot += $k['bobot'];
    }

    if (
        !is_finite($total_bobot) ||
        abs($total_bobot - 1) > 0.0001
    ) {
        throw new Exception(
            "Total bobot AHP tidak valid. Hitung ulang AHP."
        );
    }


    // ==========================================
    // 11. MENGAMBIL DATA GUNUNG AKTIF
    // ==========================================

    $query_gunung = mysqli_query(
        $conn,
        "SELECT
            id_gunung,
            nama_gunung
         FROM gunung
         WHERE status_aktif = 1
         ORDER BY id_gunung ASC"
    );

    while ($row = mysqli_fetch_assoc($query_gunung)) {

        $row['id_gunung'] = (int) $row['id_gunung'];

        $gunung[] = $row;
    }

    if (empty($gunung)) {
        throw new Exception(
            "Tidak ada gunung aktif."
        );
    }


    // ==========================================
    // 12. MEMERIKSA JUMLAH RESPONDEN
    // ==========================================

    $query_responden = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM responden"
    );

    $total_responden = (int) mysqli_fetch_assoc(
        $query_responden
    )['total'];

    if ($total_responden === 0) {

        throw new Exception(
            "Belum ada responden yang memberikan penilaian."
        );
    }


    // ==========================================
    // 13. MENGHITUNG RATA-RATA NILAI
    // ==========================================

    $query_rata = mysqli_query(
        $conn,
        "SELECT
            p.id_gunung,
            p.id_kriteria,
            AVG(p.nilai) AS rata_rata,
            COUNT(DISTINCT p.id_responden) AS jumlah_responden
         FROM penilaian p
         INNER JOIN gunung g
            ON p.id_gunung = g.id_gunung
         INNER JOIN kriteria k
            ON p.id_kriteria = k.id_kriteria
         WHERE g.status_aktif = 1
         GROUP BY
            p.id_gunung,
            p.id_kriteria"
    );

    $matriks = [];
    $jumlah_nilai = [];

    while ($row = mysqli_fetch_assoc($query_rata)) {

        $id_gunung = (int) $row['id_gunung'];

        $id_kriteria = (int) $row['id_kriteria'];

        $rata_rata = (float) $row['rata_rata'];

        if (
            !is_finite($rata_rata) ||
            $rata_rata < 0
        ) {
            throw new Exception(
                "Data penilaian tidak valid."
            );
        }

        $matriks[$id_gunung][$id_kriteria] =
            $rata_rata;

        $jumlah_nilai[$id_gunung][$id_kriteria] =
            (int) $row['jumlah_responden'];
    }


    // ==========================================
    // 14. MEMASTIKAN DATA PENILAIAN LENGKAP
    // ==========================================

    foreach ($gunung as $g) {

        $id = (int) $g['id_gunung'];

        foreach ($kriteria as $k) {

            $id_k = (int) $k['id_kriteria'];

            if (
                !isset($matriks[$id][$id_k]) ||
                !isset($jumlah_nilai[$id][$id_k]) ||
                $jumlah_nilai[$id][$id_k] !== $total_responden
            ) {

                throw new Exception(
                    "Data penilaian belum lengkap untuk " .
                    $g['nama_gunung'] .
                    " pada kriteria " .
                    $k['kode_kriteria'] .
                    ". Pastikan setiap responden menilai semua gunung."
                );
            }
        }
    }


    // ==========================================
    // 15. NORMALISASI MATRIKS KEPUTUSAN
    // ==========================================

    $normalisasi = [];

    foreach ($kriteria as $k) {

        $id_k = (int) $k['id_kriteria'];

        $pembagi = 0;

        foreach ($gunung as $g) {

            $id_g = (int) $g['id_gunung'];

            $pembagi += pow(
                $matriks[$id_g][$id_k],
                2
            );
        }

        $pembagi = sqrt($pembagi);

        if (
            !is_finite($pembagi) ||
            $pembagi <= 0
        ) {

            throw new Exception(
                "Normalisasi gagal pada " .
                $k['kode_kriteria'] .
                ". Periksa nilai penilaian."
            );
        }

        foreach ($gunung as $g) {

            $id_g = (int) $g['id_gunung'];

            $normalisasi[$id_g][$id_k] =
                $matriks[$id_g][$id_k] / $pembagi;
        }
    }


    // ==========================================
    // 16. MATRIKS NORMALISASI TERBOBOT
    // ==========================================

    $terbobot = [];

    foreach ($gunung as $g) {

        $id_g = (int) $g['id_gunung'];

        foreach ($kriteria as $k) {

            $id_k = (int) $k['id_kriteria'];

            $terbobot[$id_g][$id_k] =
                $normalisasi[$id_g][$id_k] *
                $k['bobot'];
        }
    }


    // ==========================================
    // 17. SOLUSI IDEAL POSITIF DAN NEGATIF
    // ==========================================

    $ideal_positif = [];
    $ideal_negatif = [];

    foreach ($kriteria as $k) {

        $id_k = (int) $k['id_kriteria'];

        $nilai_kolom = [];

        foreach ($gunung as $g) {

            $id_g = (int) $g['id_gunung'];

            $nilai_kolom[] =
                $terbobot[$id_g][$id_k];
        }

        if ($k['jenis'] === 'benefit') {

            $ideal_positif[$id_k] =
                max($nilai_kolom);

            $ideal_negatif[$id_k] =
                min($nilai_kolom);

        } elseif ($k['jenis'] === 'cost') {

            $ideal_positif[$id_k] =
                min($nilai_kolom);

            $ideal_negatif[$id_k] =
                max($nilai_kolom);
        }
    }


    // ==========================================
    // 18. MENGHITUNG JARAK SOLUSI IDEAL
    // ==========================================

    $hasil = [];

    foreach ($gunung as $g) {

        $id_g = (int) $g['id_gunung'];

        $d_positif = 0;
        $d_negatif = 0;

        foreach ($kriteria as $k) {

            $id_k = (int) $k['id_kriteria'];

            $d_positif += pow(
                $terbobot[$id_g][$id_k] -
                $ideal_positif[$id_k],
                2
            );

            $d_negatif += pow(
                $terbobot[$id_g][$id_k] -
                $ideal_negatif[$id_k],
                2
            );
        }

        $d_positif = sqrt($d_positif);
        $d_negatif = sqrt($d_negatif);

        $penyebut = $d_positif + $d_negatif;

        /*
         * Jika seluruh alternatif memiliki
         * nilai identik pada semua kriteria,
         * kedua jarak bernilai nol.
         *
         * Dalam kondisi ini seluruh alternatif
         * dianggap setara dan diberi nilai 0.5.
         */

        if ($penyebut <= 1.0E-15) {

            $preferensi = 0.5;

        } else {

            $preferensi = $d_negatif / $penyebut;
        }

        if (
            !is_finite($preferensi) ||
            $preferensi < 0 ||
            $preferensi > 1
        ) {
            throw new Exception(
                "Nilai preferensi TOPSIS tidak valid."
            );
        }

        $hasil[] = [
            'id_gunung' => $id_g,
            'nama_gunung' => $g['nama_gunung'],
            'nilai_preferensi' => $preferensi
        ];
    }


    // ==========================================
    // 19. MENGURUTKAN NILAI PREFERENSI
    // ==========================================

    usort($hasil, function ($a, $b) {

        $perbandingan =
            $b['nilai_preferensi']
            <=>
            $a['nilai_preferensi'];

        // Jika nilai sama, urutkan nama
        // secara alfabetis agar tampilan konsisten.

        if ($perbandingan === 0) {

            return strcasecmp(
                $a['nama_gunung'],
                $b['nama_gunung']
            );
        }

        return $perbandingan;
    });


    // ==========================================
    // 20. MENENTUKAN PERINGKAT
    // ==========================================

    $peringkat = 1;
    $nilai_sebelumnya = null;

    foreach ($hasil as $index => &$row) {

        $nilai_sekarang =
            $row['nilai_preferensi'];

        if ($nilai_sebelumnya !== null) {

            if (
                abs(
                    $nilai_sebelumnya -
                    $nilai_sekarang
                ) > 1.0E-12
            ) {

                $peringkat = $index + 1;
            }
        }

        $row['peringkat'] = $peringkat;

        $nilai_sebelumnya = $nilai_sekarang;
    }

    unset($row);


    // ==========================================
    // 21. MENYIMPAN HASIL TOPSIS
    // ==========================================

    mysqli_begin_transaction($conn);

    $transaksi_dimulai = true;

    // Menghapus hasil perhitungan sebelumnya
    mysqli_query(
        $conn,
        "DELETE FROM hasil_topsis"
    );

    // Menyiapkan query penyimpanan
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO hasil_topsis
        (
            id_gunung,
            nilai_preferensi,
            peringkat
        )
        VALUES (?, ?, ?)"
    );

    foreach ($hasil as $row) {

        $id_g = (int) $row['id_gunung'];

        $nilai_preferensi =
            (float) $row['nilai_preferensi'];

        $peringkat = (int) $row['peringkat'];

        mysqli_stmt_bind_param(
            $stmt,
            "idi",
            $id_g,
            $nilai_preferensi,
            $peringkat
        );

        mysqli_stmt_execute($stmt);
    }

    mysqli_stmt_close($stmt);


    // ==========================================
    // 22. MENYELESAIKAN TRANSAKSI
    // ==========================================

    mysqli_commit($conn);

    $transaksi_dimulai = false;

    $berhasil = true;


} catch (Throwable $e) {

    // Membatalkan transaksi jika masih aktif
    if ($transaksi_dimulai) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                $rollback_error->getMessage()
            );
        }
    }

    // Detail kesalahan hanya masuk log server
    error_log(
        "Kesalahan perhitungan TOPSIS: " .
        $e->getMessage()
    );

    $pesan_error =
        "Perhitungan TOPSIS gagal dilakukan. " .
        "Silakan periksa data penilaian dan bobot AHP.";

    $berhasil = false;


} finally {

    // ==========================================
    // 23. MELEPASKAN MYSQL NAMED LOCK
    // ==========================================

    if ($lock_diperoleh) {

        try {

            mysqli_query(
                $conn,
                "SELECT RELEASE_LOCK(
                    'spk_penilaian_topsis'
                )"
            );

        } catch (Throwable $lock_error) {

            error_log(
                "Gagal melepaskan lock TOPSIS: " .
                $lock_error->getMessage()
            );
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hasil Perhitungan TOPSIS</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="navbar">

    <div class="logo">
        GUNUNG<span>SULUT</span>
    </div>

    <nav>

        <a href="index.php">Beranda</a>

        <a href="hasil.php">Hasil</a>

        <a href="dashboard_admin.php">Dashboard Admin</a>

        <a href="logout.php">Logout</a>

    </nav>

</header>


<section class="tentang">

    <?php if ($berhasil) { ?>

        <h2>Perhitungan TOPSIS Berhasil!</h2>

        <p>
            Perhitungan berhasil dilakukan dan hasil
            perangkingan telah disimpan.
        </p>

    <?php } else { ?>

        <h2>Perhitungan TOPSIS Belum Dapat Dilakukan</h2>

        <p>

            <?php

            echo htmlspecialchars(
                $pesan_error,
                ENT_QUOTES,
                'UTF-8'
            );

            ?>

        </p>

    <?php } ?>

</section>


<?php if ($berhasil) { ?>

<section class="gunung">

    <div class="gunung-card">

        <h3>Informasi Perhitungan</h3>

        <p>

            Total responden:

            <strong>
                <?php echo $total_responden; ?>
            </strong>

        </p>

        <p>

            Jumlah gunung:

            <strong>
                <?php echo count($gunung); ?>
            </strong>

        </p>

        <p>

            Jumlah kriteria:

            <strong>
                <?php echo count($kriteria); ?>
            </strong>

        </p>

        <p>
            Hasil berhasil disimpan ke database.
        </p>

    </div>


    <?php foreach ($hasil as $row) { ?>

        <div class="gunung-card">

            <h3>
                Peringkat
                <?php echo (int) $row['peringkat']; ?>
            </h3>

            <h2>

                <?php

                echo htmlspecialchars(
                    $row['nama_gunung'],
                    ENT_QUOTES,
                    'UTF-8'
                );

                ?>

            </h2>

            <p>

                Nilai Preferensi:

                <strong>

                    <?php

                    echo number_format(
                        $row['nilai_preferensi'],
                        6,
                        ',',
                        '.'
                    );

                    ?>

                </strong>

            </p>

        </div>

    <?php } ?>

</section>

<?php } ?>


<footer>

    <p>
        © 2026 SPK Gunung Sulawesi Utara |
        Metode AHP-TOPSIS
    </p>

</footer>

</body>

</html>
