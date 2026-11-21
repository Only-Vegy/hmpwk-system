<?php
require_once '../../includes/auth_check.php';
check_access(['pubdok']);
require_once '../../config/koneksi.php';

if (!function_exists('h')) {
    function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

// ===== Profil Kominfo =====
$user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$user_id]);
$admin = $stmt_admin->fetch();
$nama_admin = $admin['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Kominfo';

// Foto profil fallback
$foto_admin = '../../assets/image/default_pengguna.png';
if (!empty($admin['foto'])) {
    if (file_exists('../../assets/image/user/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/user/' . $admin['foto'];
    } elseif (file_exists('../../assets/image/anggota/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/anggota/' . $admin['foto'];
    }
}

// ===== Statistik Utama =====
$total_berita    = $pdo->query("SELECT COUNT(*) FROM berita")->fetchColumn();
$total_planknow  = $pdo->query("SELECT COUNT(*) FROM planknow")->fetchColumn();
$total_proker    = $pdo->query("SELECT COUNT(*) FROM proker")->fetchColumn();
$total_galeri    = $pdo->query("SELECT COUNT(*) FROM galeri")->fetchColumn();
$total_event     = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();

// Data kotak statistik: [label, jumlah, link tujuan, ikon]
$kotak_statistik = [
    ['Total Berita',        $total_berita,   'kelola_berita.php',   'fa-newspaper'],
    ['Total Planknow',      $total_planknow, 'kelola_planknow.php', 'fa-lightbulb'],
    ['Total Program Kerja', $total_proker,   'kelola_proker.php',   'fa-tasks'],
    ['Total Dokumentasi',   $total_galeri,   'kelola_galeri.php',   'fa-images'],
    ['Total Event',         $total_event,    'kelola_event.php',    'fa-calendar-alt'],
];

// ===== Publikasi Terbaru (gabungan berita + planknow) =====
$publikasi_list = $pdo->query("
    SELECT judul, 'Berita' AS jenis, tanggal FROM berita
    UNION ALL
    SELECT judul, 'Planknow' AS jenis, tanggal FROM planknow
    ORDER BY tanggal DESC
    LIMIT 5
")->fetchAll();

// ===== Event: tampilkan yang mendatang, jika tidak ada tampilkan yang terbaru =====
$judul_event = 'Event Mendatang';
$events_list = $pdo->query("SELECT nama_event, waktu, gambar FROM events
                            WHERE waktu >= CURDATE() ORDER BY waktu ASC LIMIT 4")->fetchAll();
if (empty($events_list)) {
    $judul_event = 'Event Terbaru';
    $events_list = $pdo->query("SELECT nama_event, waktu, gambar FROM events
                                ORDER BY waktu DESC LIMIT 4")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Kominfo - HMPWK UBB</title>
  <!-- Link Admin CSS -->
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">

  <div class="admin-app-layout">

    <!-- Sidebar Kiri -->
    <?php include 'sidebar_pubdok.php'; ?>

    <!-- Wrapper Konten Kanan -->
    <main class="admin-main-wrapper">
      <div class="admin-card-container">

        <!-- Header: Judul + Profil Kominfo -->
        <header class="admin-top-header">
          <!-- Tombol Hamburger Menu (Mobile) -->
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Dashboard</h1>
            <p class="admin-subtitle">Selamat datang, <span class="role-highlight"><?= h($nama_admin) ?></span></p>
          </div>

          <div class="admin-profile-section">
            <div class="admin-user-profile" id="userProfileBtn">
              <img src="<?= h($foto_admin) ?>" alt="<?= h($nama_admin) ?>" class="admin-avatar">
              <div class="admin-user-info">
                <span class="admin-user-name">
                  <?= h(explode(' ', $nama_admin)[0] ?? 'Kominfo') ?>
                  <i class="fas fa-chevron-down"></i>
                </span>
                <span class="admin-user-role">Kominfo</span>
              </div>

              <!-- Menu Dropdown Profil -->
              <div class="admin-user-dropdown" id="userDropdown">
                <a href="../user/profil.php"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="/hmpwk-system/index.php"><i class="fas fa-globe"></i> Beranda Web</a>
                <a href="/hmpwk-system/modules/auth/logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
              </div>
            </div>
          </div>
        </header>

        <!-- Kotak Statistik Presisi Seperti Modul Sekretaris -->
        <section class="admin-stats-row">
          <?php foreach ($kotak_statistik as [$label, $jumlah, $link, $ikon]): ?>
            <a href="<?= h($link) ?>" class="admin-stat-box">
              <div class="stat-box-content">
                <div class="stat-box-icon">
                  <i class="fas <?= $ikon ?>"></i>
                </div>
                <div class="stat-box-data">
                  <span class="stat-box-label"><?= h($label) ?></span>
                  <span class="stat-box-number"><?= (int)$jumlah ?></span>
                </div>
              </div>
              <div class="stat-box-link">
                <span>lihat detail</span>
                <i class="fas fa-arrow-right"></i>
              </div>
            </a>
          <?php endforeach; ?>
        </section>

        <!-- Bagian Bawah: Tabel Publikasi & Widget Event -->
        <section class="admin-dashboard-split">

          <!-- Kolom Kiri: Publikasi Terbaru -->
          <div class="admin-panel-card">
            <h2 class="admin-panel-title">Publikasi Terbaru</h2>

            <div class="admin-table-container">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Judul</th>
                    <th>Tanggal Terbit</th>
                    <th style="text-align: center;">Jenis Konten</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($publikasi_list)): ?>
                    <?php foreach ($publikasi_list as $pub):
                      $badge_class = ($pub['jenis'] === 'Berita') ? 'status-diproses' : 'status-selesai';
                    ?>
                      <tr>
                        <td><strong><?= h(mb_strimwidth($pub['judul'], 0, 60, '...')) ?></strong></td>
                        <td><?= date('d-F-Y', strtotime($pub['tanggal'])) ?></td>
                        <td style="text-align: center;">
                          <span class="admin-pill-badge <?= $badge_class ?>"><?= h($pub['jenis']) ?></span>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <tr>
                      <td colspan="3" style="text-align: center; color: #94a3b8; padding: 2rem;">Belum ada berita maupun planknow.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Kolom Kanan: Widget Event -->
          <div class="admin-event-widget">
            <div class="admin-event-widget-header">
              <h3><?= h($judul_event) ?></h3>
              <a href="kelola_event.php" class="see-all-link">
                <span>Lihat Semua</span>
                <i class="fas fa-chevron-right"></i>
              </a>
            </div>

            <div class="admin-event-cards-grid">
              <?php if (!empty($events_list)): ?>
                <?php foreach ($events_list as $ev):
                  $poster = (!empty($ev['gambar']) && file_exists('../../assets/image/events/' . $ev['gambar']))
                            ? '../../assets/image/events/' . $ev['gambar']
                            : '../../assets/image/logo_hmpwk.jpg';
                ?>
                  <div class="admin-event-mini-card">
                    <img src="<?= h($poster) ?>" alt="<?= h($ev['nama_event']) ?>" class="admin-event-mini-thumb">
                    <div class="admin-event-mini-info">
                      <span class="admin-event-mini-title" title="<?= h($ev['nama_event']) ?>">
                        <?= h($ev['nama_event']) ?>
                      </span>
                      <span class="admin-event-mini-meta">
                        <i class="far fa-calendar-alt"></i> <?= date('d-F-Y', strtotime($ev['waktu'])) ?>
                      </span>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <p style="font-size: 0.8rem; color: #94a3b8; grid-column: span 2; text-align: center; padding: 1.5rem 0;">Belum ada event.</p>
              <?php endif; ?>
            </div>
          </div>

        </section>

      </div>
    </main>
  </div>

  <script>
    // Dropdown profil
    const profileBtn = document.getElementById('userProfileBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (profileBtn && userDropdown) {
      profileBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
      });
      document.addEventListener('click', () => userDropdown.classList.remove('show'));
    }

    // ==========================================
    // MOBILE SIDEBAR TOGGLE (Hamburger Menu)
    // ==========================================
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const adminSidebar = document.getElementById('adminSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    if (mobileMenuToggle && adminSidebar) {
      mobileMenuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        adminSidebar.classList.add('sidebar-open');
        if (sidebarOverlay) sidebarOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
      });
    }

    if (sidebarCloseBtn && adminSidebar) {
      sidebarCloseBtn.addEventListener('click', function() {
        adminSidebar.classList.remove('sidebar-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
      });
    }

    if (sidebarOverlay && adminSidebar) {
      sidebarOverlay.addEventListener('click', function() {
        adminSidebar.classList.remove('sidebar-open');
        sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
      });
    }
  </script>
</body>
</html>
