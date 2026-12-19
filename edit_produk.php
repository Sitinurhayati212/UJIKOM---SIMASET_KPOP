<?php
require_once 'koneksi.php';

// Validasi ID produk
$id_raw = trim($_GET['id'] ?? '');

if (
    $id_raw === '' ||
    filter_var($id_raw, FILTER_VALIDATE_INT) === false ||
    (int)$id_raw <= 0
) {
    $pesan = urlencode("ID produk tidak valid atau tidak ditemukan.");
    header("Location: index.php?menu=produk&notif=error&pesan={$pesan}");
    exit;
}

$id_produk = (int)$id_raw;

// Ambil data produk
$stmt = $conn->prepare(
    "SELECT id_produk FROM produk WHERE id_produk = ?"
);

if (!$stmt) {
    $pesan = urlencode("Gagal menyiapkan query produk.");
    header("Location: index.php?menu=produk&notif=error&pesan={$pesan}");
    exit;
}

$stmt->bind_param("i", $id_produk);
$stmt->execute();

$result = $stmt->get_result();
$produk = $result->fetch_assoc();

$stmt->close();

if (!$produk) {
    $pesan = urlencode("Data produk tidak ditemukan.");
    header("Location: index.php?menu=produk&notif=error&pesan={$pesan}");
    exit;
}

// Pastikan proses menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php?menu=produk");
    exit;
}

// Ambil input
$nama_produk = trim($_POST['nama_produk'] ?? '');
$harga_raw = trim($_POST['harga'] ?? '');
$stok_raw = trim($_POST['stok'] ?? '');

$errors = [];

// Validasi nama produk
if ($nama_produk === '') {
    $errors[] = 'Nama produk wajib diisi.';
} elseif (mb_strlen($nama_produk) > 100) {
    $errors[] = 'Nama produk maksimal 100 karakter.';
}

// Validasi harga
if (
    $harga_raw === '' ||
    filter_var($harga_raw, FILTER_VALIDATE_INT) === false
) {
    $errors[] = 'Harga harus berupa angka bulat yang valid.';
} elseif ((int)$harga_raw < 0) {
    $errors[] = 'Harga tidak boleh bernilai negatif.';
}

// Validasi stok
if (
    $stok_raw === '' ||
    filter_var($stok_raw, FILTER_VALIDATE_INT) === false
) {
    $errors[] = 'Stok harus berupa angka bulat yang valid.';
} elseif ((int)$stok_raw < 0) {
    $errors[] = 'Stok tidak boleh bernilai negatif.';
}

// Jika validasi gagal
if (!empty($errors)) {
    $pesan = urlencode(implode(' ', $errors));

    header(
        "Location: index.php?menu=produk&notif=error&pesan={$pesan}"
    );
    exit;
}

// Proses update
$harga = (int)$harga_raw;
$stok = (int)$stok_raw;

$updateStmt = $conn->prepare(
    "UPDATE produk
     SET nama_produk = ?, harga = ?, stok = ?
     WHERE id_produk = ?"
);

if (!$updateStmt) {
    $pesan = urlencode("Gagal menyiapkan query update.");

    header(
        "Location: index.php?menu=produk&notif=error&pesan={$pesan}"
    );
    exit;
}

$updateStmt->bind_param(
    "siii",
    $nama_produk,
    $harga,
    $stok,
    $id_produk
);

if ($updateStmt->execute()) {
    $updateStmt->close();

    $pesan = urlencode(
        "Data produk \"{$nama_produk}\" berhasil diperbarui."
    );

    header(
        "Location: index.php?menu=produk&notif=sukses&pesan={$pesan}"
    );
    exit;
}

$updateStmt->close();

$pesan = urlencode("Gagal memperbarui data produk.");

header(
    "Location: index.php?menu=produk&notif=error&pesan={$pesan}"
);
exit;
