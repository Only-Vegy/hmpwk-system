<?php
require_once '../../config/koneksi.php';

// Mode halaman: portal event aktif (default) atau arsip event yang sudah ditutup
$is_arsip = (isset($_GET['tab']) && $_GET['tab'] === 'arsip');

// Filter berdasarkan jenis_event, biaya, dan urutan
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'Semua';
$biaya = isset($_GET['biaya']) ? $_GET['biaya'] : 'Semua';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'terbaru';

$today = date('Y-m-d');
$whereClauses = [];
$params = [];

if ($is_arsip) {
    $whereClauses[] = "(pendaftaran_dibuka = 0 OR waktu < ?)";
    $params[] = $today;
} else {
    $whereClauses[] = "(COALESCE(pendaftaran_dibuka, 1) = 1 AND waktu >= ?)";
    $params[] = $today;
}

if ($kategori === 'Seminar') {
    $whereClauses[] = "jenis_event = ?";
    $params[] = 'Seminar';
} elseif ($kategori === 'Lomba') {
    $whereClauses[] = "jenis_event = ?";
    $params[] = 'Lomba';
}

if ($biaya === 'Gratis') {
    $whereClauses[] = "(biaya = 0 OR biaya IS NULL)";
} elseif ($biaya === 'Berbayar') {
    $whereClauses[] = "biaya > 0";
}

$whereSql = "WHERE " . implode(" AND ", $whereClauses);

$orderSql = "ORDER BY waktu DESC, id_event DESC";
if ($sort === 'terdekat') {
    $orderSql = "ORDER BY waktu ASC, id_event ASC";
} elseif ($sort === 'terbaru') {
    $orderSql = "ORDER BY waktu DESC, id_event DESC";
}

$stmtEvent = $pdo->prepare("SELECT * FROM events $whereSql $orderSql");
$stmtEvent->execute($params);
$events = $stmtEvent->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $is_arsip ? 'Arsip Event - HMPWK' : 'Portal EVENT HMPWK' ?></title>
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

  <?php include '../../includes/header.php'; ?>

  <div class="section-divider">
      <span class="line"></span>
      <h2 class="section-title"><?= $is_arsip ? 'ARSIP EVENT' : 'PORTAL EVENT' ?></h2>
      <span class="line"></span>
    </div>

    <!-- Tombol Filter Event -->
    <div class="event-filter">
        <form action="" method="GET" class="event-filter-form">
            <?php if ($is_arsip): ?>
                <input type="hidden" name="tab" value="arsip">
            <?php endif; ?>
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
      <?php if (count($events) > 0): ?>
        <?php foreach ($events as $data): 
          $tgl_ev = substr((string)$data['waktu'], 0, 10);
          $is_waktu_lewat = ($tgl_ev < $today);
          $is_pendaftaran_tutup = ((isset($data['pendaftaran_dibuka']) && (int)$data['pendaftaran_dibuka'] === 0) || $is_waktu_lewat);
        ?>
          <div class="event-card" data-aos="fade-up">
            <!-- Poster Event (Kiri) -->
            <div class="event-image">
              <img src="../../assets/image/events/<?= htmlspecialchars($data['gambar'] ?? '') ?>" alt="<?= htmlspecialchars($data['nama_event'] ?? 'Poster Event') ?>">
            </div>

            <!-- Detail Event (Kanan) -->
            <div class="event-details">
              <h3 class="event-title"><?= htmlspecialchars($data['nama_event'] ?? '') ?></h3>
              <p class="event-description">
                <?php
                $deskripsi = strip_tags($data['deskripsi'] ?? '');
                echo htmlspecialchars((strlen($deskripsi) > 400) ? substr($deskripsi, 0, 400) . '...' : $deskripsi);
                ?>
              </p>

              <div class="event-info">
                <p><strong>Kategori:</strong> <?= htmlspecialchars($data['jenis_event'] ?? '') ?></p>
                <p><strong>KUOTA:</strong> <?= (int)($data['kuota'] ?? 0) ?></p>
                <p><strong>Pelaksanaan:</strong> <?= date('F d, Y', strtotime($data['waktu'])) ?></p>
                <p><strong>Biaya:</strong> 
                  <?= (isset($data['biaya']) && $data['biaya'] > 0) ? 'Rp ' . number_format($data['biaya'], 0, ',', '.') : 'Gratis'; ?>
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
                <a href="/hmpwk-system/modules/user/detail_event.php?id=<?= (int)$data['id_event'] ?>" class="btn-daftar">DAFTAR</a>
              <?php else: ?>
                <a href="/hmpwk-system/modules/auth/login.php" class="btn-daftar" onclick="alert('Anda harus login terlebih dahulu!');">DAFTAR</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="empty-message"><?= $is_arsip ? 'Belum ada arsip event yang ditutup.' : 'Belum ada event untuk kategori ini.' ?></p>
      <?php endif; ?>
    </div>
  <?php include '../../includes/footer.php'; ?>
</body>
</html>