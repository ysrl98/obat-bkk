<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengeluaran_riwayat.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Token keamanan tidak valid. Penghapusan dibatalkan.');
    header('Location: pengeluaran_riwayat.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('error', 'ID data tidak valid.');
    header('Location: pengeluaran_riwayat.php');
    exit;
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT nama_peminta, ktp_file FROM pengeluaran_obat WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('error', 'Data pengeluaran obat tidak ditemukan atau sudah dihapus.');
    header('Location: pengeluaran_riwayat.php');
    exit;
}

$delStmt = $pdo->prepare('DELETE FROM pengeluaran_obat WHERE id = :id');
$delStmt->execute([':id' => $id]);

delete_ktp_file_if_unused($pdo, $row['ktp_file']);

set_flash('success', 'Data pengeluaran obat atas nama "' . $row['nama_peminta'] . '" berhasil dihapus.');
header('Location: pengeluaran_riwayat.php');
exit;
