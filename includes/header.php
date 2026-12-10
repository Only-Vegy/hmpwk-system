<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Deteksi nama file halaman saat ini
$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['user_id']);
$user_role = isset($_SESSION['role']) ? $_SESSION['role'] : null;
?>

<header class="navbar">
  <div class="header-container">
    
    <!-- Logo & Title -->
    <a href="/hmpwk-system/modules/public/beranda.php" class="header-brand">
      <img src="../../assets/image/logo_hmpwk.jpg" alt="Logo HMPWK" class="header-logo">
      <div class="brand-text">
        <span class="brand-title">HMPWK</span>
        <span class="brand-sub">UBB</span>
      </div>
    </a>

    <!-- Navigasi Utama -->
    <nav class="main-nav">
      <ul>
        <li>
          <a href="/hmpwk-system/modules/public/beranda.php" class="<?= ($current_page == 'beranda.php') ? 'active' : '' ?>">BERANDA</a>
        </li>

        <li class="dropdown">
          <a href="/hmpwk-system/modules/public/tentang.php" class="<?= ($current_page == 'tentang.php') ? 'active' : '' ?>">
            TENTANG KAMI <i class="fas fa-chevron-down dropdown-icon"></i>
          </a>
          <ul class="dropdown-menu">
            <li><a href="/hmpwk-system/modules/public/tentang.php#tentang">Tentang Kami</a></li>
            <li><a href="/hmpwk-system/modules/public/tentang.php#kabinet">Informasi Kabinet</a></li>
            <li><a href="/hmpwk-system/modules/public/tentang.php#struktur">Struktur Organisasi</a></li>
            <li><a href="/hmpwk-system/modules/public/tentang.php#proker">Program Kerja</a></li>
            <li><a href="/hmpwk-system/modules/public/tentang.php#galeri">Galeri</a></li>
            <li><a href="/hmpwk-system/modules/public/tentang.php#medpart">Media Partner</a></li>
          </ul>
        </li>

        <li class="dropdown">
          <a href="/hmpwk-system/modules/public/berita.php" class="<?= in_array($current_page, ['berita.php', 'planknow.php', 'detail_berita.php', 'detail_planknow.php']) ? 'active' : '' ?>">
            BERITA <i class="fas fa-chevron-down dropdown-icon"></i>
          </a>
          <ul class="dropdown-menu">
            <li><a href="/hmpwk-system/modules/public/berita.php">Semua Berita</a></li>
            <li><a href="/hmpwk-system/modules/public/planknow.php">PlanKnow</a></li>
          </ul>
        </li>

        <li class="dropdown">
          <a href="/hmpwk-system/modules/public/event.php" class="<?= in_array($current_page, ['event.php', 'daftar_event.php', 'event_terdaftar.php']) ? 'active' : '' ?>">
            EVENT <i class="fas fa-chevron-down dropdown-icon"></i>
          </a>
          <ul class="dropdown-menu">
            <li><a href="/hmpwk-system/modules/public/event.php">Semua Event</a></li>
            <li><a href="/hmpwk-system/modules/public/event.php?tab=arsip">Arsip Event</a></li>
            <?php if($is_logged_in && in_array($user_role, ['anggota', 'non_anggota'])): ?>
            <li><a href="/hmpwk-system/modules/user/event_terdaftar.php">Riwayat Pendaftaran</a></li>
            <?php endif; ?>
          </ul>
        </li>
        
        <?php if($is_logged_in && $user_role === 'anggota'): ?>
          <li class="dropdown">
            <a href="/hmpwk-system/modules/user/pengajuan_surat.php" class="<?= in_array($current_page, ['pengajuan_surat.php', 'histori_surat.php']) ? 'active' : '' ?>">
              PENGAJUAN SURAT <i class="fas fa-chevron-down dropdown-icon"></i>
            </a>
            <ul class="dropdown-menu">
              <li><a href="/hmpwk-system/modules/user/pengajuan_surat.php">Form Pengajuan Surat</a></li>
              <li><a href="/hmpwk-system/modules/user/histori_surat.php">Histori Surat</a></li>
            </ul>
          </li>
        <?php endif; ?>

        <li>
          <a href="/hmpwk-system/modules/public/kontak.php" class="<?= ($current_page == 'kontak.php') ? 'active' : '' ?>">KONTAK</a>
        </li>
      </ul>
    </nav>

    <!-- Tombol Auth & Menu User -->
    <div class="header-auth">
        <?php if($is_logged_in): ?>
        <div class="header-user-dropdown dropdown">
          <a class="btn-login-header user-badge-btn">
              <i class="far fa-user"></i> <?= htmlspecialchars(explode(' ', $_SESSION['nama'] ?? 'User')[0]) ?>
            <i class="fas fa-chevron-down dropdown-icon" style="font-size: 0.7rem; margin-left: 3px;"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-right">
              <li class="user-menu-header">
                <span class="user-menu-name"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></span>
                <span class="user-menu-role"><?= ($user_role === 'anggota') ? 'Anggota' : (($user_role === 'non_anggota') ? 'Non-Anggota' : ucfirst($user_role)) ?></span>
              </li>

              <?php if(in_array($user_role, ['sekretaris', 'pubdok'])): ?>
                <li><a href="/hmpwk-system/modules/<?= $user_role ?>/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard Admin</a></li>
                <li class="user-menu-divider"></li>
              <?php endif; ?>

              <li><a href="/hmpwk-system/modules/user/profil.php"><i class="fa-solid fa-user"></i> Profil Saya</a></li>
              <li class="user-menu-divider"></li>

              <?php if(in_array($user_role, ['anggota', 'non_anggota'])): ?>
                <li><a href="/hmpwk-system/modules/user/pengumuman.php"><i class="fa-solid fa-bell"></i> Pengumuman</a></li>
                <li class="user-menu-divider"></li>
              <?php endif; ?>
              
              <li><a href="/hmpwk-system/modules/auth/logout.php" class="user-menu-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
        
      <?php else: ?>
        <a href="/hmpwk-system/modules/auth/login.php" class="btn-login-header">
          <i class="far fa-user"></i> Login
        </a>
      <?php endif; ?>
    </div>

  </div>
</header>

<!-- Script interaksi dropdown sentuh / klik untuk HP & Desktop -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  var dropdowns = document.querySelectorAll('.main-nav .dropdown, .header-user-dropdown');
  
  dropdowns.forEach(function(dd) {
    var trigger = dd.querySelector('a');
    if (!trigger) return;

    trigger.addEventListener('click', function(e) {
      // Pada layar sentuh atau mobile (lebar <= 992px), klik pertama membuka dropdown
      if (window.innerWidth <= 992 || ('ontouchstart' in window)) {
        var isOpen = dd.classList.contains('is-open');
        
        // Tutup dropdown lain yang sedang terbuka
        dropdowns.forEach(function(other) {
          if (other !== dd) other.classList.remove('is-open');
        });

        if (!isOpen) {
          e.preventDefault();
          dd.classList.add('is-open');
        }
      }
    });
  });

  // Tutup dropdown saat klik di luar area
  document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
      dropdowns.forEach(function(dd) {
        dd.classList.remove('is-open');
      });
    }
  });
});
</script>

<!-- Icon -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
