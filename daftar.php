<?php
session_start();
require_once 'koneksi.php';

$error_msg = isset($_SESSION['error']) ? $_SESSION['error'] : '';
$old = isset($_SESSION['old']) ? $_SESSION['old'] : [];
unset($_SESSION['error'], $_SESSION['old']);

// Ambil daftar jurusan aktif dari tabel jurusan
$opsi_jurusan = [];
$q_jur = @mysqli_query($conn, "SELECT kode_jurusan, nama_jurusan, deskripsi FROM jurusan WHERE aktif = 1 ORDER BY id ASC");
if ($q_jur) {
    while ($r = mysqli_fetch_assoc($q_jur)) {
        $opsi_jurusan[] = $r;
    }
}

// Fallback jika tabel jurusan belum ada atau kosong
if (empty($opsi_jurusan)) {
    $opsi_jurusan = [
        [
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
            'deskripsi'    => 'Fokus pada pengembangan aplikasi web, mobile, perancangan sistem, dan basis data.'
        ],
        [
            'kode_jurusan' => 'TKJ',
            'nama_jurusan' => 'Teknik Komputer dan Jaringan',
            'deskripsi'    => 'Fokus pada administrasi jaringan, konfigurasi server, dan infrastruktur IT.'
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir PPDB - SMK PGRI 2 Ponorogo</title>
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
        }

        .navbar-modern {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #e2e8f0;
        }

        .form-shell {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 20px 40px -18px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        .form-banner {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: #ffffff;
            padding: 2rem;
        }

        .section-label {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--primary-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.65rem 0.9rem;
            border-color: #cbd5e1;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(29, 78, 216, 0.14);
        }

        .jurusan-select-focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 0.22rem rgba(59, 130, 246, 0.25) !important;
        }

        .jurusan-info-box {
            background-color: #dbeafe;
            color: #1d4ed8;
            border-radius: 12px;
            padding: 0.95rem 1.15rem;
            line-height: 1.5;
        }

        .input-group-text {
            border-radius: 10px 0 0 10px;
            background-color: #f1f5f9;
            border-color: #cbd5e1;
            color: #475569;
        }

        .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }

        .btn-confirm-modern {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            border: none;
            border-radius: 12px;
            padding: 0.8rem 1.75rem;
            font-weight: 700;
            box-shadow: 0 10px 20px -6px rgba(29, 78, 216, 0.4);
            transition: all 0.2s ease;
        }

        .btn-confirm-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 24px -6px rgba(29, 78, 216, 0.5);
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-modern sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-dark" href="index.php">
            <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <span>SMK PGRI 2 <span class="text-primary">PONOROGO</span></span>
        </a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-3 px-3 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
        </a>
    </div>
</nav>

<div class="container my-5" style="max-width: 840px;">

    <!-- Alert Error dari Server (misal NISN duplikat) -->
    <?php if ($error_msg): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-5 mt-0.5"></i>
                <div>
                    <strong>Pendaftaran Gagal:</strong> <?= htmlspecialchars($error_msg) ?>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Alert Error Validasi Client-Side -->
    <div id="alertClient" class="alert alert-danger rounded-4 shadow-sm d-none mb-4" role="alert"></div>

    <div class="form-shell">
        <div class="form-banner">
            <span class="badge bg-white text-primary fw-semibold px-3 py-1 rounded-pill mb-2">
                <i class="bi bi-pencil-square me-1"></i> Formulir Pendaftaran Online
            </span>
            <h2 class="fw-bold mb-1">Biodata Calon Peserta Didik</h2>
            <p class="mb-0 text-white-50 small">
                Lengkapi seluruh data bertanda bintang (<span class="text-warning fw-bold">*</span>) dengan benar sebelum konfirmasi pengiriman.
            </p>
        </div>

        <div class="p-4 p-md-5">
            <!-- EVENT 4: onsubmit -->
            <form id="formPPDB" action="proses_daftar.php" method="POST" onsubmit="return validasiSubmit(event)">

                <!-- Bagian 1: Identitas Calon Siswa -->
                <div class="section-label">
                    <i class="bi bi-person-badge-fill"></i> 1. Identitas Calon Siswa
                </div>

                <!-- 1. Nama Lengkap (EVENT 3: oninput) -->
                <div class="mb-3">
                    <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
                               value="<?= htmlspecialchars($old['nama_lengkap'] ?? '') ?>"
                               oninput="handleInputNama(this)" placeholder="Masukkan nama lengkap sesuai ijazah" required>
                    </div>
                    <small id="feedbackNama" class="text-muted d-block mt-1">Ketik nama lengkap Anda.</small>
                </div>

                <!-- 2. NISN (EVENT 5: onkeyup) -->
                <div class="mb-3">
                    <label for="nisn" class="form-label fw-semibold">NISN (10 Digit) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-123"></i></span>
                        <input type="text" class="form-control" id="nisn" name="nisn" maxlength="10"
                               value="<?= htmlspecialchars($old['nisn'] ?? '') ?>"
                               onkeyup="handleKeyupNISN(this)" placeholder="Contoh: 0081234567" required>
                    </div>
                    <small id="feedbackNISN" class="text-muted d-block mt-1">Status: 0/10 digit angka.</small>
                </div>

                <div class="row g-3 mb-3">
                    <!-- 3. Tempat Lahir -->
                    <div class="col-md-6">
                        <label for="tempat_lahir" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir"
                               value="<?= htmlspecialchars($old['tempat_lahir'] ?? '') ?>" placeholder="Contoh: Ponorogo" required>
                    </div>
                    <!-- 4. Tanggal Lahir -->
                    <div class="col-md-6">
                        <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir"
                               value="<?= htmlspecialchars($old['tanggal_lahir'] ?? '') ?>" required>
                    </div>
                </div>

                <!-- 5. Jenis Kelamin -->
                <div class="mb-4">
                    <label class="form-label fw-semibold d-block">Jenis Kelamin <span class="text-danger">*</span></label>
                    <div class="row g-2">
                        <div class="col-6 col-sm-4">
                            <label class="border rounded-3 p-2.5 d-flex align-items-center gap-2 w-100" style="cursor:pointer;" for="jkL">
                                <input class="form-check-input mt-0" type="radio" name="jenis_kelamin" id="jkL" value="Laki-laki"
                                       <?= (($old['jenis_kelamin'] ?? '') === 'Laki-laki') ? 'checked' : '' ?> required>
                                <span class="fw-medium">Laki-laki</span>
                            </label>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="border rounded-3 p-2.5 d-flex align-items-center gap-2 w-100" style="cursor:pointer;" for="jkP">
                                <input class="form-check-input mt-0" type="radio" name="jenis_kelamin" id="jkP" value="Perempuan"
                                       <?= (($old['jenis_kelamin'] ?? '') === 'Perempuan') ? 'checked' : '' ?> required>
                                <span class="fw-medium">Perempuan</span>
                            </label>
                        </div>
                    </div>
                </div>

                <hr class="my-4 text-muted opacity-25">

                <!-- Bagian 2: Alamat & Asal Sekolah -->
                <div class="section-label">
                    <i class="bi bi-geo-alt-fill"></i> 2. Domisili, Kontak &amp; Asal Sekolah
                </div>

                <!-- 6. Alamat -->
                <div class="mb-3">
                    <label for="alamat" class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="alamat" name="alamat" rows="2"
                              placeholder="Nama jalan, RT/RW, desa/kelurahan, kecamatan" required><?= htmlspecialchars($old['alamat'] ?? '') ?></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <!-- 7. Asal Sekolah -->
                    <div class="col-md-6">
                        <label for="asal_sekolah" class="form-label fw-semibold">Asal Sekolah (SMP/MTs) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-building"></i></span>
                            <input type="text" class="form-control" id="asal_sekolah" name="asal_sekolah"
                                   value="<?= htmlspecialchars($old['asal_sekolah'] ?? '') ?>" placeholder="Contoh: SMPN 1 Ponorogo" required>
                        </div>
                    </div>
                    <!-- 8. Nomor HP -->
                    <div class="col-md-6">
                        <label for="no_hp" class="form-label fw-semibold">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-phone"></i></span>
                            <input type="tel" class="form-control" id="no_hp" name="no_hp" maxlength="15"
                                   value="<?= htmlspecialchars($old['no_hp'] ?? '') ?>" placeholder="081234567890" required>
                        </div>
                    </div>
                </div>

                <hr class="my-4 text-muted opacity-25">

                <!-- Bagian 3: Pilihan Jurusan -->
                <div class="section-label">
                    <i class="bi bi-cpu-fill"></i> 3. Pilihan Kompetensi Keahlian
                </div>

                <!-- 9. Pilihan Jurusan Dinamis (EVENT 2: onchange) -->
                <div class="mb-4">
                    <label for="jurusan" class="form-label fw-semibold">Pilihan Jurusan <span class="text-danger">*</span></label>
                    <select class="form-select jurusan-select-focus" id="jurusan" name="jurusan" onchange="handleChangeJurusan(this)" required>
                        <option value="">-- Pilih Kompetensi Keahlian --</option>
                        <?php foreach ($opsi_jurusan as $oj): ?>
                            <?php $kd = htmlspecialchars($oj['kode_jurusan']); ?>
                            <option value="<?= $kd ?>"
                                    data-nama="<?= htmlspecialchars($oj['nama_jurusan']) ?>"
                                    data-deskripsi="<?= htmlspecialchars($oj['deskripsi']) ?>"
                                    <?= (($old['jurusan'] ?? '') === $kd) ? 'selected' : '' ?>>
                                <?= $kd ?> - <?= htmlspecialchars($oj['nama_jurusan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="infoJurusan" class="mt-2 small"></div>
                </div>

                <!-- Tombol Aksi (EVENT 1: onclick) -->
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 pt-3 border-top">
                    <a href="index.php" class="btn btn-light border px-4 py-2.5 rounded-3 fw-semibold w-100 w-sm-auto">
                        Batalkan
                    </a>
                    <button type="button" class="btn btn-primary btn-confirm-modern text-white w-100 w-sm-auto" onclick="bukaModalKonfirmasi()">
                        <i class="bi bi-shield-check me-1"></i> Periksa &amp; Konfirmasi Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap Modal Konfirmasi -->
<div class="modal fade" id="modalKonfirmasi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(135deg, #1d4ed8, #1e3a8a);">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check fs-4"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Konfirmasi Data Pendaftaran</h5>
                        <small class="text-white-50">Periksa kembali data sebelum dikirim ke database</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4" style="background-color: #f8fafc;">
                <div class="bg-white border rounded-4 p-3 p-md-4">
                    <table class="table table-borderless align-middle mb-0">
                        <tr class="border-bottom">
                            <th width="36%" class="text-secondary fw-semibold py-2.5">Nama Lengkap</th>
                            <td id="konfNama" class="fw-bold text-dark py-2.5"></td>
                        </tr>
                        <tr class="border-bottom">
                            <th class="text-secondary fw-semibold py-2.5">NISN</th>
                            <td id="konfNISN" class="fw-semibold py-2.5"></td>
                        </tr>
                        <tr class="border-bottom">
                            <th class="text-secondary fw-semibold py-2.5">Tempat, Tanggal Lahir</th>
                            <td id="konfTTL" class="py-2.5"></td>
                        </tr>
                        <tr class="border-bottom">
                            <th class="text-secondary fw-semibold py-2.5">Jenis Kelamin</th>
                            <td id="konfJK" class="py-2.5"></td>
                        </tr>
                        <tr class="border-bottom">
                            <th class="text-secondary fw-semibold py-2.5">Alamat Lengkap</th>
                            <td id="konfAlamat" class="py-2.5"></td>
                        </tr>
                        <tr class="border-bottom">
                            <th class="text-secondary fw-semibold py-2.5">Asal Sekolah</th>
                            <td id="konfSekolah" class="py-2.5"></td>
                        </tr>
                        <tr class="border-bottom">
                            <th class="text-secondary fw-semibold py-2.5">Nomor HP</th>
                            <td id="konfHP" class="py-2.5"></td>
                        </tr>
                        <tr>
                            <th class="text-secondary fw-semibold py-2.5">Pilihan Jurusan</th>
                            <td id="konfJurusan" class="py-2.5"></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div class="modal-footer bg-white border-top px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">
                    <i class="bi bi-pencil-square me-1"></i> Kembali / Edit
                </button>
                <!-- EVENT 1: onclick untuk submit form -->
                <button type="button" class="btn btn-success rounded-3 px-4 fw-bold shadow-sm" onclick="kirimFormulir()">
                    <i class="bi bi-send-check-fill me-1"></i> Ya, Kirim Pendaftaran
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let sudahKonfirmasi = false;
    const modalKonf = new bootstrap.Modal(document.getElementById('modalKonfirmasi'));

    // EVENT 3: oninput pada Nama Lengkap
    function handleInputNama(el) {
        const fb = document.getElementById('feedbackNama');
        const val = el.value.trim();
        if (val.length === 0) {
            fb.textContent = "Nama lengkap tidak boleh kosong!";
            fb.className = "text-danger fw-medium d-block mt-1";
        } else {
            fb.textContent = "Terbaca: " + val.toUpperCase() + " (" + val.length + " karakter)";
            fb.className = "text-success fw-medium d-block mt-1";
        }
    }

    // EVENT 5: onkeyup pada NISN
    function handleKeyupNISN(el) {
        const fb = document.getElementById('feedbackNISN');
        const val = el.value;
        const hanyaAngka = /^[0-9]*$/.test(val);

        if (!hanyaAngka) {
            fb.textContent = "Peringatan: NISN hanya boleh berisi angka!";
            fb.className = "text-danger fw-bold d-block mt-1";
        } else if (val.length < 10) {
            fb.textContent = "Status: " + val.length + "/10 digit (kurang " + (10 - val.length) + " digit).";
            fb.className = "text-warning text-dark fw-medium d-block mt-1";
        } else {
            fb.textContent = "Status: 10/10 digit valid.";
            fb.className = "text-success fw-bold d-block mt-1";
        }
    }

    // EVENT 2: onchange pada Pilihan Jurusan
    function handleChangeJurusan(el) {
        const info = document.getElementById('infoJurusan');
        const opt = el.options[el.selectedIndex];
        if (!el.value || !opt) {
            info.innerHTML = "";
            return;
        }
        const nama = opt.getAttribute('data-nama') || el.value;
        const deskripsi = opt.getAttribute('data-deskripsi') || "Kompetensi keahlian pilihan calon siswa.";

        info.innerHTML = '<div class="jurusan-info-box"><i class="bi bi-info-circle-fill me-1"></i> <strong>' +
                         el.value + ' - ' + nama + ':</strong> ' + deskripsi + '</div>';
    }

    // Fungsi Validasi Client-Side
    function cekValidasi() {
        const nama = document.getElementById('nama_lengkap').value.trim();
        const nisn = document.getElementById('nisn').value.trim();
        const tempat = document.getElementById('tempat_lahir').value.trim();
        const tgl = document.getElementById('tanggal_lahir').value;
        const jk = document.querySelector('input[name="jenis_kelamin"]:checked');
        const alamat = document.getElementById('alamat').value.trim();
        const sekolah = document.getElementById('asal_sekolah').value.trim();
        const hp = document.getElementById('no_hp').value.trim();
        const jurusan = document.getElementById('jurusan').value;

        let errors = [];
        if (!nama) errors.push("Nama lengkap wajib diisi.");
        if (!/^\d{10}$/.test(nisn)) errors.push("NISN harus terdiri dari tepat 10 digit angka.");
        if (!tempat) errors.push("Tempat lahir wajib diisi.");
        if (!tgl) errors.push("Tanggal lahir wajib diisi.");
        if (!jk) errors.push("Jenis kelamin wajib dipilih.");
        if (!alamat) errors.push("Alamat wajib diisi.");
        if (!sekolah) errors.push("Asal sekolah wajib diisi.");
        if (!/^\d{10,15}$/.test(hp)) errors.push("Nomor HP hanya boleh berisi angka (10-15 digit).");
        if (!jurusan) errors.push("Pilihan jurusan wajib dipilih.");

        const alertBox = document.getElementById('alertClient');
        if (errors.length > 0) {
            alertBox.innerHTML = "<strong><i class='bi bi-exclamation-circle me-1'></i> Perbaiki kesalahan berikut:</strong><ul class='mb-0 mt-1'>" +
                                 errors.map(e => "<li>" + e + "</li>").join('') + "</ul>";
            alertBox.classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return false;
        }
        alertBox.classList.add('d-none');
        return true;
    }

    // EVENT 1: onclick tombol Periksa & Konfirmasi
    function bukaModalKonfirmasi() {
        if (!cekValidasi()) return;

        const jurEl = document.getElementById('jurusan');
        const jurVal = jurEl.value;
        const namaJur = jurEl.options[jurEl.selectedIndex]?.getAttribute('data-nama') || jurVal;
        const badgeClass = jurVal === 'RPL' ? 'bg-primary' : (jurVal === 'TKJ' ? 'bg-success' : 'bg-info text-dark');

        document.getElementById('konfNama').textContent = document.getElementById('nama_lengkap').value.trim();
        document.getElementById('konfNISN').textContent = document.getElementById('nisn').value.trim();
        document.getElementById('konfTTL').textContent = document.getElementById('tempat_lahir').value.trim() + ", " + document.getElementById('tanggal_lahir').value;
        document.getElementById('konfJK').textContent = document.querySelector('input[name="jenis_kelamin"]:checked').value;
        document.getElementById('konfAlamat').textContent = document.getElementById('alamat').value.trim();
        document.getElementById('konfSekolah').textContent = document.getElementById('asal_sekolah').value.trim();
        document.getElementById('konfHP').textContent = document.getElementById('no_hp').value.trim();
        document.getElementById('konfJurusan').innerHTML = '<span class="badge ' + badgeClass + ' px-3 py-2 rounded-pill fs-6">' +
                                                         jurVal + ' - ' + namaJur + '</span>';

        modalKonf.show();
    }

    // EVENT 1: onclick tombol Ya, Kirim Pendaftaran di dalam Modal
    function kirimFormulir() {
        sudahKonfirmasi = true;
        document.getElementById('formPPDB').requestSubmit();
    }

    // EVENT 4: onsubmit form
    function validasiSubmit(e) {
        if (!cekValidasi() || !sudahKonfirmasi) {
            e.preventDefault();
            return false;
        }
        return true;
    }

    // Jalankan saat halaman dimuat agar info jurusan terpilih langsung tampil
    window.addEventListener('DOMContentLoaded', () => {
        const jurEl = document.getElementById('jurusan');
        if (jurEl && jurEl.value) {
            handleChangeJurusan(jurEl);
        }
    });
</script>
</body>
</html>