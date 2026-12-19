<?php
require_once 'koneksi.php';

// Helper untuk prepared statement dengan parameter dinamis
function bindValues($stmt, $types, &$values) {
    $params = [];
    $params[] = &$types;

    foreach ($values as $key => &$value) {
        $params[] = &$value;
    }

    call_user_func_array([$stmt, 'bind_param'], $params);
}

// Menentukan halaman/menu aktif
$menu = $_GET['menu'] ?? 'dashboard';
$menu_valid = ['dashboard', 'produk', 'pengguna'];

if (!in_array($menu, $menu_valid, true)) {
    $menu = 'dashboard';
}

$limit = 5;

// Mengambil ringkasan produk
$query_ringkasan = $conn->query("
    SELECT COUNT(*) AS total_produk,
           COALESCE(SUM(stok), 0) AS total_stok
    FROM produk
");

$ringkasan_produk = $query_ringkasan->fetch_assoc();
$total_produk = $ringkasan_produk['total_produk'];
$total_stok = $ringkasan_produk['total_stok'];

// Menghitung total pengguna
$query_pengguna = $conn->query("
    SELECT COUNT(*) AS total_pengguna
    FROM pengguna
");

$total_pengguna = $query_pengguna->fetch_assoc()['total_pengguna'];

// Mengambil 5 produk terbaru untuk Dashboard
$produk_terbaru = $conn->query("
    SELECT id_produk, nama_produk, harga, stok
    FROM produk
    ORDER BY id_produk DESC
    LIMIT 5
");
$pengguna_terbaru = $conn->query("
    SELECT id_pengguna, nama, email
    FROM pengguna
    ORDER BY id_pengguna DESC
    LIMIT 5
");

// ================= QUERY PRODUK =================

$cari_produk = trim($_GET['cari_produk'] ?? '');
$filter_stok = $_GET['filter_stok'] ?? 'semua';
$urut_produk = $_GET['urut_produk'] ?? 'terbaru';

if (!in_array($filter_stok, ['semua', 'tersedia', 'habis'], true)) {
    $filter_stok = 'semua';
}

$daftar_urut_produk = [
    'terbaru' => 'id_produk DESC',
    'terlama' => 'id_produk ASC',
    'harga_terendah' => 'harga ASC',
    'harga_tertinggi' => 'harga DESC',
    'stok_terbanyak' => 'stok DESC',
    'stok_tersedikit' => 'stok ASC'
];

if (!array_key_exists($urut_produk, $daftar_urut_produk)) {
    $urut_produk = 'terbaru';
}

$page_produk = max(1, (int)($_GET['page_produk'] ?? 1));

$where_produk = [];
$params_produk = [];
$types_produk = '';

if ($cari_produk !== '') {
    if (ctype_digit($cari_produk)) {
        $where_produk[] = '(nama_produk LIKE ? OR id_produk = ?)';
        $params_produk[] = '%' . $cari_produk . '%';
        $params_produk[] = (int)$cari_produk;
        $types_produk .= 'si';
    } else {
        $where_produk[] = 'nama_produk LIKE ?';
        $params_produk[] = '%' . $cari_produk . '%';
        $types_produk .= 's';
    }
}

if ($filter_stok === 'tersedia') {
    $where_produk[] = 'stok > 0';
} elseif ($filter_stok === 'habis') {
    $where_produk[] = 'stok = 0';
}

$sql_where_produk = count($where_produk) > 0
    ? 'WHERE ' . implode(' AND ', $where_produk)
    : '';

// Menghitung hasil filter produk
$sql_count_produk = "SELECT COUNT(*) AS total FROM produk $sql_where_produk";
$count_p = $conn->prepare($sql_count_produk);

if (!empty($params_produk)) {
    bindValues($count_p, $types_produk, $params_produk);
}

$count_p->execute();
$total_data_produk = (int)$count_p->get_result()->fetch_assoc()['total'];
$count_p->close();

$total_halaman_produk = max(1, (int)ceil($total_data_produk / $limit));
$page_produk = min($page_produk, $total_halaman_produk);
$offset_produk = ($page_produk - 1) * $limit;

// Mengambil data produk
$sql_produk = "
    SELECT id_produk, nama_produk, harga, stok
    FROM produk
    $sql_where_produk
    ORDER BY {$daftar_urut_produk[$urut_produk]}
    LIMIT ? OFFSET ?
";

$stmt_p = $conn->prepare($sql_produk);

$params_tampil_produk = $params_produk;
$params_tampil_produk[] = $limit;
$params_tampil_produk[] = $offset_produk;

bindValues(
    $stmt_p,
    $types_produk . 'ii',
    $params_tampil_produk
);

$stmt_p->execute();
$res_produk = $stmt_p->get_result();

// ================= QUERY PENGGUNA =================

$cari_pengguna = trim($_GET['cari_pengguna'] ?? '');
$urut_pengguna = $_GET['urut_pengguna'] ?? 'terbaru';

$daftar_urut_pengguna = [
    'terbaru' => 'id_pengguna DESC',
    'terlama' => 'id_pengguna ASC',
    'nama_asc' => 'nama ASC',
    'nama_desc' => 'nama DESC'
];

if (!array_key_exists($urut_pengguna, $daftar_urut_pengguna)) {
    $urut_pengguna = 'terbaru';
}

$page_pengguna = max(1, (int)($_GET['page_pengguna'] ?? 1));

$where_pengguna = [];
$params_pengguna = [];
$types_pengguna = '';

if ($cari_pengguna !== '') {
    if (ctype_digit($cari_pengguna)) {
        $where_pengguna[] = '(nama LIKE ? OR email LIKE ? OR id_pengguna = ?)';
        $params_pengguna[] = '%' . $cari_pengguna . '%';
        $params_pengguna[] = '%' . $cari_pengguna . '%';
        $params_pengguna[] = (int)$cari_pengguna;
        $types_pengguna .= 'ssi';
    } else {
        $where_pengguna[] = '(nama LIKE ? OR email LIKE ?)';
        $params_pengguna[] = '%' . $cari_pengguna . '%';
        $params_pengguna[] = '%' . $cari_pengguna . '%';
        $types_pengguna .= 'ss';
    }
}

$sql_where_pengguna = count($where_pengguna) > 0
    ? 'WHERE ' . implode(' AND ', $where_pengguna)
    : '';

// Menghitung hasil pencarian pengguna
$sql_count_pengguna = "SELECT COUNT(*) AS total FROM pengguna $sql_where_pengguna";
$count_u = $conn->prepare($sql_count_pengguna);

if (!empty($params_pengguna)) {
    bindValues($count_u, $types_pengguna, $params_pengguna);
}

$count_u->execute();
$total_data_pengguna = (int)$count_u->get_result()->fetch_assoc()['total'];
$count_u->close();

$total_halaman_pengguna = max(1, (int)ceil($total_data_pengguna / $limit));
$page_pengguna = min($page_pengguna, $total_halaman_pengguna);
$offset_pengguna = ($page_pengguna - 1) * $limit;

// Mengambil data pengguna
$sql_pengguna = "
    SELECT id_pengguna, nama, email
    FROM pengguna
    $sql_where_pengguna
    ORDER BY {$daftar_urut_pengguna[$urut_pengguna]}
    LIMIT ? OFFSET ?
";

$stmt_u = $conn->prepare($sql_pengguna);

$params_tampil_pengguna = $params_pengguna;
$params_tampil_pengguna[] = $limit;
$params_tampil_pengguna[] = $offset_pengguna;

bindValues(
    $stmt_u,
    $types_pengguna . 'ii',
    $params_tampil_pengguna
);

$stmt_u->execute();
$res_pengguna = $stmt_u->get_result();

// Notifikasi
$notif = $_GET['notif'] ?? '';
$pesan = $_GET['pesan'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMASET KPOP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        body {
            background: #f5f6fa;
        }

        .sidebar {
            width: 240px;
            min-height: 100vh;
            background: #fff;
            border-right: 1px solid #e9e9e9;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 15px;
        }

        .sidebar-brand {
            font-size: 20px;
            font-weight: 700;
            padding: 0 12px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            margin-bottom: 8px;
            border-radius: 8px;
            color: #555;
            text-decoration: none;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #eef1f8;
            color: #435b8c;
        }

        .main-content {
            margin-left: 240px;
            padding: 30px;
        }

        .table tbody tr {
            height: 53px;
        }

        .content-card {
            border: none;
            border-radius: 12px;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
                padding: 15px;
            }

            .sidebar-brand {
                margin-bottom: 15px;
            }

            .sidebar nav {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }

            .sidebar a {
                margin: 0;
                padding: 9px 12px;
            }

            .main-content {
                margin-left: 0;
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-grid-1x2-fill me-2"></i> SIMASET
    </div>

    <nav>
        <a href="index.php?menu=dashboard"
           class="<?= $menu === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-house-door"></i> Dashboard
        </a>

        <a href="index.php?menu=produk"
           class="<?= $menu === 'produk' ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> Data Produk
        </a>

        <a href="index.php?menu=pengguna"
           class="<?= $menu === 'pengguna' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Data Pengguna
        </a>
    </nav>
</aside>

<!-- KONTEN UTAMA -->
<main class="main-content">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">
            <?php
            if ($menu === 'dashboard') echo 'Dashboard';
            elseif ($menu === 'produk') echo 'Data Produk';
            else echo 'Data Pengguna';
            ?>
        </h4>
        <p class="text-muted mb-0">Sistem Manajemen Data SIMASET KPOP</p>
        <hr class="my-3">
    </div>

    <!-- ================= DASHBOARD ================= -->
    <?php if ($menu === 'dashboard'): ?>

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card content-card shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 p-3 bg-primary bg-opacity-10">
                            <i class="bi bi-box-seam fs-3 text-primary"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1">Total Produk</p>
                            <h3 class="fw-bold mb-0">
                                <?= number_format($total_produk, 0, ',', '.') ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card content-card shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 p-3 bg-success bg-opacity-10">
                            <i class="bi bi-boxes fs-3 text-success"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1">Total Stok</p>
                            <h3 class="fw-bold mb-0">
                                <?= number_format($total_stok, 0, ',', '.') ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card content-card shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 p-3 bg-info bg-opacity-10">
                            <i class="bi bi-people fs-3 text-info"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-1">Total Pengguna</p>
                            <h3 class="fw-bold mb-0">
                                <?= number_format($total_pengguna, 0, ',', '.') ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="card content-card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Produk Terbaru</h5>
                    <a href="index.php?menu=produk" class="btn btn-outline-primary btn-sm">
                        Lihat Semua
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">ID</th>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th class="text-center">Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($produk_terbaru && $produk_terbaru->num_rows > 0): ?>
                                <?php while ($row = $produk_terbaru->fetch_assoc()): ?>
                                    <tr>
                                        <td class="text-center"><?= e($row['id_produk']) ?></td>
                                        <td><?= e($row['nama_produk']) ?></td>
                                        <td>Rp <?= number_format((int)$row['harga'], 0, ',', '.') ?></td>
                                        <td class="text-center">
                                            <?php if ((int)$row['stok'] > 0): ?>
                                                <span class="badge bg-success">Tersedia</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Habis</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Belum ada produk.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

            <!-- PENGGUNA TERBARU -->
        <div class="card content-card shadow-sm mt-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Pengguna Terbaru</h5>
                    <a href="index.php?menu=pengguna" class="btn btn-outline-primary btn-sm">
                        Lihat Semua
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($pengguna_terbaru && $pengguna_terbaru->num_rows > 0): ?>
                                <?php while ($u = $pengguna_terbaru->fetch_assoc()): ?>
                                    <tr>
                                        <td class="text-center"><?= e($u['id_pengguna']) ?></td>
                                        <td><?= e($u['nama']) ?></td>
                                        <td><?= e($u['email']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada pengguna.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <!-- ================= DATA PRODUK ================= -->
    <?php elseif ($menu === 'produk'): ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0">Daftar Produk</h5>

            <button type="button"
                    class="btn btn-primary"
                    id="btnTambahProduk"
                    data-bs-toggle="modal"
                    data-bs-target="#modalProduk">
                <i class="bi bi-plus-lg"></i> Tambah Produk
            </button>
        </div>

        <div class="card content-card shadow-sm">
            <div class="card-body">

                <form method="GET" action="index.php" class="row g-2 mb-3">
                    <input type="hidden" name="menu" value="produk">

                    <div class="col-md-4">
                        <input type="text"
                               class="form-control"
                               name="cari_produk"
                               placeholder="Cari nama atau ID produk..."
                               value="<?= e($cari_produk) ?>">
                    </div>

                    <div class="col-md-3">
                        <select name="filter_stok" class="form-select">
                            <option value="semua" <?= $filter_stok === 'semua' ? 'selected' : '' ?>>
                                Semua Stok
                            </option>
                            <option value="tersedia" <?= $filter_stok === 'tersedia' ? 'selected' : '' ?>>
                                Stok Tersedia
                            </option>
                            <option value="habis" <?= $filter_stok === 'habis' ? 'selected' : '' ?>>
                                Stok Habis
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <select name="urut_produk" class="form-select">
                            <option value="terbaru" <?= $urut_produk === 'terbaru' ? 'selected' : '' ?>>
                                Produk Terbaru
                            </option>
                            <option value="terlama" <?= $urut_produk === 'terlama' ? 'selected' : '' ?>>
                                Produk Terlama
                            </option>
                            <option value="harga_terendah" <?= $urut_produk === 'harga_terendah' ? 'selected' : '' ?>>
                                Harga Termurah
                            </option>
                            <option value="harga_tertinggi" <?= $urut_produk === 'harga_tertinggi' ? 'selected' : '' ?>>
                                Harga Termahal
                            </option>
                            <option value="stok_terbanyak" <?= $urut_produk === 'stok_terbanyak' ? 'selected' : '' ?>>
                                Stok Terbanyak
                            </option>
                            <option value="stok_tersedikit" <?= $urut_produk === 'stok_tersedikit' ? 'selected' : '' ?>>
                                Stok Tersedikit
                            </option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <a href="index.php?menu=produk" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">ID</th>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th class="text-center">Stok</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res_produk && $res_produk->num_rows > 0): ?>
                                <?php while ($row = $res_produk->fetch_assoc()): ?>
                                    <tr>
                                        <td class="text-center"><?= e($row['id_produk']) ?></td>
                                        <td><?= e($row['nama_produk']) ?></td>
                                        <td>Rp <?= number_format((int)$row['harga'], 0, ',', '.') ?></td>
                                        <td class="text-center">
                                            <?php if ((int)$row['stok'] > 0): ?>
                                                <span class="badge bg-success"><?= e($row['stok']) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Habis</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                    class="btn btn-warning btn-sm btn-edit-produk"
                                                    data-id="<?= e($row['id_produk']) ?>"
                                                    data-nama="<?= e($row['nama_produk']) ?>"
                                                    data-harga="<?= e($row['harga']) ?>"
                                                    data-stok="<?= e($row['stok']) ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalProduk"
                                                    title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <button type="button"
                                                    class="btn btn-danger btn-sm btn-hapus"
                                                    data-id="<?= e($row['id_produk']) ?>"
                                                    data-table="produk"
                                                    data-nama="<?= e($row['nama_produk']) ?>"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Data produk tidak ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <small class="text-muted">
                        Menampilkan <?= $total_data_produk > 0 ? $offset_produk + 1 : 0 ?>
                        - <?= min($offset_produk + $limit, $total_data_produk) ?>
                        dari <?= $total_data_produk ?> produk
                    </small>

                    <?php if ($total_halaman_produk > 1): ?>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php for ($i = 1; $i <= $total_halaman_produk; $i++): ?>
                                    <li class="page-item <?= $i == $page_produk ? 'active' : '' ?>">
                                        <a class="page-link"
                                           href="index.php?<?= e(http_build_query([
                                               'menu' => 'produk',
                                               'cari_produk' => $cari_produk,
                                               'filter_stok' => $filter_stok,
                                               'urut_produk' => $urut_produk,
                                               'page_produk' => $i
                                           ])) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- MODAL TAMBAH DAN EDIT PRODUK -->
        <div class="modal fade" id="modalProduk" tabindex="-1" aria-labelledby="modalProdukLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="modalProdukLabel">
                            Tambah Produk
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <form method="POST" action="tambah_produk.php" id="formProduk" novalidate>
                        <div class="modal-body">

                            <div class="mb-3">
                                <label for="nama_produk" class="form-label">Nama Produk</label>
                                <input type="text"
                                       class="form-control"
                                       id="nama_produk"
                                       name="nama_produk"
                                       maxlength="100"
                                       placeholder="Masukkan nama produk">
                                <div class="invalid-feedback">
                                    Nama produk wajib diisi.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="harga" class="form-label">Harga</label>
                                <input type="number"
                                       class="form-control"
                                       id="harga"
                                       name="harga"
                                       min="0"
                                       step="1"
                                       placeholder="Masukkan harga produk">
                                <div class="invalid-feedback">
                                    Harga wajib diisi.
                                </div>
                            </div>

                            <div class="mb-0">
                                <label for="stok" class="form-label">Stok</label>
                                <input type="number"
                                       class="form-control"
                                       id="stok"
                                       name="stok"
                                       min="0"
                                       step="1"
                                       placeholder="Masukkan jumlah stok">
                                <div class="invalid-feedback">
                                    Stok wajib diisi.
                                </div>
                            </div>

                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-primary" id="btnSimpanProduk">
                                <i class="bi bi-plus-lg me-1"></i> Tambah
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

    <!-- ================= DATA PENGGUNA ================= -->
    <?php elseif ($menu === 'pengguna'): ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0">Daftar Pengguna</h5>

            <button type="button"
                    class="btn btn-primary"
                    id="btnTambahPengguna"
                    data-bs-toggle="modal"
                    data-bs-target="#modalPengguna">
                <i class="bi bi-plus-lg"></i> Tambah Pengguna
            </button>
        </div>

        <div class="card content-card shadow-sm">
            <div class="card-body">

                <form method="GET" action="index.php" class="row g-2 mb-3">
                    <input type="hidden" name="menu" value="pengguna">

                    <div class="col-md-5">
                        <input type="text"
                               class="form-control"
                               name="cari_pengguna"
                               placeholder="Cari nama, email, atau ID pengguna..."
                               value="<?= e($cari_pengguna) ?>">
                    </div>

                    <div class="col-md-4">
                        <select name="urut_pengguna" class="form-select">
                            <option value="terbaru" <?= $urut_pengguna === 'terbaru' ? 'selected' : '' ?>>
                                Pengguna Terbaru
                            </option>
                            <option value="terlama" <?= $urut_pengguna === 'terlama' ? 'selected' : '' ?>>
                                Pengguna Terlama
                            </option>
                            <option value="nama_asc" <?= $urut_pengguna === 'nama_asc' ? 'selected' : '' ?>>
                                Nama A - Z
                            </option>
                            <option value="nama_desc" <?= $urut_pengguna === 'nama_desc' ? 'selected' : '' ?>>
                                Nama Z - A
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <a href="index.php?menu=pengguna" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($res_pengguna && $res_pengguna->num_rows > 0): ?>
                                <?php while ($u = $res_pengguna->fetch_assoc()): ?>
                                    <tr>
                                        <td class="text-center"><?= e($u['id_pengguna']) ?></td>
                                        <td><?= e($u['nama']) ?></td>
                                        <td><?= e($u['email']) ?></td>
                                        <td class="text-center">
                                            <button type="button"
                                                    class="btn btn-warning btn-sm btn-edit-pengguna"
                                                    data-id="<?= e($u['id_pengguna']) ?>"
                                                    data-nama="<?= e($u['nama']) ?>"
                                                    data-email="<?= e($u['email']) ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalPengguna"
                                                    title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <button type="button"
                                                    class="btn btn-danger btn-sm btn-hapus"
                                                    data-id="<?= e($u['id_pengguna']) ?>"
                                                    data-table="pengguna"
                                                    data-nama="<?= e($u['nama']) ?>"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Data pengguna tidak ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                    <small class="text-muted">
                        Menampilkan <?= $total_data_pengguna > 0 ? $offset_pengguna + 1 : 0 ?>
                        - <?= min($offset_pengguna + $limit, $total_data_pengguna) ?>
                        dari <?= $total_data_pengguna ?> pengguna
                    </small>

                    <?php if ($total_halaman_pengguna > 1): ?>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php for ($i = 1; $i <= $total_halaman_pengguna; $i++): ?>
                                    <li class="page-item <?= $i == $page_pengguna ? 'active' : '' ?>">
                                        <a class="page-link"
                                           href="index.php?<?= e(http_build_query([
                                               'menu' => 'pengguna',
                                               'cari_pengguna' => $cari_pengguna,
                                               'urut_pengguna' => $urut_pengguna,
                                               'page_pengguna' => $i
                                           ])) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- MODAL TAMBAH DAN EDIT PENGGUNA -->
        <div class="modal fade" id="modalPengguna" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="judulModalPengguna">
                            Tambah Pengguna
                        </h5>
                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                    </div>

                    <form method="POST" action="tambah_pengguna.php" id="formPengguna" novalidate>
                        <div class="modal-body">

                            <div class="mb-3">
                                <label for="namaPengguna" class="form-label">Nama</label>
                                <input type="text"
                                       class="form-control"
                                       id="namaPengguna"
                                       name="nama"
                                       maxlength="100"
                                       placeholder="Masukkan nama pengguna">
                                <div class="invalid-feedback">
                                    Nama pengguna wajib diisi.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="emailPengguna" class="form-label">Email</label>
                                <input type="email"
                                       class="form-control"
                                       id="emailPengguna"
                                       name="email"
                                       maxlength="100"
                                       placeholder="Masukkan email pengguna">
                                <div class="invalid-feedback">
                                    Email wajib diisi.
                                </div>
                            </div>

                        </div>

                        <div class="modal-footer">
                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit"
                                    class="btn btn-primary"
                                    id="btnSimpanPengguna">
                                <i class="bi bi-plus-lg me-1"></i> Tambah
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

    <?php endif; ?>

</main>

<!-- JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Notifikasi
<?php if ($notif === 'sukses' && $pesan !== ''): ?>
Swal.fire({
    icon: 'success',
    title: 'Berhasil',
    text: <?= json_encode($pesan) ?>
});
<?php elseif ($notif === 'error' && $pesan !== ''): ?>
Swal.fire({
    icon: 'error',
    title: 'Gagal',
    text: <?= json_encode($pesan) ?>
});
<?php endif; ?>

// Mengatur modal tambah dan edit produk
const formProduk = document.getElementById('formProduk');

if (formProduk) {
    const modalProdukLabel = document.getElementById('modalProdukLabel');
    const btnSimpanProduk = document.getElementById('btnSimpanProduk');

    const inputNama = document.getElementById('nama_produk');
    const inputHarga = document.getElementById('harga');
    const inputStok = document.getElementById('stok');

    // Modal tambah produk
    const btnTambahProduk = document.getElementById('btnTambahProduk');

    btnTambahProduk.addEventListener('click', function () {
        formProduk.action = 'tambah_produk.php';
        formProduk.reset();

        [inputNama, inputHarga, inputStok].forEach(input => {
            input.classList.remove('is-invalid');
        });

        modalProdukLabel.textContent = 'Tambah Produk';
        btnSimpanProduk.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Tambah';
    });

    // Modal edit produk
    document.querySelectorAll('.btn-edit-produk').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;

            formProduk.action = 'edit_produk.php?id=' + encodeURIComponent(id);

            inputNama.value = this.dataset.nama;
            inputHarga.value = this.dataset.harga;
            inputStok.value = this.dataset.stok;

            [inputNama, inputHarga, inputStok].forEach(input => {
                input.classList.remove('is-invalid');
            });

            modalProdukLabel.textContent = 'Edit Produk';
            btnSimpanProduk.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Perubahan';
        });
    });

    // Validasi form produk
    formProduk.addEventListener('submit', function (event) {
        let valid = true;

        const daftarInput = [
            { input: inputNama, pesan: 'Nama produk wajib diisi.' },
            { input: inputHarga, pesan: 'Harga wajib diisi.' },
            { input: inputStok, pesan: 'Stok wajib diisi.' }
        ];

        daftarInput.forEach(item => {
            const nilai = item.input.value.trim();

            if (nilai === '') {
                item.input.classList.add('is-invalid');
                item.input.nextElementSibling.textContent = item.pesan;
                valid = false;
            } else if (
                item.input.type === 'number' &&
                (!item.input.validity.valid || Number(nilai) < 0)
            ) {
                item.input.classList.add('is-invalid');
                item.input.nextElementSibling.textContent =
                    Number(nilai) < 0
                    ? 'Nilai tidak boleh kurang dari 0.'
                    : 'Masukkan angka yang benar.';
                valid = false;
            } else {
                item.input.classList.remove('is-invalid');
            }
        });

        if (!valid) {
            event.preventDefault();
        }
    });

    // Menghilangkan tanda merah saat input diperbaiki
    [inputNama, inputHarga, inputStok].forEach(input => {
        input.addEventListener('input', function () {
            if (
                this.value.trim() !== '' &&
                this.validity.valid &&
                (this.type !== 'number' || Number(this.value) >= 0)
            ) {
                this.classList.remove('is-invalid');
            }
        });
    });
}

// Mengatur modal tambah dan edit pengguna
const formPengguna = document.getElementById('formPengguna');

if (formPengguna) {
    const judulModalPengguna = document.getElementById('judulModalPengguna');
    const btnSimpanPengguna = document.getElementById('btnSimpanPengguna');

    const inputNamaPengguna = document.getElementById('namaPengguna');
    const inputEmailPengguna = document.getElementById('emailPengguna');

    // Modal tambah pengguna
    const btnTambahPengguna = document.getElementById('btnTambahPengguna');

    btnTambahPengguna.addEventListener('click', function () {
        formPengguna.action = 'tambah_pengguna.php';
        formPengguna.reset();

        [inputNamaPengguna, inputEmailPengguna].forEach(input => {
            input.classList.remove('is-invalid');
        });

        judulModalPengguna.textContent = 'Tambah Pengguna';
        btnSimpanPengguna.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Tambah';
    });

    // Modal edit pengguna
    document.querySelectorAll('.btn-edit-pengguna').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;

            formPengguna.action = 'edit_pengguna.php?id=' + encodeURIComponent(id);

            inputNamaPengguna.value = this.dataset.nama;
            inputEmailPengguna.value = this.dataset.email;

            [inputNamaPengguna, inputEmailPengguna].forEach(input => {
                input.classList.remove('is-invalid');
            });

            judulModalPengguna.textContent = 'Edit Pengguna';
            btnSimpanPengguna.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Perubahan';
        });
    });

    // Validasi form pengguna
    formPengguna.addEventListener('submit', function (event) {
        let valid = true;

        if (inputNamaPengguna.value.trim() === '') {
            inputNamaPengguna.classList.add('is-invalid');
            valid = false;
        } else {
            inputNamaPengguna.classList.remove('is-invalid');
        }

        if (inputEmailPengguna.value.trim() === '') {
            inputEmailPengguna.classList.add('is-invalid');
            inputEmailPengguna.nextElementSibling.textContent = 'Email wajib diisi.';
            valid = false;
        } else if (!inputEmailPengguna.validity.valid) {
            inputEmailPengguna.classList.add('is-invalid');
            inputEmailPengguna.nextElementSibling.textContent = 'Format email belum benar.';
            valid = false;
        } else {
            inputEmailPengguna.classList.remove('is-invalid');
        }

        if (!valid) {
            event.preventDefault();
        }
    });

    // Menghilangkan tanda merah saat input diperbaiki
    [inputNamaPengguna, inputEmailPengguna].forEach(input => {
        input.addEventListener('input', function () {
            if (this.value.trim() !== '') {
                if (this.type === 'email' && !this.validity.valid) {
                    return;
                }

                this.classList.remove('is-invalid');
            }
        });
    });
}

// Konfirmasi hapus
document.querySelectorAll('.btn-hapus').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        const table = this.dataset.table;
        const nama = this.dataset.nama;

        Swal.fire({
            title: 'Yakin hapus data?',
            text: `Data "${nama}" akan dihapus.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href =
                    `delete.php?table=${encodeURIComponent(table)}&id=${encodeURIComponent(id)}`;
            }
        });
    });
});
</script>

</body>
</html>
