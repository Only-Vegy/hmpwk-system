<?php
require_once '../../config/koneksi.php';
// Filter berdasarkan jenis_event, biaya, dan urutan
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'Semua';
$biaya = isset($_GET['biaya']) ? $_GET['biaya'] : 'Semua';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'terbaru';

$whereClauses = [];

if ($kategori === 'Seminar') {
    $whereClauses[] = "jenis_event = 'Seminar'";
} elseif ($kategori === 'Lomba') {
    $whereClauses[] = "jenis_event = 'Lomba'";
}

if ($biaya === 'Gratis') {
    $whereClauses[] = "(biaya = 0 OR biaya IS NULL)";
} elseif ($biaya === 'Berbayar') {
    $whereClauses[] = "biaya > 0";
}

$whereSql = "";
if (count($whereClauses) > 0) {
    $whereSql = "WHERE " . implode(" AND ", $whereClauses);
}

$orderSql = "ORDER BY id_event DESC"; // Default terbaru
if ($sort === 'terdekat') {
    $orderSql = "ORDER BY waktu ASC"; // Tanggal terdekat
} elseif ($sort === 'terbaru') {
    $orderSql = "ORDER BY waktu DESC";
}

$query_event = mysqli_query($koneksi, "SELECT * FROM events $whereSql $orderSql");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal EVENT HMPWK</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

  <?php include '../../includes/header.php'; ?>

  <div class="section-divider">
      <span class="line"></span>
      <h2 class="section-title">PORTAL EVENT</h2>
      <span class="line"></span>
    </div>

    <!-- Tombol Filter Event -->
    <div class="event-filter">
        <form action="" method="GET" class="event-filter-form">
            <div class="event-filter-select-wrapper">
                <select name="kategori" onchange="this.form.submit()" class="event-filter-select">
                    <option value="Semua" <?php echo ($kategori == 'Semua') ? 'selected' : ''; ?>>Semua Kategori</option>
                    <option value="Seminar" <?php echo ($kategori == 'Seminar') ? 'selected' : ''; ?>>Seminar</option>
                    <option value="Lomba" <?php echo ($kategori == 'Lomba') ? 'selected' : ''; ?>>Lomba</option>
                </select>
                <i class="fas fa-chevron-down event-filter-arrow"></i>
            </div>
            
            <div class="event-filter-select-wrapper">
                <select name="biaya" onchange="this.form.submit()" class="event-filter-select">
                    <option value="Semua" <?php echo ($biaya == 'Semua') ? 'selected' : ''; ?>>Semua Biaya</option>
                    <option value="Gratis" <?php echo ($biaya == 'Gratis') ? 'selected' : ''; ?>>Gratis</option>
                    <option value="Berbayar" <?php echo ($biaya == 'Berbayar') ? 'selected' : ''; ?>>Berbayar</option>
                </select>
                <i class="fas fa-chevron-down event-filter-arrow"></i>
            </div>

            <div class="event-filter-select-wrapper">
                <select name="sort" onchange="this.form.submit()" class="event-filter-select">
                    <option value="terbaru" <?php echo ($sort == 'terbaru') ? 'selected' : ''; ?>>Terbaru</option>
                    <option value="terdekat" <?php echo ($sort == 'terdekat') ? 'selected' : ''; ?>>Tanggal Terdekat</option>
                </select>
                <i class="fas fa-chevron-down event-filter-arrow"></i>
            </div>
            <!-- Sembunyikan tombol submit karena form disubmit lewat onchange -->
            <noscript><button type="submit" class="search-button">Filter</button></noscript>
        </form>
    </div>

    <div class="event-container">
      <?php if(mysqli_num_rows($query_event) > 0): ?>
        <?php while ($data = mysqli_fetch_assoc($query_event)) { 
          $tgl_ev = substr((string)$data['waktu'], 0, 10);
          $is_waktu_lewat = ($tgl_ev < date('Y-m-d'));
          $is_pendaftaran_tutup = ((isset($data['pendaftaran_dibuka']) && (int)$data['pendaftaran_dibuka'] === 0) || $is_waktu_lewat);
        ?>
          <div class="event-card" data-aos="fade-up">
            <!-- Poster Event (Kiri) -->
            <div class="event-image">
              <img src="../../assets/image/events/<?php echo $data['gambar']; ?>">
            </div>

            <!-- Detail Event (Kanan) -->
            <div class="event-details">
              <h3 class="event-title"><?php echo $data['nama_event']; ?></h3>
              <p class="event-description">
                <?php
                $deskripsi = strip_tags($data['deskripsi']);
                echo (strlen($deskripsi) > 400) ? substr($deskripsi, 0, 400) . '...' : $deskripsi;
                ?>
              </p>

              <div class="event-info">
                <p><strong>Kategori:</strong> <?php echo $data['jenis_event']; ?></p>
                <p><strong>KUOTA:</strong> <?php echo $data['kuota']; ?></p>
                <p><strong>Pelaksanaan:</strong> <?php echo date('F d, Y', strtotime($data['waktu'])); ?></p>
                <p><strong>Biaya:</strong> 
                  <?php echo (isset($data['biaya']) && $data['biaya'] > 0) ? 'Rp ' . number_format($data['biaya'], 0, ',', '.') : 'Gratis'; ?>
                </p>
                <p><strong>Status:</strong> 
                  <?php if ($is_waktu_lewat): ?>
                    <span style="color: #64748b; font-weight: 600;">Selesai (Ditutup)</span>
                  <?php elseif (isset($data['pendaftaran_dibuka']) && (int)$data['pendaftaran_dibuka'] === 0): ?>
                    <span style="color: #b91c1c; font-weight: 600;">Pendaftaran Ditutup</span>
                  <?php else: ?>
                    <span style="color: #1c6744; font-weight: 600;">Pendaftaran Dibuka</span>
                  <?php endif; ?>
                </p>
              </div>

              <?php if ($is_pendaftaran_tutup): ?>
                <button type="button" class="btn-daftar" disabled style="background-color: #64748b; color: #ffffff; cursor: not-allowed; opacity: 0.85; border: none; box-shadow: none;">
                  DITUTUP
                </button>
              <?php elseif (isset($_SESSION['user_id'])): ?>
                <a href="/hmpwk-system/modules/user/detail_event.php?id=<?php echo $data['id_event']; ?>" class="btn-daftar">DAFTAR</a>
              <?php else: ?>
                <a href="/hmpwk-system/modules/auth/login.php" class="btn-daftar" onclick="alert('Anda harus login terlebih dahulu!');">DAFTAR</a>
              <?php endif; ?>
            </div>
          </div>
        <?php } ?>
      <?php else: ?>
        <p class="empty-message">Belum ada event untuk kategori ini.</p>
      <?php endif; ?>
    </div>
  <?php include '../../includes/footer.php'; ?>
</body>
</html>