<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'send_code') {
        $email = trim($_POST['email']);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate dummy / session verification code for reset
            $code = rand(100000, 999999);
            $_SESSION['reset_code'] = $code;
            $_SESSION['reset_email'] = $email;
            $success = "Kode verifikasi berhasil dikirim: <strong>$code</strong> (gunakan kode ini untuk verifikasi).";
        } else {
            $error = "Alamat email tidak terdaftar dalam sistem.";
        }
    } elseif ($action === 'verify_code') {
        $kode = trim($_POST['kode_verifikasi']);
        if (isset($_SESSION['reset_code']) && $kode == $_SESSION['reset_code']) {
            $_SESSION['can_reset_password'] = true;
            header("Location: reset_password.php");
            exit;
        } else {
            $error = "Kode verifikasi tidak valid atau belum dikirim.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Kata Sandi - HMPWK System</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body class="auth-page">

  <?php include '../../includes/header.php'; ?>

  <div class="auth-split-wrapper">
    <!-- SISI KIRI -->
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

    <!-- SISI KANAN -->
    <div class="auth-form-side">
      <div class="auth-form-container">
        <h2 class="auth-title">Lupa Kata Sandi</h2>
        <p class="auth-subtitle">Silakan masukan email untuk mereset kata sandi akun Anda.</p>

        <?php if (!empty($error)): ?>
          <div class="auth-alert auth-alert-danger">
            <i class="fas fa-exclamation-circle auth-alert-icon"></i>
            <div><?= $error ?></div>
          </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
          <div class="auth-alert auth-alert-success">
            <i class="fas fa-check-circle auth-alert-icon"></i>
            <div><?= $success ?></div>
          </div>
        <?php endif; ?>

        <!-- Form Kirim Kode -->
        <form method="POST" action="" id="sendCodeForm">
          <input type="hidden" name="action" value="send_code">
          <div class="auth-group">
            <label class="auth-label">Alamat Email</label>
            <div class="auth-inline-group">
              <input 
                type="email" 
                name="email" 
                class="auth-input" 
                required 
                placeholder="Masukkan email terdaftar" 
                value="<?= isset($_SESSION['reset_email']) ? htmlspecialchars($_SESSION['reset_email']) : '' ?>"
              >
              <button type="submit" class="auth-btn-inline">Kirim Kode</button>
            </div>
          </div>
        </form>

        <!-- Form Verifikasi Kode -->
        <form method="POST" action="">
          <input type="hidden" name="action" value="verify_code">
          <div class="auth-group">
            <label class="auth-label">Kode Verifikasi</label>
            <input 
              type="text" 
              name="kode_verifikasi" 
              class="auth-input" 
              required 
              placeholder="Masukkan kode"
            >
          </div>

          <button type="submit" class="auth-btn-submit">Verifikasi</button>

          <div class="auth-switch-text">
            Ingat kata sandi? <a href="login.php" class="auth-link-highlight">Login di sini</a>
          </div>
        </form>
      </div>
    </div>

  </div>

  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    AOS.init();
  </script>
</body>
</html>
