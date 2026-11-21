<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Filter: 'terdekat', 'Pending', 'Diterima', 'Ditolak'
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : 'terdekat';

// Query data pendaftaran event milik user ini
$sql = "
    SELECT 
        p.id_pendaftaran,
        p.event_id,
        p.nama,
        p.jurusan,
        p.kontak,
        p.bukti_pembayaran,
        p.status_pendaftaran,
        p.catatan,
        p.tanggal_daftar,
        e.nama_event,
        e.jenis_event,
        e.deskripsi,
        e.waktu,
        e.gambar,
        e.biaya,
        e.link_guide,
        e.link_gc
    FROM pendaftaran_event p
    JOIN events e ON p.event_id = e.id_event
    WHERE p.user_id = :user_id
";

$params = [':user_id' => $user_id];

if ($filter === 'Pending') {
    $sql .= " AND p.status_pendaftaran = 'Pending' ORDER BY p.tanggal_daftar DESC";
} elseif ($filter === 'Diterima') {
    $sql .= " AND p.status_pendaftaran = 'Diterima' ORDER BY p.tanggal_daftar DESC";
} elseif ($filter === 'Ditolak') {
    $sql .= " AND p.status_pendaftaran = 'Ditolak' ORDER BY p.tanggal_daftar DESC";
} else {
    // Default 'terdekat' : urutkan berdasarkan waktu pelaksanaan event terdekat dari sekarang
    $sql .= " ORDER BY e.waktu ASC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list_pendaftaran = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Event Yang Didaftar - HMPWK UBB</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

  <?php include '../../includes/header.php'; ?>

  <div class="registered-events-wrapper">

    <!-- Judul Halaman -->
    <h1 class="registered-page-title">Event Yang Didaftar</h1>

    <!-- Filter Dropdown Bar -->
    <div class="registered-filter-bar">
      <form action="" method="GET" id="filterForm">
        <div class="registered-select-wrapper">
          <select name="filter" class="registered-filter-select" onchange="document.getElementById('filterForm').submit();">
            <option value="terdekat" <?= ($filter === 'terdekat') ? 'selected' : '' ?>>Terdekat</option>
            <option value="Pending" <?= ($filter === 'Pending') ? 'selected' : '' ?>>Pending</option>
            <option value="Diterima" <?= ($filter === 'Diterima') ? 'selected' : '' ?>>Diterima</option>
            <option value="Ditolak" <?= ($filter === 'Ditolak') ? 'selected' : '' ?>>Ditolak</option>
          </select>
          <i class="fas fa-chevron-down registered-select-arrow"></i>
        </div>
      </form>
    </div>

    <!-- Daftar List Kartu Event -->
    <div class="registered-cards-list">
      <?php if (!empty($list_pendaftaran)): ?>
        <?php foreach ($list_pendaftaran as $row): ?>
          <?php
            $status = $row['status_pendaftaran'];
            $poster = !empty($row['gambar']) ? '../../assets/image/events/' . $row['gambar'] : '../../assets/image/ph_gambar.png';
            
            // Format Tanggal Pelaksanaan
            $tgl_pelaksanaan = !empty($row['waktu']) ? date('d F Y', strtotime($row['waktu'])) : '-';

            // Ambil catatan langsung dari tabel database pendaftaran_event
            // Jika kolom catatan di database belum terisi / NULL, tampilkan fallback default
            $catatan = trim($row['catatan'] ?? '');
            if (empty($catatan)) {
                if ($status === 'Pending') {
                    $catatan = 'Admin akan mengkonfirmasi pendaftaran anda paling lama dalam waktu 24 jam';
                } elseif ($status === 'Diterima') {
                    $catatan = 'Silahkan bergabung ke grup WhatsApp untuk info lebih lanjut:';
                } elseif ($status === 'Ditolak') {
                    $catatan = 'Mohon untuk menginput bukti pembayaran yang valid';
                }
            }

            // Link WhatsApp Group
            $wa_link = !empty($row['link_gc']) ? $row['link_gc'] : '#';
          ?>
          <div class="registered-card">
            
            <!-- Poster Event -->
            <div class="registered-card-poster">
              <a href="/hmpwk-system/modules/user/detail_event.php?id=<?= $row['event_id'] ?>">
                <img src="<?= htmlspecialchars($poster) ?>" alt="<?= htmlspecialchars($row['nama_event']) ?>">
              </a>
            </div>

            <!-- Konten Detail Event -->
            <div class="registered-card-body">
              
              <h2 class="registered-card-title">
                <a href="/hmpwk-system/modules/user/detail_event.php?id=<?= $row['event_id'] ?>">
                  <?= htmlspecialchars($row['nama_event']) ?>
                </a>
              </h2>

              <!-- Status -->
              <div class="registered-info-row">
                <span class="registered-label-bold">Status:</span>
                <?php if ($status === 'Pending'): ?>
                  <span class="registered-status-pending">Menunggu Konfirmasi Admin</span>
                <?php elseif ($status === 'Diterima'): ?>
                  <span class="registered-status-accepted">Terdaftar</span>
                <?php elseif ($status === 'Ditolak'): ?>
                  <span class="registered-status-rejected">Pendaftaran Ditolak</span>
                <?php else: ?>
                  <span><?= htmlspecialchars($status) ?></span>
                <?php endif; ?>
              </div>

              <!-- Catatan -->
              <div class="registered-info-row">
                <span class="registered-label-bold">Catatan:</span>
                <span><?= htmlspecialchars($catatan) ?></span>
              </div>

              <!-- Tombol WhatsApp Group jika Diterima -->
              <?php if ($status === 'Diterima'): ?>
                <div>
                  <a href="<?= htmlspecialchars($wa_link) ?>" target="_blank" class="registered-wa-btn" title="Gabung Grup WhatsApp">
                    <i class="fab fa-whatsapp"></i>
                  </a>
                </div>
              <?php endif; ?>

              <!-- Jika status Ditolak, berikan link cepat daftar ulang -->
              <?php if ($status === 'Ditolak'): ?>
                <div style="margin-top: 4px; margin-bottom: 4px;">
                  <a href="/hmpwk-system/modules/user/detail_event.php?id=<?= $row['event_id'] ?>" style="color: #800000; font-size: 0.88rem; font-weight: 700; text-decoration: underline;">
                    <i class="fas fa-redo-alt"></i> Daftar Ulang
                  </a>
                </div>
              <?php endif; ?>

              <!-- Tanggal Pelaksanaan -->
              <div class="registered-execution-row">
                <strong>Pelaksanaan:</strong> 
                <span class="registered-execution-date"><?= $tgl_pelaksanaan ?></span>
              </div>

            </div>

          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <!-- Tampilan Kosong -->
        <div class="registered-empty-box">
          <div class="registered-empty-icon">
            <i class="fas fa-calendar-times"></i>
          </div>
          <div class="registered-empty-text">
            Belum ada event yang didaftar pada kategori "<?= htmlspecialchars($filter) ?>".
          </div>
          <a href="/hmpwk-system/modules/public/event.php" class="registered-btn-browse">
            <i class="fas fa-search"></i> Jelajahi Event Tersedia
          </a>
        </div>
      <?php endif; ?>
    </div>

  </div>

  <?php include '../../includes/footer.php'; ?>

</body>
</html>
