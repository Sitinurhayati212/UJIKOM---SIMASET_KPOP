<?php
require_once 'koneksi.php';

// Pastikan hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php?menu=pengguna");
    exit;
}

// Ambil data dari form
$nama  = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$errors = [];

// Validasi nama
if ($nama === '') {
    $errors[] = 'Nama pengguna wajib diisi.';
} elseif (mb_strlen($nama) > 100) {
    $errors[] = 'Nama pengguna maksimal 100 karakter.';
}

// Validasi email
if ($email === '') {
    $errors[] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
} elseif (mb_strlen($email) > 100) {
    $errors[] = 'Email maksimal 100 karakter.';
}

// Simpan data jika validasi berhasil
if (empty($errors)) {
    $stmt = $conn->prepare(
        "INSERT INTO pengguna (nama, email) VALUES (?, ?)"
    );

    if ($stmt) {
        $stmt->bind_param("ss", $nama, $email);

        try {
            $stmt->execute();
            $stmt->close();

            $pesan = urlencode(
                "Data pengguna \"{$nama}\" berhasil ditambahkan."
            );

            header("Location: index.php?menu=pengguna&notif=sukses&pesan={$pesan}");
            exit;

        } catch (mysqli_sql_exception $e) {
            $stmt->close();

            if ((int)$e->getCode() === 1062) {
                $pesan = "Email sudah terdaftar. Gunakan email lain!";
            } else {
                $pesan = "Gagal menyimpan data pengguna ke database.";
            }
        }
    } else {
        $pesan = "Gagal menyiapkan query database.";
    }
} else {
    $pesan = implode(' ', $errors);
}

// Redirect jika terjadi kesalahan
$pesan = urlencode($pesan);
header("Location: index.php?menu=pengguna&notif=error&pesan={$pesan}");
exit;
