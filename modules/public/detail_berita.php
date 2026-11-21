<?php
session_start();
include '../../config/koneksi.php';

// Mengambil ID Berita dari URL
$id_berita = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Query Ambil Data Berita
$query = mysqli_query($koneksi, "SELECT * FROM berita WHERE id_berita = '$id_berita'");
$data  = mysqli_fetch_assoc($query);

// Jika berita tidak ditemukan
if (!$data) {
    header("Location: berita.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Berita HMPWK</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

  <?php include '../../includes/header.php'; ?>

<div class="main-detail-wrapper">
    <div class="detail-container">
        <div class="detail-image-box">
            <img src="../../assets/image/berita/<?php echo $data['gambar']; ?>">
        </div>

        <!-- Kartu Konten Berita -->
        <div class="detail-card">
            <!-- Judul Berita -->
            <h1 class="detail-title"><?php echo $data['judul']; ?></h1>

            <!-- Isi Paragraf Berita -->
            <div class="detail-content">
                <?php echo nl2br($data['deskripsi']); ?>
            </div>

            <!-- Tanggal Berita di Bagian Bawah -->
            <div class="detail-footer">
                <span class="detail-date"><?php echo date('F d, Y', strtotime($data['tanggal'])); ?></span>
                <a href="berita.php" class="btn-kembali">« KEMBALI KE BERITA</a>
            </div>
        </div>
    </div>
</div>
</body>
<?php include '../../includes/footer.php'; ?>