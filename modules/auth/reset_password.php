<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $email = isset($_SESSION['reset_email']) ? $_SESSION['reset_email'] : '';

    if (empty($password)) {
        $error = "Kata sandi tidak boleh kosong.";
    } elseif (strlen($password) < 8) {
        $error = "Kata sandi minimal 8 karakter.";
    } elseif (empty($email)) {
        $error = "Sesi reset kata sandi telah kedaluwarsa. Silakan ulangi dari menu lupa kata sandi.";
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        
        if ($stmt->execute([$hashed, $email])) {
            unset($_SESSION['reset_code']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['can_reset_password']);

            header("Location: login.php?reset_success=1");
            exit;
        } else {
            $error = "Gagal memperbarui kata sandi. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ubah Kata Sandi - HMPWK System</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="../../assets/css/auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">

  <?php include '../../includes/header.php'; ?>

  <div class="auth-split-wrapper">
    <div class="auth-banner">
      <div class="auth-banner-overlay"></div>
      <div class="auth-banner-content">
        <div class="auth-brand-logo-wrap">
          <img src="../../assets/image/logo_hmpwk.jpg" alt="Logo HMPWK" class="auth-brand-logo">
        </div>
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

    <div class="auth-form-side">
      <div class="auth-form-container">
        <h2 class="auth-title">Ubah Kata Sandi</h2>
        <p class="auth-subtitle">Silakan masukan kata sandi baru untuk mereset kata sandi akun Anda.</p>

        <?php if (!empty($error)): ?>
          <div class="auth-alert auth-alert-danger">
            <i class="fas fa-exclamation-circle auth-alert-icon"></i>
            <div><?= htmlspecialchars($error) ?></div>
          </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="auth-group">
            <label class="auth-label">Kata Sandi (Password) Baru</label>
            <div class="auth-input-wrapper">
              <input 
                type="password" 
                name="password" 
                id="resetPassword" 
                class="auth-input" 
                required 
                placeholder="Buat kata sandi minimal 8 karakter"
              >
              <button type="button" class="auth-toggle-pwd" id="togglePasswordBtn" title="Lihat/Sembunyikan Kata Sandi">
                <i class="far fa-eye" id="togglePasswordIcon"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="auth-btn-submit">Ubah Kata Sandi</button>
        </form>
      </div>
    </div>
  </div>

  <!-- JavaScript untuk hide password -->
  <script src="../../assets/js/main.js"></script>

</body>
</html>
