<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

$error = '';
$success = '';

$kategori_jurusan = 'pwk';
$jurusan_custom = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $kategori_jurusan = trim($_POST['kategori_jurusan'] ?? 'pwk');
    $jurusan_custom = trim($_POST['jurusan_custom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password_raw = $_POST['password'] ?? '';

    if ($kategori_jurusan === 'pwk') {
        $jurusan = 'Perencanaan Wilayah dan Kota';
    } else {
        $jurusan = $jurusan_custom;
    }

    if (empty($nama) || empty($nim) || empty($email) || empty($password_raw)) {
        $error = "Harap lengkapi seluruh kolom wajib bertanda bintang (*).";
    } elseif ($kategori_jurusan === 'lainnya' && empty($jurusan)) {
        $error = "Harap masukkan nama jurusan, program studi, atau asal sekolah Anda pada opsi Lainnya.";
    } elseif (strlen($password_raw) < 8) {
        $error = "Kata sandi minimal harus 8 karakter.";
    } else {
        // Cek apakah email atau NIM sudah terdaftar
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR nim = ?");
        $check_stmt->execute([$email, $nim]);
        if ($check_stmt->fetch()) {
            $error = "Gagal mendaftar: Email atau NIM sudah terdaftar dalam sistem.";
        } else {
            $password = password_hash($password_raw, PASSWORD_BCRYPT);
            $role = 'non_anggota';
            $status_verifikasi = 'pending'; // Memerlukan verifikasi oleh admin / sekretaris

            $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, nim, jurusan, email, password, role, status_verifikasi) VALUES (?, ?, ?, ?, ?, ?, ?)");
            try {
                $stmt->execute([$nama, $nim, $jurusan, $email, $password, $role, $status_verifikasi]);
                header("Location: login.php?registered=1");
                exit;
            } catch (PDOException $e) {
                $error = "Terjadi kesalahan sistem saat mendaftar: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pendaftaran Akun - HMPWK System</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body class="auth-page">

  <!-- Header Website HMPWK -->
  <?php include '../../includes/header.php'; ?>

  <!-- Container Split Layar -->
  <div class="auth-split-wrapper">
    
    <!-- SISI KIRI: BRANDING & QUOTE -->
    <div class="auth-banner">
      <div class="auth-banner-overlay"></div>
      <div class="auth-banner-content">
        <div class="auth-brand-logo-wrap">
          <img src="../../assets/image/logo_hmpwk.jpg" alt="Logo HMPWK" class="auth-brand-logo" data-aos="flip-left" data-aos-easing="ease-out-cubic" data-aos-duration="1000">
        </div>
        <div data-aos="zoom-in" data-aos-duration="600">
          <h1 class="auth-brand-title">HMPWK</h1>
          <div class="auth-brand-sub">UBB</div>

          <blockquote class="auth-quote">
            "Bersama membangun wilayah yang lebih baik dari hari ke hari."
          </blockquote>

          <p class="auth-desc">
            Rancang masa depan, asah kapasitas intelektual, dan bangun jejaring profesional di bidang perencanaan kota.
          </p>

          <div class="auth-copyright">
            &copy; 2026 HMPWK UBB
          </div>
        </div>
      </div>
    </div>

    <!-- SISI KANAN: FORM REGISTER -->
    <div class="auth-form-side">
      <div class="auth-form-container">
        <h2 class="auth-title">Pendaftaran Akun</h2>
        <p class="auth-subtitle">Buat akun untuk mendaftar event</p>

        <?php if (!empty($error)): ?>
          <div class="auth-alert auth-alert-danger">
            <i class="fas fa-exclamation-circle auth-alert-icon"></i>
            <div><?= htmlspecialchars($error) ?></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="auth-group">
            <label class="auth-label">Nama Lengkap<span class="surat-required-star">*</span></label>
            <input 
              type="text" 
              name="nama" 
              class="auth-input" 
              placeholder="Masukkan nama lengkap" 
              value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>"
            >
          </div>

          <div class="auth-group">
            <label class="auth-label">NIM/NISN<span class="surat-required-star">*</span></label>
            <input 
              type="text" 
              name="nim" 
              class="auth-input"  
              placeholder="Contoh: 2405110" 
              value="<?= isset($_POST['nim']) ? htmlspecialchars($_POST['nim']) : '' ?>"
            >
          </div>

          <div class="auth-group">
            <label class="auth-label">Jurusan / Program Studi / Asal Sekolah<span class="surat-required-star">*</span></label>
            <select name="kategori_jurusan" id="kategoriJurusan" class="auth-input" style="cursor: pointer; margin-bottom: 0.6rem;">
              <option value="pwk" <?= ($kategori_jurusan === 'pwk') ? 'selected' : '' ?>>Perencanaan Wilayah dan Kota (PWK)</option>
              <option value="lainnya" <?= ($kategori_jurusan === 'lainnya') ? 'selected' : '' ?>>Lainnya (Non-PWK / Asal Sekolah / Instansi Luar)</option>
            </select>

            <div id="jurusanCustomWrap" style="<?= ($kategori_jurusan === 'lainnya') ? 'display: block;' : 'display: none;' ?>">
              <input 
                type="text" 
                name="jurusan_custom" 
                id="jurusanCustom" 
                class="auth-input" 
                placeholder="Tuliskan nama jurusan / asal sekolah Anda" 
                value="<?= htmlspecialchars($jurusan_custom) ?>"
              >
              <small style="display: block; margin-top: 5px; font-size: 0.78rem; color: #64748b;">
                Contoh: Teknik Sipil / SMA Negeri 1 Pangkalpinang
              </small>
            </div>
          </div>

          <div class="auth-group">
            <label class="auth-label">Alamat Email<span class="surat-required-star">*</span></label>
            <input 
              type="email" 
              name="email" 
              class="auth-input" 
              placeholder="Contoh: nama@mahasiswa.ubb" 
              value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
            >
          </div>

          <div class="auth-group">
            <label class="auth-label">Kata Sandi (Password)<span class="surat-required-star">*</span></label>
            <div class="auth-input-wrapper">
              <input 
                type="password" 
                name="password" 
                id="registerPassword" 
                class="auth-input" 
                placeholder="Buat kata sandi minimal 8 karakter"
              >
              <button type="button" class="auth-toggle-pwd" id="toggleRegPwdBtn" title="Lihat/Sembunyikan Kata Sandi">
                <i class="far fa-eye" id="toggleRegPwdIcon"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="auth-btn-submit">Daftar Sekarang</button>

          <div class="auth-switch-text">
            Sudah memiliki akun? <a href="login.php" class="auth-link-highlight">Login di sini</a>
          </div>
        </form>
      </div>
    </div>

  </div>

  <!-- JavaScript untuk hide password & toggle jurusan -->
  <script src="../../assets/js/main.js"></script>
  <script>
    const kategoriJurusan = document.getElementById('kategoriJurusan');
    const jurusanCustomWrap = document.getElementById('jurusanCustomWrap');
    const jurusanCustom = document.getElementById('jurusanCustom');

    if (kategoriJurusan && jurusanCustomWrap) {
      kategoriJurusan.addEventListener('change', function() {
        if (this.value === 'lainnya') {
          jurusanCustomWrap.style.display = 'block';
          if (jurusanCustom) {
            jurusanCustom.required = true;
            jurusanCustom.focus();
          }
        } else {
          jurusanCustomWrap.style.display = 'none';
          if (jurusanCustom) {
            jurusanCustom.required = false;
          }
        }
      });
    }
  </script>

  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    AOS.init();
  </script>
</body>
</html>