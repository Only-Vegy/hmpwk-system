<?php
require_once '../../config/koneksi.php';
$msg = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $pesan = trim($_POST['pesan']);

    // Validasi Sederhana
    if(empty($nama) || empty($email) || empty($pesan)) {
        $error = "Semua kolom wajib diisi!";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        try {
            // Simpan pesan ke database pesan_kontak
            $stmt = $pdo->prepare("INSERT INTO pesan_kontak (nama, email, pesan, tanggal_kirim) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$nama, $email, $pesan]);

            // Opsional: Coba kirim email notifikasi jika konfigurasi server mendukung
            $to = "hmpwkubb@gmail.com"; 
            $subject = "Pesan Kontak Website HMPWK dari " . $nama;
            $body = "Nama Lengkap: $nama\nAlamat Email: $email\n\nPesan:\n$pesan";
            $headers = "From: noreply@hmpwkubb.com\r\nReply-To: $email\r\n";
            @mail($to, $subject, $body, $headers);

            $msg = "Terima kasih! Pesan Anda telah berhasil dikirim dan akan segera ditinjau oleh pengurus HMPWK.";
            // Kosongkan form input setelah berhasil
            $_POST['nama'] = '';
            $_POST['email'] = '';
            $_POST['pesan'] = '';
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan saat menyimpan pesan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kontak - HMPWK</title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body style="background-color: #650000; color: #ffffff;">

  <?php include '../../includes/header.php'; ?>

  
  <div class="kontak-wrapper">
    <div class="kontak-container">
      
      <!-- Kolom Kiri: Informasi Kontak -->
      <div class="kontak-info" data-aos="fade-right">
        <h2 class="kontak-title">Informasi Kontak</h2>
        <p class="kontak-desc">Kami siap melayani pertanyaan, peluang kolaborasi, maupun aspirasi terkait program kerja dan dunia perencanaan wilayah.</p>
        
        <ul class="info-list">
          <li>
            <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
            <div class="info-text">
              <strong>Sekretariat</strong>
              <p>Gedung Dharma Pengabdian C, Universitas Bangka Belitung, Jl. Kampus Terpadu - Balun Ijuk, Merawang, Bangka, 33172</p>
            </div>
          </li>
          <li>
            <div class="info-icon"><i class="fas fa-envelope"></i></div>
            <div class="info-text">
              <strong>Email</strong>
              <p>hmpwkubb@gmail.com</p>
            </div>
          </li>
          <li>
            <div class="info-icon"><i class="fab fa-whatsapp"></i></div>
            <div class="info-text">
              <strong>WhatsApp</strong>
              <p>+62 812-3456-7890</p>
            </div>
          </li>
        </ul>

        <div class="social-media-kontak">
          <strong>Media Sosial</strong>
          <div class="social-icons-kontak">
            <a href="https://www.tiktok.com/@hmpwkubb?is_from_webapp=1&sender_device=pc"><i class="fab fa-tiktok"></i></a>
            <a href="https://www.instagram.com/hmpwkubb?utm_source=ig_web_button_share_sheet&vrfl=ZDNlZDc0MzIxNw=="><i class="fab fa-instagram"></i></a>
          </div>
        </div>
      </div>

      <!-- Kolom Kanan: Form Kontak -->
      <div class="kontak-form-card" data-aos="fade-left">
        <h3>Kirim Pesan</h3>
        
        <?php if($msg): ?>
            <div style="padding: 12px; background: #d4edda; color: #155724; border-radius: 6px; margin-bottom: 15px; font-size: 0.9rem;">
                <?= $msg ?>
            </div>
        <?php endif; ?>
        <?php if($error): ?>
            <div style="padding: 12px; background: #f8d7da; color: #721c24; border-radius: 6px; margin-bottom: 15px; font-size: 0.9rem;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="form-group-kontak">
            <label>Nama Lengkap:</label>
            <input type="text" name="nama" placeholder="Masukkan nama lengkap Anda" value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>">
          </div>
          <div class="form-group-kontak">
            <label>Alamat Email:</label>
            <input type="email" name="email" placeholder="Masukkan alamat email aktif" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
          </div>
          <div class="form-group-kontak">
            <label>Pesan Anda:</label>
            <textarea name="pesan" rows="6" placeholder="Tuliskan pesan atau pertanyaan Anda di sini..."><?= isset($_POST['pesan']) ? htmlspecialchars($_POST['pesan']) : '' ?></textarea>
          </div>
          <button type="submit" class="btn-submit-kontak">Kirim Pesan</button>
        </form>
      </div>

    </div>

    <!-- Kotak Media Partner Bawah -->
    <div class="media-partner-card" data-aos="fade-up">
      <div class="media-partner-content">
        <h3>Kerja Sama Media Partner</h3>
        <p>Ingin publikasi event mahasiswa, kompetisi lokal, atau seminar Anda di kanal resmi HMPWK UBB? Hubungi departemen KOMINFO kami.</p>
      </div>
      <div class="media-partner-action">
        <!-- no hp kominfo -->
         <a href="https://wa.me/083157678277" target="_blank" class="btn-outline-kontak" title="Kirim Pesan WhatsApp">Hubungi KOMINFO</a>
      </div>
    </div>
    <br>

    <!-- Kotak Media Partner Bawah -->
    <div class="media-partner-card" data-aos="fade-up">
      <div class="media-partner-content">
        <h3>Kerja Sama & Kemitraan</h3>
        <p>Ingin menjalin kerja sama, kolaborasi program, atau audiensi dengan HMPWK UBB? Hubungi departemen HUMAS kami.</p>
      </div>
      <div class="media-partner-action">
        <!-- no hp humas -->
         <a href="https://wa.me/083157678277" target="_blank" class="btn-outline-kontak" title="Kirim Pesan WhatsApp">Hubungi HUMAS</a>
      </div>
    </div>

  </div>

  <?php include '../../includes/footer.php'; ?>
</body>
</html>