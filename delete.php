<?php
require_once 'koneksi.php';

$table  = $_GET['table'] ?? '';
$id_raw = trim($_GET['id'] ?? '');

$allowed_tables = [
    'produk' => [
        'sql'   => 'DELETE FROM produk WHERE id_produk = ?',
        'label' => 'produk',
    ],
    'pengguna' => [
        'sql'   => 'DELETE FROM pengguna WHERE id_pengguna = ?',
        'label' => 'pengguna',
    ],
];

// Menentukan halaman tujuan berdasarkan tabel
$menu = in_array($table, ['produk', 'pengguna'], true)
    ? $table
    : 'dashboard';

// Validasi parameter
if (
    !array_key_exists($table, $allowed_tables) ||
    $id_raw === '' ||
    filter_var($id_raw, FILTER_VALIDATE_INT) === false ||
    (int)$id_raw <= 0
) {
    $pesan = urlencode("Permintaan hapus tidak valid atau parameter tidak lengkap.");
    header("Location: index.php?menu=dashboard&notif=error&pesan={$pesan}");
    exit;
}

$id = (int)$id_raw;
$config = $allowed_tables[$table];

$stmt = $conn->prepare($config['sql']);

if (!$stmt) {
    $pesan = urlencode("Gagal menyiapkan query hapus data.");
    header("Location: index.php?menu={$menu}&notif=error&pesan={$pesan}");
    exit;
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $affected = $stmt->affected_rows;
    $stmt->close();

    if ($affected > 0) {
        $pesan = urlencode("Data {$config['label']} berhasil dihapus.");
        $menu = $table;
        header("Location: index.php?menu={$menu}&notif=sukses&pesan={$pesan}");
    } else {
        $pesan = urlencode("Data {$config['label']} tidak ditemukan atau sudah dihapus.");
        header("Location: index.php?menu={$menu}&notif=error&pesan={$pesan}");
    }
    exit;

} else {
    $stmt->close();

    $pesan = urlencode("Terjadi kesalahan saat menghapus data.");
    header("Location: index.php?menu={$menu}&notif=error&pesan={$pesan}");
    exit;
}
