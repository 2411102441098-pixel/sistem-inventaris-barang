<?php
session_start();
require_once 'config/koneksi.php';

$keyword = trim($_GET['q'] ?? '');
$kategoriId = (int) ($_GET['kategori'] ?? 0);

// Ambil daftar kategori untuk filter
$kategoriList = [];
$resKat = mysqli_query($conn, 'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

// Query barang dengan relasi kategori
$sql = 'SELECT b.id, b.kode_barang, b.nama_barang, b.stok, b.status, b.foto, k.nama_kategori
        FROM barang b
        INNER JOIN kategori k ON b.kategori_id = k.id
        WHERE 1=1';
$params = [];
$types = '';

if ($keyword !== '') {
    $sql .= ' AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
    $like = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

if ($kategoriId > 0) {
    $sql .= ' AND b.kategori_id = ?';
    $params[] = $kategoriId;
    $types .= 'i';
}

$sql .= ' ORDER BY b.id DESC';

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Inventaris - Sistem Manajemen Inventaris Barang</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="index.php" class="brand">InventarisKu</a>
        <nav class="nav-menu" aria-label="Navigasi Utama">
            <a href="index.php">Katalog</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php $namaUser = $_SESSION['nama'] ?? 'Pengguna'; ?>
                <a href="pages/dashboard.php">Dashboard</a>
                <a href="auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
                <span class="account-badge" title="<?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>" aria-label="Akun: <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>">
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 21a8 8 0 0 0-16 0"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </span>
            <?php else: ?>
                <a href="auth/login.php" class="btn btn-outline btn-sm">Login</a>
                <a href="auth/register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main-content">
    <section class="hero-section">
        <span class="hero-tag">Katalog Inventaris</span>
        <h1>Sistem Manajemen Inventaris Barang</h1>
        <p>Pantau ketersediaan stok barang, kategori, dan status inventaris secara langsung.</p>
    </section>

    <section class="filter-section">
        <form method="GET" action="index.php" class="filter-form">
            <input
                type="text"
                name="q"
                placeholder="Cari nama atau kode barang..."
                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
            >
            <select name="kategori" aria-label="Filter Kategori">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= $kategoriId === (int) $kat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            <?php if ($keyword !== '' || $kategoriId > 0): ?>
                <a href="index.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="grid-cards">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($item = mysqli_fetch_assoc($result)): ?>
                <?php
                $badgeClass = 'badge-ok';
                if ($item['status'] === 'Stok Menipis') {
                    $badgeClass = 'badge-warn';
                } elseif ($item['status'] === 'Habis') {
                    $badgeClass = 'badge-danger';
                }
                $fotoAman = !empty($item['foto']) ? basename($item['foto']) : '';
                ?>
                <article class="card">
                    <div class="card-img">
                        <?php if ($fotoAman !== '' && file_exists('assets/uploads/' . $fotoAman)): ?>
                            <img src="assets/uploads/<?= htmlspecialchars($fotoAman, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <span class="img-placeholder">Tanpa Foto</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="card-top">
                            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="item-code"><?= htmlspecialchars($item['kode_barang'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <h2><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <span class="card-category"><?= htmlspecialchars($item['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="card-footer-info">
                            <p class="item-stock">Stok: <strong><?= (int) $item['stok'] ?></strong></p>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="empty-state">Tidak ada barang yang sesuai dengan pencarian atau filter.</p>
        <?php endif; ?>
    </section>
</main>

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> Sistem Manajemen Inventaris Barang &mdash; Pemrograman Web Dasar</p>
    </div>
</footer>
<?php mysqli_stmt_close($stmt); ?>
</body>
</html>
