<?php
require_once '../../includes/auth_check.php';
check_access(['pubdok']);
require_once '../../config/koneksi.php';

// Profil Kominfo
$user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$user_id]);
$admin = $stmt_admin->fetch();
$nama_admin = $admin['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Kominfo';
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

$dir_gambar = __DIR__ . '/../../assets/image/berita/';
if (!is_dir($dir_gambar)) {
    mkdir($dir_gambar, 0777, true);
}

// Cek apakah gambar masih dipakai berita lain
if (!function_exists('gambar_berita_dipakai_lain')) {
    function gambar_berita_dipakai_lain($pdo, $file, $id) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM berita WHERE gambar = ? AND id_berita <> ?");
        $st->execute([$file, $id]);
        return $st->fetchColumn() > 0;
    }
}

// PROSES POST: Tambah Berita
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_berita') {
    $judul     = trim($_POST['judul'] ?? '');
    $tanggal   = trim($_POST['tanggal'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($judul) || empty($tanggal) || empty($deskripsi)) {
        $pesan_error = "Harap lengkapi semua kolom wajib (Judul, Tanggal, dan Isi Berita)!";
    } else {
        $gambar = '';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                $gambar = 'berita_' . time() . '_' . rand(100, 999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $gambar);
            }
        }

        if (empty($gambar)) {
            $pesan_error = "Gambar berita wajib diunggah!";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO berita (judul, deskripsi, gambar, tanggal) VALUES (?, ?, ?, ?)");
                $stmt->execute([$judul, $deskripsi, $gambar, $tanggal]);
                $pesan_sukses = "Berita <strong>" . htmlspecialchars($judul) . "</strong> berhasil diterbitkan!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal menerbitkan berita: " . $e->getMessage();
            }
        }
    }
}

// PROSES POST: Edit Berita
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_berita') {
    $id_berita = intval($_POST['id_berita'] ?? 0);
    $judul     = trim($_POST['judul'] ?? '');
    $tanggal   = trim($_POST['tanggal'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($id_berita <= 0 || empty($judul) || empty($tanggal) || empty($deskripsi)) {
        $pesan_error = "Harap lengkapi seluruh formulir edit berita!";
    } else {
        try {
            $stmt_old = $pdo->prepare("SELECT gambar FROM berita WHERE id_berita = ?");
            $stmt_old->execute([$id_berita]);
            $gambar = $stmt_old->fetchColumn() ?: '';

            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                    $new_gambar = 'berita_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $new_gambar)) {
                        if ($gambar && !gambar_berita_dipakai_lain($pdo, $gambar, $id_berita) && file_exists($dir_gambar . $gambar)) {
                            @unlink($dir_gambar . $gambar);
                        }
                        $gambar = $new_gambar;
                    }
                }
            }

            $stmt_up = $pdo->prepare("UPDATE berita SET judul = ?, deskripsi = ?, gambar = ?, tanggal = ? WHERE id_berita = ?");
            $stmt_up->execute([$judul, $deskripsi, $gambar, $tanggal, $id_berita]);
            $pesan_sukses = "Berita <strong>" . htmlspecialchars($judul) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui berita: " . $e->getMessage();
        }
    }
}

// PROSES GET: Hapus Berita
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del_pic = $pdo->prepare("SELECT gambar FROM berita WHERE id_berita = ?");
            $stmt_del_pic->execute([$id_del]);
            $pic_del = $stmt_del_pic->fetchColumn();

            if ($pic_del && !gambar_berita_dipakai_lain($pdo, $pic_del, $id_del) && file_exists($dir_gambar . $pic_del)) {
                @unlink($dir_gambar . $pic_del);
            }

            $stmt_del = $pdo->prepare("DELETE FROM berita WHERE id_berita = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Berita berhasil dihapus!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus berita: " . $e->getMessage();
        }
    }
}

// Ambil daftar filter
$keyword = trim($_GET['keyword'] ?? '');

// Filter Query
$query = "SELECT * FROM berita WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (judul LIKE ? OR deskripsi LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY tanggal DESC, id_berita DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$berita_list = $stmt->fetchAll();

$current_page = 'kelola_berita.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Berita Himpunan - Kominfo HMPWK</title>
  <!-- Link Admin CSS -->
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">

  <div class="admin-app-layout">
    
    <!-- Sidebar Kiri Sesuai Desain HMPWK -->
    <?php include 'sidebar_pubdok.php'; ?>

    <!-- Wrapper Konten Kanan -->
    <main class="admin-main-wrapper">
      <div class="admin-card-container">

        <!-- Header Atas -->
        <header class="admin-top-header">
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Berita Himpunan</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Berita Himpunan</span>
            </div>
          </div>

          <div class="admin-profile-section">
            <div class="admin-user-profile" id="userProfileBtn">
              <img src="<?= htmlspecialchars($foto_admin) ?>" alt="<?= htmlspecialchars($nama_admin) ?>" class="admin-avatar">
              <div class="admin-user-info">
                <span class="admin-user-name">
                  <?= htmlspecialchars(explode(' ', $nama_admin)[0] ?? 'Kominfo') ?> 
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

        <!-- Filter Row Sesuai CSS Modul Sekretaris -->
        <div class="surat-filter-row">
          <!-- Search Bar: Cari Judul / Deskripsi -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Judul / Isi Berita.." value="<?= htmlspecialchars($keyword) ?>">
          </form>

          <!-- Tombol Cari -->
          <div class="surat-filter-right">
            <button type="button" onclick="document.querySelector('.surat-search-input-wrap').submit()" class="surat-btn-cari">
              Cari
            </button>
            <?php if (!empty($keyword)): ?>
              <a href="kelola_berita.php" class="admin-btn-secondary" style="border-radius: 20px; text-decoration: none; padding: 6px 14px; font-size: 0.82rem;">Reset</a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Wadah Card Abu-abu Dalam Sesuai Modul Sekretaris -->
        <div class="surat-admin-card-inner">
          
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 10px;">
            <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
              <i class="fas fa-plus"></i> Tambah Berita
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($berita_list) ?> Berita
            </span>
          </div>

          <!-- Tabel Data Berita -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th style="width: 80px; text-align: center;">Gambar</th>
                  <th>Judul Berita</th>
                  <th>Isi Berita</th>
                  <th style="width: 130px;">Tanggal</th>
                  <th style="text-align: center; width: 110px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($berita_list)): ?>
                  <?php $no = 1; foreach ($berita_list as $row): 
                    $gambar_src = '../../assets/image/logo_hmpwk.jpg';
                    if (!empty($row['gambar']) && file_exists($dir_gambar . $row['gambar'])) {
                        $gambar_src = '../../assets/image/berita/' . $row['gambar'];
                    }
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($gambar_src) ?>" alt="<?= htmlspecialchars($row['judul']) ?>" style="width: 70px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                      </td>
                      <td style="font-weight: 700; color: #1e293b; max-width: 250px;">
                        <?= htmlspecialchars($row['judul']) ?>
                      </td>
                      <td style="max-width: 380px; color: #475569;" title="<?= htmlspecialchars(strip_tags($row['deskripsi'])) ?>">
                        <?= htmlspecialchars(mb_strimwidth(strip_tags($row['deskripsi']), 0, 110, '...')) ?>
                      </td>
                      <td style="white-space: nowrap;">
                        <?= date('d-M-Y', strtotime($row['tanggal'])) ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Tombol Edit Data -->
                          <button type="button" class="btn-action-icon" title="Edit Berita" onclick='openModalEdit(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus -->
                          <a href="kelola_berita.php?action=hapus&id=<?= $row['id_berita'] ?>" class="btn-action-icon" title="Hapus Berita" onclick="return confirm('Apakah Anda yakin ingin menghapus berita <?= htmlspecialchars(addslashes($row['judul'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" style="text-align: center; font-weight: bold; font-size: 1rem; color: #64748b; padding: 40px 0;">
                      Belum ada data berita yang sesuai dengan filter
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

  <!-- Modal Tambah Berita -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Berita Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_berita">

        <div class="admin-form-group">
          <label for="tb_judul">Judul Berita <span style="color:red;">*</span></label>
          <input type="text" name="judul" id="tb_judul" class="admin-form-control" placeholder="Masukkan judul berita himpunan..." >
        </div>

        <div class="admin-form-group">
          <label for="tb_tanggal">Tanggal Terbit <span style="color:red;">*</span></label>
          <input type="date" name="tanggal" id="tb_tanggal" class="admin-form-control" value="<?= date('Y-m-d') ?>" >
        </div>

        <div class="admin-form-group">
          <label for="tb_deskripsi">Isi Berita <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="tb_deskripsi" class="admin-form-control" rows="6" placeholder="Tuliskan isi berita lengkap..." ></textarea>
        </div>

        <div class="admin-form-group">
          <label for="tb_gambar">Gambar Utama Berita (JPG/PNG/WEBP) <span style="color:red;">*</span></label>
          <input type="file" name="gambar" id="tb_gambar" class="admin-form-control" accept="image/*" >
          <small style="color: #64748b; font-size: 0.8rem;">Maksimal ukuran file 5 MB.</small>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Terbitkan Berita</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Berita -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Berita</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_berita">
        <input type="hidden" name="id_berita" id="edit_id_berita">

        <div class="admin-form-group">
          <label for="edit_judul">Judul Berita <span style="color:red;">*</span></label>
          <input type="text" name="judul" id="edit_judul" class="admin-form-control" >
        </div>

        <div class="admin-form-group">
          <label for="edit_tanggal">Tanggal Terbit <span style="color:red;">*</span></label>
          <input type="date" name="tanggal" id="edit_tanggal" class="admin-form-control" >
        </div>

        <div class="admin-form-group">
          <label for="edit_deskripsi">Isi Berita <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="edit_deskripsi" class="admin-form-control" rows="6" ></textarea>
        </div>

        <div class="admin-form-group">
          <label for="edit_gambar">Ganti Gambar (Opsional)</label>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
            <img src="" id="edit_preview_img" style="width: 70px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;" alt="Preview Gambar">
            <span style="font-size: 0.8rem; color: #64748b;">Gambar saat ini</span>
          </div>
          <input type="file" name="gambar" id="edit_gambar" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Kosongkan jika tidak ingin mengganti gambar.</small>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalEdit()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Dropdown Profil
    const profileBtn = document.getElementById('userProfileBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (profileBtn && userDropdown) {
      profileBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
      });
      document.addEventListener('click', () => userDropdown.classList.remove('show'));
    }

    // Modal Tambah
    function openModalTambah() {
      document.getElementById('modalTambah').classList.add('active');
    }
    function closeModalTambah() {
      document.getElementById('modalTambah').classList.remove('active');
    }

    // Modal Edit
    function openModalEdit(row) {
      document.getElementById('edit_id_berita').value = row.id_berita;
      document.getElementById('edit_judul').value = row.judul;
      document.getElementById('edit_tanggal').value = row.tanggal ? row.tanggal.substring(0, 10) : '';
      document.getElementById('edit_deskripsi').value = row.deskripsi;
      
      const previewImg = document.getElementById('edit_preview_img');
      if (row.gambar && row.gambar !== '') {
        previewImg.src = '../../assets/image/berita/' + row.gambar;
      } else {
        previewImg.src = '../../assets/image/logo_hmpwk.jpg';
      }
      previewImg.onerror = function() { this.src = '../../assets/image/logo_hmpwk.jpg'; };

      document.getElementById('modalEdit').classList.add('active');
    }
    function closeModalEdit() {
      document.getElementById('modalEdit').classList.remove('active');
    }

    // Tutup modal jika klik di luar box
    window.addEventListener('click', function(e) {
      const mTambah = document.getElementById('modalTambah');
      const mEdit = document.getElementById('modalEdit');
      if (e.target === mTambah) closeModalTambah();
      if (e.target === mEdit) closeModalEdit();
    });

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
