<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: dashboard.php');
    exit;
}

$kategoriList = [];
$resKat = mysqli_query($conn, 'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

$stmtAmbil = mysqli_prepare($conn, 'SELECT id, kategori_id, kode_barang, nama_barang, stok, status, foto FROM barang WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmtAmbil, 'i', $id);
mysqli_stmt_execute($stmtAmbil);
$resBarang = mysqli_stmt_get_result($stmtAmbil);
$barang = mysqli_fetch_assoc($resBarang);
mysqli_stmt_close($stmtAmbil);

if (!$barang) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeBarang = strtoupper(trim($_POST['kode_barang'] ?? ''));
    $namaBarang = trim($_POST['nama_barang'] ?? '');
    $kategoriId = (int) ($_POST['kategori_id'] ?? 0);
    $stokBaru = (int) ($_POST['stok'] ?? 0);
    $status = $_POST['status'] ?? 'Tersedia';
    $allowedStatus = ['Tersedia', 'Stok Menipis', 'Habis'];
    $fotoFinal = $barang['foto'];
    $fotoBaruTerupload = null;

    if ($kodeBarang === '' || $namaBarang === '' || $kategoriId <= 0) {
        $error = 'Kode barang, nama barang, dan kategori wajib diisi.';
    } elseif ($stokBaru < 0) {
        $error = 'Stok tidak boleh bernilai negatif.';
    } elseif (!in_array($status, $allowedStatus, true)) {
        $error = 'Status barang tidak valid.';
    }

    if ($error === '' && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Terjadi kesalahan saat mengunggah file.';
        } else {
            $maxSize = 2 * 1024 * 1024;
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
                $fotoBaruTerupload = 'brg_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (!move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $fotoBaruTerupload)) {
                    $error = 'Gagal menyimpan gambar baru.';
                    $fotoBaruTerupload = null;
                } else {
                    if (!empty($barang['foto'])) {
                        $fotoLama = '../assets/uploads/' . basename($barang['foto']);
                        if (file_exists($fotoLama)) {
                            unlink($fotoLama);
                        }
                    }
                    $fotoFinal = $fotoBaruTerupload;
                }
            }
        }
    }

    if ($error === '') {
        $cekKode = mysqli_prepare($conn, 'SELECT id FROM barang WHERE kode_barang = ? AND id != ? LIMIT 1');
        mysqli_stmt_bind_param($cekKode, 'si', $kodeBarang, $id);
        mysqli_stmt_execute($cekKode);
        mysqli_stmt_store_result($cekKode);

        if (mysqli_stmt_num_rows($cekKode) > 0) {
            $error = 'Kode barang sudah dipakai barang lain.';
        } else {
            $stmtUpdate = mysqli_prepare($conn, 'UPDATE barang SET kategori_id = ?, kode_barang = ?, nama_barang = ?, stok = ?, status = ?, foto = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmtUpdate, 'ississi', $kategoriId, $kodeBarang, $namaBarang, $stokBaru, $status, $fotoFinal, $id);

            if (mysqli_stmt_execute($stmtUpdate)) {
                $selisih = $stokBaru - (int) $barang['stok'];
                if ($selisih !== 0) {
                    $userId = (int) $_SESSION['user_id'];
                    $jenis = $selisih > 0 ? 'Masuk' : 'Keluar';
                    $jumlah = abs($selisih);
                    $ket = 'Penyesuaian stok via edit barang';
                    $stmtR = mysqli_prepare($conn, 'INSERT INTO riwayat_stok (barang_id, user_id, jenis, jumlah, keterangan) VALUES (?, ?, ?, ?, ?)');
                    mysqli_stmt_bind_param($stmtR, 'iisis', $id, $userId, $jenis, $jumlah, $ket);
                    mysqli_stmt_execute($stmtR);
                    mysqli_stmt_close($stmtR);
                }
                mysqli_stmt_close($stmtUpdate);
                mysqli_stmt_close($cekKode);
                header('Location: dashboard.php?msg=updated');
                exit;
            } else {
                $error = 'Gagal memperbarui data barang.';
            }
            mysqli_stmt_close($stmtUpdate);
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
    <title>Edit Barang - Sistem Manajemen Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="../index.php" class="brand">InventarisKu</a>
        <nav class="nav-menu" aria-label="Navigasi Edit Barang">
            <a href="dashboard.php">Dashboard</a>
            <a href="../auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
        </nav>
    </div>
</header>

<main class="main-content">
    <section class="form-card" style="margin: 0 auto;">
        <h1>Edit Barang</h1>
        <p class="subtitle">Perbarui detail barang, stok, atau foto inventaris.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label for="kode_barang">Kode Barang</label>
                <input type="text" id="kode_barang" name="kode_barang" value="<?= htmlspecialchars($_POST['kode_barang'] ?? $barang['kode_barang'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="nama_barang">Nama Barang</label>
                <input type="text" id="nama_barang" name="nama_barang" value="<?= htmlspecialchars($_POST['nama_barang'] ?? $barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="kategori_id">Kategori</label>
                <select id="kategori_id" name="kategori_id" required>
                    <?php
                    $katDipilih = (int) ($_POST['kategori_id'] ?? $barang['kategori_id']);
                    foreach ($kategoriList as $kat):
                    ?>
                        <option value="<?= (int) $kat['id'] ?>" <?= $katDipilih === (int) $kat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="stok">Jumlah Stok</label>
                <input type="number" id="stok" name="stok" min="0" value="<?= htmlspecialchars($_POST['stok'] ?? (string) $barang['stok'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="form-group">
                <label for="status">Status Ketersediaan</label>
                <select id="status" name="status">
                    <?php
                    $pilihanStatus = ['Tersedia', 'Stok Menipis', 'Habis'];
                    $statusDipilih = $_POST['status'] ?? $barang['status'];
                    foreach ($pilihanStatus as $st):
                    ?>
                        <option value="<?= $st ?>" <?= $statusDipilih === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Foto Saat Ini</label>
                <?php if (!empty($barang['foto']) && file_exists('../assets/uploads/' . basename($barang['foto']))): ?>
                    <div><img src="../assets/uploads/<?= htmlspecialchars(basename($barang['foto']), ENT_QUOTES, 'UTF-8') ?>" alt="Foto Barang" class="thumb-sm"></div>
                <?php else: ?>
                    <p class="user-badge">Belum ada foto.</p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="foto">Ganti Foto Barang (Opsional &mdash; Maks. 2 MB)</label>
                <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>

            <div class="actions-cell">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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
