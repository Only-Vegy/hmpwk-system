<div class="sidebar">
  <h3>HMPWK UI</h3>
  <ul>
    <?php if($_SESSION['role'] === 'sekretaris'): ?>
      <li><a href="/hmpwk-system/modules/sekretaris/dashboard.php">Dashboard</a></li>
      <li><a href="/hmpwk-system/modules/sekretaris/data_anggota.php">Data Anggota</a></li>
      <li><a href="/hmpwk-system/modules/sekretaris/data_user.php">Data User</a></li>
      <li><a href="/hmpwk-system/modules/sekretaris/kelola_kepesertaan.php">Kepesertaan Event</a></li>
      <li><a href="/hmpwk-system/modules/sekretaris/kelola_surat.php">Manajemen Surat</a></li>
      <li><a href="/hmpwk-system/modules/sekretaris/kelola_pengumuman.php">Pengumuman</a></li>
      <li><a href="/hmpwk-system/modules/sekretaris/kelola_pesan.php">Pesan Masuk</a></li>
    
    <?php elseif($_SESSION['role'] === 'pubdok'): ?>
      <li><a href="/hmpwk-system/modules/pubdok/dashboard.php">Dashboard</a></li>
      <li><a href="/hmpwk-system/modules/pubdok/kelola_berita.php">Kelola Berita</a></li>
      <li><a href="/hmpwk-system/modules/pubdok/kelola_proker.php">Program Kerja</a></li>
      <li><a href="/hmpwk-system/modules/pubdok/kelola_event.php">Kelola Event</a></li>
      <li><a href="/hmpwk-system/modules/pubdok/kelola_plantknow.php">PlantKnow/Kajian</a></li>

    <?php elseif(in_array($_SESSION['role'], ['anggota', 'non_anggota'])): ?>
      <li><a href="/hmpwk-system/modules/user/dashboard.php">Beranda User</a></li>
      <?php if($_SESSION['role'] === 'anggota'): ?>
        <li><a href="/hmpwk-system/modules/user/pengajuan_surat.php">Pengajuan Surat</a></li>
        <li><a href="/hmpwk-system/modules/user/histori_surat.php">Histori Surat</a></li>
      <?php endif; ?>
      <li><a href="/hmpwk-system/modules/user/pendaftaran_event.php">Pendaftaran Event</a></li>
      <li><a href="/hmpwk-system/modules/user/profil.php">Profil Saya</a></li>
    <?php endif; ?>

    <li><a href="/hmpwk-system/index.php">Kembali ke Web</a></li>
    <li><a href="/hmpwk-system/modules/auth/logout.php" style="color: #ff8888;">Logout</a></li>
  </ul>
</div>