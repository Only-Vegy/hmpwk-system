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

$dir_gambar = __DIR__ . '/../../assets/image/events/';
if (!is_dir($dir_gambar)) {
    mkdir($dir_gambar, 0777, true);
}
$daftar_jenis = ['Seminar', 'Lomba'];

// Cek apakah poster masih dipakai event lain
if (!function_exists('poster_dipakai_lain')) {
    function poster_dipakai_lain($pdo, $file, $id) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM events WHERE gambar = ? AND id_event <> ?");
        $st->execute([$file, $id]);
        return $st->fetchColumn() > 0;
    }
}

// PROSES POST: Tambah Event
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_event') {
    $nama       = trim($_POST['nama_event'] ?? '');
    $jenis      = trim($_POST['jenis_event'] ?? '');
    $waktu      = trim($_POST['waktu'] ?? '');
    $kuota      = max(0, (int)($_POST['kuota'] ?? 0));
    $biaya      = max(0, (int)($_POST['biaya'] ?? 0));
    $deskripsi  = trim($_POST['deskripsi'] ?? '');
    $link_guide = trim($_POST['link_guide'] ?? '');
    $link_gc    = trim($_POST['link_gc'] ?? '');
    $today_str  = date('Y-m-d');

    if (empty($nama) || empty($deskripsi) || empty($waktu) || empty($link_gc)) {
        $pesan_error = "Harap lengkapi semua kolom wajib (Nama Event, Tanggal, Deskripsi dan Link Grub WhatsApp)!";
    } elseif ($waktu < $today_str) {
        $pesan_error = "Tanggal pelaksanaan tidak boleh sebelum hari ini (sudah lewat)!";
    } elseif (!in_array($jenis, $daftar_jenis, true)) {
        $pesan_error = "Jenis event tidak valid.";
    } else {
        $gambar = '';
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                $gambar = 'event_' . time() . '_' . rand(100, 999) . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $gambar);
            }
        }

        if (empty($gambar)) {
            $pesan_error = "Poster event wajib diunggah!";
        } else {
            try {
                $pendaftaran_dibuka = 1;
                $stmt = $pdo->prepare("INSERT INTO events (nama_event, jenis_event, deskripsi, waktu, gambar, kuota, biaya, link_guide, link_gc, pendaftaran_dibuka) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nama, $jenis, $deskripsi, $waktu, $gambar, $kuota, $biaya, $link_guide, $link_gc, $pendaftaran_dibuka]);
                $pesan_sukses = "Event <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan!";
            } catch (PDOException $e) {
                $pesan_error = "Gagal menambahkan event: " . $e->getMessage();
            }
        }
    }
}

// PROSES POST: Edit Event
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_event') {
    $id_event           = intval($_POST['id_event'] ?? 0);
    $nama               = trim($_POST['nama_event'] ?? '');
    $jenis              = trim($_POST['jenis_event'] ?? '');
    $waktu              = trim($_POST['waktu'] ?? '');
    $kuota              = max(0, (int)($_POST['kuota'] ?? 0));
    $biaya              = max(0, (int)($_POST['biaya'] ?? 0));
    $deskripsi          = trim($_POST['deskripsi'] ?? '');
    $link_guide         = trim($_POST['link_guide'] ?? '');
    $link_gc            = trim($_POST['link_gc'] ?? '');
    $pendaftaran_dibuka = isset($_POST['pendaftaran_dibuka']) ? (int)$_POST['pendaftaran_dibuka'] : 1;
    $today_str          = date('Y-m-d');

    if ($id_event <= 0 || empty($nama) || empty($deskripsi) || empty($waktu) || empty($link_gc)) {
        $pesan_error = "Harap lengkapi seluruh formulir edit event!";
    } elseif ($waktu < $today_str) {
        $pesan_error = "Tanggal pelaksanaan tidak boleh sebelum hari ini (sudah lewat)!";
    } elseif (!in_array($jenis, $daftar_jenis, true)) {
        $pesan_error = "Jenis event tidak valid.";
    } else {
        try {
            $stmt_old = $pdo->prepare("SELECT gambar FROM events WHERE id_event = ?");
            $stmt_old->execute([$id_event]);
            $gambar = $stmt_old->fetchColumn() ?: '';

            if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'jfif'])) {
                    $new_gambar = 'event_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $dir_gambar . $new_gambar)) {
                        if ($gambar && !poster_dipakai_lain($pdo, $gambar, $id_event) && file_exists($dir_gambar . $gambar)) {
                            @unlink($dir_gambar . $gambar);
                        }
                        $gambar = $new_gambar;
                    }
                }
            }

            $stmt_up = $pdo->prepare("UPDATE events SET nama_event = ?, jenis_event = ?, deskripsi = ?, waktu = ?, gambar = ?, kuota = ?, biaya = ?, link_guide = ?, link_gc = ?, pendaftaran_dibuka = ? WHERE id_event = ?");
            $stmt_up->execute([$nama, $jenis, $deskripsi, $waktu, $gambar, $kuota, $biaya, $link_guide, $link_gc, $pendaftaran_dibuka, $id_event]);
            $pesan_sukses = "Event <strong>" . htmlspecialchars($nama) . "</strong> berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui data event: " . $e->getMessage();
        }
    }
}

// PROSES GET: Toggle Tutup / Buka Pendaftaran Event
if (isset($_GET['action']) && $_GET['action'] === 'toggle_pendaftaran') {
    $id_toggle = intval($_GET['id'] ?? 0);
    if ($id_toggle > 0) {
        try {
            $st = $pdo->prepare("SELECT nama_event, waktu, pendaftaran_dibuka FROM events WHERE id_event = ?");
            $st->execute([$id_toggle]);
            $ev = $st->fetch();

            if ($ev) {
                $tgl_ev = substr((string)$ev['waktu'], 0, 10);
                if ($tgl_ev < date('Y-m-d')) {
                    $pesan_error = "Tidak dapat mengubah status pendaftaran karena tanggal pelaksanaan event <strong>" . htmlspecialchars($ev['nama_event']) . "</strong> sudah lewat!";
                } else {
                    $current_val = (isset($ev['pendaftaran_dibuka']) && (int)$ev['pendaftaran_dibuka'] === 0) ? 0 : 1;
                    $new_val = ($current_val === 1) ? 0 : 1;
                    $st_up = $pdo->prepare("UPDATE events SET pendaftaran_dibuka = ? WHERE id_event = ?");
                    $st_up->execute([$new_val, $id_toggle]);

                    if ($new_val === 1) {
                        $pesan_sukses = "Pendaftaran untuk event <strong>" . htmlspecialchars($ev['nama_event']) . "</strong> berhasil <strong>DIBUKA</strong>!";
                    } else {
                        $pesan_sukses = "Pendaftaran untuk event <strong>" . htmlspecialchars($ev['nama_event']) . "</strong> berhasil <strong>DITUTUP</strong>!";
                    }
                }
            } else {
                $pesan_error = "Event tidak ditemukan!";
            }
        } catch (PDOException $e) {
            $pesan_error = "Gagal mengubah status pendaftaran: " . $e->getMessage();
        }
    }
}

// PROSES GET: Hapus Event
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del_pic = $pdo->prepare("SELECT gambar FROM events WHERE id_event = ?");
            $stmt_del_pic->execute([$id_del]);
            $pic_del = $stmt_del_pic->fetchColumn();

            if ($pic_del && !poster_dipakai_lain($pdo, $pic_del, $id_del) && file_exists($dir_gambar . $pic_del)) {
                @unlink($dir_gambar . $pic_del);
            }

            $stmt_del = $pdo->prepare("DELETE FROM events WHERE id_event = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Event berhasil dihapus!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus event: " . $e->getMessage();
        }
    }
}

// Ambil daftar filter
$keyword = trim($_GET['keyword'] ?? '');
$filter_jenis = trim($_GET['jenis'] ?? '');

// Filter Query
$query = "SELECT e.*, (SELECT COUNT(*) FROM pendaftaran_event p WHERE p.event_id = e.id_event) AS jml_pendaftar FROM events e WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (e.nama_event LIKE ? OR e.deskripsi LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
}

if (!empty($filter_jenis) && in_array($filter_jenis, $daftar_jenis, true)) {
    $query .= " AND e.jenis_event = ?";
    $params[] = $filter_jenis;
}

$query .= " ORDER BY e.waktu DESC, e.id_event DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$event_list = $stmt->fetchAll();
$hari_ini = date('Y-m-d');

$current_page = 'kelola_event.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Event - Kominfo HMPWK</title>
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
            <h1 class="admin-heading">Event</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Event</span>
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
          <!-- Search Bar: Cari Nama Event / Deskripsi -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Event.." value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_jenis)): ?>
              <input type="hidden" name="jenis" value="<?= htmlspecialchars($filter_jenis) ?>">
            <?php endif; ?>
          </form>

          <!-- Dropdown Filter Jenis & Tombol Cari -->
          <div class="surat-filter-right">
            <div class="surat-select-wrap">
              <select onchange="applyFilters('jenis', this.value)" class="surat-select-pill">
                <option value="" <?= empty($filter_jenis) ? 'selected' : '' ?>>Semua Jenis Event</option>
                <?php foreach ($daftar_jenis as $j): ?>
                  <option value="<?= htmlspecialchars($j) ?>" <?= ($filter_jenis === $j) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($j) ?>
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

        <!-- Wadah Card Abu-abu Dalam Sesuai Modul Sekretaris -->
        <div class="surat-admin-card-inner">
          
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 10px;">
            <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
              <i class="fas fa-plus"></i> Tambah Event
            </button>

            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($event_list) ?> Event
            </span>
          </div>

          <!-- Tabel Data Event -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th style="width: 70px; text-align: center;">Poster</th>
                  <th>Nama Event</th>
                  <th style="text-align: center;">Jenis</th>
                  <th>Pelaksanaan</th>
                  <th style="text-align: center;">Kuota</th>
                  <th>Biaya</th>
                  <th style="text-align: center;">Status</th>
                  <th style="text-align: center; width: 110px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($event_list)): ?>
                  <?php $no = 1; foreach ($event_list as $row): 
                    $poster_src = '../../assets/image/logo_hmpwk.jpg';
                    if (!empty($row['gambar']) && file_exists($dir_gambar . $row['gambar'])) {
                        $poster_src = '../../assets/image/events/' . $row['gambar'];
                    }
                    $tgl = substr((string)$row['waktu'], 0, 10);
                    $is_upcoming = ($tgl >= $hari_ini);
                    $jml = (int)$row['jml_pendaftar'];
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td style="text-align: center;">
                        <img src="<?= htmlspecialchars($poster_src) ?>" alt="<?= htmlspecialchars($row['nama_event']) ?>" style="width: 50px; height: 65px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama_event']) ?></strong>
                        <div style="font-size: 0.78rem; color: #64748b; margin-top: 3px;">
                          <i class="fas fa-users"></i> <?= $jml ?> pendaftar
                        </div>
                      </td>
                      <td style="text-align: center;">
                        <span class="badge-dept"><?= htmlspecialchars($row['jenis_event']) ?></span>
                      </td>
                      <td style="white-space: nowrap;">
                        <?= date('d-M-Y', strtotime($row['waktu'])) ?>
                      </td>
                      <td style="text-align: center; font-weight: 600;">
                        <?= (int)$row['kuota'] ?>
                      </td>
                      <td>
                        <?php if ((int)$row['biaya'] > 0): ?>
                          <span style="font-weight: 600; color: #b91c1c;">Rp <?= number_format((int)$row['biaya'], 0, ',', '.') ?></span>
                        <?php else: ?>
                          <span class="badge-role role-pubdok" style="font-size: 0.75rem;">Gratis</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align: center;">
                        <?php if (!$is_upcoming): ?>
                          <span class="admin-pill-badge" style="background-color: #64748b; color: #fff; border: 1px solid #475569;" title="Event Selesai - Pendaftaran Otomatis Ditutup">
                            <i class="fas fa-calendar-times"></i> Selesai (Tutup)
                          </span>
                        <?php elseif ((int)($row['pendaftaran_dibuka'] ?? 1) === 1): ?>
                          <span class="admin-pill-badge status-diterima" title="Pendaftaran Masih Dibuka">
                            <i class="fas fa-check-circle"></i> Buka
                          </span>
                        <?php else: ?>
                          <span class="admin-pill-badge status-ditolak" title="Pendaftaran Ditutup Manual">
                            <i class="fas fa-lock"></i> Ditutup
                          </span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center; gap: 6px;">
                          <!-- Tombol Tutup / Buka Pendaftaran -->
                          <?php if (!$is_upcoming): ?>
                            <span class="btn-action-icon" style="color: #94a3b8; cursor: not-allowed; opacity: 0.6;" title="Event sudah lewat (pendaftaran otomatis ditutup)">
                              <i class="fas fa-lock"></i>
                            </span>
                          <?php elseif ((int)($row['pendaftaran_dibuka'] ?? 1) === 1): ?>
                            <a href="kelola_event.php?action=toggle_pendaftaran&id=<?= $row['id_event'] ?>" class="btn-action-icon" style="color: #dc2626;" title="Tutup Pendaftaran" onclick="return confirm('Tutup pendaftaran untuk event <?= htmlspecialchars(addslashes($row['nama_event'])) ?>? Pengguna tidak akan bisa mendaftar lagi.');">
                              <i class="fas fa-lock"></i>
                            </a>
                          <?php else: ?>
                            <a href="kelola_event.php?action=toggle_pendaftaran&id=<?= $row['id_event'] ?>" class="btn-action-icon" style="color: #16a34a;" title="Buka Kembali Pendaftaran" onclick="return confirm('Buka kembali pendaftaran untuk event <?= htmlspecialchars(addslashes($row['nama_event'])) ?>?');">
                              <i class="fas fa-lock-open"></i>
                            </a>
                          <?php endif; ?>

                          <!-- Tombol Edit Data -->
                          <button type="button" class="btn-action-icon" title="Edit Event" onclick='openModalEdit(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus -->
                          <a href="kelola_event.php?action=hapus&id=<?= $row['id_event'] ?>" class="btn-action-icon" title="Hapus Event" onclick="return confirm('Apakah Anda yakin ingin menghapus event <?= htmlspecialchars(addslashes($row['nama_event'])) ?>? Data pendaftaran yang terhubung juga akan dihapus.');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="9" style="text-align: center; font-weight: bold; font-size: 1rem; color: #64748b; padding: 40px 0;">
                      Belum ada data event yang sesuai dengan filter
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

  <!-- Modal Tambah Event -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Event Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_event">

        <div class="admin-form-group">
          <label for="tb_nama">Nama Event <span style="color:red;">*</span></label>
          <input type="text" name="nama_event" id="tb_nama" class="admin-form-control" placeholder="Contoh: Seminar Nasional Tata Ruang">
        </div>

        <div class="admin-form-group">
          <label for="tb_jenis">Jenis Event <span style="color:red;">*</span></label>
          <select name="jenis_event" id="tb_jenis" class="admin-form-control">
            <?php foreach ($daftar_jenis as $j): ?>
              <option value="<?= htmlspecialchars($j) ?>"><?= htmlspecialchars($j) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="tb_waktu">Tanggal Pelaksanaan <span style="color:red;">*</span></label>
          <input type="date" name="waktu" id="tb_waktu" class="admin-form-control" min="<?= date('Y-m-d') ?>">
          <small style="color: #64748b; font-size: 0.8rem;">Tanggal tidak boleh sebelum hari ini (tidak boleh tanggal lewat).</small>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
          <div class="admin-form-group">
            <label for="tb_kuota">Kuota Peserta <span style="color:red;">*</span></label>
            <input type="number" name="kuota" id="tb_kuota" class="admin-form-control" min="0" placeholder="0">
          </div>

          <div class="admin-form-group">
            <label for="tb_biaya">Biaya Pendaftaran (Rp) <span style="color:red;">*</span></label>
            <input type="number" name="biaya" id="tb_biaya" class="admin-form-control" min="0" placeholder="0 (Gratis)">
          </div>
        </div>

        <div class="admin-form-group">
          <label for="tb_deskripsi">Deskripsi Event <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="tb_deskripsi" class="admin-form-control" rows="4" placeholder="Jelaskan mengenai event ini..."></textarea>
        </div>

        <div class="admin-form-group">
          <label for="tb_guide">Link Guidebook (Opsional)</label>
          <input type="url" name="link_guide" id="tb_guide" class="admin-form-control" placeholder="https://...">
        </div>

        <div class="admin-form-group">
          <label for="tb_gc">Link Group Chat <span style="color:red;">*</span></label>
          <input type="url" name="link_gc" id="tb_gc" class="admin-form-control" placeholder="https://chat.whatsapp.com/...">
        </div>

        <div class="admin-form-group">
          <label for="tb_gambar">Poster Event (JPG/PNG/WEBP) <span style="color:red;">*</span></label>
          <input type="file" name="gambar" id="tb_gambar" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Maksimal ukuran file 5 MB.</small>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Event</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Edit Event -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Edit Data Event</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_event">
        <input type="hidden" name="id_event" id="edit_id_event">

        <div class="admin-form-group">
          <label for="edit_nama">Nama Event <span style="color:red;">*</span></label>
          <input type="text" name="nama_event" id="edit_nama" class="admin-form-control" >
        </div>

        <div class="admin-form-group">
          <label for="edit_jenis">Jenis Event <span style="color:red;">*</span></label>
          <select name="jenis_event" id="edit_jenis" class="admin-form-control">
            <?php foreach ($daftar_jenis as $j): ?>
              <option value="<?= htmlspecialchars($j) ?>"><?= htmlspecialchars($j) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="edit_waktu">Tanggal Pelaksanaan <span style="color:red;">*</span></label>
          <input type="date" name="waktu" id="edit_waktu" class="admin-form-control" min="<?= date('Y-m-d') ?>">
          <small style="color: #64748b; font-size: 0.8rem;">Tanggal tidak boleh sebelum hari ini (tidak boleh tanggal lewat).</small>
        </div>

        <div class="admin-form-group">
          <label for="edit_pendaftaran">Status Pendaftaran <span style="color:red;">*</span></label>
          <select name="pendaftaran_dibuka" id="edit_pendaftaran" class="admin-form-control">
            <option value="1">Dibuka (Pengguna dapat mendaftar)</option>
            <option value="0">Ditutup (Pengguna tidak dapat mendaftar)</option>
          </select>
          <small style="color: #64748b; font-size: 0.8rem;">Jika tanggal pelaksanaan sudah lewat, sistem otomatis menutup pendaftaran.</small>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
          <div class="admin-form-group">
            <label for="edit_kuota">Kuota Peserta <span style="color:red;">*</span></label>
            <input type="number" name="kuota" id="edit_kuota" class="admin-form-control" min="0">
          </div>

          <div class="admin-form-group">
            <label for="edit_biaya">Biaya Pendaftaran (Rp) <span style="color:red;">*</span></label>
            <input type="number" name="biaya" id="edit_biaya" class="admin-form-control" min="0">
          </div>
        </div>

        <div class="admin-form-group">
          <label for="edit_deskripsi">Deskripsi Event <span style="color:red;">*</span></label>
          <textarea name="deskripsi" id="edit_deskripsi" class="admin-form-control" rows="4"></textarea>
        </div>

        <div class="admin-form-group">
          <label for="edit_guide">Link Guidebook (Opsional)</label>
          <input type="url" name="link_guide" id="edit_guide" class="admin-form-control" placeholder="https://...">
        </div>

        <div class="admin-form-group">
          <label for="edit_gc">Link Group Chat <span style="color:red;">*</span></label>
          <input type="url" name="link_gc" id="edit_gc" class="admin-form-control" placeholder="https://chat.whatsapp.com/...">
        </div>

        <div class="admin-form-group">
          <label for="edit_gambar">Ganti Poster (Opsional)</label>
          <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
            <img src="" id="edit_preview_img" style="width: 50px; height: 65px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;" alt="Preview Poster">
            <span style="font-size: 0.8rem; color: #64748b;">Poster saat ini</span>
          </div>
          <input type="file" name="gambar" id="edit_gambar" class="admin-form-control" accept="image/*">
          <small style="color: #64748b; font-size: 0.8rem;">Kosongkan jika tidak ingin mengganti poster.</small>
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
      document.getElementById('edit_id_event').value = row.id_event;
      document.getElementById('edit_nama').value = row.nama_event;
      document.getElementById('edit_jenis').value = row.jenis_event;
      document.getElementById('edit_waktu').value = row.waktu ? row.waktu.substring(0, 10) : '';
      document.getElementById('edit_kuota').value = row.kuota || 0;
      document.getElementById('edit_biaya').value = row.biaya || 0;
      document.getElementById('edit_deskripsi').value = row.deskripsi;
      document.getElementById('edit_guide').value = row.link_guide || '';
      document.getElementById('edit_gc').value = row.link_gc || '';
      document.getElementById('edit_pendaftaran').value = (row.pendaftaran_dibuka !== undefined && row.pendaftaran_dibuka !== null && parseInt(row.pendaftaran_dibuka) === 0) ? '0' : '1';
      
      const previewImg = document.getElementById('edit_preview_img');
      if (row.gambar && row.gambar !== '') {
        previewImg.src = '../../assets/image/events/' + row.gambar;
      } else {
        previewImg.src = '../../assets/image/logo_hmpwk.jpg';
      }
      previewImg.onerror = function() { this.src = '../../assets/image/logo_hmpwk.jpg'; };

      document.getElementById('modalEdit').classList.add('active');
    }
    function closeModalEdit() {
      document.getElementById('modalEdit').classList.remove('active');
    }

    // Validasi pemilihan tanggal agar tidak bisa tanggal yang sudah lewat
    const todayStr = new Date().toISOString().split('T')[0];
    const formTambah = document.querySelector('#modalTambah form');
    if (formTambah) {
      formTambah.addEventListener('submit', function(e) {
        const inputWaktu = document.getElementById('tb_waktu');
        if (inputWaktu && inputWaktu.value && inputWaktu.value < todayStr) {
          e.preventDefault();
          alert('Tanggal pelaksanaan tidak boleh sebelum hari ini (sudah lewat)!');
          inputWaktu.focus();
        }
      });
    }

    const formEdit = document.querySelector('#modalEdit form');
    if (formEdit) {
      formEdit.addEventListener('submit', function(e) {
        const inputWaktu = document.getElementById('edit_waktu');
        if (inputWaktu && inputWaktu.value && inputWaktu.value < todayStr) {
          e.preventDefault();
          alert('Tanggal pelaksanaan tidak boleh sebelum hari ini (sudah lewat)!');
          inputWaktu.focus();
        }
      });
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
