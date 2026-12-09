
<?php

// Pengaturan cookie session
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
    header("Location: logout.php");
    exit;
}

// ==========================================
// 3. TOKEN CSRF
// ==========================================

if (empty($_SESSION['csrf_ahp'])) {
    $_SESSION['csrf_ahp'] = bin2hex(random_bytes(32));
}

// ==========================================
// 4. KONEKSI DATABASE
// ==========================================

include 'koneksi.php';

// Mengambil data kriteria
$query_kriteria = mysqli_query(
    $conn,
    "SELECT * FROM kriteria ORDER BY id_kriteria ASC"
);

if (!$query_kriteria) {
    die("Gagal mengambil data kriteria.");
}

$kriteria_list = [];

while ($row = mysqli_fetch_assoc($query_kriteria)) {
    $kriteria_list[] = $row;
}

// Memastikan jumlah kriteria mencukupi
if (count($kriteria_list) < 2) {
    die("Minimal harus tersedia dua kriteria untuk perbandingan AHP.");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Perhitungan AHP - SPK Gunung Sulawesi Utara</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="navbar">

    <div class="logo">
        GUNUNG<span>SULUT</span>
    </div>

    <nav>

        <a href="index.php">Beranda</a>

        <a href="penilaian.php">Penilaian</a>

        <a href="hasil.php">Hasil</a>

        <a href="ahp.php">Perhitungan AHP</a>

        <a href="logout.php">Logout</a>

    </nav>

</header>

<section class="tentang">

    <h2>Perbandingan Kriteria AHP</h2>

    <p>
        Admin menentukan tingkat kepentingan setiap
        kriteria menggunakan skala Saaty 1 sampai 9.
    </p>

</section>

<section class="gunung">

    <form action="simpan_ahp.php" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php
                echo htmlspecialchars(
                    $_SESSION['csrf_ahp'],
                    ENT_QUOTES,
                    'UTF-8'
                );
            ?>"
        >

        <div class="gunung-card">

            <h3>Daftar Kriteria</h3>

            <?php foreach ($kriteria_list as $kriteria) { ?>

                <p>

                    <strong>
                        <?php
                        echo htmlspecialchars(
                            $kriteria['kode_kriteria'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>
                    </strong>
                    -

                    <?php
                    echo htmlspecialchars(
                        $kriteria['nama_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </p>

            <?php } ?>

        </div>

        <div class="gunung-card">

            <h3>Matriks Perbandingan Berpasangan</h3>

            <p>
                Bandingkan kriteria pertama dengan kriteria kedua.
                Nilai 1 berarti sama penting, sedangkan nilai 9
                berarti mutlak lebih penting.
            </p>

            <?php

            $jumlah = count($kriteria_list);

            for ($i = 0; $i < $jumlah; $i++) {

                for ($j = $i + 1; $j < $jumlah; $j++) {

                    $k1 = $kriteria_list[$i];
                    $k2 = $kriteria_list[$j];

                    $id_k1 = (int) $k1['id_kriteria'];
                    $id_k2 = (int) $k2['id_kriteria'];

            ?>

                <label>

                    <?php
                    echo htmlspecialchars(
                        $k1['kode_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                    -

                    <?php
                    echo htmlspecialchars(
                        $k1['nama_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                    dibandingkan dengan

                    <?php
                    echo htmlspecialchars(
                        $k2['kode_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                    -

                    <?php
                    echo htmlspecialchars(
                        $k2['nama_kriteria'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                </label>

                <select
                    name="perbandingan[<?php echo $id_k1; ?>][<?php echo $id_k2; ?>]"
                    required
                >

                    <option value="">
                        Pilih tingkat kepentingan
                    </option>

                    <option value="1">1 - Sama penting</option>
                    <option value="2">2 - Nilai antara 1 dan 3</option>
                    <option value="3">3 - Sedikit lebih penting</option>
                    <option value="4">4 - Nilai antara 3 dan 5</option>
                    <option value="5">5 - Lebih penting</option>
                    <option value="6">6 - Nilai antara 5 dan 7</option>
                    <option value="7">7 - Sangat lebih penting</option>
                    <option value="8">8 - Nilai antara 7 dan 9</option>
                    <option value="9">9 - Mutlak lebih penting</option>

                </select>

            <?php

                }
            }

            ?>

        </div>

        <button type="submit" class="btn">
            Simpan Perbandingan AHP
        </button>

    </form>

</section>

<footer>

    <p>
        © 2026 SPK Gunung Sulawesi Utara | Metode AHP-TOPSIS
    </p>

</footer>

</body>

</html>
