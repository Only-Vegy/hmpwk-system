<?php
// Navigasi aktif default
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Overlay gelap saat sidebar terbuka di mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">
  <!-- Tombol Close Sidebar (Hanya tampil di mobile) -->
  <button class="sidebar-close-btn" id="sidebarCloseBtn" title="Tutup Menu">
    <i class="fas fa-times"></i>
  </button>

  <a href="/hmpwk-system/modules/pubdok/dashboard.php" class="admin-sidebar-brand">
    <img src="../../assets/image/logo_hmpwk.jpg" alt="HMPWK UBB" class="admin-sidebar-logo">
    <div class="admin-sidebar-title">
      <span class="brand-main">HMPWK</span>
      <span class="brand-sub">UBB</span>
    </div>
  </a>

  <ul class="admin-sidebar-menu">
    <li class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/dashboard.php">
        <span class="sidebar-icon"><i class="fas fa-home"></i></span>
        <span>Dashboard</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'data_anggota.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/data_anggota.php">
        <span class="sidebar-icon"><i class="fas fa-user-friends"></i></span>
        <span>Data Anggota</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_kabinet.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_kabinet.php">
        <span class="sidebar-icon"><i class="fas fa-landmark"></i></span>
        <span>Informasi Kabinet</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_proker.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_proker.php">
        <span class="sidebar-icon"><i class="fas fa-tasks"></i></span>
        <span>Program Kerja</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_event.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_event.php">
        <span class="sidebar-icon"><i class="fas fa-calendar-alt"></i></span>
        <span>Event</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_galeri.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_galeri.php">
        <span class="sidebar-icon"><i class="fas fa-images"></i></span>
        <span>Dokumentasi</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_media_partner.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_media_partner.php">
        <span class="sidebar-icon"><i class="fas fa-handshake"></i></span>
        <span>Media Partner</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_planknow.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_planknow.php">
        <span class="sidebar-icon"><i class="fas fa-lightbulb"></i></span>
        <span>Planknow</span>
      </a>
    </li>
    <li class="<?= ($current_page == 'kelola_berita.php') ? 'active' : '' ?>">
      <a href="/hmpwk-system/modules/pubdok/kelola_berita.php">
        <span class="sidebar-icon"><i class="fas fa-newspaper"></i></span>
        <span>Berita Himpunan</span>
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
