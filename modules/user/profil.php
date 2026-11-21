<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/auth_check.php';
// Halaman ini dapat diakses oleh semua user yang sudah login
check_access(['sekretaris', 'pubdok', 'anggota', 'non_anggota']);
require_once '../../config/koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan_sukses = $_SESSION['flash_sukses'] ?? '';
$pesan_error  = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_sukses'], $_SESSION['flash_error']);

// Status mode edit atau view
$mode_edit = isset($_GET['action']) && $_GET['action'] === 'edit';

// Ambil data user terkini
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// PROSES SIMPAN EDIT PROFIL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $nim          = trim($_POST['nim'] ?? '');
    $jurusan      = trim($_POST['jurusan'] ?? '');
    $jabatan      = trim($_POST['jabatan'] ?? '');
    $kontak       = trim($_POST['kontak'] ?? '');
    $email        = trim($_POST['email'] ?? '');

    if (empty($nama_lengkap) || empty($email)) {
        $pesan_error = "Nama Lengkap dan Email tidak boleh kosong!";
    } else {
        // Cek jika email diganti dan ternyata sudah dipakai user lain
        $check_email = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->execute([$email, $user_id]);
        if ($check_email->fetch()) {
            $pesan_error = "Email sudah digunakan oleh pengguna lain!";
        } else {
            // Upload Foto Baru jika ada
            $nama_foto = $user['foto'] ?? 'default.png';

            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $file_tmp  = $_FILES['foto']['tmp_name'];
                $file_name = $_FILES['foto']['name'];
                $file_size = $_FILES['foto']['size'];
                $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($file_ext, $allowed_ext)) {
                    $pesan_error = "Format foto tidak didukung! Gunakan format JPG, JPEG, PNG, atau WEBP.";
                } elseif ($file_size > 3 * 1024 * 1024) { // Max 3MB
                    $pesan_error = "Ukuran foto terlalu besar! Maksimal 3MB.";
                } else {
                    $nama_baru = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
                    $target_dir = '../../assets/image/user/';
                    if (!is_dir($target_dir)) {
                        mkdir($target_dir, 0777, true);
                    }

                    if (move_uploaded_file($file_tmp, $target_dir . $nama_baru)) {
                        // Hapus file foto lama jika bukan default
                        if (!empty($user['foto']) && $user['foto'] !== 'default.png' && $user['foto'] !== 'anggota.jpg') {
                            if (file_exists($target_dir . $user['foto'])) {
                                @unlink($target_dir . $user['foto']);
                            }
                        }
                        $nama_foto = $nama_baru;
                    } else {
                        $pesan_error = "Gagal mengunggah foto baru.";
                    }
                }
            }

            if (empty($pesan_error)) {
                try {
                    $update_stmt = $pdo->prepare("
                        UPDATE users 
                        SET nama_lengkap = ?, nim = ?, jurusan = ?, jabatan = ?, no_hp = ?, email = ?, foto = ? 
                        WHERE id = ?
                    ");
                    $update_stmt->execute([
                        $nama_lengkap, 
                        $nim, 
                        $jurusan, 
                        $jabatan, 
                        $kontak, 
                        $email, 
                        $nama_foto, 
                        $user_id
                    ]);

                    // Perbarui sesi
                    $_SESSION['nama'] = $nama_lengkap;

                    $_SESSION['flash_sukses'] = "Profil Anda berhasil diperbarui!";
                    header("Location: profil.php");
                    exit;
                } catch (PDOException $e) {
                    $pesan_error = "Terjadi kesalahan database: " . $e->getMessage();
                }
            }
        }
    }
}

// Menentukan URL Foto Avatar
$foto_src = '../../assets/image/default_pengguna.png';
if (!empty($user['foto'])) {
    if (file_exists('../../assets/image/user/' . $user['foto'])) {
        $foto_src = '../../assets/image/user/' . $user['foto'];
    } elseif (file_exists('../../assets/image/anggota/' . $user['foto'])) {
        $foto_src = '../../assets/image/anggota/' . $user['foto'];
    }
}

// Menentukan Label Jabatan / Jurusan / Sekolah default
$val_nama    = $user['nama_lengkap'] ?? '';
$val_nim     = ($user['nim'] !== 'default') ? $user['nim'] : '';
$val_jabatan = $user['jabatan'] ?? '';
$val_jurusan = $user['jurusan'] ?? '';
$val_kontak  = $user['no_hp'] ?? '';
$val_email   = $user['email'] ?? '';

// Untuk mode view, jika jabatan ada tampilkan jabatan / jurusan
$val_jabatan_jurusan_view = $val_jabatan ?: $val_jurusan;
if ($val_jabatan && $val_jurusan && strtolower($val_jabatan) !== strtolower($val_jurusan)) {
    $val_jabatan_jurusan_view = $val_jabatan . ' - ' . $val_jurusan;
}

$current_page = 'profil.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $mode_edit ? 'Edit Profil' : 'Profil Pengguna' ?> - HMPWK UBB</title>
  
  <!-- Google Fonts & Font Awesome Icons -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="profil-page-body">

  <!-- Header Website HMPWK -->
  <?php include '../../includes/header.php'; ?>

  <main class="profil-main-container">

    <!-- Notifikasi Alert -->
    <?php if (!empty($pesan_sukses)): ?>
      <div class="surat-alert surat-alert-success" style="max-width: 720px; margin: 0 auto 25px;">
        <i class="fas fa-check-circle"></i>
        <span><?= htmlspecialchars($pesan_sukses) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!empty($pesan_error)): ?>
      <div class="surat-alert surat-alert-danger" style="max-width: 720px; margin: 0 auto 25px;">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= htmlspecialchars($pesan_error) ?></span>
      </div>
    <?php endif; ?>

    <div class="profil-card">
      
      <?php if ($mode_edit): ?>
        <!-- ======================= MODE EDIT PROFIL ======================= -->
        <h1 class="profil-page-title">Edit Profil</h1>

        <form action="profil.php?action=edit" method="POST" enctype="multipart/form-data">
          
          <!-- Avatar Preview -->
          <div class="profil-avatar-section">
            <span class="profil-avatar-label">Foto:</span>
            <div class="profil-avatar-frame">
              <img src="<?= htmlspecialchars($foto_src) ?>" alt="Foto Profil" id="avatarPreview" class="profil-avatar-img">
            </div>
          </div>

          <!-- File Upload Bar -->
          <div class="profil-file-upload-box">
            <input type="file" name="foto" id="fotoInput" accept="image/*" style="display: none;" onchange="previewFile(this)">
            <span class="profil-file-name-text" id="fileNameDisplay"><?= htmlspecialchars($user['foto'] ?: 'Belum ada foto yang dipilih') ?></span>
            <button type="button" class="profil-btn-pilih-file" onclick="document.getElementById('fotoInput').click()">Pilih File</button>
          </div>

          <!-- Input Nama -->
          <div class="profil-form-group">
            <label class="profil-form-label" for="input_nama">Nama</label>
            <input 
              type="text" 
              name="nama_lengkap" 
              id="input_nama" 
              class="profil-form-input" 
              required 
              value="<?= htmlspecialchars($val_nama) ?>"
              placeholder="Masukkan nama lengkap"
            >
          </div>

          <!-- Input NIM / NISN -->
          <div class="profil-form-group">
            <label class="profil-form-label" for="input_nim">NIM / NISN</label>
            <input 
              type="text" 
              name="nim" 
              id="input_nim" 
              class="profil-form-input" 
              value="<?= htmlspecialchars($val_nim) ?>"
              placeholder="Masukkan NIM atau NISN"
            >
          </div>

          <!-- Input Jabatan / Jurusan / Sekolah -->
          <div class="profil-form-group">
            <label class="profil-form-label" for="input_jurusan">Jurusan / Program Studi / Sekolah</label>
            <input 
              type="text" 
              name="jurusan" 
              id="input_jurusan" 
              class="profil-form-input" 
              value="<?= htmlspecialchars($val_jurusan) ?>"
              placeholder="Contoh: Perencanaan Wilayah dan Kota / SMAN 1"
            >
          </div>

          <!-- Input Jabatan Organisasi (Jika Anggota / Pengurus) -->
          <div class="profil-form-group">
            <label class="profil-form-label" for="input_jabatan">Jabatan / Departemen (Opsional)</label>
            <input 
              type="text" 
              name="jabatan" 
              id="input_jabatan" 
              class="profil-form-input" 
              value="<?= htmlspecialchars($val_jabatan) ?>"
              placeholder="Contoh: Anggota Kominfo / Sekretaris / Peserta"
            >
          </div>

          <!-- Input Kontak (No WhatsApp) -->
          <div class="profil-form-group">
            <label class="profil-form-label" for="input_kontak">Kontak</label>
            <input 
              type="text" 
              name="kontak" 
              id="input_kontak" 
              class="profil-form-input" 
              value="<?= htmlspecialchars($val_kontak) ?>"
              placeholder="Contoh: 082218182303"
            >
          </div>

          <!-- Input Email -->
          <div class="profil-form-group">
            <label class="profil-form-label" for="input_email">Email</label>
            <input 
              type="email" 
              name="email" 
              id="input_email" 
              class="profil-form-input" 
              required 
              value="<?= htmlspecialchars($val_email) ?>"
              placeholder="email@example.com"
            >
          </div>

          <!-- Tombol Aksi Batal & Simpan -->
          <div class="profil-action-row">
            <a href="profil.php" class="profil-btn-batal">BATAL</a>
            <button type="submit" name="simpan_profil" class="profil-btn-simpan">SIMPAN</button>
          </div>

        </form>

      <?php else: ?>
        <!-- ======================= MODE TAMPILAN PROFIL (VIEW) ======================= -->
        
        <!-- Avatar Foto -->
        <div class="profil-avatar-section">
          <span class="profil-avatar-label">Foto:</span>
          <div class="profil-avatar-frame">
            <img src="<?= htmlspecialchars($foto_src) ?>" alt="Foto Profil" class="profil-avatar-img">
          </div>
        </div>

        <!-- Detail Profil -->
        <div class="profil-form-group">
          <label class="profil-form-label">Nama:</label>
          <input type="text" class="profil-form-input" readonly value="<?= htmlspecialchars($val_nama ?: '-') ?>">
        </div>

        <div class="profil-form-group">
          <label class="profil-form-label">NIM / NISN:</label>
          <input type="text" class="profil-form-input" readonly value="<?= htmlspecialchars($val_nim ?: '-') ?>">
        </div>

        <div class="profil-form-group">
          <label class="profil-form-label">Jabatan / Jurusan / Sekolah:</label>
          <input type="text" class="profil-form-input" readonly value="<?= htmlspecialchars($val_jabatan_jurusan_view ?: '-') ?>">
        </div>

        <div class="profil-form-group">
          <label class="profil-form-label">Kontak:</label>
          <input type="text" class="profil-form-input" readonly value="<?= htmlspecialchars($val_kontak ?: '-') ?>">
        </div>

        <div class="profil-form-group">
          <label class="profil-form-label">Email:</label>
          <input type="text" class="profil-form-input" readonly value="<?= htmlspecialchars($val_email ?: '-') ?>">
        </div>

        <!-- Tombol EDIT Sesuai Mockup Gambar -->
        <div class="profil-action-row">
          <a href="profil.php?action=edit" class="profil-btn-edit">EDIT</a>
        </div>

      <?php endif; ?>

    </div>

  </main>

  <!-- Footer Website HMPWK -->
  <?php include '../../includes/footer.php'; ?>

  <script>
    function previewFile(input) {
      if (input.files && input.files[0]) {
        const file = input.files[0];
        document.getElementById('fileNameDisplay').textContent = file.name;
        
        const reader = new FileReader();
        reader.onload = function(e) {
          const avatar = document.getElementById('avatarPreview');
          if (avatar) {
            avatar.src = e.target.result;
          }
        };
        reader.readAsDataURL(file);
      }
    }
  </script>
</body>
</html>
