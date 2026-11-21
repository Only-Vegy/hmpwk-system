<?php
require_once '../../includes/auth_check.php';
check_access(['sekretaris']);
require_once '../../config/koneksi.php';

// Ambil profil sekretaris
$current_user_id = $_SESSION['user_id'];
$stmt_admin = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_admin->execute([$current_user_id]);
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

// HAPUS PESAN
if (isset($_GET['action']) && $_GET['action'] === 'hapus') {
    $id_del = intval($_GET['id'] ?? 0);
    if ($id_del > 0) {
        try {
            $stmt_del = $pdo->prepare("DELETE FROM pesan_kontak WHERE id_pesan = ?");
            $stmt_del->execute([$id_del]);
            $pesan_sukses = "Pesan berhasil dihapus dari sistem.";
        } catch (PDOException $e) {
            $pesan_error = "Gagal menghapus pesan: " . $e->getMessage();
        }
    }
}

// Filter Pencarian Keyword
$keyword = trim($_GET['keyword'] ?? '');

$query = "SELECT * FROM pesan_kontak WHERE 1=1";
$params = [];

if (!empty($keyword)) {
    $query .= " AND (nama LIKE ? OR email LIKE ? OR pesan LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$query .= " ORDER BY tanggal_kirim DESC, id_pesan DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$daftar_pesan = $stmt->fetchAll();

$current_page = 'kelola_pesan.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesan Masuk Kontak - Sekretaris HMPWK</title>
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
            <h1 class="admin-heading">Pesan Masuk Kontak</h1>
            <div class="admin-breadcrumb">
              <a href="dashboard.php">Beranda</a>
              <span class="separator"><i class="fas fa-chevron-right"></i></span>
              <span>Pesan Masuk</span>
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

        <!-- Filter Row -->
        <div class="surat-filter-row">
          <form action="" method="GET" class="surat-search-input-wrap">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="keyword" placeholder="Cari Pengirim / Email / Pesan.." value="<?= htmlspecialchars($keyword) ?>">
          </form>

          <div class="surat-filter-right">
            <button type="button" onclick="document.querySelector('.surat-search-input-wrap').submit()" class="surat-btn-cari">
              Cari
            </button>
          </div>
        </div>

        <!-- Wadah Card Abu-abu Dalam -->
        <div class="surat-admin-card-inner">
          <div style="display: flex; justify-content: flex-end; align-items: center; margin-bottom: 1rem;">
            <span style="font-size: 0.88rem; color: #64748b; font-weight: 600;">
              Total: <?= count($daftar_pesan) ?> Pesan
            </span>
          </div>

          <div class="peserta-table-wrapper">
            <table class="peserta-table">
              <thead>
                <tr>
                  <th style="width: 50px; text-align: center;">No</th>
                  <th>Pengirim</th>
                  <th>Email</th>
                  <th>Isi Pesan</th>
                  <th>Waktu Kirim</th>
                  <th style="text-align: center; width: 120px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($daftar_pesan)): ?>
                  <?php $no = 1; foreach ($daftar_pesan as $row): ?>
                    <tr>
                      <td style="text-align: center; font-weight: 700;"><?= $no++ ?></td>
                      <td>
                        <strong><?= htmlspecialchars($row['nama']) ?></strong>
                      </td>
                      <td>
                        <a href="mailto:<?= htmlspecialchars($row['email']) ?>" style="color: inherit; text-decoration: none;" title="Kirim email ke <?= htmlspecialchars($row['email']) ?>">
                          <i class="fas fa-envelope" style="color: #64748b; margin-right: 4px;"></i>
                          <?= htmlspecialchars($row['email']) ?>
                        </a>
                      </td>
                      <td>
                        <div class="pesan-preview-text" title="<?= htmlspecialchars($row['pesan']) ?>">
                          <?= htmlspecialchars($row['pesan']) ?>
                        </div>
                      </td>
                      <td style="font-size: 0.82rem; color: #64748b; white-space: nowrap;">
                        <?= date('d-m-Y H:i', strtotime($row['tanggal_kirim'])) ?>
                      </td>
                      <td style="text-align: center;">
                        <div class="table-actions-cell" style="justify-content: center;">
                          <!-- Tombol Baca Lengkap (Detail Modal) -->
                          <button type="button" class="btn-action-icon" title="Baca Pesan Lengkap" onclick='openModalDetailPesan(<?= json_encode($row) ?>)'>
                            <i class="fas fa-eye"></i>
                          </button>

                          <!-- Tombol Balas via Email (mailto) -->
                          <a href="mailto:<?= htmlspecialchars($row['email']) ?>?subject=Balasan%20Pesan%20HMPWK%20UBB&body=Halo%20<?= urlencode($row['nama']) ?>,%0D%0A%0D%0ATerima%20kasih%20telah%20menghubungi%20HMPWK%20UBB.%0D%0A%0D%0A---%20Pesan%20Anda%20---%0D%0A<?= urlencode($row['pesan']) ?>" class="btn-action-icon" title="Balas Email" target="_blank">
                            <i class="fas fa-reply"></i>
                          </a>

                          <!-- Tombol Hapus Pesan -->
                          <a href="kelola_pesan.php?action=hapus&id=<?= $row['id_pesan'] ?>" class="btn-action-icon" title="Hapus Pesan" onclick="return confirm('Apakah Anda yakin ingin menghapus pesan dari <?= htmlspecialchars(addslashes($row['nama'])) ?>?');">
                            <i class="fas fa-trash-alt"></i>
                          </a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" style="text-align: center; font-weight: bold; font-size: 1.1rem; padding: 50px 0;">
                      Belum ada pesan kontak yang ditemukan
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

  <!-- Modal Detail & Baca Pesan Lengkap -->
  <div class="admin-modal-overlay" id="modalDetailPesan">
    <div class="admin-modal-box" style="max-width: 580px;">
      <div class="admin-modal-header">
        <h3>Detail Pesan Masuk</h3>
        <button type="button" class="admin-modal-close" onclick="closeModalDetailPesan()">&times;</button>
      </div>
      <div style="padding: 1.25rem 0;">
        <div style="margin-bottom: 1rem; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.75rem;">
          <div style="font-size: 0.8rem; color: #64748b; font-weight: 600; text-transform: uppercase;">Pengirim</div>
          <div style="font-size: 1.05rem; font-weight: 700; color: #0f172a;" id="detail_nama"></div>
          <div style="font-size: 0.88rem; color: #1e40af; margin-top: 2px;">
            <i class="fas fa-envelope"></i> <span id="detail_email"></span>
          </div>
          <div style="font-size: 0.8rem; color: #94a3b8; margin-top: 4px;">
            <i class="fas fa-clock"></i> <span id="detail_waktu"></span>
          </div>
        </div>

        <div style="margin-bottom: 1.25rem;">
          <div style="font-size: 0.8rem; color: #64748b; font-weight: 600; text-transform: uppercase; margin-bottom: 6px;">Isi Pesan:</div>
          <div id="detail_pesan" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; font-size: 0.92rem; line-height: 1.6; color: #1e293b; white-space: pre-wrap; word-break: break-word; max-height: 250px; overflow-y: auto;"></div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
          <a id="btn_reply_email" href="#" class="admin-btn-red" style="text-decoration: none; border-radius: 8px; font-size: 0.84rem; display: inline-flex; align-items: center; gap: 6px;">
            <i class="fas fa-reply"></i> Balas ke Email
          </a>
        </div>
      </div>
      <div class="admin-modal-footer">
        <button type="button" class="admin-btn-secondary" onclick="closeModalDetailPesan()">Tutup</button>
      </div>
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

    function openModalDetailPesan(row) {
      document.getElementById('detail_nama').textContent = row.nama || '-';
      document.getElementById('detail_email').textContent = row.email || '-';
      document.getElementById('detail_pesan').textContent = row.pesan || '-';
      document.getElementById('detail_waktu').textContent = row.tanggal_kirim || '-';

      const replyLink = document.getElementById('btn_reply_email');
      const subject = encodeURIComponent('Balasan Pesan HMPWK UBB');
      const body = encodeURIComponent(`Halo ${row.nama},\n\nTerima kasih telah menghubungi HMPWK UBB.\n\n--- Pesan Anda ---\n${row.pesan}`);
      replyLink.href = `mailto:${row.email}?subject=${subject}&body=${body}`;

      document.getElementById('modalDetailPesan').classList.add('active');
    }

    function closeModalDetailPesan() {
      document.getElementById('modalDetailPesan').classList.remove('active');
    }

    window.addEventListener('click', function(e) {
      if (e.target.classList.contains('admin-modal-overlay')) {
        closeModalDetailPesan();
      }
    });
  </script>
</body>
</html>
