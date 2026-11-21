<?php
require_once '../../includes/auth_check.php';
// Membatasi akses: hanya pengguna dengan role sekretaris yang dapat membuka halaman ini
check_access(['sekretaris']);
require_once '../../config/koneksi.php';

// Ambil profil sekretaris yang sedang login untuk avatar dan nama di header
$user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$user_id]);
$admin = $stmt_admin->fetch();
$nama_admin = $admin['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Sekretaris';
$foto_admin = '../../assets/image/default_pengguna.png';
if (!empty($admin['foto'])) {
    if (file_exists('../../assets/image/user/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/user/' . $admin['foto'];
    } elseif (file_exists('../../assets/image/anggota/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/anggota/' . $admin['foto'];
    }
}

$pesan_sukses = '';
$pesan_error = '';

// PROSES TAMBAH PENGUMUMAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_pengumuman') {
    $judul   = trim($_POST['judul'] ?? '');
    $isi     = trim($_POST['isi'] ?? '');
    $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
    $target  = trim($_POST['target'] ?? 'semua');

    // Validasi target
    if (!in_array($target, ['semua', 'anggota', 'non_anggota'])) {
        $target = 'semua';
    }

    if (empty($judul) || empty($isi) || empty($tanggal)) {
        $pesan_error = "Harap lengkapi judul, tanggal, dan isi pengumuman!";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO pengumuman (judul, isi, target, tanggal) VALUES (?, ?, ?, ?)");
            $stmt->execute([$judul, $isi, $target, $tanggal]);
            $pesan_sukses = "Pengumuman <strong>" . htmlspecialchars($judul) . "</strong> berhasil ditambahkan!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menambahkan pengumuman: " . $e->getMessage();
        }
    }
}

// PROSES EDIT PENGUMUMAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_pengumuman') {
    $id_pengumuman = intval($_POST['id_pengumuman'] ?? 0);
    $judul         = trim($_POST['judul'] ?? '');
    $isi           = trim($_POST['isi'] ?? '');
    $tanggal       = trim($_POST['tanggal'] ?? date('Y-m-d'));
    $target        = trim($_POST['target'] ?? 'semua');

    if (!in_array($target, ['semua', 'anggota', 'non_anggota'])) {
        $target = 'semua';
    }

    if ($id_pengumuman <= 0 || empty($judul) || empty($isi) || empty($tanggal)) {
        $pesan_error = "Harap lengkapi data pengumuman!";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE pengumuman SET judul = ?, isi = ?, target = ?, tanggal = ? WHERE id = ?");
            $stmt->execute([$judul, $isi, $target, $tanggal, $id_pengumuman]);
            $pesan_sukses = "Pengumuman <strong>" . htmlspecialchars($judul) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui pengumuman: " . $e->getMessage();
        }
    }
}

// PROSES HAPUS PENGUMUMAN
if (isset($_GET['action']) && $_GET['action'] === 'hapus' && isset($_GET['id'])) {
    $id_hapus = intval($_GET['id']);
    try {
        $stmt_del = $pdo->prepare("DELETE FROM pengumuman WHERE id = ?");
        $stmt_del->execute([$id_hapus]);
        header("Location: kelola_pengumuman.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        $pesan_error = "Gagal menghapus pengumuman: " . $e->getMessage();
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $pesan_sukses = "Pengumuman berhasil dihapus!";
}

// FILTER & PENCARIAN
$keyword       = trim($_GET['keyword'] ?? '');
$filter_target = trim($_GET['target'] ?? '');

$query = "SELECT * FROM pengumuman WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (judul LIKE ? OR isi LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

if (!empty($filter_target) && in_array($filter_target, ['semua', 'anggota', 'non_anggota'])) {
    $query .= " AND target = ?";
    $params[] = $filter_target;
}

$query .= " ORDER BY tanggal DESC, id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$pengumuman_list = $stmt->fetchAll();

$current_page = 'kelola_pengumuman.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Pengumuman - Sekretaris HMPWK</title>
  <!-- Link Admin CSS -->
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">

  <div class="admin-app-layout">
    
    <!-- Sidebar Kiri Sesuai Desain HMPWK -->
    <?php include 'sidebar_sekretaris.php'; ?>

    <!-- Wrapper Konten Kanan -->
    <main class="admin-main-wrapper">
      <div class="admin-card-container">

        <!-- Header Atas Sesuai Desain Gambar -->
        <header class="admin-top-header">
          <!-- Tombol Hamburger Menu (Mobile) -->
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Pengumuman</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Pengumuman</span>
            </div>
          </div>

          <div class="admin-profile-section">
            <!-- Profil User Dropdown -->
            <div class="admin-user-profile" id="userProfileBtn">
              <img src="<?= htmlspecialchars($foto_admin) ?>" alt="<?= htmlspecialchars($nama_admin) ?>" class="admin-avatar">
              <div class="admin-user-info">
                <span class="admin-user-name">
                  <?= htmlspecialchars(explode(' ', $nama_admin)[0] ?? 'Sekretaris') ?> 
                </span>
                <span class="admin-user-role">Sekretaris</span>
              </div>
            </div>
          </div>
        </header>

        <!-- Pesan Alert Notifikasi Sukses / Error -->
        <?php if (!empty($pesan_sukses)): ?>
          <div class="admin-alert admin-alert-success" style="margin-bottom: 1rem;">
            <i class="fas fa-check-circle"></i>
            <div><?= $pesan_sukses ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($pesan_error)): ?>
          <div class="admin-alert admin-alert-danger" style="margin-bottom: 1rem;">
            <i class="fas fa-exclamation-triangle"></i>
            <div><?= $pesan_error ?></div>
          </div>
        <?php endif; ?>

        <!-- Filter Row Sesuai Gambar -->
        <div class="surat-filter-row">
          <!-- Search Bar Melengkung: Cari Pengumuman.. -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Pengumuman" value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_target)): ?>
              <input type="hidden" name="target" value="<?= htmlspecialchars($filter_target) ?>">
            <?php endif; ?>
          </form>

          <!-- Dropdown Filter Target & Tombol Cari -->
          <div class="surat-filter-right">
            <div class="surat-select-wrap">
              <select onchange="window.location.href='kelola_pengumuman.php?target=' + this.value + '&keyword=<?= urlencode($keyword) ?>'" class="surat-select-pill">
                <option value="" <?= empty($filter_target) ? 'selected' : '' ?>>Semua Pengumuman</option>
                <option value="semua" <?= ($filter_target === 'semua') ? 'selected' : '' ?>>Semua (Umum)</option>
                <option value="anggota" <?= ($filter_target === 'anggota') ? 'selected' : '' ?>>Khusus Anggota</option>
                <option value="non_anggota" <?= ($filter_target === 'non_anggota') ? 'selected' : '' ?>>Khusus Non Anggota</option>
              </select>
              <i class="fas fa-chevron-down"></i>
            </div>
            
            <button type="button" onclick="document.querySelector('.surat-search-input-wrap').submit()" class="surat-btn-cari">
              Cari
            </button>
          </div>
        </div>

        <!-- Wadah Card Abu-abu -->
        <div class="surat-admin-card-inner">
          
          <!-- Tombol + Tambah Pengumuman -->
          <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
            <i class="fas fa-plus"></i> Tambah Pengumuman
          </button>

          <!-- Tabel Pengumuman Sesuai Desain Gambar -->
          <div class="surat-table-wrapper">
            <table class="surat-table-mockup">
              <thead>
                <tr>
                  <th style="width: 45px; text-align: center;">No</th>
                  <th style="width: 25%;">Judul</th>
                  <th style="width: 14%;">Tanggal</th>
                  <th style="width: 15%;">Target</th>
                  <th>Keterangan</th>
                  <th style="text-align: center; width: 90px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($pengumuman_list)): ?>
                  <?php foreach ($pengumuman_list as $idx => $row): 
                    // Format tanggal seperti gambar: 13-Juni-2026
                    $bulan_indo = [
                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                        '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                        '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                        '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                    ];
                    $tgl_parts = explode('-', $row['tanggal']);
                    if (count($tgl_parts) === 3) {
                        $tgl_formatted = $tgl_parts[2] . '-' . ($bulan_indo[$tgl_parts[1]] ?? $tgl_parts[1]) . '-' . $tgl_parts[0];
                    } else {
                        $tgl_formatted = $row['tanggal'];
                    }

                    // Label target
                    $target_label = 'Anggota & Non-Anggota';
                    $target_badge_class = 'status-semua';
                    if ($row['target'] === 'anggota') {
                        $target_label = 'Anggota';
                        $target_badge_class = 'status-anggota';
                    } elseif ($row['target'] === 'non_anggota') {
                        $target_label = 'Non-Anggota';
                        $target_badge_class = 'status-non-anggota';
                    }
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $idx + 1 ?></td>
                      <td style="font-weight: 700; color: #1e293b;">
                        <?= htmlspecialchars($row['judul']) ?>
                      </td>
                      <td style="white-space: nowrap; font-weight: 500;">
                        <?= htmlspecialchars($tgl_formatted) ?>
                      </td>
                      <td>
                        <span class="pengumuman-target-badge <?= $target_badge_class ?>">
                          <?= htmlspecialchars($target_label) ?>
                        </span>
                      </td>
                      <td class="surat-cell-keperluan" style="max-width: 400px; color: #374151;">
                        <?= nl2br(htmlspecialchars($row['isi'])) ?>
                      </td>
                      <td>
                        <div class="surat-actions-cell">
                          <!-- Tombol Edit Pensil Merah -->
                          <button 
                            type="button" 
                            class="surat-btn-icon icon-edit" 
                            title="Edit Pengumuman"
                            onclick='openModalEdit(<?= json_encode($row) ?>)'
                          >
                            <i class="fas fa-pencil-alt"></i>
                          </button>

                          <!-- Tombol Hapus Tempat Sampah Merah -->
                          <a 
                            href="kelola_pengumuman.php?action=hapus&id=<?= $row['id'] ?>" 
                            class="surat-btn-icon icon-delete" 
                            title="Hapus Pengumuman"
                            onclick="return confirm('Apakah Anda yakin ingin menghapus pengumuman ini?');"
                          >
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" style="text-align: center; padding: 40px; color: #64748b;">
                      <i class="far fa-bell-slash" style="font-size: 2.2rem; margin-bottom: 8px; display: block;"></i>
                      Belum ada data pengumuman yang ditemukan.
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </div>

      </div>
    </main>

  </div>

  <!-- MODAL TAMBAH PENGUMUMAN -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Pengumuman Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      
      <form action="" method="POST">
        <input type="hidden" name="action" value="tambah_pengumuman">

        <div class="admin-form-group">
          <label>Judul Pengumuman <span style="color: red;">*</span></label>
          <input type="text" name="judul" class="admin-form-control" placeholder="Contoh: Rapat Koordinasi Pengurus HIMA PWK">
        </div>

        <div class="admin-form-group">
          <label>Tanggal Pengumuman <span style="color: red;">*</span></label>
          <input type="date" name="tanggal" class="admin-form-control" value="<?= date('Y-m-d') ?>">
        </div>

        <div class="admin-form-group">
          <label>Target Pengumuman <span style="color: red;">*</span></label>
          <select name="target" class="admin-form-control">
            <option value="semua">Anggota & Non-Anggota</option>
            <option value="anggota">Anggota</option>
            <option value="non_anggota">Non-Anggota</option>
          </select>
          <small style="color: #64748b; font-size: 0.78rem; display: block; margin-top: 4px;">
            Pilih siapa yang dapat melihat pengumuman ini di beranda/halaman pengumuman mereka.
          </small>
        </div>

        <div class="admin-form-group">
          <label>Keterangan / Isi Pengumuman <span style="color: red;">*</span></label>
          <textarea name="isi" class="admin-form-control" rows="4" placeholder="Tuliskan isi keterangan pengumuman lengkap di sini..."></textarea>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-primary" style="background: var(--admin-maroon); color: #fff; border: none; padding: 0.65rem 1.4rem; border-radius: 8px; font-weight: 700; cursor: pointer;">
            Simpan Pengumuman
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL EDIT PENGUMUMAN -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Pengumuman</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      
      <form action="" method="POST">
        <input type="hidden" name="action" value="edit_pengumuman">
        <input type="hidden" name="id_pengumuman" id="edit_id_pengumuman">

        <div class="admin-form-group">
          <label>Judul Pengumuman <span style="color: red;">*</span></label>
          <input type="text" name="judul" id="edit_judul" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label>Tanggal Pengumuman <span style="color: red;">*</span></label>
          <input type="date" name="tanggal" id="edit_tanggal" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label>Target Pengumuman <span style="color: red;">*</span></label>
          <select name="target" id="edit_target" class="admin-form-control">
            <option value="semua">Semua (Anggota & Non-Anggota)</option>
            <option value="anggota">Khusus Anggota</option>
            <option value="non_anggota">Khusus Non-Anggota</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label>Keterangan / Isi Pengumuman <span style="color: red;">*</span></label>
          <textarea name="isi" id="edit_isi" class="admin-form-control" rows="4"></textarea>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalEdit()">Batal</button>
          <button type="submit" class="admin-btn-primary" style="background: var(--admin-maroon); color: #fff; border: none; padding: 0.65rem 1.4rem; border-radius: 8px; font-weight: 700; cursor: pointer;">
            Perbarui Pengumuman
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- JAVASCRIPT MODAL & SIDEBAR -->
  <script>
    const modalTambah = document.getElementById('modalTambah');
    const modalEdit   = document.getElementById('modalEdit');

    function openModalTambah() {
      modalTambah.classList.add('active');
    }

    function closeModalTambah() {
      modalTambah.classList.remove('active');
    }

    function openModalEdit(data) {
      document.getElementById('edit_id_pengumuman').value = data.id;
      document.getElementById('edit_judul').value = data.judul;
      document.getElementById('edit_tanggal').value = data.tanggal;
      document.getElementById('edit_target').value = data.target || 'semua';
      document.getElementById('edit_isi').value = data.isi;
      modalEdit.classList.add('active');
    }

    function closeModalEdit() {
      modalEdit.classList.remove('active');
    }

    window.addEventListener('click', function(e) {
      if (e.target === modalTambah) closeModalTambah();
      if (e.target === modalEdit) closeModalEdit();
    });

    // MOBILE SIDEBAR TOGGLE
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
