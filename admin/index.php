<?php
session_start();
if (!isset($_SESSION['admin_login']) || $_SESSION['admin_login'] !== true) {
    header("Location: login.php");
    exit;
}

require '../koneksi.php';

$pesan = '';
$tipe_pesan = 'success';

// 1. Tambah Jurusan Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_jurusan') {
    $kode = strtoupper(trim($_POST['kode_jurusan'] ?? ''));
    $nama = trim($_POST['nama_jurusan'] ?? '');
    $kuota = (int)($_POST['kuota'] ?? 36);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($kode === '' || $nama === '' || $deskripsi === '' || $kuota < 1) {
        $pesan = "Semua field jurusan wajib diisi dengan benar.";
        $tipe_pesan = 'danger';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO jurusan (kode_jurusan, nama_jurusan, deskripsi, kuota, aktif) VALUES (?, ?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "sssi", $kode, $nama, $deskripsi, $kuota);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Jurusan $kode - $nama berhasil ditambahkan.";
        } else {
            $pesan = "Gagal menambah jurusan (pastikan kode jurusan belum terdaftar).";
            $tipe_pesan = 'danger';
        }
        mysqli_stmt_close($stmt);
    }
}

// 2. Toggle Status Aktif/Nonaktif Jurusan
if (isset($_GET['toggle_jurusan'])) {
    $id_j = (int)$_GET['toggle_jurusan'];
    $stmt = mysqli_prepare($conn, "UPDATE jurusan SET aktif = IF(aktif = 1, 0, 1) WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_j);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=status_diubah");
    exit;
}

// 3. Hapus Jurusan
if (isset($_GET['hapus_jurusan'])) {
    $id_j = (int)$_GET['hapus_jurusan'];
    $stmt = mysqli_prepare($conn, "DELETE FROM jurusan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_j);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=jurusan_dihapus");
    exit;
}

// 4. Update Pengaturan PPDB
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'update_pengaturan') {
    $gelombang = trim($_POST['gelombang_label'] ?? 'Gelombang 1');
    $ta = trim($_POST['tahun_ajaran'] ?? '2026/2027');
    $buka = isset($_POST['pendaftaran_buka']) ? 1 : 0;

    $stmt = mysqli_prepare($conn, "UPDATE pengaturan_ppdb SET gelombang_label = ?, tahun_ajaran = ?, pendaftaran_buka = ? WHERE id = 1");
    mysqli_stmt_bind_param($stmt, "ssi", $gelombang, $ta, $buka);
    if (mysqli_stmt_execute($stmt)) {
        $pesan = "Pengaturan PPDB berhasil diperbarui.";
    } else {
        $pesan = "Gagal memperbarui pengaturan PPDB.";
        $tipe_pesan = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// 5. Hapus Data Pendaftar
if (isset($_GET['hapus_pendaftar'])) {
    $id_p = (int)$_GET['hapus_pendaftar'];
    $stmt = mysqli_prepare($conn, "DELETE FROM pendaftaran WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_p);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=pendaftar_dihapus");
    exit;
}

if (isset($_GET['msg'])) {
    $map_msg = [
        'status_diubah'     => 'Status aktif jurusan berhasil diperbarui.',
        'jurusan_dihapus'   => 'Data jurusan berhasil dihapus.',
        'pendaftar_dihapus' => 'Data pendaftar berhasil dihapus.'
    ];
    if (isset($map_msg[$_GET['msg']])) {
        $pesan = $map_msg[$_GET['msg']];
    }
}

// Ambil data pengaturan, jurusan, dan pendaftar
$res_peng = mysqli_query($conn, "SELECT * FROM pengaturan_ppdb WHERE id = 1");
$pengaturan = mysqli_fetch_assoc($res_peng) ?: [
    'gelombang_label' => 'Gelombang 1',
    'tahun_ajaran' => '2026/2027',
    'pendaftaran_buka' => 1
];

$daftar_jurusan = [];
$res_jur = mysqli_query($conn, "SELECT * FROM jurusan ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($res_jur)) {
    $daftar_jurusan[] = $row;
}

$daftar_siswa = [];
$res_sis = mysqli_query($conn, "SELECT * FROM pendaftaran ORDER BY tanggal_daftar DESC");
while ($row = mysqli_fetch_assoc($res_sis)) {
    $daftar_siswa[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PPDB SMK PGRI 2 Ponorogo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }
        .card-modern {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 12px 28px -15px rgba(15, 23, 42, 0.08);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <i class="bi bi-sliders2-vertical text-primary"></i>
            <span>ADMIN PPDB <span class="text-primary">SMK PGRI 2</span></span>
        </a>
        <div class="d-flex align-items-center gap-2">
            <a href="../index.php" target="_blank" class="btn btn-outline-light btn-sm rounded-3">
                <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Web
            </a>
            <a href="logout.php" class="btn btn-danger btn-sm rounded-3">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
            </a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <?php if ($pesan): ?>
        <div class="alert alert-<?= $tipe_pesan ?> alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Statistik -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card-modern p-4">
                <small class="text-muted fw-semibold">Total Jurusan Terdaftar</small>
                <h2 class="fw-bold mb-0 mt-1 text-primary"><?= count($daftar_jurusan) ?> Jurusan</h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-modern p-4">
                <small class="text-muted fw-semibold">Total Calon Siswa Terdaftar</small>
                <h2 class="fw-bold mb-0 mt-1 text-success"><?= count($daftar_siswa) ?> Siswa</h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-modern p-4">
                <small class="text-muted fw-semibold">Status Pendaftaran</small>
                <h2 class="fw-bold mb-0 mt-1">
                    <?php if ((int)$pengaturan['pendaftaran_buka'] === 1): ?>
                        <span class="badge bg-success-subtle text-success fs-6 px-3 py-2 rounded-pill">DIBUKA</span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger fs-6 px-3 py-2 rounded-pill">DITUTUP</span>
                    <?php endif; ?>
                </h2>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <!-- Form Tambah Jurusan -->
        <div class="col-lg-5">
            <div class="card-modern p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Tambah Jurusan Baru</h5>
                <form method="POST">
                    <input type="hidden" name="aksi" value="tambah_jurusan">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kode Jurusan *</label>
                        <input type="text" name="kode_jurusan" maxlength="10" class="form-control rounded-3" placeholder="Contoh: DKV atau AKL" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Jurusan *</label>
                        <input type="text" name="nama_jurusan" maxlength="100" class="form-control rounded-3" placeholder="Contoh: Desain Komunikasi Visual" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kuota Siswa *</label>
                        <input type="number" name="kuota" min="1" value="36" class="form-control rounded-3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Deskripsi Singkat *</label>
                        <textarea name="deskripsi" rows="3" class="form-control rounded-3" placeholder="Ringkasan kompetensi jurusan..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-3 fw-bold py-2.5">
                        <i class="bi bi-save me-1"></i> Simpan Jurusan
                    </button>
                </form>
            </div>
        </div>

        <!-- Daftar Jurusan & Pengaturan PPDB -->
        <div class="col-lg-7">
            <div class="card-modern p-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-gear-fill text-secondary me-2"></i>Pengaturan Periode PPDB</h5>
                <form method="POST" class="row g-3 align-items-end">
                    <input type="hidden" name="aksi" value="update_pengaturan">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold small">Gelombang</label>
                        <input type="text" name="gelombang_label" class="form-control rounded-3"
                               value="<?= htmlspecialchars($pengaturan['gelombang_label']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tahun Ajaran</label>
                        <input type="text" name="tahun_ajaran" class="form-control rounded-3"
                               value="<?= htmlspecialchars($pengaturan['tahun_ajaran']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="pendaftaran_buka" id="bukaSwitch"
                                   <?= ((int)$pengaturan['pendaftaran_buka'] === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="bukaSwitch">Buka PPDB</label>
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm w-100 rounded-3 py-2 fw-semibold">Update</button>
                    </div>
                </form>
            </div>

            <div class="card-modern p-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-collection-fill text-primary me-2"></i>Daftar Jurusan</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Jurusan</th>
                                <th>Kuota</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar_jurusan as $j): ?>
                                <tr>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars($j['kode_jurusan']) ?></span></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($j['nama_jurusan']) ?></td>
                                    <td><?= (int)$j['kuota'] ?></td>
                                    <td>
                                        <?php if ((int)$j['aktif'] === 1): ?>
                                            <span class="badge bg-success-subtle text-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="index.php?toggle_jurusan=<?= (int)$j['id'] ?>" class="btn btn-outline-primary btn-sm rounded-2" title="Ubah Status">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </a>
                                        <a href="index.php?hapus_jurusan=<?= (int)$j['id'] ?>" class="btn btn-outline-danger btn-sm rounded-2"
                                           onclick="return confirm('Hapus jurusan ini?')" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Data Pendaftar -->
    <div class="card-modern p-4">
        <h5 class="fw-bold mb-3"><i class="bi bi-people-fill text-success me-2"></i>Data Calon Siswa Terdaftar</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap</th>
                        <th>NISN</th>
                        <th>Asal Sekolah</th>
                        <th>No. HP</th>
                        <th>Jurusan</th>
                        <th>Waktu Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftar_siswa)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pendaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftar_siswa as $idx => $s): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($s['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($s['nisn']) ?></td>
                                <td><?= htmlspecialchars($s['asal_sekolah']) ?></td>
                                <td><?= htmlspecialchars($s['no_hp']) ?></td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($s['jurusan']) ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars($s['tanggal_daftar']) ?></td>
                                <td>
                                    <a href="index.php?hapus_pendaftar=<?= (int)$s['id'] ?>" class="btn btn-danger btn-sm rounded-2"
                                       onclick="return confirm('Hapus data pendaftar ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>