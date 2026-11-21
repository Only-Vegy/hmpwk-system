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

$dir_gambar = __DIR__ . '/../../assets/image/medpart/';
if (!is_dir($dir_gambar)) {
    mkdir($dir_gambar, 0777, true);
}

// Cek apakah logo masih dipakai partner lain
if (!function_exists('logo_dipakai_lain')) {
    function logo_dipakai_lain($pdo, $file, $id) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM media_partner WHERE logo = ? AND id_partner <> ?");
        $st->execute([$file, $id]);
        return $st->fetchColumn() > 0;
    }
}

// PROSES POST: Tambah Media Partner
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_partner') {
    $nama = trim($_POST['nama'] ?? '');
    $link = trim($_POST['link'] ?? '');

    if (empty($nama) || empty($link)) {
        $pesan_error = "Harap lengkapi nama partner dan tautan link!";
    } elseif (!filter_var($link, FILTER_VALIDATE_URL) && !preg_match('#^https?://#i', $link)) {
        $pesan_error = "Tautan link harus diawali dengan http:// atau https://";
    } else {
        $logo = '';
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                $logo = 'partner_' . time() . '_' . rand(100, 999) . '.' . $ext;
                move_uploaded_file($_FILES['logo']['tmp_name'], $dir_gambar . $logo);
            }
        }

        if (empty($logo)) {
            $pesan_error = "Logo media partner wajib diunggah!";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO media_partner (nama, logo, link) VALUES (?, ?, ?)");
                $stmt->execute([$nama, $logo, $link]);
                $pesan_sukses = "Media partner <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal menambahkan media partner: " . $e->getMessage();
            }
        }
    }
}

// PROSES POST: Edit Media Partner
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_partner') {
    $id_partner = intval($_POST['id_partner'] ?? 0);
    $nama       = trim($_POST['nama'] ?? '');
    $link       = trim($_POST['link'] ?? '');

    if ($id_partner <= 0 || empty($nama) || empty($link)) {
        $pesan_error = "Harap lengkapi seluruh formulir edit media partner!";
    } elseif (!filter_var($link, FILTER_VALIDATE_URL) && !preg_match('#^https?://#i', $link)) {
        $pesan_error = "Tautan link harus diawali dengan http:// atau https://";
    } else {
        try {
            $stmt_old = $pdo->prepare("SELECT logo FROM media_partner WHERE id_partner = ?");
            $stmt_old->execute([$id_partner]);
            $logo = $stmt_old->fetchColumn() ?: '';

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                    $new_logo = 'partner_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], $dir_gambar . $new_logo)) {
                        if ($logo && !logo_dipakai_lain($pdo, $logo, $id_partner) && file_exists($dir_gambar . $logo)) {
                            @unlink($dir_gambar . $logo);
                        }
                        $logo = $new_logo;
                    }
                }
            }

            $stmt_up = $pdo->prepare("UPDATE media_partner SET nama = ?, logo = ?, link = ? WHERE id_partner = ?");
            $stmt_up->execute([$nama, $logo, $link, $id_partner]);
            $pesan_sukses = "Media partner <strong>" . htmlspecialchars($nama) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui media partner: " . $e->getMessage();
        }
    }
}

// PROSES GET: Hapus Media Partner
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del_pic = $pdo->prepare("SELECT logo FROM media_partner WHERE id_partner = ?");
            $stmt_del_pic->execute([$id_del]);
            $pic_del = $stmt_del_pic->fetchColumn();

            if ($pic_del && !logo_dipakai_lain($pdo, $pic_del, $id_del) && file_exists($dir_gambar . $pic_del)) {
                @unlink($dir_gambar . $pic_del);
            }

            $stmt_del = $pdo->prepare("DELETE FROM media_partner WHERE id_partner = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Media partner berhasil dihapus!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus media partner: " . $e->getMessage();
        }
    }
}

// Ambil daftar filter
$keyword = trim($_GET['keyword'] ?? '');

// Filter Query
$query = "SELECT * FROM media_partner WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama LIKE ? OR link LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY id_partner ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$partner_list = $stmt->fetchAll();

$current_page = 'kelola_media_partner.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Media Partner - Kominfo HMPWK</title>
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
            <h1 class="admin-heading">Media Partner</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Media Partner</span>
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

        <!-- Filter Row -->
        <div class="surat-filter-row">
          <!-- Search Bar: Cari Nama / Link -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Media Partner.." value="<?= htmlspecialchars($keyword) ?>">
          </form>

          <!-- Tombol Cari -->
          <div class="surat-filter-right">
            <button type="button" onclick="document.querySelector('.surat-search-input-wrap').submit()" class="surat-btn-cari">
              Cari
            </button>
            <?php if (!empty($keyword)): ?>
              <a href="kelola_media_partner.php" class="admin-btn-secondary" style="border-radius: 20px; text-decoration: none; padding: 6px 14px; font-size: 0.82rem;">Reset</a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Wadah Card Abu-abu -->
        <div class="surat-admin-card-inner">
          
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 10px;">
            <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
              <i class="fas fa-plus"></i> Tambah Media Partner
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($partner_list) ?> Partner
            </span>
          </div>

          <!-- Tabel Data Media Partner -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th style="width: 70px; text-align: center;">Logo</th>
                  <th>Nama Partner</th>
                  <th>Tautan (Link)</th>
                  <th style="text-align: center; width: 110px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($partner_list)): ?>
                  <?php $no = 1; foreach ($partner_list as $row): 
                    $logo_src = '../../assets/image/logo_hmpwk.jpg';
                    if (!empty($row['logo']) && file_exists($dir_gambar . $row['logo'])) {
                        $logo_src = '../../assets/image/medpart/' . $row['logo'];
                    }
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= htmlspecialchars($row['nama']) ?>" style="width: 50px; height: 50px; object-fit: contain; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; padding: 2px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama']) ?></strong>
                      </td>
                      <td>
                        <a href="<?= htmlspecialchars($row['link']) ?>" target="_blank" rel="noopener" style="color: var(--admin-maroon); text-decoration: none; font-weight: 500; word-break: break-all;">
                          <?= htmlspecialchars($row['link']) ?> <i class="fas fa-external-link-alt" style="font-size: 0.75rem; margin-left: 4px;"></i>
                        </a>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Tombol Edit Data -->
                          <button type="button" class="btn-action-icon" title="Edit Media Partner" onclick='openModalEdit(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus -->
                          <a href="kelola_media_partner.php?action=hapus&id=<?= $row['id_partner'] ?>" class="btn-action-icon" title="Hapus Media Partner" onclick="return confirm('Apakah Anda yakin ingin menghapus media partner <?= htmlspecialchars(addslashes($row['nama'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="5" style="text-align: center; font-weight: bold; font-size: 1rem; color: #64748b; padding: 40px 0;">
                      Belum ada data media partner yang sesuai dengan filter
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

  <!-- Modal Tambah Media Partner -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Media Partner Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_partner">

        <div class="admin-form-group">
          <label for="tb_nama">Nama Partner <span style="color:red;">*</span></label>
          <input type="text" name="nama" id="tb_nama" class="admin-form-control" placeholder="Contoh: Info Lomba Mahasiswa">
        </div>

        <div class="admin-form-group">
          <label for="tb_link">Tautan / Link Website / Instagram <span style="color:red;">*</span></label>
          <input type="url" name="link" id="tb_link" class="admin-form-control" placeholder="https://instagram.com/...">
        </div>

        <div class="admin-form-group">
          <label for="tb_logo">Logo Media Partner (JPG/PNG/WEBP) <span style="color:red;">*</span></label>
          <input type="file" name="logo" id="tb_logo" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Maksimal ukuran file 5 MB.</small>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Partner</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Media Partner -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Media Partner</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_partner">
        <input type="hidden" name="id_partner" id="edit_id_partner">

        <div class="admin-form-group">
          <label for="edit_nama">Nama Partner <span style="color:red;">*</span></label>
          <input type="text" name="nama" id="edit_nama" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_link">Tautan / Link Website / Instagram <span style="color:red;">*</span></label>
          <input type="url" name="link" id="edit_link" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_logo">Ganti Logo (Opsional)</label>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
            <img src="" id="edit_preview_img" style="width: 50px; height: 50px; object-fit: contain; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; padding: 2px;" alt="Preview Logo">
            <span style="font-size: 0.8rem; color: #64748b;">Logo saat ini</span>
          </div>
          <input type="file" name="logo" id="edit_logo" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Kosongkan jika tidak ingin mengganti logo.</small>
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
      document.getElementById('edit_id_partner').value = row.id_partner;
      document.getElementById('edit_nama').value = row.nama;
      document.getElementById('edit_link').value = row.link;
      
      const previewImg = document.getElementById('edit_preview_img');
      if (row.logo && row.logo !== '') {
        previewImg.src = '../../assets/image/medpart/' + row.logo;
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
