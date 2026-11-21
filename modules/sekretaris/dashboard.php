<?php
require_once '../../includes/auth_check.php';
check_access(['sekretaris']);
require_once '../../config/koneksi.php';

// Ambil profil sekretaris
$user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$user_id]);
$admin = $stmt_admin->fetch();
$nama_admin = $admin['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Sekretaris';
$foto_admin = '../../assets/image/default_sekre.png';
if (!empty($admin['foto'])) {
    if (file_exists('../../assets/image/user/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/user/' . $admin['foto'];
    } elseif (file_exists('../../assets/image/anggota/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/anggota/' . $admin['foto'];
    }
}

// 1. Total Anggota (Dari data kepengurusan anggota)
$total_anggota = $pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();

// 2. Total Pengguna Sistem (users)
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pending_user_count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status_verifikasi = 'pending'")->fetchColumn();

// 3. Pendaftaran Event Belum Diterima (Status = 'Pending')
$pendaftaran_belum_diterima = $pdo->query("SELECT COUNT(*) FROM pendaftaran_event WHERE status_pendaftaran='Pending'")->fetchColumn();

// 4. Surat Belum Diupdate / Perlu Diproses (status = 'Diajukan')
$surat_belum_update = $pdo->query("SELECT COUNT(*) FROM surat WHERE status='Diajukan'")->fetchColumn();

// 5. Total Pesan Kontak Masuk
$total_pesan = $pdo->query("SELECT COUNT(*) FROM pesan_kontak")->fetchColumn();

// Ambil daftar pengajuan surat terbaru
$stmt_surat = $pdo->query("SELECT s.*, u.nama_lengkap FROM surat s JOIN users u ON s.user_id = u.id ORDER BY s.tanggal_pengajuan DESC LIMIT 5");
$surat_list = $stmt_surat->fetchAll();

// Ambil Event Mendatang (Upcoming)
$stmt_events = $pdo->query("SELECT * FROM events ORDER BY waktu ASC LIMIT 4");
$events_list = $stmt_events->fetchAll();

// Ambil ID pendaftaran event tertinggi saat ini untuk inisialisasi notifikasi
$latest_reg_id = $pdo->query("SELECT MAX(id_pendaftaran) FROM pendaftaran_event")->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Sekretaris - HMPWK UBB</title>
  <!-- Link Admin CSS -->
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">

  <div class="admin-app-layout">
    
    <!-- Sidebar Kiri Sesuai Desain Mockup -->
    <?php include 'sidebar_sekretaris.php'; ?>

    <!-- Wrapper Konten Kanan -->
    <main class="admin-main-wrapper">
      <div class="admin-card-container">

        <!-- Header Atas: Dashboard Title + Profil Sekretaris -->
        <header class="admin-top-header">
          <!-- Tombol Hamburger Menu (Tampil hanya di HP/Mobile) -->
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Dashboard</h1>
            <p class="admin-subtitle">Selamat datang, <span class="role-highlight"><?= htmlspecialchars($nama_admin) ?></span></p>
          </div>

          <div class="admin-profile-section">
            <!-- Profile Info & Avatar Sesuai Desain -->
            <div class="admin-user-profile" id="userProfileBtn">
              <img src="<?= htmlspecialchars($foto_admin) ?>" alt="<?= htmlspecialchars($nama_admin) ?>" class="admin-avatar">
              <div class="admin-user-info">
                <span class="admin-user-name">
                  <?= htmlspecialchars(explode(' ', $nama_admin)[0] ?? 'Sekretaris') ?> 
                  <i class="fas fa-chevron-down"></i>
                </span>
                <span class="admin-user-role">Sekretaris</span>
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

        <!-- 4 Kotak Statistik Presisi Sesuai Mockup Gambar -->
        <section class="admin-stats-row">
          <!-- Card 1: Total Anggota -->
          <a href="data_anggota.php" class="admin-stat-box">
            <div class="stat-box-content">
              <div class="stat-box-icon">
                <i class="fas fa-user-friends"></i>
              </div>
              <div class="stat-box-data">
                <span class="stat-box-label">Total Anggota</span>
                <span class="stat-box-number"><?= $total_anggota ?></span>
              </div>
            </div>
            <div class="stat-box-link">
              <span>lihat detail</span>
              <i class="fas fa-arrow-right"></i>
            </div>
          </a>

          <!-- Card 2: Total User -->
          <a href="<?= $pending_user_count > 0 ? 'data_user.php?status_verifikasi=pending' : 'data_user.php' ?>" class="admin-stat-box">
            <div class="stat-box-content">
              <div class="stat-box-icon">
                <i class="fas fa-users-cog"></i>
              </div>
              <div class="stat-box-data">
                <span class="stat-box-label">
                  Total Data User
                </span>
                <span class="stat-box-number"><?= $total_users ?></span>
              </div>
            </div>
            <div class="stat-box-link">
              <span><?= $pending_user_count > 0 ? 'verifikasi pendaftar' : 'lihat detail' ?></span>
              <i class="fas fa-arrow-right"></i>
            </div>
          </a>

          <!-- Card 3: Pendaftaran Event Belum Diterima -->
          <a href="kelola_kepesertaan.php?status=Pending" class="admin-stat-box">
            <div class="stat-box-content">
              <div class="stat-box-icon">
                <i class="fas fa-calendar-check"></i>
              </div>
              <div class="stat-box-data">
                <span class="stat-box-label">Pendaftaran Event Belum Diterima</span>
                <span class="stat-box-number"><?= $pendaftaran_belum_diterima ?></span>
              </div>
            </div>
            <div class="stat-box-link">
              <span>lihat detail</span>
              <i class="fas fa-arrow-right"></i>
            </div>
          </a>

          <!-- Card 4: Surat Belum Diupdate -->
          <a href="kelola_surat.php?status=Diajukan" class="admin-stat-box">
            <div class="stat-box-content">
              <div class="stat-box-icon">
                <i class="fas fa-envelope"></i>
              </div>
              <div class="stat-box-data">
                <span class="stat-box-label">Surat Belum Diupdate</span>
                <span class="stat-box-number"><?= $surat_belum_update ?></span>
              </div>
            </div>
            <div class="stat-box-link">
              <span>lihat detail</span>
              <i class="fas fa-arrow-right"></i>
            </div>
          </a>

          <!-- Card 5: Total Pesan Masuk -->
          <a href="kelola_pesan.php" class="admin-stat-box">
            <div class="stat-box-content">
              <div class="stat-box-icon">
                <i class="fas fa-comment-dots"></i>
              </div>
              <div class="stat-box-data">
                <span class="stat-box-label">Total Pesan Masuk</span>
                <span class="stat-box-number"><?= $total_pesan ?></span>
              </div>
            </div>
            <div class="stat-box-link">
              <span>lihat detail</span>
              <i class="fas fa-arrow-right"></i>
            </div>
          </a>
        </section>

        <!-- Bagian Bawah: Split Kolom Tabel Pengajuan Surat & Widget Event Mendatang -->
        <section class="admin-dashboard-split">
          
          <!-- Kolom Kiri: Tabel Pengajuan Surat Terbaru -->
          <div class="admin-panel-card">
            <h2 class="admin-panel-title">Pengajuan Surat Terbaru</h2>
            
            <div class="admin-table-container">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Nama</th>
                    <th>Jenis Surat</th>
                    <th>Tanggal Surat</th>
                    <th style="text-align: center;">Status Surat</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!empty($surat_list)): ?>
                    <?php foreach ($surat_list as $surat): 
                      $status_class = 'status-diproses';
                      $status_lower = strtolower($surat['status']);
                      if ($status_lower === 'disetujui' || $status_lower === 'selesai') {
                          $status_class = 'status-selesai';
                      } elseif ($status_lower === 'ditolak') {
                          $status_class = 'status-ditolak';
                      } elseif ($status_lower === 'diajukan') {
                          $status_class = 'status-diajukan';
                      }
                    ?>
                      <tr>
                        <td>
                          <a href="kelola_surat.php?id=<?= $surat['id'] ?>" style="text-decoration: none; color: inherit; display: block;">
                            <strong><?= htmlspecialchars($surat['nama_lengkap']) ?></strong>
                          </a>
                        </td>
                        <td>
                          <a href="kelola_surat.php?id=<?= $surat['id'] ?>" style="text-decoration: none; color: inherit; display: block;">
                            <?= htmlspecialchars($surat['jenis_surat']) ?>
                          </a>
                        </td>
                        <td>
                          <a href="kelola_surat.php?id=<?= $surat['id'] ?>" style="text-decoration: none; color: inherit; display: block;">
                            <?= date('d-F-Y', strtotime($surat['tanggal_pengajuan'])) ?>
                          </a>
                        </td>
                        <td style="text-align: center;" >
                          <a href="kelola_surat.php?id=<?= $surat['id'] ?>" style="text-decoration: none; color: inherit; display: block;">
                            <span class="admin-pill-badge <?= $status_class ?>">
                              <?= htmlspecialchars($surat['status']) ?>
                            </span>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <!-- data jika surat di database masih kosong agar tampilan presisi seperti gambar -->
                    <tr>
                      <td>tidak ada pengajuan tercatat</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Kolom Kanan: Card Event Mendatang Presisi Sesuai Gambar -->
          <div class="admin-event-widget">
            <div class="admin-event-widget-header">
              <h3>Event Mendatang</h3>
              <a href="../public/event.php" class="see-all-link">
                <span>Lihat Semua</span>
                <i class="fas fa-chevron-right"></i>
              </a>
            </div>

            <div class="admin-event-cards-grid">
              <?php if (!empty($events_list)): ?>
                <?php foreach (array_slice($events_list, 0, 4) as $ev): 
                  $poster = !empty($ev['gambar']) && file_exists('../../assets/image/events/' . $ev['gambar'])
                            ? '../../assets/image/events/' . $ev['gambar']
                            : '../../assets/image/events/urbanation.png';
                ?>
                  <div class="admin-event-mini-card">
                    <img src="<?= htmlspecialchars($poster) ?>" alt="<?= htmlspecialchars($ev['nama_event']) ?>" class="admin-event-mini-thumb">
                    <div class="admin-event-mini-info">
                      <span class="admin-event-mini-title" title="<?= htmlspecialchars($ev['nama_event']) ?>">
                        <?= htmlspecialchars($ev['nama_event']) ?>
                      </span>
                      <span class="admin-event-mini-meta">
                        <i class="far fa-calendar-alt"></i> <?= date('d-F-Y', strtotime($ev['waktu'])) ?>
                      </span>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <p style="font-size: 0.8rem; color: #94a3b8; grid-column: span 2; text-align: center;">Belum ada event mendatang.</p>
              <?php endif; ?>
            </div>
          </div>

        </section>

      </div>
    </main>
  </div>

  <!-- Container Toast Notifikasi Realtime -->
  <div class="admin-toast-container" id="adminToastContainer"></div>

  <!-- Audio Notifikasi Suara (Opsional Web Audio API) -->
  <script>
    // Toggle dropdown profil
    const profileBtn = document.getElementById('userProfileBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (profileBtn && userDropdown) {
      profileBtn.addEventListener('click', (e) => {
        if (e.target.closest('.admin-user-dropdown')) return;
        e.stopPropagation();
        userDropdown.classList.toggle('show');
      });

      // Tutup popup bila klik di luar
      document.addEventListener('click', () => {
        userDropdown.classList.remove('show');
      });
    }

    // Fungsi menampilkan Toast Pop-up Pendaftaran Baru
    function showNewRegistrationToast(item) {
      const toastContainer = document.getElementById('adminToastContainer');
      const toast = document.createElement('div');
      toast.className = 'admin-toast toast-alert';
      toast.innerHTML = `
        <div class="toast-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="admin-toast-body">
          <div class="admin-toast-title">Pendaftaran Event Baru!</div>
          <div class="admin-toast-msg"><strong>${escapeHtml(item.nama || 'Peserta')}</strong> baru saja mendaftar di <em>${escapeHtml(item.nama_event || 'Event')}</em>.</div>
        </div>
        <button class="admin-toast-close" onclick="this.parentElement.remove()">&times;</button>
      `;
      toastContainer.appendChild(toast);

      // Play Beep Alert jika diizinkan browser
      try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(587.33, audioCtx.currentTime); // D5
        gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.25);
      } catch(e) {}

      setTimeout(() => {
        if (toast.parentElement) toast.remove();
      }, 7000);
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.innerText = text;
      return div.innerHTML;
    }

    // Polling Real-time Pendaftaran Event Baru
    let lastRegisteredId = <?= intval($latest_reg_id) ?>;

    function checkNewRegistrations() {
      fetch('get_notif_pendaftaran.php?last_id=' + lastRegisteredId)
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            const badge = document.getElementById('notifBadge');
            const sidebarBadge = document.getElementById('sidebarBadgeCount');

            if (sidebarBadge) {
              if (data.total_pending > 0) {
                sidebarBadge.innerText = data.total_pending;
                sidebarBadge.style.display = 'inline-block';
              } else {
                sidebarBadge.style.display = 'none';
              }
            }

            if (badge) {
              if (data.total_pending > 0) {
                badge.style.display = 'inline-block';
              } else {
                badge.style.display = 'none';
              }
            }

            if (data.has_new && data.new_items.length > 0) {
              lastRegisteredId = data.latest_id;
            }
          }
        })
        .catch(err => console.log('Notif polling err:', err));
    }

    function loadRecentNotifications() {
      fetch('get_notif_pendaftaran.php')
        .then(res => res.json())
        .then(data => {
          const list = document.getElementById('notifDropdownList');
          if (data.status === 'success' && data.recent_items && data.recent_items.length > 0) {
            list.innerHTML = '';
            data.recent_items.forEach(r => {
              const li = document.createElement('li');
              li.innerHTML = `
                <a href="kelola_kepesertaan.php?event_id=${r.event_id}" class="notif-dropdown-item">
                  <span class="notif-title">${escapeHtml(r.nama || 'Peserta')}</span>
                  <span class="notif-desc">Mendaftar di <strong>${escapeHtml(r.nama_event)}</strong> (${r.status_pendaftaran})</span>
                  <span class="notif-time">${r.tanggal_daftar}</span>
                </a>
              `;
              list.appendChild(li);
            });
          } else {
            list.innerHTML = '<li style="padding: 16px; text-align: center; color: #94a3b8; font-size: 0.82rem;">Belum ada pendaftaran event baru.</li>';
          }
        });
    }

    // Jalankan polling setiap 10 detik
    checkNewRegistrations();
    setInterval(checkNewRegistrations, 10000);

    // ==========================================
    // MOBILE SIDEBAR TOGGLE (Hamburger Menu)
    // ==========================================
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const adminSidebar = document.getElementById('adminSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    // Buka sidebar saat tombol hamburger diklik
    if (mobileMenuToggle && adminSidebar) {
      mobileMenuToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        adminSidebar.classList.add('sidebar-open');
        if (sidebarOverlay) sidebarOverlay.classList.add('active');
        document.body.style.overflow = 'hidden'; // Cegah scroll di belakang
      });
    }

    // Tutup sidebar saat tombol close (X) diklik
    if (sidebarCloseBtn && adminSidebar) {
      sidebarCloseBtn.addEventListener('click', function() {
        adminSidebar.classList.remove('sidebar-open');
        if (sidebarOverlay) sidebarOverlay.classList.remove('active');
        document.body.style.overflow = '';
      });
    }

    // Tutup sidebar saat overlay gelap diklik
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