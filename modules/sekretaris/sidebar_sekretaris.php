<?php
// Navigasi aktif default
$current_page = basename($_SERVER['PHP_SELF']);

// Ambil jumlah pendaftaran event yang masih Pending / Belum diverifikasi untuk notifikasi angka di menu
$sidebar_notif_pending = 0;
$sidebar_notif_surat = 0;
if (isset($pdo)) {
    try {
        $sidebar_notif_pending = $pdo->query("SELECT COUNT(*) FROM pendaftaran_event WHERE status_pendaftaran = 'Pending'")->fetchColumn();
    } catch (Exception $e) {
        $sidebar_notif_pending = 0;
    }

    try {
        // Notifikasi untuk surat yang diajukan (status Diajukan / baru masuk)
        $sidebar_notif_surat = $pdo->query("SELECT COUNT(*) FROM surat WHERE status = 'Diajukan'")->fetchColumn();
    } catch (Exception $e) {
        $sidebar_notif_surat = 0;
    }

    try {
        // Notifikasi untuk pendaftaran akun user baru yang masih pending
        $sidebar_notif_user = $pdo->query("SELECT COUNT(*) FROM users WHERE status_verifikasi = 'pending'")->fetchColumn();
    } catch (Exception $e) {
        $sidebar_notif_user = 0;
    }
}
?>
<!-- Overlay gelap saat sidebar terbuka di mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">
  <!-- Tombol Close Sidebar (Hanya tampil di mobile) -->
  <button class="sidebar-close-btn" id="sidebarCloseBtn" title="Tutup Menu">
    <i class="fas fa-times"></i>
  </button>

  <a href="/hmpwk-system/modules/sekretaris/dashboard.php" class="admin-sidebar-brand">
    <img src="../../assets/image/logo_hmpwk.jpg" alt="HMPWK UBB" class="admin-sidebar-logo">
    <div class="admin-sidebar-title">
      <span class="brand-main">HMPWK</span>
      <span class="brand-sub">UBB</span>
    </div>
  </a>

  <ul class="admin-sidebar-menu">
    <li class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/dashboard.php">
        <span class="sidebar-icon"><i class="fas fa-home"></i></span>
        <span>Dashboard</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'data_anggota.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/data_anggota.php">
        <span class="sidebar-icon"><i class="fas fa-user-friends"></i></span>
        <span>Data Anggota</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'data_user.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/data_user.php">
        <span class="sidebar-icon"><i class="fas fa-users-cog"></i></span>
        <span>Data User</span>
        <span class="sidebar-badge-count" id="sidebarBadgeUser" style="<?= (!empty($sidebar_notif_user) && $sidebar_notif_user > 0) ? '' : 'display: none;' ?>">
          <?= $sidebar_notif_user ?? 0 ?>
        </span>
      </a>
    </li>
    <li class="<?= in_array($current_page, ['kelola_kepesertaan.php', 'kepesertaan_event.php']) ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/kelola_kepesertaan.php">
        <span class="sidebar-icon"><i class="fas fa-calendar-alt"></i></span>
        <span>Kepesertaan Event</span>
        <span class="sidebar-badge-count" id="sidebarBadgeCount" style="<?= ($sidebar_notif_pending > 0) ? '' : 'display: none;' ?>">
          <?= $sidebar_notif_pending ?>
        </span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_surat.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/kelola_surat.php">
        <span class="sidebar-icon"><i class="fas fa-envelope"></i></span>
        <span>Manajemen Surat</span>
        <span class="sidebar-badge-count" id="sidebarBadgeSurat" style="<?= ($sidebar_notif_surat > 0) ? '' : 'display: none;' ?>">
          <?= $sidebar_notif_surat ?>
        </span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_pengumuman.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/kelola_pengumuman.php">
        <span class="sidebar-icon"><i class="fas fa-bullhorn"></i></span>
        <span>Pengumuman</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_pesan.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/sekretaris/kelola_pesan.php">
        <span class="sidebar-icon"><i class="fas fa-comments"></i></span>
        <span>Pesan Masuk</span>
      </a>
    </li>
  </ul>

  <div class="admin-sidebar-footer">
    <a href="/hmpwk-system/index.php">
      <i class="fas fa-external-link-alt"></i>
      <span>Kembali ke Web</span>
    </a>
    <a href="/hmpwk-system/modules/auth/logout.php" class="logout-btn">
      <i class="fas fa-sign-out-alt"></i>
      <span>Keluar (Logout)</span>
    </a>
  </div>
</aside>
