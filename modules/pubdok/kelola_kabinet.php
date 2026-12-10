<?php
require_once '../../includes/auth_check.php';
check_access(['pubdok']);
require_once '../../config/koneksi.php';

// Pastikan tabel kabinet tersedia
$pdo->exec("CREATE TABLE IF NOT EXISTS kabinet (
    id_kabinet INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nama_kabinet VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    gambar VARCHAR(255) NOT NULL,
    is_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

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

$dir_gambar = __DIR__ . '/../../assets/image/kabinet/';
if (!is_dir($dir_gambar)) {
    mkdir($dir_gambar, 0777, true);
}

// Cek apakah gambar masih dipakai data kabinet lain
if (!function_exists('gambar_kabinet_dipakai_lain')) {
    function gambar_kabinet_dipakai_lain($pdo, $file, $id) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM kabinet WHERE gambar = ? AND id_kabinet <> ?");
        $st->execute([$file, $id]);
        return $st->fetchColumn() > 0;
    }
}

// PROSES POST: Tambah Informasi Kabinet
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_kabinet') {
    $nama_kabinet = trim($_POST['nama_kabinet'] ?? '');
    $deskripsi    = trim($_POST['deskripsi'] ?? '');
    $is_aktif     = isset($_POST['is_aktif']) ? 1 : 0;

    if (empty($nama_kabinet) || empty($deskripsi)) {
        $pesan_error = "Harap lengkapi semua kolom wajib (Nama Kabinet dan Deskripsi)!";
    } else {
        $gambar = '';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                $gambar = 'kabinet_' . time() . '_' . rand(100, 999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $gambar);
            }
        }

        if (empty($gambar)) {
            $pesan_error = "Gambar kabinet wajib diunggah (JPG/PNG/WEBP)!";
        } else {
            try {
                $pdo->beginTransaction();
                if ($is_aktif === 1) {
                    $pdo->exec("UPDATE kabinet SET is_aktif = 0");
                }
                $stmt = $pdo->prepare("INSERT INTO kabinet (nama_kabinet, deskripsi, gambar, is_aktif) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_kabinet, $deskripsi, $gambar, $is_aktif]);
                $pdo->commit();
                $pesan_sukses = "Informasi kabinet <strong>" . htmlspecialchars($nama_kabinet) . "</strong> berhasil ditambahkan!";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesan_error = "Gagal menambahkan informasi kabinet: " . $e->getMessage();
            }
        }
    }
}

// PROSES POST: Edit Informasi Kabinet
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_kabinet') {
    $id_kabinet   = intval($_POST['id_kabinet'] ?? 0);
    $nama_kabinet = trim($_POST['nama_kabinet'] ?? '');
    $deskripsi    = trim($_POST['deskripsi'] ?? '');
    $is_aktif     = isset($_POST['is_aktif']) ? 1 : 0;

    if ($id_kabinet <= 0 || empty($nama_kabinet) || empty($deskripsi)) {
        $pesan_error = "Harap lengkapi seluruh formulir edit informasi kabinet!";
    } else {
        try {
            $stmt_old = $pdo->prepare("SELECT gambar FROM kabinet WHERE id_kabinet = ?");
            $stmt_old->execute([$id_kabinet]);
            $gambar = $stmt_old->fetchColumn() ?: '';

            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                    $new_gambar = 'kabinet_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $new_gambar)) {
                        if ($gambar && !gambar_kabinet_dipakai_lain($pdo, $gambar, $id_kabinet) && file_exists($dir_gambar . $gambar)) {
                            @unlink($dir_gambar . $gambar);
                        }
                        $gambar = $new_gambar;
                    }
                }
            }

            $pdo->beginTransaction();
            if ($is_aktif === 1) {
                $pdo->exec("UPDATE kabinet SET is_aktif = 0");
            }
            $stmt_up = $pdo->prepare("UPDATE kabinet SET nama_kabinet = ?, deskripsi = ?, gambar = ?, is_aktif = ? WHERE id_kabinet = ?");
            $stmt_up->execute([$nama_kabinet, $deskripsi, $gambar, $is_aktif, $id_kabinet]);
            $pdo->commit();
            $pesan_sukses = "Informasi kabinet <strong>" . htmlspecialchars($nama_kabinet) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesan_error = "Gagal memperbarui informasi kabinet: " . $e->getMessage();
        }
    }
}

// PROSES GET: Aktifkan Kabinet Menjabat
if (isset($_GET['action']) && $_GET['action'] === 'aktifkan') {
    $id_act = intval($_GET['id'] ?? 0);
    if ($id_act > 0) {
        try {
            $stmt_cek = $pdo->prepare("SELECT nama_kabinet FROM kabinet WHERE id_kabinet = ?");
            $stmt_cek->execute([$id_act]);
            $nama_kb = $stmt_cek->fetchColumn();

            if ($nama_kb !== false) {
                $pdo->beginTransaction();
                $pdo->exec("UPDATE kabinet SET is_aktif = 0");
                $stmt_set = $pdo->prepare("UPDATE kabinet SET is_aktif = 1 WHERE id_kabinet = ?");
                $stmt_set->execute([$id_act]);
                $pdo->commit();
                $pesan_sukses = "Kabinet <strong>" . htmlspecialchars($nama_kb) . "</strong> ditetapkan sebagai kabinet yang sedang menjabat!";
            } else {
                $pesan_error = "Data kabinet tidak ditemukan!";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesan_error = "Gagal mengubah status kabinet: " . $e->getMessage();
        }
    }
}

// PROSES GET: Hapus Informasi Kabinet
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del_pic = $pdo->prepare("SELECT gambar FROM kabinet WHERE id_kabinet = ?");
            $stmt_del_pic->execute([$id_del]);
            $pic_del = $stmt_del_pic->fetchColumn();

            if ($pic_del && !gambar_kabinet_dipakai_lain($pdo, $pic_del, $id_del) && file_exists($dir_gambar . $pic_del)) {
                @unlink($dir_gambar . $pic_del);
            }

            $stmt_del = $pdo->prepare("DELETE FROM kabinet WHERE id_kabinet = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Informasi kabinet berhasil dihapus!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus informasi kabinet: " . $e->getMessage();
        }
    }
}

// Filter pencarian
$keyword = trim($_GET['keyword'] ?? '');

$query = "SELECT * FROM kabinet WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama_kabinet LIKE ? OR deskripsi LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY is_aktif DESC, id_kabinet DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$kabinet_list = $stmt->fetchAll();

$current_page = 'kelola_kabinet.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Informasi Kabinet - Kominfo HMPWK</title>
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
            <h1 class="admin-heading">Informasi Kabinet</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Informasi Kabinet</span>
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
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Nama Kabinet atau Deskripsi.." value="<?= htmlspecialchars($keyword) ?>">
          </form>

          <div class="surat-filter-right">
            <button type="button" onclick="document.querySelector('.surat-search-input-wrap').submit()" class="surat-btn-cari">
              Cari
            </button>
            <?php if (!empty($keyword)): ?>
              <a href="kelola_kabinet.php" class="admin-btn-secondary" style="border-radius: 20px; text-decoration: none; padding: 6px 14px; font-size: 0.82rem;">Reset</a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Wadah Card Abu-abu -->
        <div class="surat-admin-card-inner">
          
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 10px;">
            <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
              <i class="fas fa-plus"></i> Tambah Kabinet
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($kabinet_list) ?> Kabinet
            </span>
          </div>

          <!-- Tabel Data Informasi Kabinet -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th style="width: 90px; text-align: center;">Gambar</th>
                  <th>Nama Kabinet</th>
                  <th>Deskripsi</th>
                  <th style="width: 130px; text-align: center;">Status</th>
                  <th style="text-align: center; width: 140px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($kabinet_list)): ?>
                  <?php $no = 1; foreach ($kabinet_list as $row): 
                    $foto_src = '../../assets/image/logo_hmpwk.jpg';
                    if (!empty($row['gambar']) && file_exists($dir_gambar . $row['gambar'])) {
                        $foto_src = '../../assets/image/kabinet/' . $row['gambar'];
                    }
                    $is_aktif = ((int)($row['is_aktif'] ?? 0) === 1);
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($foto_src) ?>" alt="<?= htmlspecialchars($row['nama_kabinet']) ?>" style="width: 65px; height: 65px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama_kabinet']) ?></strong>
                      </td>
                      <td style="max-width: 340px; font-size: 0.85rem; color: #475569; line-height: 1.5;">
                        <?= htmlspecialchars(mb_strimwidth($row['deskripsi'], 0, 140, '...')) ?>
                      </td>
                      <td style="text-align: center;">
                        <?php if ($is_aktif): ?>
                          <span class="admin-pill-badge status-selesai">Menjabat</span>
                        <?php else: ?>
                          <span class="admin-pill-badge status-pending">Nonaktif</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <?php if (!$is_aktif): ?>
                            <a href="kelola_kabinet.php?action=aktifkan&id=<?= $row['id_kabinet'] ?>" class="btn-action-icon" title="Tetapkan Sebagai Kabinet Menjabat" onclick="return confirm('Tampilkan kabinet <?= htmlspecialchars(addslashes($row['nama_kabinet'])) ?> sebagai kabinet yang sedang menjabat?');">
                              <i class="fas fa-check-circle" style="color: #16a34a;"></i>
                            </a>
                          <?php endif; ?>
                          <button type="button" class="btn-action-icon" title="Edit Kabinet" onclick="openModalEdit(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <a href="kelola_kabinet.php?action=hapus&id=<?= $row['id_kabinet'] ?>" class="btn-action-icon" title="Hapus Kabinet" onclick="return confirm('Apakah Anda yakin ingin menghapus informasi kabinet <?= htmlspecialchars(addslashes($row['nama_kabinet'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" style="text-align: center; font-weight: bold; font-size: 1rem; color: #64748b; padding: 40px 0;">
                      Belum ada data informasi kabinet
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

  <!-- Modal Tambah Kabinet -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Informasi Kabinet</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_kabinet">

        <div class="admin-form-group">
          <label for="tb_nama_kabinet">Nama Kabinet <span style="color:red;">*</span></label>
          <input type="text" name="nama_kabinet" id="tb_nama_kabinet" class="admin-form-control" placeholder="Contoh: Kabinet Loka Cita">
        </div>

        <div class="admin-form-group">
          <label for="tb_deskripsi">Deskripsi Kabinet <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="tb_deskripsi" class="admin-form-control" rows="4" placeholder="Tuliskan visi, filosofi, atau deskripsi kabinet yang menjabat..."></textarea>
        </div>

        <div class="admin-form-group">
          <label for="tb_gambar">Gambar / Logo Kabinet (JPG/PNG/WEBP) <span style="color:red;">*</span></label>
          <input type="file" name="gambar" id="tb_gambar" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Maksimal ukuran file 5 MB.</small>
        </div>

        <div class="admin-form-group" style="display: flex; align-items: center; gap: 8px;">
          <input type="checkbox" name="is_aktif" id="tb_is_aktif" value="1" checked style="width: 16px; height: 16px; cursor: pointer;">
          <label for="tb_is_aktif" style="margin: 0; cursor: pointer; font-weight: 600;">Jadikan Kabinet yang Sedang Menjabat (Tampil Default di Halaman Tentang)</label>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Kabinet</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Kabinet -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Informasi Kabinet</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_kabinet">
        <input type="hidden" name="id_kabinet" id="edit_id_kabinet">

        <div class="admin-form-group">
          <label for="edit_nama_kabinet">Nama Kabinet <span style="color:red;">*</span></label>
          <input type="text" name="nama_kabinet" id="edit_nama_kabinet" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_deskripsi">Deskripsi Kabinet <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="edit_deskripsi" class="admin-form-control" rows="4"></textarea>
        </div>

        <div class="admin-form-group">
          <label for="edit_gambar">Ganti Gambar (Opsional)</label>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
            <img src="" id="edit_preview_img" style="width: 70px; height: 70px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;" alt="Preview Kabinet">
            <span style="font-size: 0.8rem; color: #64748b;">Gambar saat ini</span>
          </div>
          <input type="file" name="gambar" id="edit_gambar" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Kosongkan jika tidak ingin mengganti gambar.</small>
        </div>

        <div class="admin-form-group" style="display: flex; align-items: center; gap: 8px;">
          <input type="checkbox" name="is_aktif" id="edit_is_aktif" value="1" style="width: 16px; height: 16px; cursor: pointer;">
          <label for="edit_is_aktif" style="margin: 0; cursor: pointer; font-weight: 600;">Jadikan Kabinet yang Sedang Menjabat</label>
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
      document.getElementById('edit_id_kabinet').value = row.id_kabinet;
      document.getElementById('edit_nama_kabinet').value = row.nama_kabinet;
      document.getElementById('edit_deskripsi').value = row.deskripsi;
      document.getElementById('edit_is_aktif').checked = (parseInt(row.is_aktif, 10) === 1);
      
      const previewImg = document.getElementById('edit_preview_img');
      if (row.gambar && row.gambar !== '') {
        previewImg.src = '../../assets/image/kabinet/' + row.gambar;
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
