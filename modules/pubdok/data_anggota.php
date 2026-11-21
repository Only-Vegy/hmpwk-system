<?php
require_once '../../includes/auth_check.php';
check_access(['pubdok']);
require_once '../../config/koneksi.php';

// Ambil profil Kominfo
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

// Folder penyimpanan foto anggota
$upload_dir = __DIR__ . '/../../assets/image/anggota/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// PROSES POST: Tambah Anggota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_anggota') {
    $nama = trim($_POST['nama'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $departemen = trim($_POST['departemen'] ?? '');
    $tahun_kepengurusan = trim($_POST['tahun_kepengurusan'] ?? '');

    if (empty($nama) || empty($jabatan) || empty($departemen) || empty($tahun_kepengurusan)) {
        $pesan_error = "Harap lengkapi semua kolom wajib (Nama, Jabatan, Departemen, dan Tahun Kepengurusan)!";
    } else {
        $gambar = 'default_pengguna.png';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $gambar = 'anggota_' . time() . '_' . rand(100, 999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $gambar);
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO anggota (nama, jabatan, departemen, tahun_kepengurusan, gambar) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $jabatan, $departemen, $tahun_kepengurusan, $gambar]);
            $pesan_sukses = "Data anggota <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menambahkan anggota: " . $e->getMessage();
        }
    }
}

// PROSES POST: Edit Anggota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_anggota') {
    $id_anggota = intval($_POST['id_anggota'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $departemen = trim($_POST['departemen'] ?? '');
    $tahun_kepengurusan = trim($_POST['tahun_kepengurusan'] ?? '');

    if ($id_anggota <= 0 || empty($nama) || empty($jabatan) || empty($departemen) || empty($tahun_kepengurusan)) {
        $pesan_error = "Harap lengkapi seluruh formulir edit anggota!";
    } else {
        try {
            // Ambil gambar lama
            $stmt_old = $pdo->prepare("SELECT gambar FROM anggota WHERE id_anggota = ?");
            $stmt_old->execute([$id_anggota]);
            $gambar = $stmt_old->fetchColumn() ?: 'anggota.jpg';

            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $new_gambar = 'anggota_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_dir . $new_gambar)) {
                        if ($gambar !== 'default.png' && $gambar !== 'anggota.jpg' && $gambar !== 'default_pengguna.png' && file_exists($upload_dir . $gambar)) {
                            @unlink($upload_dir . $gambar);
                        }
                        $gambar = $new_gambar;
                    }
                }
            }

            $stmt_up = $pdo->prepare("UPDATE anggota SET nama = ?, jabatan = ?, departemen = ?, tahun_kepengurusan = ?, gambar = ? WHERE id_anggota = ?");
            $stmt_up->execute([$nama, $jabatan, $departemen, $tahun_kepengurusan, $gambar, $id_anggota]);
            $pesan_sukses = "Data anggota <strong>" . htmlspecialchars($nama) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui data anggota: " . $e->getMessage();
        }
    }
}

// PROSES GET: Hapus Anggota
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del_pic = $pdo->prepare("SELECT gambar FROM anggota WHERE id_anggota = ?");
            $stmt_del_pic->execute([$id_del]);
            $pic_del = $stmt_del_pic->fetchColumn();

            if ($pic_del && $pic_del !== 'default.png' && $pic_del !== 'anggota.jpg' && $pic_del !== 'default_pengguna.png' && file_exists($upload_dir . $pic_del)) {
                @unlink($upload_dir . $pic_del);
            }

            $stmt_del = $pdo->prepare("DELETE FROM anggota WHERE id_anggota = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Data anggota berhasil dihapus!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus data: " . $e->getMessage();
        }
    }
}

// Ambil daftar filter
$keyword = trim($_GET['keyword'] ?? '');
$filter_tahun = trim($_GET['tahun'] ?? '');
$filter_departemen = trim($_GET['departemen'] ?? '');

// Ambil list tahun kepengurusan yang ada di database
$daftar_tahun = $pdo->query("SELECT DISTINCT tahun_kepengurusan FROM anggota WHERE tahun_kepengurusan IS NOT NULL AND tahun_kepengurusan != '' ORDER BY tahun_kepengurusan DESC")->fetchAll(PDO::FETCH_COLUMN);

// Opsi default tahun jika database belum lengkap
$default_tahun = ['2026'];
$daftar_tahun_options = array_values(array_unique(array_merge($daftar_tahun, $default_tahun)));
rsort($daftar_tahun_options);

// Ambil list departemen yang ada di database
$daftar_departemen = $pdo->query("SELECT DISTINCT departemen FROM anggota WHERE departemen IS NOT NULL AND departemen != '' ORDER BY departemen ASC")->fetchAll(PDO::FETCH_COLUMN);

// Filter Query
$query = "SELECT * FROM anggota WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama LIKE ? OR jabatan LIKE ? OR departemen LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($filter_tahun)) {
    $query .= " AND tahun_kepengurusan = ?";
    $params[] = $filter_tahun;
}

if (!empty($filter_departemen)) {
    $query .= " AND departemen = ?";
    $params[] = $filter_departemen;
}

$query .= " ORDER BY id_anggota ASC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$daftar_anggota = $stmt->fetchAll();

$current_page = 'data_anggota.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Anggota - Kominfo HMPWK</title>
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
            <h1 class="admin-heading">Data Anggota</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Data Anggota</span>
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
          <!-- Search Bar: Cari Nama / Jabatan -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Nama / Jabatan.." value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_tahun)): ?>
              <input type="hidden" name="tahun" value="<?= htmlspecialchars($filter_tahun) ?>">
            <?php endif; ?>
            <?php if (!empty($filter_departemen)): ?>
              <input type="hidden" name="departemen" value="<?= htmlspecialchars($filter_departemen) ?>">
            <?php endif; ?>
          </form>

          <!-- Dropdown Filter Tahun, Departemen & Tombol Cari -->
          <div class="surat-filter-right">
            <!-- Filter Kepengurusan -->
            <div class="surat-select-wrap">
              <select onchange="applyFilters('tahun', this.value)" class="surat-select-pill">
                <option value="" <?= empty($filter_tahun) ? 'selected' : '' ?>>Semua Kepengurusan</option>
                <?php foreach ($daftar_tahun_options as $th): ?>
                  <option value="<?= htmlspecialchars($th) ?>" <?= ($filter_tahun === $th) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($th) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <i class="fas fa-chevron-down"></i>
            </div>

            <!-- Filter Departemen -->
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

        <!-- Wadah Card Abu-abu Dalam -->
        <div class="surat-admin-card-inner">
          
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 10px;">
            <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
              <i class="fas fa-plus"></i> Tambah Anggota
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($daftar_anggota) ?> Anggota
            </span>
          </div>

          <!-- Tabel Data Anggota -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th style="width: 70px; text-align: center;">Foto</th>
                  <th>Nama Lengkap</th>
                  <th>Jabatan</th>
                  <th>Departemen</th>
                  <th style="text-align: center;">Tahun Kepengurusan</th>
                  <th style="text-align: center; width: 110px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($daftar_anggota)): ?>
                  <?php $no = 1; foreach ($daftar_anggota as $row): 
                    $foto_src = '../../assets/image/default_pengguna.png';
                    if (!empty($row['gambar']) && file_exists($upload_dir . $row['gambar'])) {
                        $foto_src = '../../assets/image/anggota/' . $row['gambar'];
                    } elseif (!empty($row['gambar']) && file_exists(__DIR__ . '/../../assets/image/' . $row['gambar'])) {
                        $foto_src = '../../assets/image/' . $row['gambar'];
                    }
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($foto_src) ?>" alt="<?= htmlspecialchars($row['nama']) ?>" class="anggota-avatar-thumb">
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama']) ?></strong>
                      </td>
                      <td>
                        <span style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($row['jabatan']) ?></span>
                      </td>
                      <td>
                        <span class="badge-dept"><?= htmlspecialchars($row['departemen']) ?></span>
                      </td>
                      <td style="text-align: center;">
                        <span class="badge-tahun"><?= htmlspecialchars($row['tahun_kepengurusan']) ?></span>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Tombol Edit Data -->
                          <button type="button" class="btn-action-icon" title="Edit Anggota" onclick='openModalEdit(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus -->
                          <a href="data_anggota.php?action=hapus&id=<?= $row['id_anggota'] ?>" class="btn-action-icon" title="Hapus Anggota" onclick="return confirm('Apakah Anda yakin ingin menghapus data <?= htmlspecialchars(addslashes($row['nama'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="7" style="text-align: center; font-weight: bold; font-size: 1.1rem; padding: 50px 0;">
                      Belum ada data anggota yang sesuai dengan filter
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

  <!-- Modal Tambah Anggota -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Anggota Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_anggota">

        <div class="admin-form-group">
          <label for="tb_nama">Nama Lengkap <span style="color:red;">*</span></label>
          <input type="text" name="nama" id="tb_nama" class="admin-form-control" placeholder="Contoh: Ramadani">
        </div>

        <div class="admin-form-group">
          <label for="tb_jabatan">Jabatan Organisasi <span style="color:red;">*</span></label>
          <input type="text" name="jabatan" id="tb_jabatan" class="admin-form-control" placeholder="Contoh: Ketua Himpunan / Kepala Departemen / Anggota">
        </div>

        <div class="admin-form-group">
          <label for="tb_departemen">Departemen / Divisi <span style="color:red;">*</span></label>
          <input type="text" name="departemen" id="tb_departemen" list="list_departemen" class="admin-form-control" placeholder="Pilih atau ketik departemen">
          <datalist id="list_departemen">
            <?php foreach ($daftar_departemen as $dept): ?>
              <option value="<?= htmlspecialchars($dept) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="admin-form-group">
          <label for="tb_tahun">Tahun Kepengurusan <span style="color:red;">*</span></label>
          <input type="text" name="tahun_kepengurusan" id="tb_tahun" list="list_tahun" class="admin-form-control" placeholder="Contoh: 2024" value="<?= htmlspecialchars($filter_tahun ?: date('Y')) ?>">
          <datalist id="list_tahun">
            <?php foreach ($daftar_tahun_options as $th): ?>
              <option value="<?= htmlspecialchars($th) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="admin-form-group">
          <label for="tb_gambar">Foto Anggota (Opsional)</label>
          <input type="file" name="gambar" id="tb_gambar" class="admin-form-control" accept="image/*">
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Anggota</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Anggota -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Data Anggota</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_anggota">
        <input type="hidden" name="id_anggota" id="edit_id_anggota">

        <div class="admin-form-group">
          <label for="edit_nama">Nama Lengkap <span style="color:red;">*</span></label>
          <input type="text" name="nama" id="edit_nama" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_jabatan">Jabatan Organisasi <span style="color:red;">*</span></label>
          <input type="text" name="jabatan" id="edit_jabatan" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_departemen">Departemen / Divisi <span style="color:red;">*</span></label>
          <input type="text" name="departemen" id="edit_departemen" list="list_departemen" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_tahun">Tahun Kepengurusan <span style="color:red;">*</span></label>
          <input type="text" name="tahun_kepengurusan" id="edit_tahun" list="list_tahun" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_gambar">Ganti Foto (Kosongkan jika tidak diubah)</label>
          <input type="file" name="gambar" id="edit_gambar" class="admin-form-control" accept="image/*">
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

    // Buka/Tutup Sidebar di Mobile
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const adminSidebar = document.getElementById('adminSidebar');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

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

    // Filter Helper
    function applyFilters(type, value) {
      const url = new URL(window.location.href);
      if (value) {
        url.searchParams.set(type, value);
      } else {
        url.searchParams.delete(type);
      }
      window.location.href = url.toString();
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
      document.getElementById('edit_id_anggota').value = row.id_anggota;
      document.getElementById('edit_nama').value = row.nama || '';
      document.getElementById('edit_jabatan').value = row.jabatan || '';
      document.getElementById('edit_departemen').value = row.departemen || '';
      document.getElementById('edit_tahun').value = row.tahun_kepengurusan || '';
      document.getElementById('modalEdit').classList.add('active');
    }
    function closeModalEdit() {
      document.getElementById('modalEdit').classList.remove('active');
    }

    // Tutup modal jika klik di area luar modal box
    window.addEventListener('click', function(e) {
      const mTambah = document.getElementById('modalTambah');
      const mEdit = document.getElementById('modalEdit');
      if (e.target === mTambah) closeModalTambah();
      if (e.target === mEdit) closeModalEdit();
    });
  </script>
</body>
</html>
