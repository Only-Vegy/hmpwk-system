<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/auth_check.php';
// Akses khusus untuk role anggota
check_access(['anggota']);
require_once '../../config/koneksi.php';

$user_id = $_SESSION['user_id'];

// Ambil profil user untuk prefill data form
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$current_user = $stmt_user->fetch();

$pesan_sukses = '';
$pesan_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim          = trim($_POST['nim'] ?? '');
    $no_hp        = trim($_POST['no_hp'] ?? '');
    $jenis_surat  = trim($_POST['jenis_surat'] ?? '');
    $perihal      = trim($_POST['perihal'] ?? '');
    $keterangan   = trim($_POST['keterangan'] ?? '');

    // Validasi
    if (empty($nama_lengkap) || empty($nim) || empty($no_hp) || empty($jenis_surat) || empty($perihal)) {
        $pesan_error = "Harap lengkapi semua kolom formulir pengajuan surat!";
    } else {
        try {
            $stmt_ins = $pdo->prepare("INSERT INTO surat (user_id, nama_lengkap, nim, no_hp, jenis_surat, perihal, keterangan, status, tanggal_pengajuan) VALUES (?, ?, ?, ?, ?, ?, ?, 'Diajukan', NOW())");
            $stmt_ins->execute([$user_id, $nama_lengkap, $nim, $no_hp, $jenis_surat, $perihal, $keterangan]);
            
            $_SESSION['flash_sukses'] = "Pengajuan surat berhasil dikirim! Silakan pantau status permohonan Anda.";
            header("Location: histori_surat.php");
            exit;
        } catch (PDOException $e) {
            $pesan_error = "Gagal mengirim pengajuan surat: " . $e->getMessage();
        }
    }
}

// Prefill form
$prefill_nama  = $_POST['nama_lengkap'] ?? ($current_user['nama_lengkap'] ?? '');
$prefill_nim   = $_POST['nim'] ?? ($current_user['nim'] ?? '');
$prefill_nohp  = $_POST['no_hp'] ?? ($current_user['no_hp'] ?? '');
$prefill_jenis = $_POST['jenis_surat'] ?? '';
$prefill_perihal = $_POST['perihal'] ?? '';
$prefill_ket   = $_POST['keterangan'] ?? '';

$current_page = 'pengajuan_surat.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Form Pengajuan Surat - HMPWK UBB</title>
  <!-- Link Fonts & CSS -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="surat-page-body">

  <?php include '../../includes/header.php'; ?>

  <main class="surat-main-container">
    
    <!-- Tombol Atas: Lihat Riwayat Permohonan Surat Saya -->
    <div class="surat-top-banner-row">
      <a href="histori_surat.php" class="surat-history-link-btn">
        <span>Lihat Riwayat Permohonan Surat Saya</span>
      </a>
    </div>

    <!-- Alert Notifikasi -->
    <?php if (!empty($pesan_error)): ?>
      <div class="surat-alert surat-alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= htmlspecialchars($pesan_error) ?></span>
      </div>
    <?php endif; ?>

    <!-- Header Section -->
    <div class="surat-header-section">
      <h1 class="surat-section-title">Form Pengajuan Surat</h1>
      <p class="surat-section-subtitle">Silakan lengkapi formulir di bawah ini untuk mengajukan permohonan surat administrasi resmi himpunan.</p>
    </div>

    <!-- Form Pengajuan Surat Grid -->
    <form action="" method="POST" class="surat-form-wrap">
      
      <div class="surat-grid-2col">
        <!-- Kolom Kiri: Nama Lengkap -->
        <div class="surat-form-group">
          <label class="surat-form-label" for="nama_lengkap">Nama Lengkap<span class="surat-required-star">*</span></label>
          <input 
            type="text" 
            id="nama_lengkap" 
            name="nama_lengkap" 
            class="surat-form-input"
            placeholder="Masukkan nama lengkap"
            value="<?= htmlspecialchars($prefill_nama) ?>"
          >
        </div>

        <!-- Kolom Kanan: Jenis Surat -->
        <div class="surat-form-group">
          <label class="surat-form-label" for="jenis_surat">Jenis Surat<span class="surat-required-star">*</span></label>
          <div class="surat-select-wrapper">
            <select id="jenis_surat" name="jenis_surat" class="surat-form-input surat-form-select">
              <option value="" disabled <?= empty($prefill_jenis) ? 'selected' : '' ?>>Pilih Jenis Surat</option>
              <option value="Surat Rekomendasi" <?= ($prefill_jenis === 'Surat Rekomendasi') ? 'selected' : '' ?>>Surat Rekomendasi</option>
              <option value="Surat Keterangan Aktif Organisasi" <?= ($prefill_jenis === 'Surat Keterangan Aktif Organisasi') ? 'selected' : '' ?>>Surat Keterangan Aktif Organisasi</option>
              <option value="Surat Izin Kegiatan Makrab" <?= ($prefill_jenis === 'Surat Izin Kegiatan Makrab') ? 'selected' : '' ?>>Surat Izin Kegiatan Makrab</option>
              <option value="Surat Pengantar" <?= ($prefill_jenis === 'Surat Pengantar') ? 'selected' : '' ?>>Surat Pengantar</option>
              <option value="Surat Tugas" <?= ($prefill_jenis === 'Surat Tugas') ? 'selected' : '' ?>>Surat Tugas</option>
              <option value="Surat Peminjaman Alat / Ruangan" <?= ($prefill_jenis === 'Surat Peminjaman Alat / Ruangan') ? 'selected' : '' ?>>Surat Peminjaman Alat / Ruangan</option>
              <option value="Surat Undangan" <?= ($prefill_jenis === 'Surat Undangan') ? 'selected' : '' ?>>Surat Undangan</option>
              <option value="Surat Balasan Delegasi" <?= ($prefill_jenis === 'Surat Balasan Delegasi') ? 'selected' : '' ?>>Surat Balasan Delegasi</option>
              <option value="Surat Pemberitahuan" <?= ($prefill_jenis === 'Surat Pemberitahuan') ? 'selected' : '' ?>>Surat Pemberitahuan</option>
              <option value="Surat Berita Acara" <?= ($prefill_jenis === 'Surat Berita Acara') ? 'selected' : '' ?>>Surat Berita Acara</option>
              <option value="Lainnya" <?= ($prefill_jenis === 'Lainnya') ? 'selected' : '' ?>>Lainnya</option>
            </select>
            <i class="fas fa-chevron-down surat-select-icon"></i>
          </div>
        </div>

        <!-- Kolom Kiri: Nomor Induk Mahasiswa (NIM) -->
        <div class="surat-form-group">
          <label class="surat-form-label" for="nim">Nomor Induk Mahasiswa (NIM)<span class="surat-required-star">*</span></label>
          <input 
            type="text" 
            id="nim" 
            name="nim" 
            class="surat-form-input" 
            placeholder="Masukkan NIM"
            value="<?= htmlspecialchars($prefill_nim) ?>"
          >
        </div>

        <!-- Kolom Kanan: Perihal Surat -->
        <div class="surat-form-group">
          <label class="surat-form-label" for="perihal">Perihal Surat<span class="surat-required-star">*</span></label>
          <input 
            type="text" 
            id="perihal" 
            name="perihal" 
            class="surat-form-input" 
            placeholder="Contoh: Permohonan Izin Kegiatan Makrab 2026"
            value="<?= htmlspecialchars($prefill_perihal) ?>"
          >
        </div>
      </div>

      <!-- Baris Penuh: Nomor Handphone (WhatsApp) -->
      <div class="surat-form-group surat-group-full">
        <label class="surat-form-label" for="no_hp">Nomor Handphone (WhatsApp)<span class="surat-required-star">*</span></label>
        <input 
          type="text" 
          id="no_hp" 
          name="no_hp" 
          class="surat-form-input"
          placeholder="Contoh: 081234567890"
          value="<?= htmlspecialchars($prefill_nohp) ?>"
        >
      </div>

      <!-- Baris Penuh: Keperluan / Keterangan Tambahan * -->
      <div class="surat-form-group surat-group-full">
        <label class="surat-form-label" for="keterangan">
          Keperluan / Keterangan Tambahan
        </label>
        <textarea 
          id="keterangan" 
          name="keterangan" 
          class="surat-form-input surat-form-textarea" 
          rows="5" 
          placeholder="Jelaskan secara rinci detail keperluan surat, tanggal kegiatan, pihak yang dituju, atau lampiran pendukung..."><?= htmlspecialchars($prefill_ket) ?></textarea>
      </div>

      <!-- Tombol Submit di Kanan Bawah -->
      <div class="surat-form-action-row">
        <button type="submit" class="surat-submit-btn">
          Ajukan Surat
        </button>
      </div>

    </form>

  </main>

  <?php include '../../includes/footer.php'; ?>

</body>
</html>
