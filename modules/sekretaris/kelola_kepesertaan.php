<?php
require_once '../../includes/auth_check.php';
check_access(['sekretaris']);
require_once '../../config/koneksi.php';

// Ambil profil sekretaris
$user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$user_id]);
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

// Proses Aksi: Tambah Peserta Manual oleh Sekretaris
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_peserta') {
    $event_id = intval($_POST['event_id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $status_pendaftaran = $_POST['status_pendaftaran'] ?? 'Diterima';
    $catatan = trim($_POST['catatan'] ?? '');

    // Cari user id (default ke sekretaris jika peserta manual external)
    $stmt_u = $pdo->prepare("SELECT id FROM users WHERE nama_lengkap LIKE ? LIMIT 1");
    $stmt_u->execute(["%$nama%"]);
    $found_user = $stmt_u->fetch();
    $target_user_id = $found_user ? $found_user['id'] : $user_id;

    if ($event_id <= 0 || empty($nama) || empty($jurusan) || empty($kontak)) {
        $pesan_error = "Harap lengkapi semua kolom wajib (Event, Nama, Jurusan/Sekolah, dan Kontak)!";
    } else {
        $file_bukti = null;
        if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $file_bukti = 'bukti_' . $event_id . '_' . time() . '.' . $ext;
                $target_dir = __DIR__ . '/../../assets/image/bukti_pembayaran/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $target_dir . $file_bukti);
            }
        }

        try {
            $stmt_ins = $pdo->prepare("INSERT INTO pendaftaran_event (event_id, user_id, nama, jurusan, kontak, bukti_pembayaran, status_pendaftaran, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_ins->execute([$event_id, $target_user_id, $nama, $jurusan, $kontak, $file_bukti, $status_pendaftaran, $catatan]);
            $pesan_sukses = "Peserta baru atas nama <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menambahkan peserta: " . $e->getMessage();
        }
    }
}

// Proses Aksi: Update Status & Catatan Pendaftaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id_pendaftaran = intval($_POST['id_pendaftaran'] ?? 0);
    $status_pendaftaran = $_POST['status_pendaftaran'] ?? 'Pending';
    $catatan = trim($_POST['catatan'] ?? '');

    // Jika status diubah menjadi 'Diterima', otomatis kosongkan catatan (NULL)
    // agar sistem menampilkan catatan default pada codingan peserta/user
    if ($status_pendaftaran === 'Diterima') {
        $catatan = null;
    }

    if ($id_pendaftaran > 0) {
        try {
            $stmt_up = $pdo->prepare("UPDATE pendaftaran_event SET status_pendaftaran = ?, catatan = ? WHERE id_pendaftaran = ?");
            $stmt_up->execute([$status_pendaftaran, $catatan, $id_pendaftaran]);
            $pesan_sukses = "Status pendaftaran peserta berhasil diperbarui!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal memperbarui status: " . $e->getMessage();
        }
    }
}

// Proses Aksi: Hapus Data Pendaftaran
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            // Hapus file bukti jika ada
            $stmt_f = $pdo->prepare("SELECT bukti_pembayaran FROM pendaftaran_event WHERE id_pendaftaran = ?");
            $stmt_f->execute([$id_del]);
            $file_del = $stmt_f->fetchColumn();
            if ($file_del && file_exists(__DIR__ . '/../../assets/image/bukti_pembayaran/' . $file_del)) {
                @unlink(__DIR__ . '/../../assets/image/bukti_pembayaran/' . $file_del);
            }

            $stmt_d = $pdo->prepare("DELETE FROM pendaftaran_event WHERE id_pendaftaran = ?");
            $stmt_d->execute([$id_del]);
            $pesan_sukses = "Data pendaftaran berhasil dihapus.";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus data: " . $e->getMessage();
        }
    }
}

// Ambil Filter dari URL
$keyword = trim($_GET['keyword'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_event = intval($_GET['event_id'] ?? 0);

// Bangun query pendaftaran peserta dengan relasi events & users
$query = "SELECT p.*, e.nama_event, e.biaya, u.nim, u.email 
          FROM pendaftaran_event p
          LEFT JOIN events e ON p.event_id = e.id_event
          LEFT JOIN users u ON p.user_id = u.id
          WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (p.nama LIKE ? OR p.jurusan LIKE ? OR p.kontak LIKE ? OR e.nama_event LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($filter_status) && $filter_status !== 'Semua Status') {
    $query .= " AND p.status_pendaftaran = ?";
    $params[] = $filter_status;
}

if ($filter_event > 0) {
    $query .= " AND p.event_id = ?";
    $params[] = $filter_event;
}

$query .= " ORDER BY p.id_pendaftaran DESC";
$stmt_peserta = $pdo->prepare($query);
$stmt_peserta->execute($params);
$daftar_peserta = $stmt_peserta->fetchAll();

// Ambil list events untuk dropdown filter dan form tambah
$events_list = $pdo->query("SELECT id_event, nama_event FROM events ORDER BY waktu DESC")->fetchAll();

// Ambil ID pendaftaran terbesar untuk notifikasi
$latest_reg_id = $pdo->query("SELECT MAX(id_pendaftaran) FROM pendaftaran_event")->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kepesertaan Event - Sekretaris HMPWK</title>
  <!-- Link Admin CSS -->
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">

  <div class="admin-app-layout">
    
    <!-- Sidebar Kiri -->
    <?php include 'sidebar_sekretaris.php'; ?>

    <!-- Wrapper Konten Kanan -->
    <main class="admin-main-wrapper">
      <div class="admin-card-container">

        <!-- Header Atas -->
        <header class="admin-top-header">
          <!-- Tombol Hamburger Menu (Tampil hanya di HP/Mobile) -->
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Kepesertaan Event</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Kepesertaan Event</span>
            </div>
          </div>

          <div class="admin-profile-section">
            <!-- Profile Info & Avatar -->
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
          <div class="admin-alert admin-alert-success">
            <i class="fas fa-check-circle"></i>
            <div><?= $pesan_sukses ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($pesan_error)): ?>
          <div class="admin-alert admin-alert-danger">
            <i class="fas fa-exclamation-triangle"></i>
            <div><?= $pesan_error ?></div>
          </div>
        <?php endif; ?>

        <!-- Filter Row Sesuai Gaya & Ukuran Manajemen Surat -->
        <div class="surat-filter-row">
          <!-- Search Bar Melengkung: Cari Nama / Event -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Nama / Event.." value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_status)): ?>
              <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
            <?php endif; ?>
            <?php if ($filter_event > 0): ?>
              <input type="hidden" name="event_id" value="<?= $filter_event ?>">
            <?php endif; ?>
          </form>

          <!-- Dropdown Status, Event & Tombol Cari Sesuai Ukuran Manajemen Surat -->
          <div class="surat-filter-right">
            <!-- Filter Status -->
            <div class="surat-select-wrap">
              <select onchange="window.location.href='kelola_kepesertaan.php?status=' + this.value + '&event_id=<?= $filter_event ?>&keyword=<?= urlencode($keyword) ?>'" class="surat-select-pill">
                <option value="" <?= empty($filter_status) ? 'selected' : '' ?>>Semua Status</option>
                <option value="Pending" <?= ($filter_status === 'Pending') ? 'selected' : '' ?>>Pending</option>
                <option value="Diterima" <?= ($filter_status === 'Diterima') ? 'selected' : '' ?>>Diterima</option>
                <option value="Ditolak" <?= ($filter_status === 'Ditolak') ? 'selected' : '' ?>>Ditolak</option>
              </select>
              <i class="fas fa-chevron-down"></i>
            </div>

            <!-- Filter Event -->
            <div class="surat-select-wrap">
              <select onchange="window.location.href='kelola_kepesertaan.php?status=<?= urlencode($filter_status) ?>&event_id=' + this.value + '&keyword=<?= urlencode($keyword) ?>'" class="surat-select-pill">
                <option value="" <?= empty($filter_event) ? 'selected' : '' ?>>Semua Event</option>
                <?php foreach ($events_list as $ev): ?>
                  <option value="<?= $ev['id_event'] ?>" <?= ($filter_event == $ev['id_event']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($ev['nama_event']) ?>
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

        <!-- Container Panel Abu-Abu dengan Tombol Tambah Peserta & Tabel Putih Sesuai Manajemen Surat -->
        <div class="surat-admin-card-inner">
          
          <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
            <i class="fas fa-plus"></i> Tambah Peserta
          </button>

          <!-- Tabel Kepesertaan -->
          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th>Nama</th>
                  <th>Jurusan/Sekolah</th>
                  <th>Event</th>
                  <th>Kontak</th>
                  <th>Tanggal Daftar</th>
                  <th style="text-align: center;">Bukti Pembayaran</th>
                  <th style="text-align: center;">Status</th>
                  <th style="text-align: center;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($daftar_peserta)): ?>
                  <?php $no = 1; foreach ($daftar_peserta as $row): 
                    $status_class = 'status-pending';
                    if ($row['status_pendaftaran'] === 'Diterima') {
                        $status_class = 'status-diterima';
                    } elseif ($row['status_pendaftaran'] === 'Ditolak') {
                        $status_class = 'status-ditolak';
                    }
                    
                    $bukti_img = '';
                    if (!empty($row['bukti_pembayaran'])) {
                        $bukti_img = '../../assets/image/bukti_pembayaran/' . $row['bukti_pembayaran'];
                    }
                  ?>
                  
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama'] ?? 'Tanpa Nama') ?></strong>
                        <?php if (!empty($row['nim']) && $row['nim'] !== 'default'): ?>
                          <div style="font-size: 0.76rem; color: #64748b;">NIM: <?= htmlspecialchars($row['nim']) ?></div>
                        <?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars($row['jurusan'] ?? '-') ?></td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama_event'] ?? 'Event Umum') ?></strong>
                        <?php if (!empty($row['biaya']) && $row['biaya'] > 0): ?>
                          <div style="font-size: 0.76rem; color: #c91818; font-weight: 600;">Rp <?= number_format($row['biaya'], 0, ',', '.') ?></div>
                        <?php else: ?>
                          <div style="font-size: 0.76rem; color: #10b981; font-weight: 600;">Gratis</div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <a href="https://wa.me/<?= preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $row['kontak'])) ?>" target="_blank" style="color: inherit; text-decoration: none;" title="Kirim Pesan WhatsApp">
                          <i class="fab fa-whatsapp" style="color: #25D366; margin-right: 4px;"></i>
                          <?= htmlspecialchars($row['kontak'] ?? '-') ?>
                        </a>
                      </td>
                      <td style="font-size: 0.82rem; color: #303843ff;">
                        <?= date('d-m-Y H:i', strtotime($row['tanggal_daftar'])) ?>
                      </td>
                      <td style="text-align: center;">
                        <?php if (!empty($bukti_img) && file_exists(__DIR__ . '/' . $bukti_img)): ?>
                          <img src="<?= htmlspecialchars($bukti_img) ?>" alt="Bukti" class="bukti-thumb-preview" onclick="openPreviewBukti('<?= htmlspecialchars($bukti_img) ?>', '<?= htmlspecialchars($row['nama']) ?>')" title="Klik untuk perbesar bukti transfer">
                        <?php else: ?>
                          <span class="bukti-empty-badge">Tidak ada file</span>
                        <?php endif; ?>
                      </td>
                      <td style="text-align: center;">
                        <span class="admin-pill-badge <?= $status_class ?>">
                          <?= htmlspecialchars($row['status_pendaftaran'] ?? 'Pending') ?>
                        </span>
                        <?php if (!empty($row['catatan'])): ?>
                          <div style="font-size: 0.72rem; color: #64748b; margin-top: 3px;" title="<?= htmlspecialchars($row['catatan']) ?>">
                            <i class="fas fa-info-circle"></i> <?= htmlspecialchars(mb_strimwidth($row['catatan'], 0, 18, '...')) ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Tombol Edit Status -->
                          <button type="button" class="btn-action-icon" title="Ubah Status Pendaftaran" onclick='openModalEdit(<?= json_encode($row) ?>)'>
                            <i class="fas fa-pencil-alt"></i>
                          </button>
                          <!-- Tombol Hapus -->
                          <a href="kelola_kepesertaan.php?action=hapus&id=<?= $row['id_pendaftaran'] ?>" class="btn-action-icon" title="Hapus Data Peserta" onclick="return confirm('Apakah Anda yakin ingin menghapus data pendaftaran peserta <?= htmlspecialchars(addslashes($row['nama'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <!-- Baris Data Masih Kosong -->
                  <tr>
                    <td colspan="9" style="text-align: center; font-weight: bold; font-size: 1.1rem; padding: 50px 0;">Belum ada data pendaftaran yang ditemukan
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

  <!-- Tambah Peserta Baru Manual oleh Sekretaris -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Peserta Event</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="tambah_peserta">

        <div class="admin-form-group">
          <label for="tb_event">Pilih Event <span style="color:red;">*</span></label>
          <select name="event_id" id="tb_event" class="admin-form-control" required>
            <option value="">-- Pilih Event --</option>
            <?php foreach ($events_list as $ev): ?>
              <option value="<?= $ev['id_event'] ?>"><?= htmlspecialchars($ev['nama_event']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="tb_nama">Nama Lengkap Peserta <span style="color:red;">*</span></label>
          <input type="text" name="nama" id="tb_nama" class="admin-form-control" placeholder="Contoh: Ramadani" required>
        </div>

        <div class="admin-form-group">
          <label for="tb_jurusan">Jurusan / Sekolah / Instansi <span style="color:red;">*</span></label>
          <input type="text" name="jurusan" id="tb_jurusan" class="admin-form-control" placeholder="Contoh: Perencanaan Wilayah dan Kota" required>
        </div>

        <div class="admin-form-group">
          <label for="tb_kontak">Nomor Kontak (WhatsApp / HP) <span style="color:red;">*</span></label>
          <input type="text" name="kontak" id="tb_kontak" class="admin-form-control" placeholder="Contoh: 085362526353" required>
        </div>

        <div class="admin-form-group">
          <label for="tb_bukti">Bukti Pembayaran (Opsional jika berbayar)</label>
          <input type="file" name="bukti_pembayaran" id="tb_bukti" class="admin-form-control" accept="image/*">
        </div>

        <div class="admin-form-group">
          <label for="tb_status">Status Pendaftaran</label>
          <select name="status_pendaftaran" id="tb_status" class="admin-form-control">
            <option value="Diterima" selected>Diterima</option>
            <option value="Pending">Pending</option>
            <option value="Ditolak">Ditolak</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="tb_catatan">Catatan Tambahan (Opsional)</label>
          <textarea name="catatan" id="tb_catatan" class="admin-form-control" rows="2" placeholder="Catatan untuk peserta..."></textarea>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Simpan Peserta</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Ubah Status & Catatan Peserta -->
  <div class="admin-modal-overlay" id="modalEdit">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Update Status Pendaftaran</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      <form action="" method="POST">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="id_pendaftaran" id="edit_id_pendaftaran">

        <div class="admin-form-group">
          <label>Nama Peserta</label>
          <input type="text" id="edit_nama" class="admin-form-control" readonly style="background: #f8fafc;">
        </div>

        <div class="admin-form-group">
          <label>Event yang Diikuti</label>
          <input type="text" id="edit_event" class="admin-form-control" readonly style="background: #f8fafc;">
        </div>

        <div class="admin-form-group">
          <label for="edit_status">Status Pendaftaran <span style="color:red;">*</span></label>
          <select name="status_pendaftaran" id="edit_status" class="admin-form-control" onchange="handleStatusChange(this.value)" required>
            <option value="Pending">Pending</option>
            <option value="Diterima">Diterima</option>
            <option value="Ditolak">Ditolak</option>
          </select>
        </div>

        <div class="admin-form-group" id="group_catatan">
          <label for="edit_catatan">Catatan / Alasan (Opsional)</label>
          <textarea name="catatan" id="edit_catatan" class="admin-form-control" rows="3" placeholder="Misal: Bukti pembayaran valid / bukti pembayaran kurang jelas"></textarea>
          <small id="catatan_help_text" style="font-size: 0.75rem; color: #64748b; display: block; margin-top: 4px;">
            *Jika status 'Diterima', catatan otomatis dikosongkan agar menampilkan pesan default dari sistem.
          </small>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalEdit()">Batal</button>
          <button type="submit" class="admin-btn-red" style="border-radius: 8px;">Perbarui Status</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Preview Bukti Pembayaran -->
  <div class="admin-modal-overlay" id="modalBukti">
    <div class="admin-modal-box" style="max-width: 650px; text-align: center;">
      <div class="admin-modal-header">
        <h3 id="buktiModalTitle">Bukti Pembayaran</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalBukti()">&times;</button>
      </div>
      <img src="" alt="Bukti Pembayaran" id="imgBuktiPreview" class="modal-img-preview">
      <div class="admin-modal-footer" style="justify-content: center;">
        <a href="" id="btnDownloadBukti" download class="admin-btn-red" style="border-radius: 8px; text-decoration: none;">
          <i class="fas fa-download"></i> Unduh File Bukti
        </a>
      </div>
    </div>
  </div>

  <!-- Container Toast Notifikasi Realtime -->
  <div class="admin-toast-container" id="adminToastContainer"></div>

  <!-- JavaScript Fungsionalitas Modal & Notifikasi Real-time -->
  <script>
    // Modal Tambah Peserta
    function openModalTambah() {
      document.getElementById('modalTambah').classList.add('active');
    }
    function closeModalTambah() {
      document.getElementById('modalTambah').classList.remove('active');
    }

    // Modal Edit Status
    function openModalEdit(data) {
      document.getElementById('edit_id_pendaftaran').value = data.id_pendaftaran;
      document.getElementById('edit_nama').value = data.nama || '';
      document.getElementById('edit_event').value = data.nama_event || 'Event';
      
      const status = data.status_pendaftaran || 'Pending';
      document.getElementById('edit_status').value = status;
      document.getElementById('edit_catatan').value = data.catatan || '';
      handleStatusChange(status);

      document.getElementById('modalEdit').classList.add('active');
    }

    function handleStatusChange(selectedStatus) {
      const catatanInput = document.getElementById('edit_catatan');
      if (selectedStatus === 'Diterima') {
        catatanInput.value = '';
        catatanInput.placeholder = 'Catatan dikosongkan otomatis agar menggunakan pesan default sistem.';
      } else {
        catatanInput.placeholder = 'Misal: Bukti transfer tidak terbaca / kurang jelas.';
      }
    }

    function closeModalEdit() {
      document.getElementById('modalEdit').classList.remove('active');
    }

    // Modal Preview Bukti Pembayaran
    function openPreviewBukti(url, nama) {
      document.getElementById('buktiModalTitle').innerText = 'Bukti Pembayaran - ' + nama;
      document.getElementById('imgBuktiPreview').src = url;
      document.getElementById('btnDownloadBukti').href = url;
      document.getElementById('modalBukti').classList.add('active');
    }
    function closeModalBukti() {
      document.getElementById('modalBukti').classList.remove('active');
    }

    // Toast Pop-up Pendaftaran Event Baru
    function showNewRegistrationToast(item) {
      const toastContainer = document.getElementById('adminToastContainer');
      const toast = document.createElement('div');
      toast.className = 'admin-toast toast-alert';
      toast.innerHTML = `
        <div class="toast-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="admin-toast-body">
          <div class="admin-toast-title">Pendaftaran Baru Masuk!</div>
          <div class="admin-toast-msg"><strong>${escapeHtml(item.nama || 'Peserta')}</strong> baru mendaftar di <em>${escapeHtml(item.nama_event || 'Event')}</em>.</div>
        </div>
        <button class="admin-toast-close" onclick="this.parentElement.remove()">&times;</button>
      `;
      toastContainer.appendChild(toast);

      // Web Audio Beep Notif
      try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(659.25, audioCtx.currentTime); // E5
        gain.gain.setValueAtTime(0.18, audioCtx.currentTime);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.28);
      } catch(e) {}

      setTimeout(() => {
        if (toast.parentElement) toast.remove();
      }, 7000);
    }

    function escapeHtml(text) {
      const div = document.createElement('div');
      div.innerText = text;
      return div.innerHTML;
    }

    // Polling Real-time Pendaftaran Event Baru
    let lastRegisteredId = <?= intval($latest_reg_id) ?>;

    function checkNewRegistrations() {
      fetch('get_notif_pendaftaran.php?last_id=' + lastRegisteredId)
        .then(res => res.json())
        .then(data => {
          if (data.status === 'success') {
            const badge = document.getElementById('notifBadge');
            const sidebarBadge = document.getElementById('sidebarBadgeCount');

            if (sidebarBadge) {
              if (data.total_pending > 0) {
                sidebarBadge.innerText = data.total_pending;
                sidebarBadge.style.display = 'inline-block';
              } else {
                sidebarBadge.style.display = 'none';
              }
            }

            if (badge) {
              if (data.total_pending > 0) {
                badge.style.display = 'inline-block';
              } else {
                badge.style.display = 'none';
              }
            }

            if (data.has_new && data.new_items.length > 0) {
              lastRegisteredId = data.latest_id;
            }
          }
        })
        .catch(err => console.log('Notif polling err:', err));
    }

    function loadRecentNotifications() {
      fetch('get_notif_pendaftaran.php')
        .then(res => res.json())
        .then(data => {
          const list = document.getElementById('notifDropdownList');
          if (data.status === 'success' && data.recent_items && data.recent_items.length > 0) {
            list.innerHTML = '';
            data.recent_items.forEach(r => {
              const li = document.createElement('li');
              li.innerHTML = `
                <a href="kelola_kepesertaan.php?event_id=${r.event_id}" class="notif-dropdown-item">
                  <span class="notif-title">${escapeHtml(r.nama || 'Peserta')}</span>
                  <span class="notif-desc">Mendaftar di <strong>${escapeHtml(r.nama_event)}</strong> (${r.status_pendaftaran})</span>
                  <span class="notif-time">${r.tanggal_daftar}</span>
                </a>
              `;
              list.appendChild(li);
            });
          } else {
            list.innerHTML = '<li style="padding: 16px; text-align: center; color: #94a3b8; font-size: 0.82rem;">Belum ada pendaftaran event baru.</li>';
          }
        });
    }

    checkNewRegistrations();
    setInterval(checkNewRegistrations, 10000);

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
