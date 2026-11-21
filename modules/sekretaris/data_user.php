<?php
require_once '../../includes/auth_check.php';
check_access(['sekretaris']);
require_once '../../config/koneksi.php';

// Helper function untuk cek apakah jurusan adalah PWK
if (!function_exists('is_jurusan_pwk')) {
    function is_jurusan_pwk($jurusan_text) {
        $j = strtolower(trim((string)$jurusan_text));
        return ($j === 'perencanaan wilayah dan kota' || $j === 'pwk' || strpos($j, 'perencanaan wilayah') !== false);
    }
}

// Ambil profil sekretaris
$current_user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$current_user_id]);
$admin = $stmt_admin->fetch();
$nama_admin = $admin['nama_lengkap'] ?? $_SESSION['nama'] ?? 'Sekretaris';
$foto_admin = '../../assets/image/default_sekre.png';
if (!empty($admin['foto'])) {
    if (file_exists('../../assets/image/user/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/user/' . $admin['foto'];
    } elseif (file_exists('../../assets/image/anggota/' . $admin['foto'])) {
        $foto_admin = '../../assets/image/anggota/' . $admin['foto'];
    }
}

$pesan_sukses = '';
$pesan_error = '';

$user_upload_dir = __DIR__ . '/../../assets/image/user/';
if (!is_dir($user_upload_dir)) {
    mkdir($user_upload_dir, 0777, true);
}

// 1. VERIFIKASI / TOLAK AKUN USER (QUICK ACTION)
if (isset($_GET['action']) && in_array($_GET['action'], ['verifikasi', 'tolak'])) {
    $id_verif = intval($_GET['id'] ?? 0);
    $new_status = ($_GET['action'] === 'verifikasi') ? 'verified' : 'rejected';
    if ($id_verif > 0) {
        try {
            $stmt_v = $pdo->prepare("SELECT nama_lengkap, email, role, jurusan FROM users WHERE id = ?");
            $stmt_v->execute([$id_verif]);
            $target_user = $stmt_v->fetch();

            if ($target_user) {
                // Jika verifikasi disetujui, pastikan bila rolenya bukan non_anggota namun bukan jurusan PWK, otomatis sesuaikan ke non_anggota
                if ($new_status === 'verified' && $target_user['role'] !== 'non_anggota' && !is_jurusan_pwk($target_user['jurusan'])) {
                    $stmt_up_verif = $pdo->prepare("UPDATE users SET status_verifikasi = 'verified', role = 'non_anggota' WHERE id = ?");
                    $stmt_up_verif->execute([$id_verif]);
                    $pesan_sukses = "Pendaftaran akun <strong>" . htmlspecialchars($target_user['nama_lengkap']) . "</strong> berhasil disetujui! (Role disesuaikan menjadi <strong>Non-Anggota</strong> karena jurusan di luar PWK).";
                } else {
                    $stmt_up_verif = $pdo->prepare("UPDATE users SET status_verifikasi = ? WHERE id = ?");
                    $stmt_up_verif->execute([$new_status, $id_verif]);
                    if ($new_status === 'verified') {
                        $pesan_sukses = "Pendaftaran akun <strong>" . htmlspecialchars($target_user['nama_lengkap']) . "</strong> berhasil disetujui & diverifikasi!";
                    } else {
                        $pesan_sukses = "Pendaftaran akun <strong>" . htmlspecialchars($target_user['nama_lengkap']) . "</strong> telah ditolak.";
                    }
                }
            } else {
                $pesan_error = "User tidak ditemukan!";
            }
        } catch (PDOException $e) {
            $pesan_error = "Gagal memproses verifikasi: " . $e->getMessage();
        }
    }
}

// 2. TAMBAH USER BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_user') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'non_anggota');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $status_verifikasi = trim($_POST['status_verifikasi'] ?? 'verified');

    // Pengaturan Jurusan
    $jurusan_tipe = trim($_POST['jurusan_tipe'] ?? 'pwk');
    if ($jurusan_tipe === 'pwk') {
        $jurusan = 'Perencanaan Wilayah dan Kota';
    } else {
        $jurusan = trim($_POST['jurusan_custom'] ?? '');
        if (empty($jurusan)) {
            $jurusan = 'Lainnya';
        }
    }

    if (!in_array($status_verifikasi, ['verified', 'pending', 'rejected'])) {
        $status_verifikasi = 'verified';
    }

    if (empty($nama_lengkap) || empty($email) || empty($password) || empty($role)) {
        $pesan_error = "Harap lengkapi field wajib (Nama Lengkap, Email, Password, dan Role)!";
    } elseif ($role !== 'non_anggota' && !is_jurusan_pwk($jurusan)) {
        // Validasi ketat: Hanya jurusan PWK yang boleh memiliki role anggota, pubdok, atau sekretaris
        $pesan_error = "Role <strong>Anggota</strong>, <strong>Pubdok (Kominfo)</strong>, dan <strong>Sekretaris</strong> hanya diperuntukkan bagi mahasiswa jurusan <strong>Perencanaan Wilayah dan Kota (PWK)</strong>! Akun dengan jurusan di luar PWK hanya dapat menggunakan role <strong>Non-Anggota</strong>.";
    } else {
        // Cek duplikasi email
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt_check->execute([$email]);
        if ($stmt_check->fetch()) {
            $pesan_error = "Email sudah terdaftar, silakan gunakan email lain!";
        } else {
            $foto = 'default_pengguna.png';
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $foto = 'user_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    move_uploaded_file($_FILES['foto']['tmp_name'], $user_upload_dir . $foto);
                }
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt_insert = $pdo->prepare("INSERT INTO users (nama_lengkap, nim, email, password, role, jurusan, jabatan, no_hp, foto, status_verifikasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt_insert->execute([$nama_lengkap, $nim ?: 'default', $email, $password_hash, $role, $jurusan, $jabatan, $no_hp, $foto, $status_verifikasi]);
                $pesan_sukses = "User baru <strong>" . htmlspecialchars($nama_lengkap) . "</strong> berhasil ditambahkan!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal menambahkan user: " . $e->getMessage();
            }
        }
    }
}

// 3. EDIT USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_user') {
    $edit_id = intval($_POST['id'] ?? 0);
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'non_anggota');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $status_verifikasi = trim($_POST['status_verifikasi'] ?? 'verified');

    // Pengaturan Jurusan
    $jurusan_tipe = trim($_POST['jurusan_tipe'] ?? 'pwk');
    if ($jurusan_tipe === 'pwk') {
        $jurusan = 'Perencanaan Wilayah dan Kota';
    } else {
        $jurusan = trim($_POST['jurusan_custom'] ?? '');
        if (empty($jurusan)) {
            $jurusan = 'Lainnya';
        }
    }

    if (!in_array($status_verifikasi, ['verified', 'pending', 'rejected'])) {
        $status_verifikasi = 'verified';
    }

    if ($edit_id <= 0 || empty($nama_lengkap) || empty($email) || empty($role)) {
        $pesan_error = "Harap lengkapi semua field wajib!";
    } elseif ($role !== 'non_anggota' && !is_jurusan_pwk($jurusan)) {
        // Validasi ketat: Hanya jurusan PWK yang boleh memiliki role anggota, pubdok, atau sekretaris
        $pesan_error = "Role <strong>Anggota</strong>, <strong>Pubdok (Kominfo)</strong>, dan <strong>Sekretaris</strong> hanya diperuntukkan bagi mahasiswa jurusan <strong>Perencanaan Wilayah dan Kota (PWK)</strong>! Akun dengan jurusan di luar PWK hanya dapat menggunakan role <strong>Non-Anggota</strong>.";
    } else {
        // Cek duplikasi email pada user lain
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
        $stmt_check->execute([$email, $edit_id]);
        if ($stmt_check->fetch()) {
            $pesan_error = "Email sudah digunakan oleh akun lain!";
        } else {
            try {
                // Ambil data user lama
                $stmt_old = $pdo->prepare("SELECT foto, password FROM users WHERE id = ?");
                $stmt_old->execute([$edit_id]);
                $old_data = $stmt_old->fetch();
                $foto = $old_data['foto'] ?? 'default.png';

                // Handle update foto jika diunggah
                if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $new_foto = 'user_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        if (move_uploaded_file($_FILES['foto']['tmp_name'], $user_upload_dir . $new_foto)) {
                            if ($foto !== 'default.png' && $foto !== 'anggota.jpg' && file_exists($user_upload_dir . $foto)) {
                                @unlink($user_upload_dir . $foto);
                            }
                            $foto = $new_foto;
                        }
                    }
                }

                // Handle ganti password jika diisi
                if (!empty($password)) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt_up = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nim = ?, email = ?, password = ?, role = ?, jurusan = ?, jabatan = ?, no_hp = ?, foto = ?, status_verifikasi = ? WHERE id = ?");
                    $stmt_up->execute([$nama_lengkap, $nim, $email, $password_hash, $role, $jurusan, $jabatan, $no_hp, $foto, $status_verifikasi, $edit_id]);
                } else {
                    $stmt_up = $pdo->prepare("UPDATE users SET nama_lengkap = ?, nim = ?, email = ?, role = ?, jurusan = ?, jabatan = ?, no_hp = ?, foto = ?, status_verifikasi = ? WHERE id = ?");
                    $stmt_up->execute([$nama_lengkap, $nim, $email, $role, $jurusan, $jabatan, $no_hp, $foto, $status_verifikasi, $edit_id]);
                }

                $pesan_sukses = "Data akun <strong>" . htmlspecialchars($nama_lengkap) . "</strong> berhasil diperbarui!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal memperbarui user: " . $e->getMessage();
            }
        }
    }
}

// 4. HAPUS USER
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        // Cegah menghapus akun sendiri
        if ($id_del === $current_user_id) {
            $pesan_error = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
        } else {
            try {
                $stmt_f = $pdo->prepare("SELECT foto FROM users WHERE id = ?");
                $stmt_f->execute([$id_del]);
                $foto_del = $stmt_f->fetchColumn();

                if ($foto_del && $foto_del !== 'default.png' && $foto_del !== 'anggota.jpg' && file_exists($user_upload_dir . $foto_del)) {
                    @unlink($user_upload_dir . $foto_del);
                }

                $stmt_del = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt_del->execute([$id_del]);
                $pesan_sukses = "User berhasil dihapus!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal menghapus user: " . $e->getMessage();
            }
        }
    }
}

// Hitung total user yang menunggu verifikasi (pending)
$total_pending_verif = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status_verifikasi = 'pending'")->fetchColumn();

// Filter URL
$keyword = trim($_GET['keyword'] ?? '');
$filter_role = trim($_GET['role'] ?? '');
$filter_jurusan = trim($_GET['jurusan'] ?? '');
$filter_verifikasi = trim($_GET['status_verifikasi'] ?? '');

// Daftar role unik
$role_list = ['sekretaris', 'pubdok', 'anggota', 'non_anggota'];
$verifikasi_list = ['pending', 'verified', 'rejected'];

// Daftar jurusan unik dari database
$daftar_jurusan = $pdo->query("SELECT DISTINCT jurusan FROM users WHERE jurusan IS NOT NULL AND jurusan != '' ORDER BY jurusan ASC")->fetchAll(PDO::FETCH_COLUMN);

// Bangun query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama_lengkap LIKE ? OR nim LIKE ? OR email LIKE ? OR jabatan LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($filter_role) && in_array($filter_role, $role_list)) {
    $query .= " AND role = ?";
    $params[] = $filter_role;
}

if (!empty($filter_jurusan)) {
    $query .= " AND jurusan = ?";
    $params[] = $filter_jurusan;
}

if (!empty($filter_verifikasi) && in_array($filter_verifikasi, $verifikasi_list)) {
    $query .= " AND status_verifikasi = ?";
    $params[] = $filter_verifikasi;
}

$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$daftar_user = $stmt->fetchAll();

$current_page = 'data_user.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data User - Sekretaris HMPWK</title>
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

        <!-- Header Atas -->
        <header class="admin-top-header">
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Data User</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Data User</span>
            </div>
          </div>

          <div class="admin-profile-section">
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

        <!-- Banner Notifikasi Pendaftaran Pending Jika Ada -->
        <?php if ($total_pending_verif > 0 && $filter_verifikasi !== 'pending'): ?>
          <div class="admin-alert admin-alert-warning" style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e;">
            <div style="display: flex; align-items: center; gap: 10px;">
              <i class="fas fa-user-clock" style="font-size: 1.3rem; color: #d97706;"></i>
              <div>
                <strong>Perhatian:</strong> Terdapat <strong><?= $total_pending_verif ?> akun baru</strong> yang menunggu verifikasi pendaftaran!
              </div>
            </div>
            <a href="data_user.php?status_verifikasi=pending" class="surat-btn-tambah" style="padding: 6px 14px; font-size: 0.82rem; background: #d97706; text-decoration: none; border-radius: 6px;">
              <i class="fas fa-user-check"></i> Tinjau Akun Pending
            </a>
          </div>
        <?php endif; ?>

        <!-- Filter Row -->
        <div class="surat-filter-row">
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Nama / NIM / Email.." value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_role)): ?>
              <input type="hidden" name="role" value="<?= htmlspecialchars($filter_role) ?>">
            <?php endif; ?>
            <?php if (!empty($filter_jurusan)): ?>
              <input type="hidden" name="jurusan" value="<?= htmlspecialchars($filter_jurusan) ?>">
            <?php endif; ?>
            <?php if (!empty($filter_verifikasi)): ?>
              <input type="hidden" name="status_verifikasi" value="<?= htmlspecialchars($filter_verifikasi) ?>">
            <?php endif; ?>
          </form>

          <div class="surat-filter-right">
            <!-- Filter Status Verifikasi -->
            <div class="surat-select-wrap">
              <select onchange="applyUserFilters('status_verifikasi', this.value)" class="surat-select-pill">
                <option value="" <?= empty($filter_verifikasi) ? 'selected' : '' ?>>Semua Verifikasi</option>
                <option value="pending" <?= ($filter_verifikasi === 'pending') ? 'selected' : '' ?>>
                  Pending (<?= $total_pending_verif ?>)
                </option>
                <option value="verified" <?= ($filter_verifikasi === 'verified') ? 'selected' : '' ?>>Terverifikasi</option>
                <option value="rejected" <?= ($filter_verifikasi === 'rejected') ? 'selected' : '' ?>>Ditolak</option>
              </select>
              <i class="fas fa-chevron-down"></i>
            </div>

            <!-- Filter Role -->
            <div class="surat-select-wrap">
              <select onchange="applyUserFilters('role', this.value)" class="surat-select-pill">
                <option value="" <?= empty($filter_role) ? 'selected' : '' ?>>Semua Role</option>
                <option value="sekretaris" <?= ($filter_role === 'sekretaris') ? 'selected' : '' ?>>Sekretaris</option>
                <option value="pubdok" <?= ($filter_role === 'pubdok') ? 'selected' : '' ?>>Pubdok</option>
                <option value="anggota" <?= ($filter_role === 'anggota') ? 'selected' : '' ?>>Anggota</option>
                <option value="non_anggota" <?= ($filter_role === 'non_anggota') ? 'selected' : '' ?>>Non-Anggota</option>
              </select>
              <i class="fas fa-chevron-down"></i>
            </div>

            <!-- Filter Jurusan -->
            <div class="surat-select-wrap">
              <select onchange="applyUserFilters('jurusan', this.value)" class="surat-select-pill">
                <option value="" <?= empty($filter_jurusan) ? 'selected' : '' ?>>Semua Jurusan</option>
                <?php foreach ($daftar_jurusan as $jrs): ?>
                  <option value="<?= htmlspecialchars($jrs) ?>" <?= ($filter_jurusan === $jrs) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($jrs) ?>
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
            <button type="button" class="surat-btn-tambah" onclick="openModalTambahUser()">
              <i class="fas fa-user-plus"></i> Tambah User
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($daftar_user) ?> Pengguna
            </span>
          </div>

          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 45px; text-align: center;">No</th>
                  <th style="width: 55px; text-align: center;">Foto</th>
                  <th>Nama & Info</th>
                  <th>NIM</th>
                  <th>Jurusan</th>
                  <th style="text-align: center;">Role</th>
                  <th style="text-align: center;">Status Verifikasi</th>
                  <th style="text-align: center; width: 130px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($daftar_user)): ?>
                  <?php $no = 1; foreach ($daftar_user as $row): 
                    $user_foto = '../../assets/image/default_pengguna.png';
                    if (!empty($row['foto']) && file_exists($user_upload_dir . $row['foto'])) {
                        $user_foto = '../../assets/image/user/' . $row['foto'];
                    } elseif (!empty($row['foto']) && file_exists(__DIR__ . '/../../assets/image/anggota/' . $row['foto'])) {
                        $user_foto = '../../assets/image/anggota/' . $row['foto'];
                    } elseif (!empty($row['foto']) && file_exists(__DIR__ . '/../../assets/image/' . $row['foto'])) {
                        $user_foto = '../../assets/image/' . $row['foto'];
                    }

                    $role_label = str_replace('_', ' ', $row['role']);
                    $st_verif = $row['status_verifikasi'] ?? 'verified';
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($user_foto) ?>" alt="<?= htmlspecialchars($row['nama_lengkap']) ?>" class="anggota-avatar-thumb">
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama_lengkap']) ?></strong>
                        <div style="font-size: 0.78rem; color: #64748b;">
                          <i class="fas fa-envelope"></i> <?= htmlspecialchars($row['email']) ?>
                        </div>
                        <?php if (!empty($row['no_hp'])): ?>
                          <div style="font-size: 0.75rem; color: #10b981;">
                            <i class="fab fa-whatsapp"></i> <?= htmlspecialchars($row['no_hp']) ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?= (!empty($row['nim']) && $row['nim'] !== 'default') ? htmlspecialchars($row['nim']) : '<span style="color:#94a3b8;">-</span>' ?>
                      </td>
                      <td><?= htmlspecialchars($row['jurusan'] ?? '-') ?></td>
                      <td style="text-align: center;">
                        <span class="badge-role role-<?= htmlspecialchars($row['role']) ?>">
                          <?= htmlspecialchars($role_label) ?>
                        </span>
                      </td>
                      <td style="text-align: center;">
                        <?php if ($st_verif === 'pending'): ?>
                          <span class="badge-verifikasi verif-pending"><i class="fas fa-clock"></i> Pending</span>
                        <?php elseif ($st_verif === 'rejected'): ?>
                          <span class="badge-verifikasi verif-rejected"><i class="fas fa-times-circle"></i> Ditolak</span>
                        <?php else: ?>
                          <span class="badge-verifikasi verif-verified"><i class="fas fa-check-circle"></i> Terverifikasi</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center; gap: 4px;">
                          <!-- Tombol Cepat Setujui & Tolak untuk Akun Pending -->
                          <?php if ($st_verif === 'pending'): ?>
                            <a href="data_user.php?action=verifikasi&id=<?= $row['id'] ?>" class="btn-action-icon" style="color: #059669; border-color: #a7f3d0; background: #ecfdf5;" title="Setujui / Verifikasi Akun" onclick="return confirm('Apakah Anda yakin ingin menyetujui pendaftaran akun <?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>?');">
                              <i class="fas fa-check"></i>
                            </a>
                            <a href="data_user.php?action=tolak&id=<?= $row['id'] ?>" class="btn-action-icon" style="color: #dc2626; border-color: #fecaca; background: #fef2f2;" title="Tolak Pendaftaran" onclick="return confirm('Apakah Anda yakin ingin menolak pendaftaran akun <?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>?');">
                              <i class="fas fa-times"></i>
                            </a>
                          <?php endif; ?>

                          <!-- Tombol Edit Data -->
                          <button type="button" class="btn-action-icon" title="Edit Akun User" onclick='openModalEditUser(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus (Nonaktif untuk akun sendiri) -->
                          <?php if ($row['id'] !== $current_user_id): ?>
                            <a href="data_user.php?action=hapus&id=<?= $row['id'] ?>" class="btn-action-icon" title="Hapus User" onclick="return confirm('Apakah Anda yakin ingin menghapus akun <?= htmlspecialchars(addslashes($row['nama_lengkap'])) ?>?');">
                              <i class="fas fa-trash-alt"></i>
                            </a>
                          <?php else: ?>
                            <button type="button" class="btn-action-icon" style="opacity: 0.4; cursor: not-allowed;" title="Akun Anda Sendiri" disabled>
                              <i class="fas fa-trash-alt"></i>
                            </button>
                          <?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="8" style="text-align: center; font-weight: bold; font-size: 1.1rem; padding: 50px 0;">
                      Belum ada data user yang sesuai dengan filter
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

  <!-- Modal Tambah User -->
  <div class="admin-modal-overlay" id="modalTambahUser">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah User Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambahUser()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_user">

        <div class="admin-form-group">
          <label for="tb_nama">Nama Lengkap <span style="color:red;">*</span></label>
          <input type="text" name="nama_lengkap" id="tb_nama" class="admin-form-control" placeholder="Contoh: Ramadani" required>
        </div>

        <div class="admin-form-group">
          <label for="tb_nim">NIM (Nomor Induk Mahasiswa)</label>
          <input type="text" name="nim" id="tb_nim" class="admin-form-control" placeholder="Contoh: 1102422045">
        </div>

        <div class="admin-form-group">
          <label for="tb_email">Email <span style="color:red;">*</span></label>
          <input type="email" name="email" id="tb_email" class="admin-form-control" placeholder="user@gmail.com" required>
        </div>

        <div class="admin-form-group">
          <label for="tb_password">Password <span style="color:red;">*</span></label>
          <input type="password" name="password" id="tb_password" class="admin-form-control" placeholder="Minimal 6 karakter" required>
        </div>

        <!-- Pilihan Kategori Jurusan -->
        <div class="admin-form-group">
          <label for="tb_jurusan_tipe">Kategori Jurusan / Asal <span style="color:red;">*</span></label>
          <select name="jurusan_tipe" id="tb_jurusan_tipe" class="admin-form-control" onchange="handleTambahJurusanChange()" required>
            <option value="pwk" selected>Perencanaan Wilayah dan Kota (PWK)</option>
            <option value="lainnya">Lainnya (Jurusan Lain / Sekolah / Institusi Luar)</option>
          </select>
        </div>

        <div class="admin-form-group" id="tb_jurusan_custom_wrap" style="display: none;">
          <label for="tb_jurusan_custom">Nama Jurusan / Asal Sekolah / Institusi <span style="color:red;">*</span></label>
          <input type="text" name="jurusan_custom" id="tb_jurusan_custom" class="admin-form-control" placeholder="Contoh: Teknik Sipil / SMA Negeri 1 Pangkalpinang">
        </div>

        <div class="admin-form-group">
          <label for="tb_role">Role Pengguna <span style="color:red;">*</span></label>
          <select name="role" id="tb_role" class="admin-form-control" required>
            <option value="non_anggota" selected>Non-Anggota (User Umum)</option>
            <option value="anggota" id="tb_opt_anggota">Anggota</option>
            <option value="pubdok" id="tb_opt_pubdok">Pubdok (Admin Konten)</option>
            <option value="sekretaris" id="tb_opt_sekretaris">Sekretaris (Superadmin)</option>
          </select>
          <small id="tb_pwk_warning" style="display: none; color: #b45309; font-size: 0.78rem; margin-top: 4px;">
            <i class="fas fa-info-circle"></i> Role <strong>Anggota</strong>, <strong>Pubdok (Kominfo)</strong>, dan <strong>Sekretaris</strong> hanya berlaku untuk mahasiswa PWK. Pendaftar di luar PWK otomatis hanya dapat memilih role Non-Anggota.
          </small>
        </div>

        <div class="admin-form-group">
          <label for="tb_status_verifikasi">Status Verifikasi <span style="color:red;">*</span></label>
          <select name="status_verifikasi" id="tb_status_verifikasi" class="admin-form-control" required>
            <option value="verified" selected>Terverifikasi (Dapat Langsung Login)</option>
            <option value="pending">Menunggu Verifikasi (Pending)</option>
            <option value="rejected">Ditolak</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="tb_jabatan">Jabatan Organisasi (Jika Anggota/Pengurus)</label>
          <input type="text" name="jabatan" id="tb_jabatan" class="admin-form-control" placeholder="Contoh: Anggota Divisi Kominfo">
        </div>

        <div class="admin-form-group">
          <label for="tb_nohp">Nomor WhatsApp / HP</label>
          <input type="text" name="no_hp" id="tb_nohp" class="admin-form-control" placeholder="Contoh: 08123456789">
        </div>

        <div class="admin-form-group">
          <label for="tb_foto">Foto Profil (Opsional)</label>
          <input type="file" name="foto" id="tb_foto" class="admin-form-control" accept="image/*">
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambahUser()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan User</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit User -->
  <div class="admin-modal-overlay" id="modalEditUser">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Data User</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEditUser()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_user">
        <input type="hidden" name="id" id="edit_user_id">

        <div class="admin-form-group">
          <label for="edit_nama">Nama Lengkap <span style="color:red;">*</span></label>
          <input type="text" name="nama_lengkap" id="edit_nama" class="admin-form-control" required>
        </div>

        <div class="admin-form-group">
          <label for="edit_nim">NIM</label>
          <input type="text" name="nim" id="edit_nim" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_email">Email <span style="color:red;">*</span></label>
          <input type="email" name="email" id="edit_email" class="admin-form-control" required>
        </div>

        <div class="admin-form-group">
          <label for="edit_password">Password Baru (Kosongkan jika tidak diubah)</label>
          <input type="password" name="password" id="edit_password" class="admin-form-control" placeholder="Biarkan kosong untuk mempertahankan password">
        </div>

        <!-- Pilihan Kategori Jurusan -->
        <div class="admin-form-group">
          <label for="edit_jurusan_tipe">Kategori Jurusan / Asal <span style="color:red;">*</span></label>
          <select name="jurusan_tipe" id="edit_jurusan_tipe" class="admin-form-control" onchange="handleEditJurusanChange()" required>
            <option value="pwk">Perencanaan Wilayah dan Kota (PWK)</option>
            <option value="lainnya">Lainnya (Jurusan Lain / Sekolah / Institusi Luar)</option>
          </select>
        </div>

        <div class="admin-form-group" id="edit_jurusan_custom_wrap" style="display: none;">
          <label for="edit_jurusan_custom">Nama Jurusan / Asal Sekolah / Institusi <span style="color:red;">*</span></label>
          <input type="text" name="jurusan_custom" id="edit_jurusan_custom" class="admin-form-control" placeholder="Contoh: Teknik Sipil / SMA Muhammadiyah / Umum">
        </div>

        <div class="admin-form-group">
          <label for="edit_role">Role Pengguna <span style="color:red;">*</span></label>
          <select name="role" id="edit_role" class="admin-form-control" required>
            <option value="non_anggota">Non-Anggota (User Umum)</option>
            <option value="anggota" id="edit_opt_anggota">Anggota</option>
            <option value="pubdok" id="edit_opt_pubdok">Pubdok (Admin Konten)</option>
            <option value="sekretaris" id="edit_opt_sekretaris">Sekretaris (Superadmin)</option>
          </select>
          <small id="edit_pwk_warning" style="display: none; color: #b45309; font-size: 0.78rem; margin-top: 4px;">
            <i class="fas fa-info-circle"></i> Role <strong>Anggota</strong>, <strong>Pubdok (Kominfo)</strong>, dan <strong>Sekretaris</strong> hanya berlaku untuk mahasiswa jurusan PWK. Akun dengan jurusan selain PWK tidak dapat dijadikan pengurus/anggota.
          </small>
        </div>

        <div class="admin-form-group">
          <label for="edit_status_verifikasi">Status Verifikasi <span style="color:red;">*</span></label>
          <select name="status_verifikasi" id="edit_status_verifikasi" class="admin-form-control" required>
            <option value="verified">Terverifikasi (Dapat Login)</option>
            <option value="pending">Menunggu Verifikasi (Pending)</option>
            <option value="rejected">Ditolak</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="edit_jabatan">Jabatan Organisasi</label>
          <input type="text" name="jabatan" id="edit_jabatan" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_nohp">Nomor WhatsApp / HP</label>
          <input type="text" name="no_hp" id="edit_nohp" class="admin-form-control">
        </div>

        <div class="admin-form-group">
          <label for="edit_foto">Ganti Foto (Kosongkan jika tidak diubah)</label>
          <input type="file" name="foto" id="edit_foto" class="admin-form-control" accept="image/*">
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalEditUser()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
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

    function isPwkJurusan(jurusan) {
      if (!jurusan) return false;
      const j = jurusan.trim().toLowerCase();
      return j === 'perencanaan wilayah dan kota' || j === 'pwk' || j.indexOf('perencanaan wilayah') !== -1;
    }

    function handleTambahJurusanChange() {
      const tipe = document.getElementById('tb_jurusan_tipe').value;
      const wrap = document.getElementById('tb_jurusan_custom_wrap');
      const customInput = document.getElementById('tb_jurusan_custom');
      const optAnggota = document.getElementById('tb_opt_anggota');
      const optPubdok = document.getElementById('tb_opt_pubdok');
      const optSekretaris = document.getElementById('tb_opt_sekretaris');
      const warning = document.getElementById('tb_pwk_warning');
      const roleSelect = document.getElementById('tb_role');

      if (tipe === 'pwk') {
        wrap.style.display = 'none';
        customInput.required = false;
        if (optAnggota) optAnggota.disabled = false;
        if (optPubdok) optPubdok.disabled = false;
        if (optSekretaris) optSekretaris.disabled = false;
        warning.style.display = 'none';
      } else {
        wrap.style.display = 'block';
        customInput.required = true;
        if (optAnggota) optAnggota.disabled = true;
        if (optPubdok) optPubdok.disabled = true;
        if (optSekretaris) optSekretaris.disabled = true;
        warning.style.display = 'block';
        if (roleSelect.value !== 'non_anggota') {
          roleSelect.value = 'non_anggota';
        }
      }
    }

    function handleEditJurusanChange() {
      const tipe = document.getElementById('edit_jurusan_tipe').value;
      const wrap = document.getElementById('edit_jurusan_custom_wrap');
      const customInput = document.getElementById('edit_jurusan_custom');
      const optAnggota = document.getElementById('edit_opt_anggota');
      const optPubdok = document.getElementById('edit_opt_pubdok');
      const optSekretaris = document.getElementById('edit_opt_sekretaris');
      const warning = document.getElementById('edit_pwk_warning');
      const roleSelect = document.getElementById('edit_role');

      if (tipe === 'pwk') {
        wrap.style.display = 'none';
        customInput.required = false;
        if (optAnggota) optAnggota.disabled = false;
        if (optPubdok) optPubdok.disabled = false;
        if (optSekretaris) optSekretaris.disabled = false;
        warning.style.display = 'none';
      } else {
        wrap.style.display = 'block';
        customInput.required = true;
        if (optAnggota) optAnggota.disabled = true;
        if (optPubdok) optPubdok.disabled = true;
        if (optSekretaris) optSekretaris.disabled = true;
        warning.style.display = 'block';
        if (roleSelect.value !== 'non_anggota') {
          roleSelect.value = 'non_anggota';
        }
      }
    }

    function applyUserFilters(type, value) {
      const url = new URL(window.location.href);
      if (value) {
        url.searchParams.set(type, value);
      } else {
        url.searchParams.delete(type);
      }
      window.location.href = url.toString();
    }

    function openModalTambahUser() {
      document.getElementById('tb_jurusan_tipe').value = 'pwk';
      handleTambahJurusanChange();
      document.getElementById('modalTambahUser').classList.add('active');
    }

    function closeModalTambahUser() {
      document.getElementById('modalTambahUser').classList.remove('active');
    }

    function openModalEditUser(row) {
      document.getElementById('edit_user_id').value = row.id;
      document.getElementById('edit_nama').value = row.nama_lengkap || '';
      document.getElementById('edit_nim').value = (row.nim && row.nim !== 'default') ? row.nim : '';
      document.getElementById('edit_email').value = row.email || '';
      document.getElementById('edit_password').value = '';
      document.getElementById('edit_jabatan').value = row.jabatan || '';
      document.getElementById('edit_nohp').value = row.no_hp || '';
      document.getElementById('edit_status_verifikasi').value = row.status_verifikasi || 'verified';

      const isPwk = isPwkJurusan(row.jurusan);
      if (isPwk) {
        document.getElementById('edit_jurusan_tipe').value = 'pwk';
        document.getElementById('edit_jurusan_custom').value = '';
      } else {
        document.getElementById('edit_jurusan_tipe').value = 'lainnya';
        document.getElementById('edit_jurusan_custom').value = row.jurusan || '';
      }
      handleEditJurusanChange();

      // Atur role setelah handleEditJurusanChange()
      if (!isPwk && row.role !== 'non_anggota') {
        document.getElementById('edit_role').value = 'non_anggota';
      } else {
        document.getElementById('edit_role').value = row.role || 'non_anggota';
      }

      document.getElementById('modalEditUser').classList.add('active');
    }

    function closeModalEditUser() {
      document.getElementById('modalEditUser').classList.remove('active');
    }

    // Validasi form submission client-side
    const formTambah = document.querySelector('#modalTambahUser form');
    if (formTambah) {
      formTambah.addEventListener('submit', function(e) {
        const tipe = document.getElementById('tb_jurusan_tipe').value;
        const role = document.getElementById('tb_role').value;
        if (tipe !== 'pwk' && role !== 'non_anggota') {
          e.preventDefault();
          alert('Role Anggota, Pubdok (Kominfo), dan Sekretaris hanya diperuntukkan bagi mahasiswa jurusan PWK!');
          document.getElementById('tb_role').value = 'non_anggota';
        }
      });
    }

    const formEdit = document.querySelector('#modalEditUser form');
    if (formEdit) {
      formEdit.addEventListener('submit', function(e) {
        const tipe = document.getElementById('edit_jurusan_tipe').value;
        const role = document.getElementById('edit_role').value;
        if (tipe !== 'pwk' && role !== 'non_anggota') {
          e.preventDefault();
          alert('Role Anggota, Pubdok (Kominfo), dan Sekretaris hanya diperuntukkan bagi mahasiswa jurusan PWK!');
          document.getElementById('edit_role').value = 'non_anggota';
        }
      });
    }

    window.addEventListener('click', function(e) {
      if (e.target.classList.contains('admin-modal-overlay')) {
        e.target.classList.remove('active');
      }
    });
  </script>
</body>
</html>
