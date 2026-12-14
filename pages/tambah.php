<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$kategoriList = [];
$resKat = mysqli_query($conn, 'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeBarang = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $namaBarang = trim($_POST['nama_barang'] ?? '');
    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? 0);
    $status = $_POST['status'] ?? 'Tersedia';
    $allowedStatus = ['Tersedia', 'Stok Menipis', 'Habis'];
    $namaFileBaru = null;

    if ($kodeBarang === '' || $namaBarang === '' || $kategoriId <= 0) {
        $error = 'Kode barang, nama barang, dan kategori wajib diisi.';
    } elseif ($stok < 0) {
        $error = 'Stok tidak boleh bernilai negatif.';
    } elseif (!in_array($status, $allowedStatus, true)) {
        $error = 'Status barang tidak valid.';
    }

    // Validasi & upload gambar jika ada file dipilih
    if ($error === '' && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Terjadi kesalahan saat mengunggah file.';
        } else {
            $maxSize = 2 * 1024 * 1024; // 2 MB
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['foto']['tmp_name']);
            finfo_close($finfo);
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

            if ($_FILES['foto']['size'] > $maxSize) {
                $error = 'Ukuran gambar maksimal 2 MB.';
            } elseif (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
                $error = 'Format gambar harus JPG, JPEG, PNG, atau WEBP.';
            } else {
                $uploadDir = '../assets/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $namaFileBaru = 'brg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $namaFileBaru)) {
                    $error = 'Gagal menyimpan gambar ke folder uploads.';
                    $namaFileBaru = null;
                }
            }
        }
    }

    if ($error === '') {
        // Cek duplikasi kode barang
        $cekKode = mysqli_prepare($conn, 'SELECT id FROM barang WHERE kode_barang = ? LIMIT 1');
        mysqli_stmt_bind_param($cekKode, 's', $kodeBarang);
        mysqli_stmt_execute($cekKode);
        mysqli_stmt_store_result($cekKode);

        if (mysqli_stmt_num_rows($cekKode) > 0) {
            $error = 'Kode barang sudah digunakan.';
            if ($namaFileBaru !== null && file_exists('../assets/uploads/' . $namaFileBaru)) {
                unlink('../assets/uploads/' . $namaFileBaru);
            }
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO barang (kategori_id, kode_barang, nama_barang, stok, status, foto) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'ississ', $kategoriId, $kodeBarang, $namaBarang, $stok, $status, $namaFileBaru);

            if (mysqli_stmt_execute($stmt)) {
                $barangBaruId = mysqli_insert_id($conn);
                if ($stok > 0) {
                    $userId = (int) $_SESSION['user_id'];
                    $jenis = 'Masuk';
                    $ket = 'Stok awal barang baru';
                    $stmtRiwayat = mysqli_prepare($conn, 'INSERT INTO riwayat_stok (barang_id, user_id, jenis, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)');
                    mysqli_stmt_bind_param($stmtRiwayat, 'iisis', $barangBaruId, $userId, $jenis, $stok, $ket);
                    mysqli_stmt_execute($stmtRiwayat);
                    mysqli_stmt_close($stmtRiwayat);
                }
                mysqli_stmt_close($stmt);
                mysqli_stmt_close($cekKode);
                header('Location: dashboard.php?msg=added');
                exit;
            } else {
                $error = 'Gagal menyimpan data barang.';
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($cekKode);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - Sistem Manajemen Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="../index.php" class="brand">InventarisKu</a>
        <nav class="nav-menu" aria-label="Navigasi Tambah Barang">
            <a href="dashboard.php">Dashboard</a>
            <a href="../auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
        </nav>
    </div>
</header>

<main class="main-content">
    <section class="form-card" style="margin: 0 auto;">
        <h1>Tambah Barang Baru</h1>
        <p class="subtitle">Lengkapi informasi barang dan unggah foto bila diperlukan.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label for="kode_barang">Kode Barang</label>
                <input type="text" id="kode_barang" name="kode_barang" placeholder="Contoh: BRG-005" value="<?= htmlspecialchars($_POST['kode_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="nama_barang">Nama Barang</label>
                <input type="text" id="nama_barang" name="nama_barang" value="<?= htmlspecialchars($_POST['nama_barang'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="kategori_id">Kategori</label>
                <select id="kategori_id" name="kategori_id" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($kategoriList as $kat): ?>
                        <option value="<?= (int) $kat['id'] ?>" <?= ((int) ($_POST['kategori_id'] ?? 0)) === (int) $kat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="stok">Jumlah Stok</label>
                <input type="number" id="stok" name="stok" min="0" value="<?= htmlspecialchars($_POST['stok'] ?? '0', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="status">Status Ketersediaan</label>
                <select id="status" name="status">
                    <?php
                    $pilihanStatus = ['Tersedia', 'Stok Menipis', 'Habis'];
                    $statusDipilih = $_POST['status'] ?? 'Tersedia';
                    foreach ($pilihanStatus as $st):
                    ?>
                        <option value="<?= $st ?>" <?= $statusDipilih === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="foto">Foto Barang (JPG, JPEG, PNG, WEBP &mdash; Maks. 2 MB)</label>
                <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>

            <div class="actions-cell">
                <button type="submit" class="btn btn-primary">Simpan Barang</button>
                <a href="dashboard.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </section>
</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sistem Manajemen Inventaris Barang &mdash; Pemrograman Web Dasar</p>
    </div>
</footer>
</body>
</html>
