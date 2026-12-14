<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$keyword = trim($_GET['q'] ?? '');
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$pesan = $_GET['msg'] ?? '';

// Statistik ringkas
$totalBarang = 0;
$totalStok = 0;
$stokMenipis = 0;

$resStat = mysqli_query($conn, "SELECT COUNT(*) AS jml_item, COALESCE(SUM(stok), 0) AS total_stok, SUM(CASE WHEN status IN ('Stok Menipis', 'Habis') THEN 1 ELSE 0 END) AS perlu_perhatian FROM barang");
if ($resStat && $rowStat = mysqli_fetch_assoc($resStat)) {
    $totalBarang = (int) $rowStat['jml_item'];
    $totalStok = (int) $rowStat['total_stok'];
    $stokMenipis = (int) $rowStat['perlu_perhatian'];
}

// Data grafik stok per kategori
$grafikKategori = [];
$maxStokKategori = 0;
$resGrafik = mysqli_query($conn, "SELECT k.nama_kategori, COALESCE(SUM(b.stok), 0) AS total_stok_kat
                                  FROM kategori k
                                  LEFT JOIN barang b ON b.kategori_id = k.id
                                  GROUP BY k.id, k.nama_kategori
                                  ORDER BY total_stok_kat DESC, k.nama_kategori ASC");
if ($resGrafik) {
    while ($rowG = mysqli_fetch_assoc($resGrafik)) {
        $stokKat = (int) $rowG['total_stok_kat'];
        if ($stokKat > $maxStokKategori) {
            $maxStokKategori = $stokKat;
        }
        $grafikKategori[] = [
            'nama_kategori' => $rowG['nama_kategori'],
            'total_stok' => $stokKat,
        ];
    }
}

// Daftar kategori untuk dropdown filter
$kategoriList = [];
$resKat = mysqli_query($conn, 'SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC');
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

// Query data barang + relasi kategori
$sql = 'SELECT b.id, b.kode_barang, b.nama_barang, b.stok, b.status, b.foto, b.created_at, k.nama_kategori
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
$resultBarang = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Manajemen Inventaris Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="../index.php" class="brand">InventarisKu</a>
        <nav class="nav-menu" aria-label="Navigasi Dashboard">
            <?php $namaUser = $_SESSION['nama'] ?? 'Pengguna'; ?>
            <a href="../index.php">Katalog</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="../auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
            <span class="account-badge" title="<?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>" aria-label="Akun: <?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 21a8 8 0 0 0-16 0"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </span>
        </nav>
    </div>
</header>

<main class="container main-content">
    <section class="hero-section">
        <h1>Dashboard Inventaris</h1>
        <p>Kelola data barang, kategori, stok, dan foto inventaris.</p>
    </section>

    <?php if ($pesan === 'added'): ?>
        <div class="alert alert-success">Data barang berhasil ditambahkan.</div>
    <?php elseif ($pesan === 'updated'): ?>
        <div class="alert alert-success">Data barang berhasil diperbarui.</div>
    <?php elseif ($pesan === 'deleted'): ?>
        <div class="alert alert-success">Data barang berhasil dihapus.</div>
    <?php endif; ?>

    <section class="stats-grid">
        <div class="stat-card">
            <span>Total Jenis Barang</span>
            <strong><?= $totalBarang ?></strong>
        </div>
        <div class="stat-card">
            <span>Total Unit Stok</span>
            <strong><?= $totalStok ?></strong>
        </div>
        <div class="stat-card">
            <span>Stok Menipis / Habis</span>
            <strong><?= $stokMenipis ?></strong>
        </div>
    </section>

    <section class="chart-card" aria-label="Grafik Stok per Kategori">
        <div class="chart-header">
            <h2>Grafik Stok per Kategori</h2>
            <span>Perbandingan jumlah unit stok tiap kategori</span>
        </div>
        <?php if (!empty($grafikKategori)): ?>
            <div class="v-bar-chart">
                <?php foreach ($grafikKategori as $g): ?>
                    <?php
                    $persen = $maxStokKategori > 0 ? round(($g['total_stok'] / $maxStokKategori) * 100) : 0;
                    ?>
                    <div class="v-bar-col">
                        <span class="v-bar-value"><?= (int) $g['total_stok'] ?> unit</span>
                        <div class="v-bar-track">
                            <div class="v-bar-fill" style="height: <?= (int) $persen ?>%;"></div>
                        </div>
                        <span class="v-bar-label" title="<?= htmlspecialchars($g['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($g['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="subtitle">Belum ada data kategori untuk ditampilkan.</p>
        <?php endif; ?>
    </section>

    <section class="filter-section">
        <form method="GET" action="dashboard.php" class="filter-form">
            <input
                type="text"
                name="q"
                placeholder="Cari kode atau nama barang..."
                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
            >
            <select name="kategori">
                <option value="0">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= $kategoriId === (int) $kat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($kat['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Cari / Filter</button>
            <?php if ($keyword !== '' || $kategoriId > 0): ?>
                <a href="dashboard.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </section>

    <div class="toolbar">
        <h2 class="toolbar-title">Daftar Barang</h2>
        <a href="tambah.php" class="btn btn-primary btn-sm">+ Tambah Barang</a>
    </div>

    <section class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultBarang && mysqli_num_rows($resultBarang) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($resultBarang)): ?>
                        <?php
                        $badgeClass = 'badge-ok';
                        if ($row['status'] === 'Stok Menipis') {
                            $badgeClass = 'badge-warn';
                        } elseif ($row['status'] === 'Habis') {
                            $badgeClass = 'badge-danger';
                        }
                        $fotoAman = !empty($row['foto']) ? basename($row['foto']) : '';
                        ?>
                        <tr>
                            <td>
                                <?php if ($fotoAman !== '' && file_exists('../assets/uploads/' . $fotoAman)): ?>
                                    <img src="../assets/uploads/<?= htmlspecialchars($fotoAman, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?>" class="thumb-sm">
                                <?php else: ?>
                                    <span class="user-badge">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['kode_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['nama_barang'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) $row['stok'] ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <div class="actions-cell">
                                    <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                                    <a href="hapus.php?id=<?= (int) $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin ingin menghapus barang ini?');">Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada data barang yang cocok.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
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
