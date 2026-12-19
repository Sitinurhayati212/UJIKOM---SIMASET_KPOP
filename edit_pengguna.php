<?php
require_once 'koneksi.php';

// Validasi ID pengguna
$id_raw = trim($_GET['id'] ?? '');

if (
    $id_raw === '' ||
    filter_var($id_raw, FILTER_VALIDATE_INT) === false ||
    (int)$id_raw <= 0
) {
    $pesan = urlencode("ID pengguna tidak valid atau tidak ditemukan.");
    header("Location: index.php?menu=pengguna&notif=error&pesan={$pesan}");
    exit;
}

$id_pengguna = (int)$id_raw;

// Pastikan data pengguna tersedia
$stmt = $conn->prepare(
    "SELECT id_pengguna FROM pengguna WHERE id_pengguna = ?"
);

if (!$stmt) {
    $pesan = urlencode("Gagal menyiapkan query pengguna.");
    header("Location: index.php?menu=pengguna&notif=error&pesan={$pesan}");
    exit;
}

$stmt->bind_param("i", $id_pengguna);
$stmt->execute();

$result = $stmt->get_result();
$pengguna = $result->fetch_assoc();
$stmt->close();

if (!$pengguna) {
    $pesan = urlencode("Data pengguna dengan ID {$id_pengguna} tidak ditemukan.");
    header("Location: index.php?menu=pengguna&notif=error&pesan={$pesan}");
    exit;
}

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

// Perbarui data jika validasi berhasil
if (empty($errors)) {
    $updateStmt = $conn->prepare(
        "UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?"
    );

    if ($updateStmt) {
        $updateStmt->bind_param("ssi", $nama, $email, $id_pengguna);

        try {
            $updateStmt->execute();
            $updateStmt->close();

            $pesan = urlencode(
                "Data pengguna \"{$nama}\" berhasil diperbarui."
            );

            header("Location: index.php?menu=pengguna&notif=sukses&pesan={$pesan}");
            exit;

        } catch (mysqli_sql_exception $e) {
            $updateStmt->close();

            if ((int)$e->getCode() === 1062) {
                $pesan = "Email sudah terdaftar. Gunakan email lain!";
            } else {
                $pesan = "Gagal memperbarui data pengguna.";
            }
        }
    } else {
        $pesan = "Gagal menyiapkan query update.";
    }
} else {
    $pesan = implode(' ', $errors);
}

// Redirect jika terjadi kesalahan
$pesan = urlencode($pesan);
header("Location: index.php?menu=pengguna&notif=error&pesan={$pesan}");
exit;
