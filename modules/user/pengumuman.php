<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'non_anggota';

// Filter pengumuman berdasarkan role pengguna:
// - Jika role adalah 'anggota': melihat pengumuman dengan target 'semua' ATAU 'anggota'
// - Jika role adalah 'non_anggota': melihat pengumuman dengan target 'semua' ATAU 'non_anggota'
// - Jika role admin/sekretaris/pubdok: dapat melihat semua pengumuman
if (in_array($user_role, ['sekretaris', 'pubdok'])) {
    $stmt = $pdo->prepare("SELECT * FROM pengumuman ORDER BY tanggal DESC, id DESC");
    $stmt->execute();
} elseif ($user_role === 'anggota') {
    $stmt = $pdo->prepare("SELECT * FROM pengumuman WHERE target IN ('semua', 'anggota') ORDER BY tanggal DESC, id DESC");
    $stmt->execute();
} else {
    // Non anggota atau default
    $stmt = $pdo->prepare("SELECT * FROM pengumuman WHERE target IN ('semua', 'non_anggota') ORDER BY tanggal DESC, id DESC");
    $stmt->execute();
}

$pengumuman_list = $stmt->fetchAll();

// Bulan singkatan 3 huruf dalam bahasa Indonesia sesuai mockup: JUN, AGU, OKT, dll.
$bulan_pendek = [
    '01' => 'JAN', '02' => 'FEB', '03' => 'MAR',
    '04' => 'APR', '05' => 'MEI', '06' => 'JUN',
    '07' => 'JUL', '08' => 'AGU', '09' => 'SEP',
    '10' => 'OKT', '11' => 'NOV', '12' => 'DES'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pengumuman Terkini - HMPWK UBB</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

  <!-- Header Navigasi -->
  <?php include '../../includes/header.php'; ?>

  <!-- Wrapper Halaman Pengumuman Pengguna -->
  <main class="pengumuman-page-wrapper">
    <div class="pengumuman-container">
      
      <!-- Judul & Subtitle Sesuai Gambar -->
      <div class="pengumuman-header-title">
        <h1 class="pengumuman-title-main">Pengumuman Terkini</h1>
        <p class="pengumuman-subtitle">Informasi resmi, agenda internal, serta edaran terbaru HMPWK UBB</p>
      </div>

      <!-- Daftar Card Pengumuman -->
      <div class="pengumuman-list">
        <?php if (!empty($pengumuman_list)): ?>
          <?php foreach ($pengumuman_list as $row): 
            $tgl_parts = explode('-', $row['tanggal']);
            $bulan_code = $tgl_parts[1] ?? '01';
            $bulan_teks = $bulan_pendek[$bulan_code] ?? date('M', strtotime($row['tanggal']));
            $hari_teks  = $tgl_parts[2] ?? date('d', strtotime($row['tanggal']));
          ?>
            <a href="detail_pengumuman.php?id=<?= $row['id'] ?>" class="pengumuman-card-link">
              <article class="pengumuman-item-card">
                <!-- Kotak Tanggal Kiri -->
                <div class="pengumuman-date-box">
                  <span class="pengumuman-date-month"><?= htmlspecialchars($bulan_teks) ?></span>
                  <span class="pengumuman-date-day"><?= htmlspecialchars($hari_teks) ?></span>
                </div>

                <!-- Konten Judul & Keterangan Pengumuman Kanan -->
                <div class="pengumuman-content-box">
                  <h2 class="pengumuman-item-title"><?= htmlspecialchars($row['judul']) ?></h2>
                  <p class="pengumuman-item-desc">
                    <?php $deskripsi = strip_tags($row['isi']);
                        echo (strlen($deskripsi) > 200) ? substr($deskripsi, 0, 200) . '...' : $deskripsi;
                    ?>
                </div>
              </article>
            </a>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="pengumuman-empty">
            <i class="far fa-bell-slash"></i>
            <h3>Belum Ada Pengumuman</h3>
            <p>Saat ini belum ada pengumuman terbaru untuk Anda.</p>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </main>

  <!-- Footer jika ada -->
  <?php 
  if (file_exists('../../includes/footer.php')) {
      include '../../includes/footer.php';
  }
  ?>

</body>
</html>
