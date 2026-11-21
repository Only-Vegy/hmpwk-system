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

$dir_gambar = __DIR__ . '/../../assets/image/proker/';
if (!is_dir($dir_gambar)) {
    mkdir($dir_gambar, 0777, true);
}

// Cek apakah gambar masih dipakai proker lain
if (!function_exists('gambar_proker_dipakai_lain')) {
    function gambar_proker_dipakai_lain($pdo, $file, $id) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM proker WHERE gambar = ? AND id_proker <> ?");
        $st->execute([$file, $id]);
        return $st->fetchColumn() > 0;
    }
}

// PROSES POST: Tambah Program Kerja
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_proker') {
    $nama_proker = trim($_POST['nama_proker'] ?? '');
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $departemen  = trim($_POST['departemen'] ?? '');

    if (empty($nama_proker) || empty($deskripsi) || empty($departemen)) {
        $pesan_error = "Harap lengkapi semua kolom wajib (Nama Program, Departemen, dan Deskripsi)!";
    } else {
        $gambar = '';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                $gambar = 'proker_' . time() . '_' . rand(100, 999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $gambar);
            }
        }

        if (empty($gambar)) {
            $pesan_error = "Gambar program kerja wajib diunggah!";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO proker (nama_proker, deskripsi, departemen, gambar) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nama_proker, $deskripsi, $departemen, $gambar]);
                $pesan_sukses = "Program kerja <strong>" . htmlspecialchars($nama_proker) . "</strong> berhasil ditambahkan!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal menambahkan program kerja: " . $e->getMessage();
            }
        }
    }
}

// PROSES POST: Edit Program Kerja
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_proker') {
    $id_proker   = intval($_POST['id_proker'] ?? 0);
    $nama_proker = trim($_POST['nama_proker'] ?? '');
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $departemen  = trim($_POST['departemen'] ?? '');

    if ($id_proker <= 0 || empty($nama_proker) || empty($deskripsi) || empty($departemen)) {
        $pesan_error = "Harap lengkapi seluruh formulir edit program kerja!";
    } else {
        try {
            $stmt_old = $pdo->prepare("SELECT gambar FROM proker WHERE id_proker = ?");
            $stmt_old->execute([$id_proker]);
            $gambar = $stmt_old->fetchColumn() ?: '';

            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                    $new_gambar = 'proker_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $new_gambar)) {
                        if ($gambar && !gambar_proker_dipakai_lain($pdo, $gambar, $id_proker) && file_exists($dir_gambar . $gambar)) {
                            @unlink($dir_gambar . $gambar);
                        }
                        $gambar = $new_gambar;
                    }
                }
            }

            $stmt_up = $pdo->prepare("UPDATE proker SET nama_proker = ?, deskripsi = ?, departemen = ?, gambar = ? WHERE id_proker = ?");
            $stmt_up->execute([$nama_proker, $deskripsi, $departemen, $gambar, $id_proker]);
            $pesan_sukses = "Program kerja <strong>" . htmlspecialchars($nama_proker) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui program kerja: " . $e->getMessage();
        }
    }
}

// PROSES GET: Hapus Program Kerja
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del_pic = $pdo->prepare("SELECT gambar FROM proker WHERE id_proker = ?");
            $stmt_del_pic->execute([$id_del]);
            $pic_del = $stmt_del_pic->fetchColumn();

            if ($pic_del && !gambar_proker_dipakai_lain($pdo, $pic_del, $id_del) && file_exists($dir_gambar . $pic_del)) {
                @unlink($dir_gambar . $pic_del);
            }

            $stmt_del = $pdo->prepare("DELETE FROM proker WHERE id_proker = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Program kerja berhasil dihapus!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus data: " . $e->getMessage();
        }
    }
}

// Ambil daftar filter
$keyword = trim($_GET['keyword'] ?? '');
$filter_departemen = trim($_GET['departemen'] ?? '');

// Ambil daftar departemen secara otomatis dari tabel anggota
$dept_stmt = $pdo->query("SELECT DISTINCT TRIM(departemen) AS dept FROM anggota WHERE departemen IS NOT NULL AND TRIM(departemen) != '' ORDER BY dept ASC");
$daftar_departemen = $dept_stmt->fetchAll(PDO::FETCH_COLUMN);

// Jika ada departemen pada proker yang tersimpan tapi belum ada di anggota, tetap sertakan agar filter proker tetap lengkap
$dept_proker_stmt = $pdo->query("SELECT DISTINCT TRIM(departemen) AS dept FROM proker WHERE departemen IS NOT NULL AND TRIM(departemen) != '' ORDER BY dept ASC");
$dept_proker_list = $dept_proker_stmt->fetchAll(PDO::FETCH_COLUMN);
$daftar_departemen = array_values(array_unique(array_merge($daftar_departemen, $dept_proker_list)));
sort($daftar_departemen);

// Filter Query
$query = "SELECT * FROM proker WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama_proker LIKE ? OR deskripsi LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
}

if (!empty($filter_departemen)) {
    $query .= " AND departemen = ?";
    $params[] = $filter_departemen;
}

$query .= " ORDER BY id_proker ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$proker_list = $stmt->fetchAll();

$current_page = 'kelola_proker.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Program Kerja - Kominfo HMPWK</title>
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
            <h1 class="admin-heading">Program Kerja</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Program Kerja</span>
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
          <!-- Search Bar: Cari Nama Proker / Deskripsi -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Program Kerja.." value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_departemen)): ?>
              <input type="hidden" name="departemen" value="<?= htmlspecialchars($filter_departemen) ?>">
            <?php endif; ?>
          </form>

          <!-- Dropdown Filter Departemen & Tombol Cari -->
          <div class="surat-filter-right">
            <div class="surat-select-wrap">
              <select onchange="applyFilters('departemen', this.value)" class="surat-select-pill">
                <option value="" <?= empty($filter_departemen) ? 'selected' : '' ?>>Semua Departemen</option>
                <?php foreach ($daftar_departemen as $dept): ?>
                  <option value="<?= htmlspecialchars($dept) ?>" <?= ($filter_departemen === $dept) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($dept) ?>
                  </option>
                <?php endforeach; ?>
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
          
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 10px;">
            <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
              <i class="fas fa-plus"></i> Tambah Program Kerja
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($proker_list) ?> Program Kerja
            </span>
          </div>

          <!-- Tabel Data Program Kerja -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th style="width: 80px; text-align: center;">Gambar</th>
                  <th>Nama Program</th>
                  <th>Departemen</th>
                  <th>Deskripsi</th>
                  <th style="text-align: center; width: 110px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($proker_list)): ?>
                  <?php $no = 1; foreach ($proker_list as $row): 
                    $gambar_src = '../../assets/image/logo_hmpwk.jpg';
                    if (!empty($row['gambar']) && file_exists($dir_gambar . $row['gambar'])) {
                        $gambar_src = '../../assets/image/proker/' . $row['gambar'];
                    }
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($gambar_src) ?>" alt="<?= htmlspecialchars($row['nama_proker']) ?>" style="width: 60px; height: 45px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama_proker']) ?></strong>
                      </td>
                      <td>
                        <span class="badge-dept"><?= htmlspecialchars($row['departemen']) ?></span>
                      </td>
                      <td style="max-width: 380px; color: #475569;" title="<?= htmlspecialchars($row['deskripsi']) ?>">
                        <?= htmlspecialchars(mb_strimwidth(strip_tags($row['deskripsi']), 0, 110, '...')) ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Tombol Edit Data -->
                          <button type="button" class="btn-action-icon" title="Edit Program Kerja" onclick='openModalEdit(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus -->
                          <a href="kelola_proker.php?action=hapus&id=<?= $row['id_proker'] ?>" class="btn-action-icon" title="Hapus Program Kerja" onclick="return confirm('Apakah Anda yakin ingin menghapus data <?= htmlspecialchars(addslashes($row['nama_proker'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" style="text-align: center; font-weight: bold; font-size: 1rem; color: #64748b; padding: 40px 0;">
                      Belum ada data program kerja yang sesuai dengan filter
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

  <!-- Modal Tambah Program Kerja -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Program Kerja</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_proker">

        <div class="admin-form-group">
          <label for="tb_nama">Nama Program Kerja <span style="color:red;">*</span></label>
          <input type="text" name="nama_proker" id="tb_nama" class="admin-form-control" placeholder="Contoh: LOKAKARYA PWK Vol 3">
        </div>

        <div class="admin-form-group">
          <label for="tb_departemen">Departemen <span style="color:red;">*</span></label>
          <select name="departemen" id="tb_departemen" class="admin-form-control">
            <option value="">-- Pilih Departemen --</option>
            <?php if (empty($daftar_departemen)): ?>
              <option value="" disabled>Belum ada data departemen di tabel anggota</option>
            <?php else: ?>
              <?php foreach ($daftar_departemen as $d): ?>
                <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
          <small style="color: #64748b; font-size: 0.8rem;">Daftar departemen diambil otomatis dari tabel Anggota.</small>
        </div>

        <div class="admin-form-group">
          <label for="tb_deskripsi">Deskripsi Program <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="tb_deskripsi" class="admin-form-control" rows="4" placeholder="Jelaskan mengenai program kerja ini..."></textarea>
        </div>

        <div class="admin-form-group">
          <label for="tb_gambar">Gambar Program (JPG/PNG/WEBP) <span style="color:red;">*</span></label>
          <input type="file" name="gambar" id="tb_gambar" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Maksimal ukuran file 5 MB.</small>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Proker</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Program Kerja -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Program Kerja</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_proker">
        <input type="hidden" name="id_proker" id="edit_id_proker">

        <div class="admin-form-group">
          <label for="edit_nama">Nama Program Kerja <span style="color:red;">*</span></label>
          <input type="text" name="nama_proker" id="edit_nama" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_departemen">Departemen <span style="color:red;">*</span></label>
          <select name="departemen" id="edit_departemen" class="admin-form-control">
            <option value="">-- Pilih Departemen --</option>
            <?php if (empty($daftar_departemen)): ?>
              <option value="" disabled>Belum ada data departemen di tabel anggota</option>
            <?php else: ?>
              <?php foreach ($daftar_departemen as $d): ?>
                <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
          <small style="color: #64748b; font-size: 0.8rem;">Daftar departemen diambil otomatis dari tabel Anggota.</small>
        </div>

        <div class="admin-form-group">
          <label for="edit_deskripsi">Deskripsi Program <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="edit_deskripsi" class="admin-form-control" rows="4"></textarea>
        </div>

        <div class="admin-form-group">
          <label for="edit_gambar">Ganti Gambar (Opsional)</label>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
            <img src="" id="edit_preview_img" style="width: 70px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;" alt="Preview">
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
      document.getElementById('edit_id_proker').value = row.id_proker;
      document.getElementById('edit_nama').value = row.nama_proker;

      const selectDept = document.getElementById('edit_departemen');
      if (selectDept && row.departemen) {
        let exists = false;
        for (let i = 0; i < selectDept.options.length; i++) {
          if (selectDept.options[i].value === row.departemen) {
            exists = true;
            break;
          }
        }
        if (!exists) {
          const opt = document.createElement('option');
          opt.value = row.departemen;
          opt.textContent = row.departemen;
          selectDept.appendChild(opt);
        }
        selectDept.value = row.departemen;
      } else if (selectDept) {
        selectDept.value = '';
      }

      document.getElementById('edit_deskripsi').value = row.deskripsi;
      
      const previewImg = document.getElementById('edit_preview_img');
      if (row.gambar && row.gambar !== '') {
        previewImg.src = '../../assets/image/proker/' + row.gambar;
      } else {
        previewImg.src = '../../assets/image/logo_hmpwk.jpg';
      }
      previewImg.onerror = function() { this.src = '../../assets/image/logo_hmpwk.jpg'; };

      document.getElementById('modalEdit').classList.add('active');
    }
    function closeModalEdit() {
      document.getElementById('modalEdit').classList.remove('active');
    }

    // Filter Dropdown
    function applyFilters(type, value) {
      const url = new URL(window.location.href);
      if (value) {
        url.searchParams.set(type, value);
      } else {
        url.searchParams.delete(type);
      }
      window.location.href = url.toString();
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
