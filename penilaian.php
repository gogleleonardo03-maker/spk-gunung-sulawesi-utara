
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

// Mengambil data gunung aktif
$query_gunung = mysqli_query(
    $conn,
    "SELECT * FROM gunung WHERE status_aktif = 1"
);

if (!$query_gunung) {
    die("Gagal mengambil data gunung.");
}

// Mengambil data kriteria
$query_kriteria = mysqli_query(
    $conn,
    "SELECT * FROM kriteria ORDER BY id_kriteria ASC"
);

if (!$query_kriteria) {
    die("Gagal mengambil data kriteria.");
}

// Memeriksa ketersediaan data
if (mysqli_num_rows($query_gunung) === 0) {
    die("Belum ada data gunung yang tersedia.");
}

if (mysqli_num_rows($query_kriteria) === 0) {
    die("Belum ada kriteria penilaian.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Penilaian Gunung</title>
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
    <div class="logo">GUNUNG<span>SULUT</span></div>

    <nav>
        <a href="index.php">Beranda</a>
        <a href="index.php#gunung">Data Gunung</a>
        <a href="penilaian.php">Penilaian</a>
    </nav>
</header>

<section class="tentang">
    <h2>Formulir Penilaian Gunung</h2>

    <p>
        Berikan penilaian terhadap gunung di Sulawesi Utara
        berdasarkan enam kriteria yang tersedia.
    </p>
</section>

<section class="gunung">

    <form action="proses_penilaian.php" method="POST">

        <div class="gunung-card">
            <h3>Data Responden</h3>

            <label>Nama Responden</label>
            <input
                type="text"
                name="nama_responden"
                maxlength="100"
                required
                placeholder="Masukkan nama Anda"
            >

            <label>Email (Opsional)</label>
            <input
                type="email"
                name="email"
                maxlength="150"
                placeholder="Masukkan email Anda"
            >
        </div>

        <?php while ($gunung = mysqli_fetch_assoc($query_gunung)) { ?>

        <?php
            $id_gunung = (int)$gunung['id_gunung'];

            $nama_foto = $foto_gunung[$id_gunung] ?? '';
            $lokasi_foto = 'images/gunung/' . $nama_foto;

            $file_foto = __DIR__ . '/' . $lokasi_foto;
        ?>

        <div class="gunung-card">

            <h3>
                <?php echo htmlspecialchars($gunung['nama_gunung']); ?>
            </h3>

            <?php if ($nama_foto !== '' && file_exists($file_foto)) { ?>

                <img
                    src="<?php echo htmlspecialchars($lokasi_foto); ?>"
                    alt="<?php echo htmlspecialchars($gunung['nama_gunung']); ?>"
                    class="foto-gunung"
                >

            <?php } else { ?>

                <div class="foto-tidak-tersedia">
                    Foto belum tersedia
                </div>

            <?php } ?>

            <p>
                Lokasi:
                <?php echo htmlspecialchars($gunung['lokasi']); ?>
            </p>

            <input
                type="hidden"
                name="id_gunung[]"
                value="<?php echo $id_gunung; ?>"
            >

            <?php
            mysqli_data_seek($query_kriteria, 0);

            while ($kriteria = mysqli_fetch_assoc($query_kriteria)) {
                $id_kriteria = (int)$kriteria['id_kriteria'];
                $nama_kriteria = htmlspecialchars($kriteria['nama_kriteria']);
            ?>

                <label>
                    <?php echo $nama_kriteria; ?>
                </label>

                <?php if ($kriteria['kode_kriteria'] === 'C3') { ?>

                    <input
                        type="number"
                        name="nilai[<?php echo $id_gunung; ?>][<?php echo $id_kriteria; ?>]"
                        min="1"
                        max="2147483647"
                        step="1"
                        required
                        placeholder="Masukkan biaya dalam rupiah"
                    >

                    <small>
                        Masukkan total biaya pendakian dalam rupiah.
                        Contoh: 50000
                    </small>

                <?php } else { ?>

                    <select
                        name="nilai[<?php echo $id_gunung; ?>][<?php echo $id_kriteria; ?>]"
                        required
                    >
                        <option value="">Pilih nilai</option>
                        <option value="1">1 - Sangat Buruk</option>
                        <option value="2">2 - Buruk</option>
                        <option value="3">3 - Cukup</option>
                        <option value="4">4 - Baik</option>
                        <option value="5">5 - Sangat Baik</option>
                    </select>

                <?php } ?>

            <?php } ?>

        </div>

        <?php } ?>

        <button type="submit" class="btn">
            Kirim Penilaian
        </button>

    </form>

</section>

<footer>
    <p>© 2026 SPK Gunung Sulawesi Utara | Metode AHP-TOPSIS</p>
</footer>

</body>
</html>
