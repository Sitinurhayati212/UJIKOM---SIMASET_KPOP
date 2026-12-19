<?php
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php?menu=produk");
    exit;
}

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
if ($harga_raw === '' || filter_var($harga_raw, FILTER_VALIDATE_INT) === false) {
    $errors[] = 'Harga harus berupa angka bulat yang valid.';
} elseif ((int)$harga_raw < 0) {
    $errors[] = 'Harga tidak boleh bernilai negatif.';
}

// Validasi stok
if ($stok_raw === '' || filter_var($stok_raw, FILTER_VALIDATE_INT) === false) {
    $errors[] = 'Stok harus berupa angka bulat yang valid.';
} elseif ((int)$stok_raw < 0) {
    $errors[] = 'Stok tidak boleh bernilai negatif.';
}

// Simpan data
if (empty($errors)) {

    $harga = (int)$harga_raw;
    $stok = (int)$stok_raw;

    $stmt = $conn->prepare(
        "INSERT INTO produk (nama_produk, harga, stok)
         VALUES (?, ?, ?)"
    );

    if ($stmt) {

        $stmt->bind_param("sii", $nama_produk, $harga, $stok);

        if ($stmt->execute()) {
            $stmt->close();

            $pesan = urlencode(
                "Data produk \"{$nama_produk}\" berhasil ditambahkan."
            );

            header("Location: index.php?menu=produk&notif=sukses&pesan={$pesan}");
            exit;

        } else {
            $stmt->close();

            $pesan = urlencode("Gagal menyimpan data produk.");

            header("Location: index.php?menu=produk&notif=error&pesan={$pesan}");
            exit;
        }

    } else {

        $pesan = urlencode("Gagal menyiapkan query database.");

        header("Location: index.php?menu=produk&notif=error&pesan={$pesan}");
        exit;
    }

} else {

    $pesan = urlencode(implode(' ', $errors));

    header("Location: index.php?menu=produk&notif=error&pesan={$pesan}");
    exit;
}
