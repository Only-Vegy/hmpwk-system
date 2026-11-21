<?php
require_once '../../config/koneksi.php';
$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';

if (!empty($search)) {
    $query_planknow = mysqli_query($koneksi, "SELECT * FROM planknow WHERE judul LIKE '%$search%' OR isi LIKE '%$search%' ORDER BY tanggal DESC");
} else {
    $query_planknow = mysqli_query($koneksi, "SELECT * FROM planknow ORDER BY tanggal DESC");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal PLANKNOW</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

  <?php include '../../includes/header.php'; ?>

  <div class="section-divider">
      <span class="line"></span>
      <h2 class="section-title">PORTAL PLANKNOW</h2>
      <span class="line"></span>
    </div>

    <!-- Form Pencarian -->
    <div class="search-container">
        <form action="" method="GET">
            <input type="text" name="search" placeholder="Cari planknow berdasrakan kata kunci..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
            <button type="submit" class="search-button">Cari</button>
        </form>
    </div>

    <div class="event-container">
      <?php if (mysqli_num_rows($query_planknow) > 0) { ?>
        <?php while ($data = mysqli_fetch_assoc($query_planknow)) { ?>
          <div class="event-card" data-aos="fade-up">
            <!-- Poster Event (Kiri) -->
            <div class="event-image">
              <img src="../../assets/image/planknow/<?php echo $data['gambar']; ?>">
            </div>

            <!-- Detail Event (Kanan) -->
            <div class="event-details">
              <h3 class="event-title"><?php echo $data['judul']; ?></h3>
              <p class="event-description">
                <?php
                $deskripsi = strip_tags($data['isi']);
                echo (strlen($deskripsi) > 600) ? substr($deskripsi, 0, 600) . '...' : $deskripsi;
                ?>
              </p>
              <span class="card-date"><?php echo date('F d, Y', strtotime($data['tanggal'])); ?></span>
              <a href="detail_planknow.php?id=<?php echo $data['id_plan']; ?>" class="btn-daftar">BACA</a>
            </div>
          </div>
        <?php } ?>
      <?php } else { ?>
        <p class="empty-message">Tidak ada planknow ditemukan.</p>
      <?php } ?>
    </div>
  <?php include '../../includes/footer.php'; ?>
</body>
</html>