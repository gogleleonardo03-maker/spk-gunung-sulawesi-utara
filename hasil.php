
<?php

include 'koneksi.php';

// Daftar foto berdasarkan ID gunung
$foto_gunung = [
    1 => 'klabat.jpeg',
    2 => 'lokon.jpeg',
    3 => 'mahawu.jpeg',
    4 => 'soputan.jpeg',
    5 => 'tampusu.jpeg',
    6 => 'empung.jpeg'
];

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // ==========================================
    // 1. MENGHITUNG JUMLAH RESPONDEN
    // ==========================================

    $query_responden = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM responden"
    );

    $total_responden = (int) mysqli_fetch_assoc(
        $query_responden
    )['total'];

    // ==========================================
    // 2. MENGHITUNG JUMLAH DATA PENILAIAN
    // ==========================================

    $query_penilaian = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM penilaian"
    );

    $total_penilaian = (int) mysqli_fetch_assoc(
        $query_penilaian
    )['total'];

    // ==========================================
    // 3. MENGHITUNG JUMLAH GUNUNG AKTIF
    // ==========================================

    $query_gunung = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total
         FROM gunung
         WHERE status_aktif = 1"
    );

    $total_gunung = (int) mysqli_fetch_assoc(
        $query_gunung
    )['total'];

    // ==========================================
    // 4. MENGHITUNG JUMLAH KRITERIA
    // ==========================================

    $query_kriteria = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM kriteria"
    );

    $total_kriteria = (int) mysqli_fetch_assoc(
        $query_kriteria
    )['total'];

    // ==========================================
    // 5. MEMERIKSA KELENGKAPAN PENILAIAN
    // ==========================================

    $data_lengkap = false;
    $jumlah_seharusnya = 0;
    $jumlah_belum_dinilai = 0;

    if (
        $total_responden > 0 &&
        $total_gunung > 0 &&
        $total_kriteria > 0
    ) {

        $jumlah_seharusnya =
            $total_responden *
            $total_gunung *
            $total_kriteria;

        /*
         * Memeriksa setiap kombinasi:
         * responden x gunung aktif x kriteria.
         *
         * Jika belum ada penilaian untuk salah satu
         * kombinasi, maka data dianggap belum lengkap.
         */

        $query_kelengkapan = mysqli_query(
            $conn,
            "SELECT COUNT(*) AS total_belum
             FROM responden r
             CROSS JOIN gunung g
             CROSS JOIN kriteria k
             LEFT JOIN penilaian p
                ON p.id_responden = r.id_responden
                AND p.id_gunung = g.id_gunung
                AND p.id_kriteria = k.id_kriteria
             WHERE g.status_aktif = 1
                AND p.id_penilaian IS NULL"
        );

        $jumlah_belum_dinilai = (int) mysqli_fetch_assoc(
            $query_kelengkapan
        )['total_belum'];

        $data_lengkap = (
            $jumlah_belum_dinilai === 0
        );
    }

    // ==========================================
    // 6. MENGAMBIL HASIL TOPSIS
    // ==========================================

    $query_hasil = mysqli_query(
        $conn,
        "SELECT
            h.id_gunung,
            h.nilai_preferensi,
            h.peringkat,
            h.created_at,
            g.nama_gunung,
            g.lokasi
         FROM hasil_topsis h
         INNER JOIN gunung g
            ON h.id_gunung = g.id_gunung
         WHERE g.status_aktif = 1
         ORDER BY h.peringkat ASC"
    );

    $hasil_topsis = [];
    $gunung_yang_memiliki_hasil = [];

    while ($row = mysqli_fetch_assoc($query_hasil)) {

        $hasil_topsis[] = $row;

        $gunung_yang_memiliki_hasil[] = (int) $row['id_gunung'];
    }

    $jumlah_hasil = count($hasil_topsis);

    $jumlah_gunung_dengan_hasil = count(
        array_unique($gunung_yang_memiliki_hasil)
    );

    // ==========================================
    // 7. MEMERIKSA WAKTU PENILAIAN TERAKHIR
    // ==========================================

    $query_waktu_penilaian = mysqli_query(
        $conn,
        "SELECT MAX(created_at) AS terakhir
         FROM penilaian"
    );

    $waktu_penilaian_terakhir = mysqli_fetch_assoc(
        $query_waktu_penilaian
    )['terakhir'];

    // ==========================================
    // 8. MEMERIKSA WAKTU PERHITUNGAN TOPSIS
    // ==========================================

    $query_waktu_hasil = mysqli_query(
        $conn,
        "SELECT MAX(created_at) AS terakhir
         FROM hasil_topsis"
    );

    $waktu_hasil_terakhir = mysqli_fetch_assoc(
        $query_waktu_hasil
    )['terakhir'];

    // ==========================================
    // 9. MEMERIKSA APAKAH HASIL MASIH TERBARU
    // ==========================================

    $hasil_terbaru = false;

    if (
        !empty($waktu_penilaian_terakhir) &&
        !empty($waktu_hasil_terakhir)
    ) {

        $hasil_terbaru = (
            strtotime($waktu_hasil_terakhir) >=
            strtotime($waktu_penilaian_terakhir)
        );
    }

    // ==========================================
    // 10. VALIDASI AKHIR HASIL SPK
    // ==========================================

    $hasil_valid = (
        $data_lengkap &&
        $total_gunung > 0 &&
        $jumlah_hasil === $total_gunung &&
        $jumlah_gunung_dengan_hasil === $total_gunung &&
        $hasil_terbaru
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    die("Terjadi kesalahan saat mengambil data hasil SPK.");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Hasil SPK Gunung Sulawesi Utara</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .foto-gunung {
            width: 100%;
            height: 230px;
            object-fit: cover;
            border-radius: 15px;
            margin: 10px 0 15px;
            display: block;
        }

        .foto-tidak-tersedia {
            width: 100%;
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8f1ec;
            color: #28594d;
            border-radius: 15px;
            margin: 10px 0 15px;
        }
    </style>

</head>

<body>

<header class="navbar">

    <div class="logo">
        GUNUNG<span>SULUT</span>
    </div>

    <nav>

        <a href="index.php">Beranda</a>

        <a href="index.php#gunung">Data Gunung</a>

        <a href="penilaian.php">Penilaian</a>

        <a href="hasil.php">Hasil</a>

    </nav>

</header>

<section class="tentang">

    <h2>Hasil Perangkingan Gunung</h2>

    <p>
        Hasil Sistem Pendukung Keputusan menggunakan
        metode AHP dan TOPSIS untuk menentukan
        gunung terbaik di Sulawesi Utara.
    </p>

</section>

<section class="gunung">

    <!-- ==================================
         STATISTIK PENILAIAN
    =================================== -->

    <div class="gunung-card">

        <h3>Statistik Penilaian</h3>

        <p>
            Total Responden:

            <strong>
                <?php echo $total_responden; ?>
            </strong>
        </p>

        <p>
            Total Data Penilaian:

            <strong>
                <?php echo $total_penilaian; ?>
            </strong>
        </p>

        <p>
            Total Gunung Aktif:

            <strong>
                <?php echo $total_gunung; ?>
            </strong>
        </p>

    </div>

    <!-- ==================================
         MENAMPILKAN HASIL TOPSIS
    =================================== -->

    <?php if ($hasil_valid) { ?>

        <?php foreach ($hasil_topsis as $hasil) { ?>

            <div class="gunung-card">

                <?php
                    $id_gunung = (int) $hasil['id_gunung'];

                    $nama_foto = $foto_gunung[$id_gunung] ?? '';

                    $lokasi_foto = 'images/gunung/' . $nama_foto;

                    $file_foto = __DIR__ . '/' . $lokasi_foto;
                ?>

                <?php if ($nama_foto !== '' && file_exists($file_foto)) { ?>

                    <img
                        src="<?php echo htmlspecialchars($lokasi_foto, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($hasil['nama_gunung'], ENT_QUOTES, 'UTF-8'); ?>"
                        class="foto-gunung"
                    >

                <?php } else { ?>

                    <div class="foto-tidak-tersedia">
                        Foto belum tersedia
                    </div>

                <?php } ?>

                <h3>
                    Peringkat
                    <?php echo (int) $hasil['peringkat']; ?>
                </h3>

                <h2>

                    <?php

                    echo htmlspecialchars(
                        $hasil['nama_gunung'],
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    ?>

                </h2>

                <p>

                    Lokasi:

                    <?php

                    echo htmlspecialchars(
                        $hasil['lokasi'],
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    ?>

                </p>

                <p>

                    Nilai Preferensi TOPSIS:

                    <strong>

                        <?php

                        echo number_format(
                            (float) $hasil['nilai_preferensi'],
                            6,
                            ',',
                            '.'
                        );

                        ?>

                    </strong>

                </p>

            </div>

        <?php } ?>

    <!-- ==================================
         JIKA HASIL BELUM VALID
    =================================== -->

    <?php } else { ?>

        <div class="gunung-card">

            <h3>
                Hasil Belum Tersedia atau Perlu Diperbarui
            </h3>

            <?php if ($total_responden === 0) { ?>

                <p>
                    Belum ada responden yang memberikan penilaian.
                    Hasil perangkingan akan tersedia setelah
                    data penilaian terkumpul.
                </p>

            <?php } elseif ($total_gunung === 0) { ?>

                <p>
                    Belum terdapat gunung yang berstatus aktif.
                    Admin perlu mengaktifkan data gunung terlebih dahulu.
                </p>

            <?php } elseif (!$data_lengkap) { ?>

                <p>
                    Data penilaian belum lengkap.

                    Masih terdapat
                    <strong>
                        <?php echo $jumlah_belum_dinilai; ?>
                    </strong>
                    kombinasi penilaian yang belum diisi.

                    Pastikan setiap responden telah memberikan
                    penilaian terhadap seluruh gunung aktif
                    dan seluruh kriteria.
                </p>

            <?php } elseif (!$hasil_terbaru) { ?>

                <p>
                    Terdapat penilaian baru setelah perhitungan
                    TOPSIS terakhir.

                    Admin perlu menjalankan kembali
                    perhitungan TOPSIS agar hasil perangkingan
                    menggunakan data penilaian terbaru.
                </p>

            <?php } else { ?>

                <p>
                    Hasil TOPSIS belum tersedia atau jumlah
                    hasil perangkingan belum sesuai dengan
                    jumlah gunung aktif.

                    Admin perlu menjalankan kembali
                    perhitungan TOPSIS.
                </p>

            <?php } ?>

        </div>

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