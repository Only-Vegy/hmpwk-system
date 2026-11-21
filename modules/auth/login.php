<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

$error = '';
$error_type = 'danger'; //'warning'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validasi input kosong di sisi backend
    if (empty($email) && empty($password)) {
        $error = "Alamat email dan kata sandi wajib diisi!";
        $error_type = 'danger';
    } elseif (empty($email)) {
        $error = "Alamat email wajib diisi!";
        $error_type = 'danger';
    } elseif (empty($password)) {
        $error = "Kata sandi wajib diisi!";
        $error_type = 'danger';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $password_valid = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $password_valid = true;
            } elseif ($password === $user['password']) {
                $password_valid = true;
                // Otomatis amankan password lama menjadi hash Bcrypt
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->execute([$hashed, $user['id']]);
            }
        }

        if ($user && $password_valid) {
            // Pengecekan Verifikasi Admin
            $status_verifikasi = isset($user['status_verifikasi']) ? $user['status_verifikasi'] : 'verified';

            if ($status_verifikasi === 'pending') {
                $error = "Akun Anda sedang menunggu verifikasi oleh Admin/Sekretaris. Silakan tunggu hingga disetujui.";
                $error_type = 'warning';
            } elseif ($status_verifikasi === 'rejected') {
                $error = "Pendaftaran akun Anda telah ditolak oleh Admin. Silakan hubungi pengurus HMPWK atau coba lakukan pendaftaran akun ulang.";
                $error_type = 'danger';
            } else {
                // Berhasil Login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];

                switch ($user['role']) {
                    case 'sekretaris':
                        header("Location: ../sekretaris/dashboard.php");
                        break;
                    case 'pubdok':
                        header("Location: ../pubdok/dashboard.php");
                        break;
                    case 'anggota':
                    case 'non_anggota':
                        header("Location: ../public/beranda.php");
                        break;
                    default:
                        header("Location: ../../index.php");
                        break;
                }
                exit;
            }
        } else {
            $error = "Email atau Kata Sandi salah!";
            $error_type = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - HMPWK System</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body class="auth-page">

  <?php include '../../includes/header.php'; ?>

  <div class="auth-split-wrapper">
    <div class="auth-banner">
      <div class="auth-banner-overlay"></div>
      <div class="auth-banner-content">
        <div class="auth-brand-logo-wrap" data-aos="flip-left" data-aos-easing="ease-out-cubic" data-aos-duration="1000">
          <img src="../../assets/image/logo_hmpwk.jpg" alt="Logo HMPWK" class="auth-brand-logo">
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

    <!-- SISI KANAN: FORM LOGIN -->
    <div class="auth-form-side">
      <div class="auth-form-container">
        <h2 class="auth-title">Selamat Datang</h2>
        <p class="auth-subtitle">Silakan masuk ke dalam akun Anda.</p>

        <!-- Kotak Notifikasi / Error (Bisa dirender PHP atau dimunculkan via JS) -->
        <div id="loginAlertBox" class="auth-alert auth-alert-<?= $error_type ?>" style="<?= empty($error) ? 'display: none;' : '' ?>">
          <i class="fas fa-exclamation-circle auth-alert-icon"></i>
          <div id="loginAlertText"><?= htmlspecialchars($error) ?></div>
        </div>

        <?php if (isset($_GET['registered'])): ?>
          <div class="auth-alert auth-alert-warning">
            <i class="fas fa-clock auth-alert-icon"></i>
            <div>Pendaftaran berhasil! Akun Anda sedang menunggu <strong>verifikasi oleh Admin/Sekretaris</strong> sebelum dapat login.</div>
          </div>
        <?php endif; ?>

        <?php if (isset($_GET['reset_success'])): ?>
          <div class="auth-alert auth-alert-success">
            <i class="fas fa-check-circle auth-alert-icon"></i>
            <div>Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.</div>
          </div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm" novalidate>
          <div class="auth-group">
            <label class="auth-label" for="loginEmail">Alamat Email <span style="color: #dc2626;">*</span></label>
            <input 
              type="email" 
              name="email" 
              id="loginEmail"
              class="auth-input"  
              placeholder="Masukkan email terdaftar" 
              value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
              autocomplete="email"
              required
            >
          </div>

          <div class="auth-group">
            <label class="auth-label" for="loginPassword">Kata Sandi (Password) <span style="color: #dc2626;">*</span></label>
            <div class="auth-input-wrapper">
              <input 
                type="password" 
                name="password" 
                id="loginPassword" 
                class="auth-input" 
                placeholder="Masukkan kata sandi Anda"
                autocomplete="current-password"
                required
              >
              <button type="button" class="auth-toggle-pwd" id="togglePasswordBtn" title="Lihat/Sembunyikan Kata Sandi">
                <i class="far fa-eye" id="togglePasswordIcon"></i>
              </button>
            </div>
            <a href="lupa_password.php" class="auth-forgot-link">Lupa Kata Sandi?</a>
          </div>

          <button type="submit" class="auth-btn-submit">Masuk</button>

          <div class="auth-switch-text">
            Belum memiliki akun? <a href="register.php" class="auth-link-highlight">Daftar di sini</a>
          </div>
        </form>
      </div>
    </div>

  </div>

  <!-- JavaScript untuk hide password & validasi input login -->
  <script src="../../assets/js/main.js"></script>
  <script>
    const loginForm = document.getElementById('loginForm');
    const loginEmail = document.getElementById('loginEmail');
    const loginPassword = document.getElementById('loginPassword');
    const loginAlertBox = document.getElementById('loginAlertBox');
    const loginAlertText = document.getElementById('loginAlertText');

    function showError(message, focusElement) {
      if (loginAlertBox && loginAlertText) {
        loginAlertText.textContent = message;
        loginAlertBox.className = 'auth-alert auth-alert-danger';
        loginAlertBox.style.display = 'flex';
      }
      if (focusElement) {
        focusElement.style.borderColor = '#dc2626';
        focusElement.style.boxShadow = '0 0 0 3px rgba(220, 38, 38, 0.15)';
        focusElement.focus();
      }
    }

    function clearErrorHighlight(element) {
      if (element) {
        element.style.borderColor = '';
        element.style.boxShadow = '';
      }
    }

    if (loginEmail) {
      loginEmail.addEventListener('input', function() {
        clearErrorHighlight(this);
      });
    }

    if (loginPassword) {
      loginPassword.addEventListener('input', function() {
        clearErrorHighlight(this);
      });
    }

    if (loginForm) {
      loginForm.addEventListener('submit', function(e) {
        clearErrorHighlight(loginEmail);
        clearErrorHighlight(loginPassword);

        const emailVal = loginEmail ? loginEmail.value.trim() : '';
        const passwordVal = loginPassword ? loginPassword.value : '';

        if (!emailVal && !passwordVal) {
          e.preventDefault();
          showError('Alamat email dan kata sandi wajib diisi!', loginEmail);
          if (loginPassword) {
            loginPassword.style.borderColor = '#dc2626';
          }
          return;
        }

        if (!emailVal) {
          e.preventDefault();
          showError('Alamat email wajib diisi!', loginEmail);
          return;
        }

        if (!passwordVal) {
          e.preventDefault();
          showError('Kata sandi wajib diisi!', loginPassword);
          return;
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
