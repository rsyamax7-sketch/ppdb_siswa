<?php
require_once 'koneksi.php';

// Ambil pengaturan PPDB (dengan fallback aman jika tabel belum dibuat)
$pengaturan = [
    'gelombang_label'  => 'Gelombang 1',
    'tahun_ajaran'     => '2026/2027',
    'pendaftaran_buka' => 1
];
$q_peng = @mysqli_query($conn, "SELECT gelombang_label, tahun_ajaran, pendaftaran_buka FROM pengaturan_ppdb WHERE id = 1");
if ($q_peng && mysqli_num_rows($q_peng) > 0) {
    $row_peng = mysqli_fetch_assoc($q_peng);
    if ($row_peng) {
        $pengaturan = $row_peng;
    }
}

// Ambil daftar jurusan aktif secara dinamis dari database
$jurusan_list = [];
$q_jur = @mysqli_query($conn, "SELECT kode_jurusan, nama_jurusan, deskripsi, kuota FROM jurusan WHERE aktif = 1 ORDER BY id ASC");
if ($q_jur) {
    while ($row = mysqli_fetch_assoc($q_jur)) {
        $jurusan_list[] = $row;
    }
}

// Fallback jika tabel jurusan belum ada atau kosong
if (empty($jurusan_list)) {
    $jurusan_list = [
        [
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
            'deskripsi'    => 'Mempelajari siklus pengembangan perangkat lunak modern mulai dari perancangan sistem, pemrograman web, aplikasi mobile, hingga manajemen basis data.',
            'kuota'        => 36
        ],
        [
            'kode_jurusan' => 'TKJ',
            'nama_jurusan' => 'Teknik Komputer dan Jaringan',
            'deskripsi'    => 'Mempelajari perakitan perangkat keras komputer, instalasi sistem operasi server, konfigurasi jaringan kabel/nirkabel, serta keamanan siber.',
            'kuota'        => 36
        ]
    ];
}

// Tema visual per kode jurusan (otomatis berputar untuk jurusan baru)
$themes = [
    ['icon' => 'bi-code-slash',   'badge' => 'bg-primary', 'soft' => 'bg-primary-subtle text-primary'],
    ['icon' => 'bi-hdd-network',  'badge' => 'bg-success', 'soft' => 'bg-success-subtle text-success'],
    ['icon' => 'bi-palette2',     'badge' => 'bg-info text-dark', 'soft' => 'bg-info-subtle text-info'],
    ['icon' => 'bi-cpu',          'badge' => 'bg-warning text-dark', 'soft' => 'bg-warning-subtle text-warning'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPDB Online - SMK PGRI 2 Ponorogo</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #1d4ed8;
            --primary-dark: #1e3a8a;
            --bg-soft: #f8fafc;
            --text-main: #0f172a;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-soft);
            color: var(--text-main);
            overflow-x: hidden;
        }

        .navbar-modern {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.85);
        }

        .hero-section {
            background: radial-gradient(circle at top right, #dbeafe 0%, #eff6ff 45%, #f8fafc 100%);
            padding: 4.5rem 0 4rem;
        }

        .hero-badge {
            background-color: #dbeafe;
            color: var(--primary-color);
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .hero-title {
            font-weight: 800;
            letter-spacing: -0.025em;
            line-height: 1.2;
        }

        .btn-cta {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            padding: 0.9rem 2rem;
            font-weight: 700;
            border-radius: 12px;
            transition: all 0.25s ease;
            box-shadow: 0 10px 25px -5px rgba(29, 78, 216, 0.4);
        }

        .btn-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px -5px rgba(29, 78, 216, 0.5);
        }

        .hero-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08);
        }

        .jurusan-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .jurusan-card:hover {
            transform: translateY(-6px);
            border-color: #93c5fd;
            box-shadow: 0 20px 35px -10px rgba(29, 78, 216, 0.12);
        }

        .icon-box {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .step-number {
            width: 40px;
            height: 40px;
            background-color: var(--primary-color);
            color: #fff;
            border-radius: 50%;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-modern sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="index.php">
            <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div>
                <span class="d-block lh-1">SMK PGRI 2</span>
                <small class="text-primary fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.5px;">PONOROGO</small>
            </div>
        </a>
        <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
            <span class="d-none d-md-inline text-muted small fw-medium">
                Tahun Ajaran <?= htmlspecialchars($pengaturan['tahun_ajaran']) ?>
            </span>
            <a href="admin/" class="btn btn-outline-dark btn-sm px-3 py-2 rounded-3 fw-semibold">
                <i class="bi bi-shield-lock me-1"></i> Admin
            </a>
            <?php if ((int)$pengaturan['pendaftaran_buka'] === 1): ?>
                <a href="daftar.php" class="btn btn-primary btn-sm px-3 py-2 rounded-3 fw-semibold">
                    Daftar Online
                </a>
            <?php else: ?>
                <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-3">Pendaftaran Ditutup</span>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <div class="hero-badge mb-3">
                    <i class="bi bi-stars"></i>
                    <span>
                        Penerimaan Peserta Didik Baru (PPDB) &bull; <?= htmlspecialchars($pengaturan['gelombang_label']) ?>
                    </span>
                </div>
                <h1 class="display-5 hero-title mb-3">
                    Siapkan Karier Masa Depan di Bidang <span class="text-primary">Teknologi Digital</span>
                </h1>
                <p class="lead text-secondary mb-4" style="font-size: 1.1rem;">
                    Bergabunglah bersama <strong>SMK PGRI 2 Ponorogo</strong>. Proses pendaftaran kini lebih cepat,
                    transparan, dan dapat dilakukan langsung secara daring dari mana saja.
                </p>
                <div class="d-flex flex-wrap gap-3 align-items-center">
                    <?php if ((int)$pengaturan['pendaftaran_buka'] === 1): ?>
                        <a href="daftar.php" class="btn btn-primary btn-cta text-white d-inline-flex align-items-center gap-2">
                            <span>DAFTAR SEKARANG</span>
                            <i class="bi bi-arrow-right-circle-fill fs-5"></i>
                        </a>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-lg px-4 py-3 rounded-3 fw-bold" disabled>
                            Pendaftaran Sedang Ditutup
                        </button>
                    <?php endif; ?>
                    <a href="#jurusan" class="btn btn-outline-secondary px-4 py-3 rounded-3 fw-semibold">
                        Lihat Jurusan (<?= count($jurusan_list) ?>)
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-4 mt-4 pt-2 text-muted small fw-medium">
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i> Gratis Biaya Pendaftaran</span>
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i> Validasi NISN Otomatis</span>
                    <span><i class="bi bi-check-circle-fill text-success me-1"></i> Bukti Daftar Langsung Terbit</span>
                </div>
            </div>

            <!-- Kartu Ringkasan Informasi -->
            <div class="col-lg-5">
                <div class="hero-card p-4 p-md-5">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <h5 class="fw-bold mb-0">Informasi Persyaratan</h5>
                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                            <?= htmlspecialchars($pengaturan['gelombang_label']) ?>
                        </span>
                    </div>
                    <ul class="list-unstyled d-flex flex-column gap-3 mb-4">
                        <li class="d-flex align-items-start gap-3">
                            <div class="bg-primary-subtle text-primary rounded-2 p-2">
                                <i class="bi bi-person-vcard fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0">NISN Aktif (10 Digit)</h6>
                                <small class="text-muted">Pastikan 10 digit angka NISN sesuai dengan data Dapodik/Ijazah.</small>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-3">
                            <div class="bg-info-subtle text-info rounded-2 p-2">
                                <i class="bi bi-building fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0">Lulusan SMP / MTs Sederajat</h6>
                                <small class="text-muted">Mencantumkan nama sekolah asal secara lengkap dan benar.</small>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-3">
                            <div class="bg-warning-subtle text-warning rounded-2 p-2">
                                <i class="bi bi-whatsapp fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0">Nomor HP / WhatsApp Aktif</h6>
                                <small class="text-muted">Digunakan panitia untuk informasi daftar ulang dan verifikasi.</small>
                            </div>
                        </li>
                    </ul>
                    <div class="p-3 rounded-3 bg-light border text-center">
                        <small class="text-muted d-block">Butuh bantuan pengisian formulir?</small>
                        <span class="fw-bold text-dark">Panitia PPDB SMK PGRI 2 Ponorogo</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pilihan Jurusan Dinamis -->
<section id="jurusan" class="py-5">
    <div class="container py-3">
        <div class="text-center mx-auto mb-5" style="max-width: 650px;">
            <span class="text-primary fw-bold text-uppercase small" style="letter-spacing: 1px;">Kompetensi Keahlian</span>
            <h2 class="fw-bold mt-1">Pilih Jurusan Sesuai Minatmu</h2>
            <p class="text-muted">Kurikulum berbasis industri yang dirancang untuk mencetak lulusan siap kerja, kuliah, maupun berwirausaha.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($jurusan_list as $i => $j): ?>
                <?php $theme = $themes[$i % count($themes)]; ?>
                <div class="col-md-6">
                    <div class="jurusan-card h-100 p-4 p-lg-5 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div class="icon-box <?= $theme['soft'] ?>">
                                <i class="bi <?= $theme['icon'] ?>"></i>
                            </div>
                            <span class="badge <?= $theme['badge'] ?> px-3 py-2 rounded-pill">
                                Kode: <?= htmlspecialchars($j['kode_jurusan']) ?>
                            </span>
                        </div>
                        <h4 class="fw-bold mb-2">
                            <?= htmlspecialchars($j['nama_jurusan']) ?> (<?= htmlspecialchars($j['kode_jurusan']) ?>)
                        </h4>
                        <p class="text-muted mb-4 flex-grow-1">
                            <?= htmlspecialchars($j['deskripsi']) ?>
                        </p>
                        <hr class="text-muted opacity-25">
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">
                                <i class="bi bi-people me-1 text-primary"></i> Kuota: <strong><?= (int)$j['kuota'] ?> Siswa</strong>
                            </span>
                            <?php if ((int)$pengaturan['pendaftaran_buka'] === 1): ?>
                                <a href="daftar.php" class="text-primary fw-bold text-decoration-none">
                                    Pilih Jurusan &rarr;
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Alur Pendaftaran -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container py-2">
        <div class="text-center mb-5">
            <h3 class="fw-bold">4 Langkah Mudah Mendaftar</h3>
            <p class="text-muted">Ikuti tahapan singkat berikut untuk menyelesaikan pendaftaran online Anda.</p>
        </div>
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <div class="step-number">1</div>
                <h6 class="fw-bold">Klik Daftar</h6>
                <p class="text-muted small mb-0">Tekan tombol Daftar Sekarang untuk membuka formulir.</p>
            </div>
            <div class="col-6 col-md-3">
                <div class="step-number">2</div>
                <h6 class="fw-bold">Isi Data Diri</h6>
                <p class="text-muted small mb-0">Lengkapi biodata, NISN 10 digit, dan pilih jurusan.</p>
            </div>
            <div class="col-6 col-md-3">
                <div class="step-number">3</div>
                <h6 class="fw-bold">Konfirmasi Data</h6>
                <p class="text-muted small mb-0">Periksa ringkasan data pada jendela konfirmasi.</p>
            </div>
            <div class="col-6 col-md-3">
                <div class="step-number">4</div>
                <h6 class="fw-bold">Selesai &amp; Simpan</h6>
                <p class="text-muted small mb-0">Data tersimpan dan bukti pendaftaran tampil.</p>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 bg-white">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-muted small">
        <div>&copy; 2026 <strong>SMK PGRI 2 Ponorogo</strong>. Hak Cipta Dilindungi.</div>
        <div>Sistem Informasi PPDB Online &bull; <?= htmlspecialchars($pengaturan['tahun_ajaran']) ?></div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>