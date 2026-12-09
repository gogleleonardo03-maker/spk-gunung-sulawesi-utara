
<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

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

try {

    // Mengambil seluruh data gunung yang aktif
    $query = mysqli_query(
        $conn,
        "SELECT
            id_gunung,
            nama_gunung,
            lokasi,
            ketinggian,
            deskripsi
         FROM gunung
         WHERE status_aktif = 1
         ORDER BY nama_gunung ASC"
    );

    $daftar_gunung = [];

    while ($row = mysqli_fetch_assoc($query)) {
        $daftar_gunung[] = $row;
    }

    $total_gunung = count($daftar_gunung);

    // Menghitung jumlah kriteria
    $query_kriteria = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM kriteria"
    );

    $total_kriteria = (int) mysqli_fetch_assoc(
        $query_kriteria
    )['total'];

    // Menghitung jumlah responden
    $query_responden = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM responden"
    );

    $total_responden = (int) mysqli_fetch_assoc(
        $query_responden
    )['total'];

} catch (Throwable $e) {

    error_log($e->getMessage());

    die("Terjadi kesalahan saat mengambil data website.");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SPK Gunung Sulawesi Utara | AHP-TOPSIS</title>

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

<!-- NAVIGASI -->
<header class="navbar">

    <div class="logo">
        GUNUNG<span>SULUT</span>
    </div>

    <nav>
        <a href="index.php">Beranda</a>
        <a href="#gunung">Data Gunung</a>
        <a href="penilaian.php">Penilaian</a>
        <a href="hasil.php">Hasil</a>
    </nav>

</header>

<!-- HERO SECTION -->
<section class="tentang">

    <h1>
        Jelajahi Keindahan Gunung Sulawesi Utara
    </h1>

    <p>
        Temukan gunung terbaik di Sulawesi Utara melalui
        Sistem Pendukung Keputusan menggunakan metode
        Analytical Hierarchy Process (AHP) dan
        Technique for Order Preference by Similarity
        to Ideal Solution (TOPSIS).
    </p>

    <a href="penilaian.php" class="btn">
        Mulai Berikan Penilaian
    </a>

    <a href="hasil.php" class="btn">
        Lihat Hasil Perangkingan
    </a>

</section>

<!-- STATISTIK -->
<section class="gunung">

    <div class="gunung-card">

        <h3>Statistik Website</h3>

        <p>
            Total Gunung Aktif:
            <strong><?php echo $total_gunung; ?></strong>
        </p>

        <p>
            Total Kriteria:
            <strong><?php echo $total_kriteria; ?></strong>
        </p>

        <p>
            Total Responden:
            <strong><?php echo $total_responden; ?></strong>
        </p>

    </div>

</section>

<!-- DAFTAR GUNUNG -->
<section class="gunung" id="gunung">

    <h2>Daftar Gunung Sulawesi Utara</h2>

    <p>
        Berikut adalah daftar gunung yang menjadi alternatif
        dalam sistem pendukung keputusan ini.
    </p>

    <?php if ($total_gunung > 0) { ?>

        <?php foreach ($daftar_gunung as $gunung) { ?>

            <?php
                $id_gunung = (int) $gunung['id_gunung'];

                $nama_foto = $foto_gunung[$id_gunung] ?? '';

                $lokasi_foto = 'images/gunung/' . $nama_foto;

                $file_foto = __DIR__ . '/' . $lokasi_foto;
            ?>

            <div class="gunung-card">

                <h3>
                    <?php
                    echo htmlspecialchars(
                        $gunung['nama_gunung'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </h3>

                <?php if ($nama_foto !== '' && file_exists($file_foto)) { ?>

                    <img
                        src="<?php echo htmlspecialchars($lokasi_foto, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($gunung['nama_gunung'], ENT_QUOTES, 'UTF-8'); ?>"
                        class="foto-gunung"
                    >

                <?php } else { ?>

                    <div class="foto-tidak-tersedia">
                        Foto belum tersedia
                    </div>

                <?php } ?>

                <p>
                    <strong>Lokasi:</strong>
                    <?php
                    echo htmlspecialchars(
                        $gunung['lokasi'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </p>

                <p>
                    <strong>Ketinggian:</strong>
                    <?php
                    echo number_format(
                        (float) $gunung['ketinggian'],
                        0,
                        ',',
                        '.'
                    );
                    ?> mdpl
                </p>

                <p>
                    <strong>Deskripsi:</strong>
                    <?php
                    echo nl2br(
                        htmlspecialchars(
                            $gunung['deskripsi'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        )
                    );
                    ?>
                </p>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="gunung-card">

            <h3>Belum Ada Data Gunung</h3>

            <p>
                Saat ini belum ada data gunung aktif
                yang tersedia dalam sistem.
            </p>

        </div>

    <?php } ?>

</section>

<!-- INFORMASI METODE -->
<section class="tentang">

    <h2>Metode yang Digunakan</h2>

    <div class="gunung-card">

        <h3>Analytical Hierarchy Process (AHP)</h3>

        <p>
            AHP digunakan untuk menentukan bobot kepentingan
            setiap kriteria berdasarkan perbandingan berpasangan.
        </p>

    </div>

    <div class="gunung-card">

        <h3>Technique for Order Preference by Similarity to Ideal Solution (TOPSIS)</h3>

        <p>
            TOPSIS digunakan untuk menghitung nilai preferensi
            setiap gunung dan menentukan urutan peringkat
            berdasarkan kriteria yang telah ditentukan.
        </p>

    </div>

</section>

<!-- AJAKAN PENILAIAN -->
<section class="tentang">

    <h2>Partisipasi Anda Sangat Berarti!</h2>

    <p>
        Bantu menentukan gunung terbaik di Sulawesi Utara
        dengan memberikan penilaian berdasarkan kriteria
        yang tersedia.
    </p>

    <a href="penilaian.php" class="btn">
        Isi Formulir Penilaian
    </a>

</section>

<!-- FOOTER -->
<footer>

    <p>
        © 2026 SPK Gunung Sulawesi Utara |
        Metode AHP-TOPSIS
    </p>

</footer>

</body>
</html>