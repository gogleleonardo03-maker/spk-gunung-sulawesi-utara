
<?php

include 'koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ==========================================
// 1. MEMERIKSA METODE PENGIRIMAN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: penilaian.php");
    exit;
}


// ==========================================
// 2. VALIDASI DATA RESPONDEN
// ==========================================

if (
    !isset($_POST['nama_responden']) ||
    !is_string($_POST['nama_responden']) ||
    !isset($_POST['email']) ||
    !is_string($_POST['email'])
) {
    die("Format data responden tidak valid.");
}

$nama = trim($_POST['nama_responden']);
$email = trim($_POST['email']);

$id_gunung_input = $_POST['id_gunung'] ?? [];
$nilai = $_POST['nilai'] ?? [];

if (
    $nama === '' ||
    !is_array($id_gunung_input) ||
    !is_array($nilai) ||
    empty($id_gunung_input) ||
    empty($nilai)
) {
    die("Data penilaian tidak lengkap.");
}


// ==========================================
// 3. VALIDASI PANJANG NAMA DAN EMAIL
// ==========================================

if (
    mb_strlen($nama, 'UTF-8') > 100 ||
    mb_strlen($email, 'UTF-8') > 150
) {
    die("Nama atau email terlalu panjang.");
}


// ==========================================
// 4. VALIDASI EMAIL
// ==========================================

if (
    $email !== '' &&
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    die("Format email tidak valid.");
}


// ==========================================
// 5. VALIDASI ID GUNUNG
// ==========================================

$id_gunung = [];

foreach ($id_gunung_input as $id) {

    if (
        !is_string($id) ||
        !preg_match('/^[1-9][0-9]*$/', $id)
    ) {
        die("ID gunung tidak valid.");
    }

    $id_valid = filter_var(
        $id,
        FILTER_VALIDATE_INT
    );

    if (
        $id_valid === false ||
        $id_valid <= 0
    ) {
        die("ID gunung tidak valid.");
    }

    $id_gunung[] = $id_valid;
}


// ==========================================
// 6. MEMERIKSA ID GUNUNG GANDA
// ==========================================

if (
    count($id_gunung) !==
    count(array_unique($id_gunung))
) {
    die("Terdapat ID gunung yang sama.");
}


// ==========================================
// 7. MENGAMBIL DATA KRITERIA
// ==========================================

$result = mysqli_query(
    $conn,
    "SELECT id_kriteria, kode_kriteria
     FROM kriteria
     ORDER BY id_kriteria ASC"
);

$kriteria_valid = [];

while ($row = mysqli_fetch_assoc($result)) {

    $kriteria_valid[(int) $row['id_kriteria']] =
        $row['kode_kriteria'];
}

if (empty($kriteria_valid)) {
    die("Data kriteria belum tersedia.");
}


// ==========================================
// 8. MEMASTIKAN KRITERIA C3 TERSEDIA
// ==========================================

if (!in_array('C3', $kriteria_valid, true)) {
    die("Kriteria C3 tidak ditemukan.");
}


// ==========================================
// 9. MENGAMBIL DATA GUNUNG AKTIF
// ==========================================

$result = mysqli_query(
    $conn,
    "SELECT id_gunung
     FROM gunung
     WHERE status_aktif = 1
     ORDER BY id_gunung ASC"
);

$gunung_valid = [];

while ($row = mysqli_fetch_assoc($result)) {

    $gunung_valid[] = (int) $row['id_gunung'];
}


// ==========================================
// 10. MEMBANDINGKAN DAFTAR GUNUNG
// ==========================================

sort($id_gunung);
sort($gunung_valid);

if (
    empty($gunung_valid) ||
    $id_gunung !== $gunung_valid
) {
    die("Data gunung tidak sesuai.");
}


// ==========================================
// 11. MEMERIKSA JUMLAH DATA PENILAIAN
// ==========================================

if (count($nilai) !== count($id_gunung)) {
    die("Jumlah data penilaian tidak sesuai.");
}


// ==========================================
// 12. PERSIAPAN TRANSAKSI DAN LOCK
// ==========================================

$transaksi_dimulai = false;
$lock_diperoleh = false;

try {

    // ==========================================
    // 13. MEMPEROLEH MYSQL NAMED LOCK
    // ==========================================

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
            "Sistem sedang memproses data lain. Silakan coba kembali."
        );
    }

    $lock_diperoleh = true;


    // ==========================================
    // 14. MEMULAI TRANSAKSI
    // ==========================================

    mysqli_begin_transaction($conn);

    $transaksi_dimulai = true;


    // ==========================================
    // 15. MENYIMPAN DATA RESPONDEN
    // ==========================================

    $stmt_responden = mysqli_prepare(
        $conn,
        "INSERT INTO responden
        (nama_responden, email)
        VALUES (?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt_responden,
        "ss",
        $nama,
        $email
    );

    mysqli_stmt_execute($stmt_responden);

    $id_responden = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt_responden);


    // ==========================================
    // 16. MENYIAPKAN PENYIMPANAN PENILAIAN
    // ==========================================

    $stmt_penilaian = mysqli_prepare(
        $conn,
        "INSERT INTO penilaian
        (id_responden, id_gunung, id_kriteria, nilai)
        VALUES (?, ?, ?, ?)"
    );


    // ==========================================
    // 17. MENYIMPAN SELURUH NILAI KRITERIA
    // ==========================================

    foreach ($id_gunung as $id) {

        if (
            !isset($nilai[$id]) ||
            !is_array($nilai[$id]) ||
            count($nilai[$id]) !== count($kriteria_valid)
        ) {
            throw new Exception(
                "Penilaian belum lengkap."
            );
        }


        $id_input_kriteria = array_keys($nilai[$id]);

        foreach ($id_input_kriteria as $key) {

            if (
                !(is_int($key) && $key > 0) &&
                !(is_string($key) && ctype_digit($key))
            ) {
                throw new Exception(
                    "ID kriteria tidak valid."
                );
            }
        }


        $id_input_kriteria = array_map(
            'intval',
            $id_input_kriteria
        );

        $id_valid_kriteria = array_keys($kriteria_valid);

        sort($id_input_kriteria);
        sort($id_valid_kriteria);

        if (
            $id_input_kriteria !==
            $id_valid_kriteria
        ) {
            throw new Exception(
                "Daftar kriteria tidak sesuai."
            );
        }


        foreach ($kriteria_valid as $id_kriteria => $kode) {

            if (!isset($nilai[$id][$id_kriteria])) {
                throw new Exception(
                    "Ada kriteria yang belum dinilai."
                );
            }

            if (!is_scalar($nilai[$id][$id_kriteria])) {
                throw new Exception(
                    "Format nilai tidak valid."
                );
            }

            $input = trim(
                (string) $nilai[$id][$id_kriteria]
            );


            // Validasi khusus C3: biaya rupiah
            if ($kode === 'C3') {

                if (!preg_match('/^[0-9]+$/', $input)) {
                    throw new Exception(
                        "Biaya pendakian harus berupa angka rupiah."
                    );
                }

                $skor = filter_var(
                    $input,
                    FILTER_VALIDATE_INT
                );

                if (
                    $skor === false ||
                    $skor <= 0 ||
                    $skor > 2147483647
                ) {
                    throw new Exception(
                        "Biaya pendakian harus antara 1 sampai 2147483647 rupiah."
                    );
                }

            } else {

                if (!preg_match('/^[1-5]$/', $input)) {
                    throw new Exception(
                        "Nilai kriteria harus antara 1 sampai 5."
                    );
                }

                $skor = (int) $input;
            }


            mysqli_stmt_bind_param(
                $stmt_penilaian,
                "iiid",
                $id_responden,
                $id,
                $id_kriteria,
                $skor
            );

            mysqli_stmt_execute($stmt_penilaian);
        }
    }

    mysqli_stmt_close($stmt_penilaian);


    // ==========================================
    // 18. MENGHAPUS HASIL TOPSIS LAMA
    // ==========================================

    mysqli_query(
        $conn,
        "DELETE FROM hasil_topsis"
    );


    // ==========================================
    // 19. MENYELESAIKAN TRANSAKSI
    // ==========================================

    mysqli_commit($conn);

    $transaksi_dimulai = false;

    $berhasil = true;


} catch (Throwable $e) {

    if ($transaksi_dimulai) {

        try {

            mysqli_rollback($conn);

        } catch (Throwable $rollback_error) {

            error_log(
                "Kesalahan rollback: " .
                $rollback_error->getMessage()
            );
        }
    }

    error_log(
        "Kesalahan proses penilaian: " .
        $e->getMessage()
    );

    $berhasil = false;

    $pesan_error =
        "Penilaian gagal disimpan. " .
        "Silakan coba kembali nanti.";


} finally {

    // ==========================================
    // 20. MELEPASKAN MYSQL NAMED LOCK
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
                "Gagal melepaskan lock penilaian: " .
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

    <title>Proses Penilaian</title>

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
    </nav>

</header>


<section class="tentang">

    <?php if ($berhasil) { ?>

        <h2>Terima Kasih!</h2>

        <p>
            Penilaian Anda berhasil disimpan.
        </p>

        <p>
            Hasil perangkingan akan diperbarui
            setelah admin menjalankan kembali
            perhitungan TOPSIS.
        </p>

        <a href="index.php" class="btn">
            Kembali ke Beranda
        </a>

    <?php } else { ?>

        <h2>Penilaian Gagal</h2>

        <p>

            <?php

            echo htmlspecialchars(
                $pesan_error,
                ENT_QUOTES,
                'UTF-8'
            );

            ?>

        </p>

        <a href="penilaian.php" class="btn">
            Kembali ke Formulir
        </a>

    <?php } ?>

</section>


<footer>

    <p>
        © 2026 SPK Gunung Sulawesi Utara |
        Metode AHP-TOPSIS
    </p>

</footer>

</body>

</html>
