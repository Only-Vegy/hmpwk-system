<?php
require_once '../../config/koneksi.php';
// Ambil semua daftar tahun kepengurusan yang ada di database
$tahunList = $pdo->query("SELECT DISTINCT tahun_kepengurusan FROM anggota WHERE tahun_kepengurusan IS NOT NULL AND tahun_kepengurusan != '' ORDER BY tahun_kepengurusan ASC")->fetchAll(PDO::FETCH_COLUMN);

// Filter tahun dari URL jika dipilih (seperti di event.php)
$filter_tahun = isset($_GET['tahun']) ? trim($_GET['tahun']) : 'all';

if (!empty($filter_tahun) && $filter_tahun !== 'all') {
    $stmtAnggota = $pdo->prepare("SELECT * FROM anggota WHERE tahun_kepengurusan = ? ORDER BY id_anggota ASC");
    $stmtAnggota->execute([$filter_tahun]);
} else {
    $stmtAnggota = $pdo->query("SELECT * FROM anggota ORDER BY id_anggota ASC");
}
$anggotaAll = $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);

// Ambil daftar departemen unik berdasarkan anggota yang tampil
$deptList = [];
foreach($anggotaAll as $a) {
    if(!empty($a['departemen']) && !in_array($a['departemen'], $deptList)) {
        $deptList[] = $a['departemen'];
    }
}

// Ambil semua proker
$stmtProker = $pdo->query("SELECT * FROM proker ORDER BY id_proker ASC");
$prokerAll = $stmtProker->fetchAll(PDO::FETCH_ASSOC);

// Ambil daftar departemen unik untuk proker
$deptProkerList = [];
foreach($prokerAll as $pk) {
    if(!empty($pk['departemen']) && !in_array($pk['departemen'], $deptProkerList)) {
        $deptProkerList[] = $pk['departemen'];
    }
}

// Ambil semua galeri
$stmtGaleri = $pdo->query("SELECT * FROM galeri ORDER BY tanggal DESC");
$galeriAll = $stmtGaleri->fetchAll(PDO::FETCH_ASSOC);

// Ambil semua informasi kabinet (kabinet menjabat tampil pertama/default)
$kabinetAll = [];
try {
    $stmtKabinet = $pdo->query("SELECT * FROM kabinet ORDER BY is_aktif DESC, id_kabinet DESC");
    $kabinetAll = $stmtKabinet->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $kabinetAll = [];
}
$kabinetDefault = !empty($kabinetAll) ? $kabinetAll[0] : null;

// Ambil semua media partner
$stmtPartner = $pdo->query("SELECT * FROM media_partner ORDER BY id_partner ASC");
$partnerAll = $stmtPartner->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tentang HMPWK</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body class="tentang-page-body">

  <?php include '../../includes/header.php'; ?>


<section id="tentang">
  <div class="tentang-main-wrapper">
    <div class="tentang-hero">
      <img src="../../assets/image/galeri/km.jfif" alt="Foto Keluarga HMPWK">
      <div class="tentang-hero-overlay">
        <div class="tentang-social-btns" data-aos="fade-up">
          <a href="https://www.tiktok.com/@hmpwkubb?is_from_webapp=1&sender_device=pc"><i class="fab fa-tiktok"></i> Tiktok</a>
          <a href="https://www.instagram.com/hmpwkubb?utm_source=ig_web_button_share_sheet&vrfl=ZDNlZDc0MzIxNw=="><i class="fab fa-instagram"></i> Instagram</a>
          <a href="mailto:hmpwkubb@gmail.com"><i class="fas fa-envelope"></i> Email</a>
        </div>
        <span class="tentang-hero-text" data-aos="fade-right">Growing Up With PWK</span>
      </div>
    </div>

    <!-- DESKRIPSI HMPWK -->
    <div class="tentang-desc-box" data-aos="flip-down">
      <h2>HMPWK FST UBB</h2>
      <p>Himpunan Mahasiswa Perencanaan Wilayah dan Kota adalah organisasi kemahasiswaan yang bernaung di bawah naungan Program Studi Perencanaan Wilayah & Kota yang resmi terbentuk pada 17 Desember 2022. Himpunan Mahasiswa menjadi media bagi mahasiswa Perencanaan Wilayah dan Kota untuk mengembangkan keterampilan, kepribadian, serta pola pikir sehingga nantinya dapat diterapkan di lingkup masyarakat.</p>
    </div>
</section>

<?php if (!empty($kabinetAll) && !empty($kabinetDefault)): ?>
<section id="kabinet">
    <!-- INFORMASI KABINET -->
    <div class="tentang-divider" data-aos="fade-up">
      <div class="line"></div>
      <h2>INFORMASI KABINET</h2>
      <div class="line"></div>
    </div>

    <!-- Dropdown Pilih Kabinet -->
    <div class="tentang-tahun-filter-wrap" style="max-width: 900px; margin: 0 auto 1.25rem auto; padding: 0 1rem; display: flex; justify-content: center; box-sizing: border-box;" data-aos="fade-up">
      <select id="selectKabinet" class="search-input" style="width: 310px; max-width: 100%; padding: 8px 16px; font-size: 0.85rem; border-radius: 5px; cursor: pointer; background: #ffffff; color: #000000; box-sizing: border-box;" aria-label="Pilih Kabinet">
        <?php foreach ($kabinetAll as $idx => $kb): ?>
          <?php
            $kbImg = (!empty($kb['gambar']) && file_exists('../../assets/image/kabinet/' . $kb['gambar']))
                ? '../../assets/image/kabinet/' . $kb['gambar']
                : '../../assets/image/logo_hmpwk.jpg';
            $labelStatus = ((int)($kb['is_aktif'] ?? 0) === 1) ? ' (Menjabat)' : '';
          ?>
          <option value="<?= (int)$kb['id_kabinet'] ?>"
                  data-nama="<?= htmlspecialchars($kb['nama_kabinet']) ?>"
                  data-deskripsi="<?= htmlspecialchars($kb['deskripsi']) ?>"
                  data-gambar="<?= htmlspecialchars($kbImg) ?>"
                  <?= ($idx === 0) ? 'selected' : '' ?>>
            <?= htmlspecialchars($kb['nama_kabinet'] . $labelStatus) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Box Abu-abu Kabinet (Gaya sama seperti HMPWK FST UBB + Gambar) -->
    <?php
      $defImg = (!empty($kabinetDefault['gambar']) && file_exists('../../assets/image/kabinet/' . $kabinetDefault['gambar']))
          ? '../../assets/image/kabinet/' . $kabinetDefault['gambar']
          : '../../assets/image/logo_hmpwk.jpg';
    ?>
    <div class="tentang-desc-box" style="margin: 0 auto 2.5rem auto;" data-aos="flip-down">
      <img id="kabinetImg"
           src="<?= htmlspecialchars($defImg) ?>"
           alt="<?= htmlspecialchars($kabinetDefault['nama_kabinet']) ?>"
           style="max-width: 260px; max-height: 220px; width: auto; height: auto; object-fit: contain; border-radius: 8px; margin: 0 auto 1.25rem auto; display: block; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);">
      <h2 id="kabinetNama"><?= htmlspecialchars($kabinetDefault['nama_kabinet']) ?></h2>
      <p id="kabinetDeskripsi"><?= nl2br(htmlspecialchars($kabinetDefault['deskripsi'])) ?></p>
    </div>
</section>
<?php endif; ?>

<section id="struktur">
    <!-- STRUKTUR ORGANISASI -->
    <div class="tentang-divider" data-aos="fade-up">
      <div class="line"></div>
      <h2>STRUKTUR ORGANISASI</h2>
      <div class="line"></div>
    </div>

    <!-- Filter Tahun Kepengurusan -->
    <div class="tentang-tahun-filter-wrap" style="max-width: 900px; margin: 0 auto 1rem auto; padding: 0 1rem; display: flex; justify-content: center;" data-aos="fade-up">
      <form action="" method="GET" id="formFilterTahun">
        <select name="tahun" id="filterTahunAnggota" onchange="this.form.submit()" class="search-input" style="width: 310px; padding: 8px 16px; font-size: 0.85rem; border-radius: 5px; cursor: pointer; background: #ffffff; color: #000000;">
          <option value="all" <?= ($filter_tahun === 'all') ? 'selected' : '' ?>>Semua Tahun</option>
          <?php foreach($tahunList as $th): ?>
            <option value="<?= htmlspecialchars($th) ?>" <?= ($filter_tahun == $th) ? 'selected' : '' ?>>
              <?= htmlspecialchars($th) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <!-- Tombol Filter Departemen -->
    <div class="dept-filter" data-aos="fade-up">
      <button class="dept-filter-btn active" data-dept="all">Semua</button>
      <?php foreach($deptList as $dept): ?>
        <button class="dept-filter-btn" data-dept="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></button>
      <?php endforeach; ?>
    </div>

    <!-- Grid Anggota -->
    <div class="anggota-grid" id="anggotaGrid" data-aos="fade-left">
      <?php foreach($anggotaAll as $a): ?>
        <div class="anggota-card" data-departemen="<?= htmlspecialchars($a['departemen']) ?>" data-tahun="<?= htmlspecialchars($a['tahun_kepengurusan'] ?? '') ?>">
          <img src="../../assets/image/anggota/<?= htmlspecialchars($a['gambar']) ?>" alt="<?= htmlspecialchars($a['nama']) ?>">
          <div class="anggota-card-info">
            <h4><?= htmlspecialchars($a['nama']) ?></h4>
            <p><?= htmlspecialchars($a['jabatan']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <br>
</section>

<section id="proker">
    <!-- PROGRAM KERJA -->
    <div class="tentang-divider" data-aos="fade-up">
      <div class="line"></div>
      <h2>PROGRAM KERJA</h2>
      <div class="line"></div>
    </div>

    <!-- Tombol Filter Departemen Proker -->
    <div class="dept-filter proker-dept-filter" data-aos="fade-up">
      <button class="dept-filter-btn proker-filter-btn active" data-dept="all">Semua</button>
      <?php foreach($deptProkerList as $dept): ?>
        <button class="dept-filter-btn proker-filter-btn" data-dept="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="proker-list" id="prokerList" data-aos="fade-up">
      <?php foreach($prokerAll as $pk): ?>
        <div class="proker-card" data-departemen="<?= htmlspecialchars($pk['departemen']) ?>">
          <div class="proker-images">
            <img src="../../assets/image/proker/<?= htmlspecialchars($pk['gambar']) ?>" alt="<?= htmlspecialchars($pk['nama_proker']) ?>">
          </div>
          <div class="proker-details">
            <h3><?= htmlspecialchars($pk['nama_proker']) ?></h3>
            <p class="proker-desc"><?= htmlspecialchars($pk['deskripsi']) ?></p>
            <div class="proker-meta">
              <p><strong>Departemen:</strong> <?= htmlspecialchars($pk['departemen']) ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <br>
</section>

<section id="galeri" data-aos="fade-up">
    <!-- GALERI HMPWK -->
    <div class="tentang-divider">
      <div class="line"></div>
      <h2>GALERI HMPWK</h2>
      <div class="line"></div>
    </div>

    <div class="galeri-grid" id="galeriGrid" data-aos="fade-left">
      <?php if (!empty($galeriAll)): ?>
        <?php foreach($galeriAll as $idx => $g): ?>
          <div class="galeri-item" 
               role="button" 
               tabindex="0"
               data-index="<?= $idx ?>" 
               data-src="../../assets/image/galeri/<?= htmlspecialchars($g['gambar']) ?>"
               data-caption="<?= htmlspecialchars($g['keterangan'] ?? '') ?>"
               data-date="<?= !empty($g['tanggal']) ? date('d M Y', strtotime($g['tanggal'])) : '' ?>"
               title="Klik untuk memperbesar">
            <img src="../../assets/image/galeri/<?= htmlspecialchars($g['gambar']) ?>" alt="<?= htmlspecialchars($g['keterangan'] ?? 'Galeri HMPWK') ?>">
            <div class="galeri-item-caption">
              <strong><?= htmlspecialchars($g['keterangan'] ?? '') ?></strong>
              <span><?= !empty($g['tanggal']) ? date('d M Y', strtotime($g['tanggal'])) : '' ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="text-align: center; color: #888; width: 100%; padding: 2rem;">Belum ada dokumentasi galeri.</p>
      <?php endif; ?>
    </div>
    <br>
</section>

<section id="medpart">
    <!-- MEDIA PARTNER -->
    <div class="tentang-divider" data-aos="fade-up">
      <div class="line"></div>
      <h2>MEDIA PARTNER</h2>
      <div class="line"></div>
    </div>

    <div class="partner-grid" data-aos="fade-left">
      <?php foreach($partnerAll as $p): ?>
        <a href="<?= htmlspecialchars($p['link']) ?>" target="_blank" class="partner-card">
          <img src="../../assets/image/medpart/<?= htmlspecialchars($p['logo']) ?>" alt="<?= htmlspecialchars($p['nama']) ?>">
          <p><?= htmlspecialchars($p['nama']) ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

  <!-- Lightbox / Modal Galeri Foto Pop-up -->
  <div id="galeriModal" class="galeri-modal" aria-hidden="true" role="dialog" aria-label="Penampil Galeri Foto">
    <div class="galeri-modal-backdrop"></div>
    <div class="galeri-modal-container">
      <button type="button" class="galeri-modal-close" id="galeriModalClose" aria-label="Tutup foto">&times;</button>
      
      <button type="button" class="galeri-modal-nav prev" id="galeriModalPrev" aria-label="Foto Sebelumnya" title="Sebelumnya (Panah Kiri)">
        <i class="fas fa-chevron-left"></i>
      </button>

      <div class="galeri-modal-content">
        <div class="galeri-modal-image-wrapper">
          <img id="galeriModalImg" src="" alt="Foto Galeri">
        </div>
        <div class="galeri-modal-info">
          <div class="galeri-modal-text">
            <h4 id="galeriModalCaption"></h4>
            <span id="galeriModalDate"></span>
          </div>
          <div class="galeri-modal-counter" id="galeriModalCounter">1 / 1</div>
        </div>
      </div>

      <button type="button" class="galeri-modal-nav next" id="galeriModalNext" aria-label="Foto Selanjutnya" title="Selanjutnya (Panah Kanan)">
        <i class="fas fa-chevron-right"></i>
      </button>
    </div>
  </div>

  <?php include '../../includes/footer.php'; ?>


  <!-- JavaScript untuk Filter Departemen -->
  <script src="../../assets/js/main.js"></script>

  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script>
    AOS.init();
  </script>
</body>
</html>