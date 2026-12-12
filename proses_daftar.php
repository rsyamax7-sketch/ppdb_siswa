<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: daftar.php");
    exit;
}

// Ambil dan bersihkan input
$nama_lengkap  = trim($_POST['nama_lengkap'] ?? '');
$nisn          = trim($_POST['nisn'] ?? '');
$tempat_lahir  = trim($_POST['tempat_lahir'] ?? '');
$tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
$jenis_kelamin = trim($_POST['jenis_kelamin'] ?? '');
$alamat        = trim($_POST['alamat'] ?? '');
$asal_sekolah  = trim($_POST['asal_sekolah'] ?? '');
$no_hp         = trim($_POST['no_hp'] ?? '');
$jurusan       = strtoupper(trim($_POST['jurusan'] ?? ''));

// Simpan input lama untuk dikembalikan jika terjadi error validasi/proses
$_SESSION['old'] = [
    'nama_lengkap'  => $nama_lengkap,
    'nisn'          => $nisn,
    'tempat_lahir'  => $tempat_lahir,
    'tanggal_lahir' => $tanggal_lahir,
    'jenis_kelamin' => $jenis_kelamin,
    'alamat'        => $alamat,
    'asal_sekolah'  => $asal_sekolah,
    'no_hp'         => $no_hp,
    'jurusan'       => $jurusan
];

// 0. Cek apakah pendaftaran dibuka di pengaturan_ppdb (jika tabel tersedia)
$q_peng = @mysqli_query($conn, "SELECT pendaftaran_buka FROM pengaturan_ppdb WHERE id = 1");
if ($q_peng && mysqli_num_rows($q_peng) > 0) {
    $row_peng = mysqli_fetch_assoc($q_peng);
    if ($row_peng && (int)$row_peng['pendaftaran_buka'] === 0) {
        $_SESSION['error'] = "Mohon maaf, pendaftaran PPDB sedang ditutup oleh admin.";
        header("Location: daftar.php");
        exit;
    }
}

// 1. Validasi kelengkapan data di sisi server
if (
    $nama_lengkap === '' || $nisn === '' || $tempat_lahir === '' || $tanggal_lahir === '' ||
    $jenis_kelamin === '' || $alamat === '' || $asal_sekolah === '' || $no_hp === '' || $jurusan === ''
) {
    $_SESSION['error'] = "Semua kolom wajib diisi!";
    header("Location: daftar.php");
    exit;
}

// 2. Validasi format NISN (tepat 10 digit angka)
if (!preg_match('/^\d{10}$/', $nisn)) {
    $_SESSION['error'] = "NISN harus terdiri dari tepat 10 digit angka!";
    header("Location: daftar.php");
    exit;
}

// 3. Validasi format tanggal lahir
$dt = DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
if (!$dt || $dt->format('Y-m-d') !== $tanggal_lahir) {
    $_SESSION['error'] = "Format tanggal lahir tidak valid!";
    header("Location: daftar.php");
    exit;
}

// 4. Validasi jenis kelamin
if (!in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'], true)) {
    $_SESSION['error'] = "Pilihan jenis kelamin tidak valid!";
    header("Location: daftar.php");
    exit;
}

// 5. Validasi Nomor HP (hanya karakter angka 10-15 digit)
if (!preg_match('/^\d{10,15}$/', $no_hp)) {
    $_SESSION['error'] = "Nomor HP hanya boleh berisi karakter angka (10-15 digit)!";
    header("Location: daftar.php");
    exit;
}

// 6. Validasi pilihan jurusan terhadap tabel jurusan aktif (fallback RPL/TKJ jika tabel belum ada)
$jurusan_valid = false;
$stmt_j = @mysqli_prepare($conn, "SELECT id FROM jurusan WHERE kode_jurusan = ? AND aktif = 1");
if ($stmt_j) {
    mysqli_stmt_bind_param($stmt_j, "s", $jurusan);
    mysqli_stmt_execute($stmt_j);
    mysqli_stmt_store_result($stmt_j);
    $jurusan_valid = mysqli_stmt_num_rows($stmt_j) > 0;
    mysqli_stmt_close($stmt_j);
} else {
    $jurusan_valid = in_array($jurusan, ['RPL', 'TKJ'], true);
}

if (!$jurusan_valid) {
    $_SESSION['error'] = "Pilihan jurusan tidak valid atau sedang tidak aktif!";
    header("Location: daftar.php");
    exit;
}

// 7. Cek duplikasi NISN menggunakan Prepared Statement
$stmt_cek = mysqli_prepare($conn, "SELECT id FROM pendaftaran WHERE nisn = ?");
mysqli_stmt_bind_param($stmt_cek, "s", $nisn);
mysqli_stmt_execute($stmt_cek);
mysqli_stmt_store_result($stmt_cek);

if (mysqli_stmt_num_rows($stmt_cek) > 0) {
    mysqli_stmt_close($stmt_cek);
    $_SESSION['error'] = "NISN ($nisn) sudah terdaftar sebelumnya! Gunakan NISN lain.";
    header("Location: daftar.php");
    exit;
}
mysqli_stmt_close($stmt_cek);

// 8. Simpan data ke tabel pendaftaran menggunakan Prepared Statement
$sql = "INSERT INTO pendaftaran (nama_lengkap, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, asal_sekolah, no_hp, jurusan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param(
    $stmt,
    "sssssssss",
    $nama_lengkap,
    $nisn,
    $tempat_lahir,
    $tanggal_lahir,
    $jenis_kelamin,
    $alamat,
    $asal_sekolah,
    $no_hp,
    $jurusan
);

if (mysqli_stmt_execute($stmt)) {
    unset($_SESSION['old']);
    $_SESSION['hasil_ppdb'] = [
        'nama_lengkap' => $nama_lengkap,
        'nisn'         => $nisn,
        'jurusan'      => $jurusan,
        'waktu'        => date('d-m-Y H:i:s')
    ];
    mysqli_stmt_close($stmt);
    header("Location: hasil.php");
    exit;
} else {
    // Tangani error duplikat key jika terjadi balapan request
    if (mysqli_errno($conn) === 1062) {
        $_SESSION['error'] = "NISN ($nisn) sudah terdaftar sebelumnya!";
    } else {
        $_SESSION['error'] = "Terjadi kesalahan sistem saat menyimpan data pendaftaran.";
    }
    mysqli_stmt_close($stmt);
    header("Location: daftar.php");
    exit;
}