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

// Ambil nama foto dulu agar file fisik ikut terhapus jika ada
$stmtAmbil = mysqli_prepare($conn, 'SELECT foto FROM barang WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmtAmbil, 'i', $id);
mysqli_stmt_execute($stmtAmbil);
$res = mysqli_stmt_get_result($stmtAmbil);
$data = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmtAmbil);

if ($data) {
    $stmtDel = mysqli_prepare($conn, 'DELETE FROM barang WHERE id = ?');
    mysqli_stmt_bind_param($stmtDel, 'i', $id);
    if (mysqli_stmt_execute($stmtDel) && !empty($data['foto'])) {
        $pathFoto = '../assets/uploads/' . basename($data['foto']);
        if (file_exists($pathFoto)) {
            unlink($pathFoto);
        }
    }
    mysqli_stmt_close($stmtDel);
}

header('Location: dashboard.php?msg=deleted');
exit;
