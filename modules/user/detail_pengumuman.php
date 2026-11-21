<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

// Cek apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'non_anggota';

// Mengambil ID Pengumuman dari URL
$id_pengumuman = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pengumuman <= 0) {
    header("Location: pengumuman.php");
    exit();
}

// Query Ambil Data Pengumuman sesuai hak akses target pengguna
if (in_array($user_role, ['sekretaris', 'pubdok'])) {
    $stmt = $pdo->prepare("SELECT * FROM pengumuman WHERE id = ?");
    $stmt->execute([$id_pengumuman]);
} elseif ($user_role === 'anggota') {
    $stmt = $pdo->prepare("SELECT * FROM pengumuman WHERE id = ? AND target IN ('semua', 'anggota')");
    $stmt->execute([$id_pengumuman]);
} else {
    // Non anggota
    $stmt = $pdo->prepare("SELECT * FROM pengumuman WHERE id = ? AND target IN ('semua', 'non_anggota')");
    $stmt->execute([$id_pengumuman]);
}

$data = $stmt->fetch();

// Jika pengumuman tidak ditemukan atau user tidak punya akses
if (!$data) {
    header("Location: pengumuman.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($data['judul']) ?> - Pengumuman HMPWK</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

  <?php include '../../includes/header.php'; ?>

<div class="main-detail-wrapper">
    <div class="detail-container">

        <!-- Kartu Konten Pengumuman (Tanpa Gambar Sesuai Request) -->
        <div class="detail-card">
            <!-- Judul Pengumuman -->
            <h1 class="detail-title"><?= htmlspecialchars($data['judul']) ?></h1>

            <!-- Isi Paragraf Pengumuman -->
            <div class="detail-content">
                <?= nl2br(htmlspecialchars($data['isi'])) ?>
            </div>

            <!-- Footer: Tanggal Pengumuman & Tombol Kembali -->
            <div class="detail-footer">
                <span class="detail-date"><i class="far fa-calendar-alt" style="margin-right: 5px;"></i> <?= date('d F Y', strtotime($data['tanggal'])) ?></span>
                <a href="pengumuman.php" class="btn-kembali">« KEMBALI KE PENGUMUMAN</a>
            </div>
        </div>

    </div>
</div>
</body>
<?php 
if (file_exists('../../includes/footer.php')) {
    include '../../includes/footer.php';
}
?>
</html>
