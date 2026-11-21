<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/auth_check.php';
// Akses khusus untuk role anggota
check_access(['anggota']);
require_once '../../config/koneksi.php';

$user_id = $_SESSION['user_id'];

// Filter urutan atau status jika diperlukan
$sort = $_GET['sort'] ?? 'terbaru';
$filter_status = $_GET['status'] ?? 'semua';

$query = "SELECT * FROM surat WHERE user_id = ?";
$params = [$user_id];

if ($filter_status !== 'semua' && in_array($filter_status, ['Diajukan', 'Proses', 'Selesai', 'Ditolak'])) {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

if ($sort === 'terlama') {
    $query .= " ORDER BY tanggal_pengajuan ASC";
} else {
    $query .= " ORDER BY tanggal_pengajuan DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$surat_list = $stmt->fetchAll();

$current_page = 'histori_surat.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Permohonan Surat Saya - HMPWK UBB</title>
  <!-- Link Fonts & CSS -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="surat-page-body">

  <?php include '../../includes/header.php'; ?>

  <main class="surat-main-container histori-container">
    
    <!-- Flash Message Sukses -->
    <?php if (!empty($_SESSION['flash_sukses'])): ?>
      <div class="surat-alert surat-alert-success">
        <i class="fas fa-check-circle"></i>
        <span><?= htmlspecialchars($_SESSION['flash_sukses']) ?></span>
      </div>
      <?php unset($_SESSION['flash_sukses']); ?>
    <?php endif; ?>

    <!-- Title Halaman Permohonan Surat Saya -->
    <div class="surat-histori-header">
      <h1 class="surat-histori-title">Permohonan Surat Saya</h1>
      <div class="surat-histori-actions">
        <!-- Filter Dropdown Terbaru / Terlama -->
        <div class="surat-filter-dropdown-wrapper">
          <select id="sortFilter" onchange="window.location.href='?sort=' + this.value" class="surat-sort-pill">
            <option value="terbaru" <?= ($sort === 'terbaru') ? 'selected' : '' ?>>Terbaru</option>
            <option value="terlama" <?= ($sort === 'terlama') ? 'selected' : '' ?>>Terlama</option>
          </select>
          <i class="fas fa-chevron-down surat-pill-icon"></i>
        </div>

        <a href="pengajuan_surat.php" class="surat-btn-tambah-link">
          <i class="fas fa-plus"></i> Ajukan Surat Baru
        </a>
      </div>
    </div>

    <!-- List Kartu Surat Permohonan -->
    <div class="surat-list-wrapper">
      <?php if (!empty($surat_list)): ?>
        <?php foreach ($surat_list as $row): 
          $status = $row['status'] ?? 'Diajukan';
          // Format tanggal seperti gambar: 15 Sep 2026
          $tgl_format = date('j M Y', strtotime($row['tanggal_pengajuan']));
          
          // Tentukan warna status:
          // Proses -> Kuning kecoklatan / orange emas
          // Selesai -> Hijau
          // Ditolak -> Merah
          // Diajukan -> Biru / Kuning
          $status_class = 'status-proses';
          if ($status === 'Selesai') {
              $status_class = 'status-selesai';
          } elseif ($status === 'Ditolak') {
              $status_class = 'status-ditolak';
          } elseif ($status === 'Diajukan' || $status === 'Proses') {
              $status_class = 'status-proses';
          }
        ?>
          <div class="surat-card-item">
            <!-- Ikon Amplop -->
            <div class="surat-card-icon-box">
              <i class="far fa-envelope"></i>
            </div>

            <!-- Konten Detail Surat -->
            <div class="surat-card-content">
              <h3 class="surat-card-title"><?= htmlspecialchars($row['perihal'] ?: $row['jenis_surat']) ?></h3>
              
              <div class="surat-card-status-line">
                <span class="status-label">Status:</span> 
                <span class="status-value <?= $status_class ?>"><?= htmlspecialchars($status) ?></span>
              </div>

              <!-- Jika status Ditolak dan ada catatan admin -->
              <?php if ($status === 'Ditolak' && !empty($row['catatan_admin'])): ?>
                <div class="surat-card-rejected-note">
                  <?= htmlspecialchars($row['catatan_admin']) ?>
                </div>
              <?php endif; ?>

              <!-- Keterangan tambahan singkat jika perihal berbeda dengan jenis surat -->
              <?php if (!empty($row['jenis_surat']) && $row['perihal'] !== $row['jenis_surat']): ?>
                <div class="surat-card-meta-jenis">
                  Jenis: <?= htmlspecialchars($row['jenis_surat']) ?>
                </div>
              <?php endif; ?>

              <div class="surat-card-date">
                <?= $tgl_format ?>
              </div>
            </div>

            <!-- Tombol Unduh Surat jika status Selesai dan file balasan tersedia -->
            <?php if ($status === 'Selesai'): ?>
              <div class="surat-card-action">
                <?php if (!empty($row['file_balasan'])): ?>
                  <a href="../../assets/uploads/surat/<?= urlencode($row['file_balasan']) ?>" download class="surat-btn-unduh" title="Unduh File Surat">
                    Unduh Surat
                  </a>
                <?php else: ?>
                  <span class="surat-unduh-pending" title="File sedang disiapkan oleh sekretariat">
                    <i class="fas fa-clock"></i> File Diproses
                  </span>
                <?php endif; ?>
              </div>
            <?php endif; ?>

          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="surat-empty-state">
          <div class="surat-empty-icon">
            <i class="far fa-folder-open"></i>
          </div>
          <h3>Belum Ada Permohonan Surat</h3>
          <p>Anda belum pernah mengajukan permohonan surat administrasi. Klik tombol di bawah untuk membuat pengajuan baru.</p>
          <a href="pengajuan_surat.php" class="surat-btn-tambah-link" style="margin-top: 15px; display: inline-flex;">
            <i class="fas fa-plus"></i> Buat Pengajuan Pertama
          </a>
        </div>
      <?php endif; ?>
    </div>

  </main>

  <?php include '../../includes/footer.php'; ?>

</body>
</html>
