<?php
require_once '../../config/koneksi.php';
// tabel berita
$query_berita = mysqli_query($koneksi, "SELECT * FROM berita ORDER BY tanggal DESC LIMIT 4");
// tabel planknow
$query_planknow = mysqli_query($koneksi, "SELECT * FROM planknow ORDER BY tanggal DESC LIMIT 4");
// tabel event
$query_events = mysqli_query($koneksi, "SELECT * FROM events ORDER BY waktu ASC LIMIT 3");
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beranda - HMPWK</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>

<body>

  <?php include '../../includes/header.php'; ?>

  <div class="beranda">
    <div class="beranda-item" data-aos="fade-up">
      <h1>Himpunan Mahasiswa Perencanaan Wilayah dan Kota (HMPWK)</h1>
      <p>Growing Up With PWK</p>
    </div>
  </div>

  <div class="container">
    <div class="welcome-section" data-aos="flip-down">
      <!-- Judul & Teks Sambutan -->
      <div class="welcome-container">
        <h1 class="welcome-title">Selamat Datang</h1>
        <div class="welcome-divider"></div>
        <p class="welcome-text">
          Pusat informasi dan sarana kolaborasi civitas akademika Perencanaan Wilayah dan Kota. Temukan berbagai wawasan
          tata ruang, program kerja, serta kemitraan strategis kami di sini. Kami berkomitmen mendorong terciptanya
          inovasi penataan ruang dan pembangunan kawasan yang berkelanjutan.
        </p>
      </div>
    </div>
    <br>

    <div class="section-divider">
      <span class="line"></span>
      <h2 class="section-title">INFORMASI TERBARU</h2>
      <span class="line"></span>
    </div>
    <div class="berita">
      <?php while ($data = mysqli_fetch_assoc($query_berita)) { ?>
        <div data-aos="fade-left">
          <div class="berita-card">
            <div class="card-image">
              <img src="../../assets/image/berita/<?php echo $data['gambar']; ?>">
            </div>
            <div class="card-body">
              <h3 class="card-title"><?php echo $data['judul']; ?></h3>
              <p>
                <?php
                $deskripsi = strip_tags($data['deskripsi']);
                echo (strlen($deskripsi) > 50) ? substr($deskripsi, 0, 50) . '...' : $deskripsi;
                ?>
              </p>
              <a href="detail_berita.php?id=<?php echo $data['id_berita']; ?>" class="read-more">LEBIH BANYAK »</a>
              <span class="card-date"><?php echo date('F d, Y', strtotime($data['tanggal'])); ?></span>
            </div>
          </div>
        </div>
      <?php } ?>
    </div>

    <div class="btn-more-wrapper">
      <a href="berita.php" class="btn-more">Selengkapnya</a>
    </div>
    <br>

    <div class="section-divider">
      <span class="line"></span>
      <h2 class="section-title">PLANKNOW</h2>
      <span class="line"></span>
    </div>
    <div class="berita">
      <?php while ($data = mysqli_fetch_assoc($query_planknow)) { ?>
        <div data-aos="fade-left">
          <div class="berita-card">
            <div class="card-image">
              <img src="../../assets/image/planknow/<?php echo $data['gambar']; ?>">
            </div>
            <div class="card-body">
              <h3 class="card-title"><?php echo $data['judul']; ?></h3>
              <p>
                <?php
                $deskripsi = strip_tags($data['isi']);
                echo (strlen($deskripsi) > 50) ? substr($deskripsi, 0, 50) . '...' : $deskripsi;
                ?>
              </p>
              <a href="detail_planknow.php?id=<?php echo $data['id_plan']; ?>" class="read-more">LEBIH BANYAK »</a>
              <span class="card-date"><?php echo date('F d, Y', strtotime($data['tanggal'])); ?></span>
            </div>
          </div>
        </div>
      <?php } ?>
    </div>

    <div class="btn-more-wrapper">
      <a href="planknow.php" class="btn-more">Selengkapnya</a>
    </div>
    <br>

    <div class="section-divider">
      <span class="line"></span>
      <h2 class="section-title">EVENT TERDEKAT</h2>
      <span class="line"></span>
    </div>
    <div class="event-container">
      <?php while ($data = mysqli_fetch_assoc($query_events)) { ?>
        <div class="event-card" data-aos="fade-up">
          <!-- Poster Event (Kiri) -->
          <div class="event-image">
            <img src="../../assets/image/events/<?php echo $data['gambar']; ?>">
          </div>

          <!-- Detail Event (Kanan) -->
          <div class="event-details">
            <h3 class="event-title"><?php echo $data['nama_event']; ?></h3>
            <p class="event-description">
              <?php
              $deskripsi = strip_tags($data['deskripsi']);
              echo (strlen($deskripsi) > 600) ? substr($deskripsi, 0, 600) . '...' : $deskripsi;
              ?>
            </p>

            <div class="event-info">
              <p><strong>KUOTA:</strong> <?php echo $data['kuota']; ?></p>
              <p><strong>Pelaksanaan:</strong> <?php echo date('F d, Y', strtotime($data['waktu'])); ?></p>
            </div>

            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/hmpwk-system/modules/user/detail_event.php?id=<?php echo $data['id_event']; ?>" class="btn-daftar">DAFTAR</a>
            <?php else: ?>
                <a href="/hmpwk-system/modules/auth/login.php" class="btn-daftar" onclick="alert('Anda harus login terlebih dahulu!');">DAFTAR</a>
            <?php endif; ?>
          </div>
        </div>
      <?php } ?>
    </div>

    <div class="btn-more-wrapper">
      <a href="event.php" class="btn-more">Selengkapnya</a>
    </div>
    <br>

  </div>

  <?php include '../../includes/footer.php'; ?>
</body>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  AOS.init();
</script>

</html>