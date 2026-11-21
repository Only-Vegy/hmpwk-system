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

// TAMBAH SURAT MANUAL OLEH SEKRETARIS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah_surat') {
    $nama        = trim($_POST['nama_lengkap'] ?? '');
    $nim         = trim($_POST['nim'] ?? '');
    $no_hp       = trim($_POST['no_hp'] ?? '');
    $jenis_surat = trim($_POST['jenis_surat'] ?? '');
    $perihal     = trim($_POST['perihal'] ?? '');
    $keterangan  = trim($_POST['keterangan'] ?? '');
    $status      = trim($_POST['status'] ?? 'Diajukan');

    // Cari ID user anggota berdasarkan NIM atau Nama jika terdaftar
    $stmt_u = $pdo->prepare("SELECT id FROM users WHERE nim = ? OR nama_lengkap LIKE ? LIMIT 1");
    $stmt_u->execute([$nim, "%$nama%"]);
    $found_user = $stmt_u->fetch();
    $target_uid = $found_user ? $found_user['id'] : $user_id;

    if (empty($nama) || empty($nim) || empty($jenis_surat) || empty($perihal)) {
        $pesan_error = "Harap lengkapi kolom Nama, NIM, Jenis Surat, dan Perihal Surat!";
    } else {
        try {
            $stmt_ins = $pdo->prepare("INSERT INTO surat (user_id, nama_lengkap, nim, no_hp, jenis_surat, perihal, keterangan, status, tanggal_pengajuan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt_ins->execute([$target_uid, $nama, $nim, $no_hp, $jenis_surat, $perihal, $keterangan, $status]);
            $pesan_sukses = "Pengajuan surat atas nama <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan!";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menambahkan pengajuan surat: " . $e->getMessage();
        }
    }
}

// UPDATE STATUS & UPLOAD FILE SURAT RESMI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_surat') {
    $id_surat = intval($_POST['id_surat'] ?? 0);
    $status   = trim($_POST['status'] ?? 'Diajukan');
    $catatan  = trim($_POST['catatan_admin'] ?? '');

    if ($id_surat <= 0) {
        $pesan_error = "ID Surat tidak valid!";
    } else {
        // Ambil data surat lama dari database
        $stmt_s = $pdo->prepare("SELECT * FROM surat WHERE id = ?");
        $stmt_s->execute([$id_surat]);
        $surat_lama = $stmt_s->fetch();

        if (!$surat_lama) {
            $pesan_error = "Data surat tidak ditemukan!";
        } else {
            $file_balasan = $surat_lama['file_balasan'];

            // Cek apakah ada file surat baru yang diupload oleh admin
            if (isset($_FILES['file_balasan']) && $_FILES['file_balasan']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['file_balasan'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

                if (!in_array($ext, $allowed)) {
                    $pesan_error = "Format file tidak didukung! Harap unggah PDF, DOC/DOCX, atau Gambar.";
                } elseif ($file['size'] > 10 * 1024 * 1024) {
                    $pesan_error = "Ukuran file terlalu besar! Maksimal 10MB.";
                } else {
                    $target_dir = __DIR__ . '/../../assets/uploads/surat/';
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }

                    // Hapus file lama jika ada file pengganti baru
                    if (!empty($file_balasan) && file_exists($target_dir . $file_balasan)) {
                        @unlink($target_dir . $file_balasan);
                    }

                    $new_file_name = 'surat_' . $id_surat . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $target_dir . $new_file_name)) {
                        $file_balasan = $new_file_name;
                    } else {
                        $pesan_error = "Gagal memindahkan file upload!";
                    }
                }
            }

            // Simpan pembaruan ke database
            if (empty($pesan_error)) {
                try {
                    // Jika status diubah menjadi Selesai, catat tanggal penyelesaiannya
                    $tanggal_selesai = ($status === 'Selesai') ? date('Y-m-d H:i:s') : $surat_lama['tanggal_selesai'];
                    
                    $stmt_up = $pdo->prepare("UPDATE surat SET status = ?, file_balasan = ?, catatan_admin = ?, tanggal_selesai = ? WHERE id = ?");
                    $stmt_up->execute([$status, $file_balasan, $catatan, $tanggal_selesai, $id_surat]);
                    
                    $pesan_sukses = "Data permohonan surat berhasil diperbarui!";
                } catch (PDOException $e) {
                    $pesan_error = "Gagal memperbarui status surat: " . $e->getMessage();
                }
            }
        }
    }
}

// HAPUS PERMOHONAN SURAT
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            // Hapus berkas fisik file surat balasan jika tersimpan di disk
            $stmt_f = $pdo->prepare("SELECT file_balasan FROM surat WHERE id = ?");
            $stmt_f->execute([$id_del]);
            $f_del = $stmt_f->fetchColumn();
            if ($f_del && file_exists(__DIR__ . '/../../assets/uploads/surat/' . $f_del)) {
                @unlink(__DIR__ . '/../../assets/uploads/surat/' . $f_del);
            }

            // Hapus baris data surat dari tabel
            $stmt_d = $pdo->prepare("DELETE FROM surat WHERE id = ?");
            $stmt_d->execute([$id_del]);
            $pesan_sukses = "Data permohonan surat berhasil dihapus.";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus surat: " . $e->getMessage();
        }
    }
}

// FILTER DAN PENCARIAN DATA SURAT
$keyword = trim($_GET['keyword'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_jenis = trim($_GET['jenis'] ?? '');

// Ambil daftar jenis surat unik yang ada di database untuk opsi filter dropdown
$daftar_jenis_surat = $pdo->query("SELECT DISTINCT jenis_surat FROM surat WHERE jenis_surat IS NOT NULL AND jenis_surat != '' ORDER BY jenis_surat ASC")->fetchAll(PDO::FETCH_COLUMN);

$query = "SELECT s.*, u.nama_lengkap AS user_nama, u.nim AS user_nim, u.email 
          FROM surat s
          JOIN users u ON s.user_id = u.id
          WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    // Pencarian mencakup Nama Pemohon, NIM, Perihal, Jenis Surat, Nomor WhatsApp
    $query .= " AND (s.nama_lengkap LIKE ? OR s.nim LIKE ? OR s.perihal LIKE ? OR s.jenis_surat LIKE ? OR s.no_hp LIKE ? OR u.nama_lengkap LIKE ?)";
    $like = "%$keyword%";
    $params = [$like, $like, $like, $like, $like, $like];
}

if (!empty($filter_status) && in_array($filter_status, ['Diajukan', 'Proses', 'Selesai', 'Ditolak'])) {
    $query .= " AND s.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_jenis)) {
    $query .= " AND s.jenis_surat = ?";
    $params[] = $filter_jenis;
}

$query .= " ORDER BY s.tanggal_pengajuan DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$surat_list = $stmt->fetchAll();

$current_page = 'kelola_surat.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manajemen Surat - Sekretaris HMPWK</title>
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
          <!-- Tombol Hamburger Menu (Tampil hanya di HP/Mobile) -->
          <button class="mobile-menu-toggle" id="mobileMenuToggle" title="Buka Menu">
            <i class="fas fa-bars"></i>
          </button>

          <div class="admin-title-area">
            <h1 class="admin-heading">Manejemen Surat</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Manajemen Surat</span>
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

        <!-- Filter -->
        <div class="surat-filter-row">
          <!-- Search Bar Melengkung: Cari Surat.. -->
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Surat.." value="<?= htmlspecialchars($keyword) ?>">
            <?php if (!empty($filter_status)): ?>
              <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
            <?php endif; ?>
            <?php if (!empty($filter_jenis)): ?>
              <input type="hidden" name="jenis" value="<?= htmlspecialchars($filter_jenis) ?>">
            <?php endif; ?>
          </form>

          <!-- Dropdown Status, Jenis Surat & Tombol Cari -->
          <div class="surat-filter-right">
            <!-- Filter Status -->
            <div class="surat-select-wrap">
              <select onchange="window.location.href='kelola_surat.php?status=' + this.value + '&jenis=<?= urlencode($filter_jenis) ?>&keyword=<?= urlencode($keyword) ?>'" class="surat-select-pill">
                <option value="" <?= empty($filter_status) ? 'selected' : '' ?>>Semua Status</option>
                <option value="Diajukan" <?= ($filter_status === 'Diajukan') ? 'selected' : '' ?>>Diajukan</option>
                <option value="Proses" <?= ($filter_status === 'Proses') ? 'selected' : '' ?>>Diproses</option>
                <option value="Selesai" <?= ($filter_status === 'Selesai') ? 'selected' : '' ?>>Selesai</option>
                <option value="Ditolak" <?= ($filter_status === 'Ditolak') ? 'selected' : '' ?>>Ditolak</option>
              </select>
              <i class="fas fa-chevron-down"></i>
            </div>

            <!-- Filter Jenis Surat -->
            <div class="surat-select-wrap">
              <select onchange="window.location.href='kelola_surat.php?status=<?= urlencode($filter_status) ?>&jenis=' + encodeURIComponent(this.value) + '&keyword=<?= urlencode($keyword) ?>'" class="surat-select-pill">
                <option value="" <?= empty($filter_jenis) ? 'selected' : '' ?>>Semua Jenis Surat</option>
                <?php foreach ($daftar_jenis_surat as $js): ?>
                  <option value="<?= htmlspecialchars($js) ?>" <?= ($filter_jenis === $js) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($js) ?>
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
          
          <!-- Tombol + Ajukan Surat -->
          <button type="button" class="surat-btn-tambah" onclick="openModalTambah()">
            <i class="fas fa-plus"></i> Ajukan Surat
          </button>

          <!-- Tabel dengan batas scroll -->
          <div class="surat-table-wrapper">
            <table class="surat-table-mockup">
              <thead>
                <tr>
                  <th style="width: 45px; text-align: center;">No</th>
                  <th>Nama</th>
                  <th>Nim</th>
                  <th>Jenis Surat</th>
                  <th>Perihal Surat</th>
                  <th>Kontak</th>
                  <th>Keperluan / Keterangan</th>
                  <th>Tanggal Pengajuan</th>
                  <th style="text-align: center;">Status</th>
                  <th style="text-align: center; width: 85px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($surat_list)): ?>
                  <?php foreach ($surat_list as $idx => $row): 
                    $st = $row['status'] ?? 'Diajukan';
                    $nama_tampil = $row['nama_lengkap'] ?: $row['user_nama'];
                    $nim_tampil  = $row['nim'] ?: $row['user_nim'];
                    
                    // Menentukan class dan label status (Diproses, Disetujui, Ditolak, Diajukan)
                    $pill_class = 'status-diajukan';
                    $pill_label = $st;

                    if ($st === 'Proses') {
                        $pill_class = 'status-diproses';
                        $pill_label = 'Diproses';
                    } elseif ($st === 'Selesai') {
                        $pill_class = 'status-disetujui';
                        $pill_label = 'Selesai';
                    } elseif ($st === 'Ditolak') {
                        $pill_class = 'status-ditolak';
                        $pill_label = 'Ditolak';
                    }
                  ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $idx + 1 ?></td>
                      <td style="font-weight: 700;"><?= htmlspecialchars($nama_tampil) ?></td>
                      <td><?= htmlspecialchars($nim_tampil) ?></td>
                      <!-- Kolom Jenis Surat dibuat wrap rapi agar tidak melebar -->
                      <td class="surat-cell-text-clamp">
                        <strong><?= htmlspecialchars($row['jenis_surat']) ?></strong>
                      </td>
                      <!-- Kolom Perihal Surat -->
                      <td class="surat-cell-text-clamp"><?= htmlspecialchars($row['perihal'] ?: '-') ?></td>
                      <!-- Kolom Kontak / No WhatsApp -->
                      <td>
                        <a href="https://wa.me/<?= preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $row['no_hp'])) ?>" target="_blank" style="color: inherit; text-decoration: none;" title="Kirim Pesan WhatsApp">
                          <i class="fab fa-whatsapp" style="color: #25D366; margin-right: 4px;"></i>
                          <?= htmlspecialchars($row['no_hp'] ?? '-') ?>
                        </a>
                      </td>
                      <!-- Kolom Keperluan dengan batas pemotongan teks rapi -->
                      <td class="surat-cell-keperluan">
                        <?= htmlspecialchars(mb_strimwidth($row['keterangan'] ?? '-', 0, 80, '...')) ?>
                        <?php if (!empty($row['file_balasan']) && $st === 'Selesai'): ?>
                          <div style="margin-top: 3px;">
                            <a href="../../assets/uploads/surat/<?= urlencode($row['file_balasan']) ?>" target="_blank" style="color: #16a34a; font-size: 0.76rem; font-weight: 600; text-decoration: none;">
                              <i class="fas fa-file-pdf"></i> Lihat File Balasan
                            </a>
                          </div>
                        <?php endif; ?>
                      </td>
                      <!-- kolom tanggal -->
                      <td style="font-size: 0.82rem; color: #64748b;">
                        <?= date('d-m-Y H:i', strtotime($row['tanggal_pengajuan'])) ?>
                      </td>
                      <!-- Kolom Status -->
                      <td style="text-align: center;">
                        <span class="surat-status-pill <?= $pill_class ?>"><?= $pill_label ?></span>
                        <?php if ($st === 'Ditolak' && !empty($row['catatan_admin'])): ?>
                          <div style="font-size: 0.72rem; color: #64748b; margin-top: 3px; max-width: 110px; margin-inline: auto; line-height: 1.2;">
                            <i class="fas fa-info-circle"></i> <?= htmlspecialchars($row['catatan_admin']) ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <!-- Kolom Aksi -->
                      <td>
                        <div class="surat-actions-cell">
                          <!-- Tombol Edit Pensil Merah -->
                          <button 
                            type="button" 
                            class="surat-btn-icon icon-edit" 
                            title="Proses / Upload Surat"
                            onclick='openModalEdit(<?= json_encode($row) ?>)'
                          >
                            <i class="fas fa-pencil-alt"></i>
                          </button>

                          <!-- Tombol Hapus Tempat Sampah Merah -->
                          <a 
                            href="kelola_surat.php?action=hapus&id=<?= $row['id'] ?>" 
                            class="surat-btn-icon icon-delete" 
                            title="Hapus Surat"
                            onclick="return confirm('Apakah Anda yakin ingin menghapus permohonan surat ini?');"
                          >
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="9" style="text-align: center; padding: 40px; color: #64748b;">
                      <i class="far fa-folder-open" style="font-size: 2.2rem; margin-bottom: 8px; display: block;"></i>
                      Belum ada data pengajuan surat yang ditemukan.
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

  <!-- PROSES STATUS & UPLOAD SURAT SELESAI -->
  <div class="admin-modal-overlay" id="modalSurat">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3 id="modalSuratTitle">Proses Pengajuan Surat</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalEdit()">&times;</button>
      </div>
      
      <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update_surat">
        <input type="hidden" name="id_surat" id="modal_id_surat">

        <div class="admin-form-group">
          <label>Nama Pemohon & NIM</label>
          <input type="text" id="modal_nama_pemohon" class="admin-form-control" readonly style="background-color: #f8fafc;">
        </div>

        <div class="admin-form-group">
          <label>Jenis & Perihal Surat</label>
          <input type="text" id="modal_perihal" class="admin-form-control" readonly style="background-color: #f8fafc;">
        </div>

        <div class="admin-form-group">
          <label>Keperluan</label>
          <textarea id="modal_keterangan" class="admin-form-control" rows="2" readonly style="background-color: #f8fafc; font-size: 0.85rem;"></textarea>
        </div>

        <div class="admin-form-group">
          <label for="modal_status">Status Pengajuan Surat <span style="color: red;">*</span></label>
          <select name="status" id="modal_status" class="admin-form-control" required onchange="handleStatusChange(this.value)">
            <option value="Diajukan">Diajukan</option>
            <option value="Proses">Diproses</option>
            <option value="Selesai">Disetujui / Selesai (Surat Siap Diunduh)</option>
            <option value="Ditolak">Ditolak</option>
          </select>
        </div>

        <!-- Field Upload Surat yang Telah Dibuat jika Status Selesai -->
        <div class="admin-form-group" id="uploadGroup">
          <label for="modal_file">Upload Surat yang Telah Dibuat (PDF / DOC / Image)</label>
          <input type="file" name="file_balasan" id="modal_file" class="admin-form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
          <small style="display: block; margin-top: 4px; color: #64748b;" id="currentFileNote">
            Surat ini dapat diunduh oleh anggota pemohon jika berstatus Selesai.
          </small>
        </div>

        <!-- Field Catatan / Alasan Penolakan -->
        <div class="admin-form-group" id="catatanGroup">
          <label for="modal_catatan">Catatan / Alasan Penolakan</label>
          <textarea name="catatan_admin" id="modal_catatan" class="admin-form-control" rows="2" placeholder="Contoh: Surat keterangan aktif belum bisa diajukan karena anda belum memenuhi persyaratan"></textarea>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalEdit()">Batal</button>
          <button type="submit" class="admin-btn-primary" style="background: var(--admin-maroon); color: #fff; border: none; padding: 0.65rem 1.4rem; border-radius: 8px; font-weight: 700; cursor: pointer;">
            Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- TAMBAH SURAT MANUAL OLEH SEKRETARIS -->
  <div class="admin-modal-overlay" id="modalTambah">
    <div class="admin-modal-box">
      <div class="admin-modal-header">
        <h3>Tambah Pengajuan Surat Baru</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalTambah()">&times;</button>
      </div>
      
      <form action="" method="POST">
        <input type="hidden" name="action" value="tambah_surat">

        <div class="admin-form-group">
          <label>Nama Lengkap <span style="color: red;">*</span></label>
          <input type="text" name="nama_lengkap" class="admin-form-control" required placeholder="Masukkan nama pemohon">
        </div>

        <div class="admin-form-group">
          <label>Nomor Induk Mahasiswa (NIM) <span style="color: red;">*</span></label>
          <input type="text" name="nim" class="admin-form-control" required placeholder="Contoh: 1102411018">
        </div>

        <div class="admin-form-group">
          <label>Kontak (No WhatsApp / HP)</label>
          <input type="text" name="no_hp" class="admin-form-control" placeholder="Contoh: 085664253691">
        </div>

        <div class="admin-form-group">
          <label>Jenis Surat <span style="color: red;">*</span></label>
          <select name="jenis_surat" class="admin-form-control" required>
            <option value="" disabled selected>Pilih Jenis Surat</option>
            <option value="Surat Keterangan aktif Organisasi">Surat Keterangan aktif Organisasi</option>
            <option value="Surat Izin Kegiatan">Surat Izin Kegiatan</option>
            <option value="Surat Rekomendasi">Surat Rekomendasi</option>
            <option value="Surat Pengantar">Surat Pengantar</option>
            <option value="Surat Tugas">Surat Tugas</option>
            <option value="Surat Tugas">Surat Peminjaman Alat/Ruangan</option>
            <option value="Surat Tugas">Surat Undangan</option>
            <option value="Surat Tugas">Surat Balasan Delegasi</option>
            <option value="Surat Tugas">Surat Pemberitahuan</option>
            <option value="Surat Tugas">Surat Berita Acara</option>
            <option value="Lainnya">Lainnya</option>
          </select>
        </div>

        <div class="admin-form-group">
          <label>Perihal Surat <span style="color: red;">*</span></label>
          <input type="text" name="perihal" class="admin-form-control" required placeholder="Contoh: Beasiswa Kipk / Mengikuti Seminar">
        </div>

        <div class="admin-form-group">
          <label>Keperluan / Keterangan</label>
          <textarea name="keterangan" class="admin-form-control" rows="2" placeholder="Contoh: Laporan Beasiswa / Kegiatan Seminar Prodi"></textarea>
        </div>

        <div class="admin-form-group">
          <label>Status Awal</label>
          <select name="status" class="admin-form-control">
            <option value="Diajukan">Diajukan</option>
            <option value="Proses" selected>Diproses</option>
            <option value="Selesai">Disetujui / Selesai</option>
          </select>
        </div>

        <div class="admin-modal-footer">
          <button type="button" class="admin-btn-secondary" onclick="closeModalTambah()">Batal</button>
          <button type="submit" class="admin-btn-primary" style="background: var(--admin-maroon); color: #fff; border: none; padding: 0.65rem 1.4rem; border-radius: 8px; font-weight: 700; cursor: pointer;">
            Simpan Surat
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- JAVASCRIPT INTERAKSI MODAL & DROPDOWN -->
  <script>
    // Modal Edit Surat (Proses / Upload)
    const modalSurat = document.getElementById('modalSurat');
    const modalTambah = document.getElementById('modalTambah');

    function openModalEdit(data) {
      document.getElementById('modal_id_surat').value = data.id;
      document.getElementById('modal_nama_pemohon').value = (data.nama_lengkap || data.user_nama) + ' (' + (data.nim || data.user_nim) + ')';
      document.getElementById('modal_perihal').value = (data.perihal ? data.perihal + ' - ' : '') + data.jenis_surat;
      document.getElementById('modal_keterangan').value = data.keterangan || '-';
      document.getElementById('modal_status').value = data.status || 'Diajukan';
      document.getElementById('modal_catatan').value = data.catatan_admin || '';

      const fileNote = document.getElementById('currentFileNote');
      if (data.file_balasan) {
        fileNote.innerHTML = 'File saat ini: <strong style="color: #16a34a;">' + data.file_balasan + '</strong>. Unggah file baru untuk menggantinya.';
      } else {
        fileNote.innerHTML = 'Surat ini dapat diunduh oleh pemohon jika berstatus Selesai.';
      }

      handleStatusChange(data.status);
      modalSurat.classList.add('active');
    }

    function closeModalEdit() {
      modalSurat.classList.remove('active');
    }

    function openModalTambah() {
      modalTambah.classList.add('active');
    }

    function closeModalTambah() {
      modalTambah.classList.remove('active');
    }

    function handleStatusChange(status) {
      const uploadGroup = document.getElementById('uploadGroup');
      if (status === 'Selesai') {
        uploadGroup.style.display = 'block';
      }
    }

    // Menutup modal jika area di luar kotak modal diklik
    window.addEventListener('click', function(e) {
      if (e.target === modalSurat) closeModalEdit();
      if (e.target === modalTambah) closeModalTambah();
    });

    // TOGGLE DROPDOWN PROFIL SEKRETARIS
    const userProfileBtn = document.getElementById('userProfileBtn');
    const userDropdown = document.getElementById('userDropdown');
    if (userProfileBtn && userDropdown) {
      userProfileBtn.addEventListener('click', function(e) {
        if (e.target.closest('.admin-user-dropdown')) {
          return;
        }
        e.stopPropagation();
        userDropdown.classList.toggle('show');
      });

      // Menutup dropdown profil bila klik di luar
      document.addEventListener('click', function(e) {
        if (!userProfileBtn.contains(e.target)) {
          userDropdown.classList.remove('show');
        }
      });
    }

    // MOBILE SIDEBAR TOGGLE (Hamburger Menu)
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
