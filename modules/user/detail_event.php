<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../config/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil ID Event dari parameter URL
$id_event = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_event <= 0) {
    header("Location: ../public/event.php");
    exit;
}

// Ambil data user yang sedang login
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute([$user_id]);
$current_user = $stmt_user->fetch();

// Ambil data event dari database
$stmt_event = $pdo->prepare("SELECT * FROM events WHERE id_event = ?");
$stmt_event->execute([$id_event]);
$event = $stmt_event->fetch();

if (!$event) {
    header("Location: ../public/event.php");
    exit;
}

// Cek apakah user sudah pernah mendaftar di event ini
$stmt_check = $pdo->prepare("SELECT * FROM pendaftaran_event WHERE event_id = ? AND user_id = ?");
$stmt_check->execute([$id_event, $user_id]);
$pendaftaran_lama = $stmt_check->fetch();

// Hitung jumlah pendaftar yang sedang aktif (Pending atau Diterima)
$stmt_count = $pdo->prepare("SELECT COUNT(*) AS total FROM pendaftaran_event WHERE event_id = ? AND status_pendaftaran IN ('Pending', 'Diterima')");
$stmt_count->execute([$id_event]);
$terdaftar_count = (int)$stmt_count->fetchColumn();

$kuota_maks = (int)($event['kuota'] ?? 0);
$sisa_kuota = max(0, $kuota_maks - $terdaftar_count);
// Kuota dianggap habis jika kuota maks > 0 dan terdaftar >= kuota maks
$is_kuota_habis = ($kuota_maks > 0 && $terdaftar_count >= $kuota_maks);

$tgl_event = substr((string)($event['waktu'] ?? ''), 0, 10);
$is_waktu_lewat = ($tgl_event < date('Y-m-d'));
$is_pendaftaran_manual_tutup = (isset($event['pendaftaran_dibuka']) && (int)$event['pendaftaran_dibuka'] === 0);
$is_pendaftaran_tutup = ($is_waktu_lewat || $is_pendaftaran_manual_tutup);

$is_berbayar = isset($event['biaya']) && $event['biaya'] > 0;

$error = '';
$success = '';

// Proses form pendaftaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');

    // Validasi Form
    if ($is_waktu_lewat) {
        $error = "Mohon maaf, pendaftaran untuk event ini telah ditutup karena tanggal pelaksanaan sudah lewat.";
    } elseif ($is_pendaftaran_manual_tutup) {
        $error = "Mohon maaf, pendaftaran untuk event ini telah ditutup oleh penyelenggara.";
    } elseif ($is_kuota_habis && (!$pendaftaran_lama || $pendaftaran_lama['status_pendaftaran'] === 'Ditolak')) {
        $error = "Mohon maaf, kuota pendaftaran untuk event ini telah habis!";
    } elseif (empty($nama)) {
        $error = "Nama lengkap wajib diisi!";
    } elseif (strlen($nama) < 3) {
        $error = "Nama terlalu pendek (minimal 3 karakter)!";
    } elseif (empty($jurusan)) {
        $error = "Jurusan / Program Studi / Sekolah wajib diisi!";
    } elseif (empty($kontak)) {
        $error = "Kontak (No. WhatsApp / HP) wajib diisi!";
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $kontak)) {
        $error = "Nomor kontak tidak valid! Masukkan format nomor telepon atau WhatsApp yang benar.";
    } elseif ($pendaftaran_lama && $pendaftaran_lama['status_pendaftaran'] !== 'Ditolak') {
        $error = "Anda sudah pernah mendaftar pada event ini dengan status: " . htmlspecialchars($pendaftaran_lama['status_pendaftaran']);
    } else {
        $nama_file_bukti = $pendaftaran_lama['bukti_pembayaran'] ?? null;

        // Validasi dan Upload Bukti Pembayaran jika event berbayar
        if ($is_berbayar) {
            if (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_NO_FILE) {
                if (empty($nama_file_bukti)) {
                    $error = "Bukti pembayaran wajib diunggah untuk event berbayar!";
                }
            } else {
                $file = $_FILES['bukti_pembayaran'];
                
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error = "Terjadi kesalahan saat mengunggah file bukti pembayaran.";
                } else {
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf', 'webp'];
                    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
                    
                    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $file_mime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);

                    $max_size = 3 * 1024 * 1024; // 3 MB

                    if (!in_array($file_ext, $allowed_extensions) || !in_array($file_mime, $allowed_mimes)) {
                        $error = "Format file bukti pembayaran tidak valid! Hanya mendukung JPG, JPEG, PNG, WEBP, atau PDF.";
                    } elseif ($file['size'] > $max_size) {
                        $error = "Ukuran file bukti pembayaran terlalu besar! Maksimal 3 MB.";
                    } else {
                        // Folder tujuan bukti_pembayaran
                        $target_dir = __DIR__ . '/../../assets/image/bukti_pembayaran/';
                        if (!is_dir($target_dir)) {
                            mkdir($target_dir, 0777, true);
                        }

                        $nama_file_bukti = 'bukti_' . $id_event . '_' . $user_id . '_' . time() . '.' . $file_ext;
                        $destination = $target_dir . $nama_file_bukti;

                        if (move_uploaded_file($file['tmp_name'], $destination)) {
                            // Berhasil tersimpan di assets/image/bukti_pembayaran/
                        } else {
                            $error = "Gagal memindahkan file bukti pembayaran ke folder bukti_pembayaran!";
                        }
                    }
                }
            }
        }

        // Jika tidak ada error, simpan ke database
        if (empty($error)) {
            try {
                if ($pendaftaran_lama) {
                    // Update pendaftaran jika sebelumnya ditolak (reset status dan catatan default)
                    $catatan_default = 'Admin akan mengkonfirmasi pendaftaran anda paling lama dalam waktu 24 jam';
                    $stmt_save = $pdo->prepare("
                        UPDATE pendaftaran_event 
                        SET nama = ?, jurusan = ?, kontak = ?, bukti_pembayaran = ?, status_pendaftaran = 'Pending', catatan = ?, tanggal_daftar = NOW()
                        WHERE id_pendaftaran = ?
                    ");
                    $stmt_save->execute([$nama, $jurusan, $kontak, $nama_file_bukti, $catatan_default, $pendaftaran_lama['id_pendaftaran']]);
                } else {
                    // Insert baru dengan catatan default
                    $catatan_default = 'Admin akan mengkonfirmasi pendaftaran anda paling lama dalam waktu 24 jam';
                    $stmt_save = $pdo->prepare("
                        INSERT INTO pendaftaran_event (event_id, user_id, nama, jurusan, kontak, bukti_pembayaran, status_pendaftaran, catatan, tanggal_daftar)
                        VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, NOW())
                    ");
                    $stmt_save->execute([$id_event, $user_id, $nama, $jurusan, $kontak, $nama_file_bukti, $catatan_default]);
                }

                $success = "Selamat! Pendaftaran Anda berhasil dikirim. Silakan pantau status pendaftaran Anda secara berkala.";
                // Refresh data pendaftaran lama
                $stmt_check->execute([$id_event, $user_id]);
                $pendaftaran_lama = $stmt_check->fetch();
            } catch (PDOException $e) {
                $error = "Gagal menyimpan pendaftaran: " . $e->getMessage();
            }
        }
    }
}

// Prefill form
$prefill_nama = $_POST['nama'] ?? ($pendaftaran_lama['nama'] ?? ($current_user['nama_lengkap'] ?? ''));
$prefill_jurusan = $_POST['jurusan'] ?? ($pendaftaran_lama['jurusan'] ?? ($current_user['jurusan'] ?? ''));
$prefill_kontak = $_POST['kontak'] ?? ($pendaftaran_lama['kontak'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Event - <?= htmlspecialchars($event['nama_event']) ?></title>
  <link rel="stylesheet" href="../../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

  <?php include '../../includes/header.php'; ?>

  <div class="detail-event-wrapper">

    <!-- Tombol Kembali di Atas Judul -->
    <div class="event-back-row">
      <a href="/hmpwk-system/modules/public/event.php" class="btn-back">
        <i class="fas fa-undo-alt"></i> KEMBALI
      </a>
    </div>

    <!-- Judul Halaman DAFTAR EVENT dengan Divider Garis -->
    <div class="event-divider-header">
      <span class="line"></span>
      <h1 class="event-page-title">DAFTAR EVENT</h1>
      <span class="line"></span>
    </div>

    <!-- Poster Event -->
    <div class="event-poster-container">
      <?php 
      $poster_img = !empty($event['gambar']) ? '../../assets/image/events/' . $event['gambar'] : 'https://placehold.co/400x550/333/fff?text=Poster+Event';
      ?>
      <img src="<?= htmlspecialchars($poster_img) ?>" alt="<?= htmlspecialchars($event['nama_event']) ?>" class="event-poster-img">
    </div>

    <!-- Deskripsi Event Box -->
    <div class="event-description-card">
      <h2 class="event-desc-title"><?= htmlspecialchars($event['nama_event']) ?></h2>
      
      <div class="event-desc-body">
        <?= (htmlspecialchars($event['deskripsi'])) ?>
      </div>

      <div class="event-meta-info">
        <div><strong>Tanggal Pelaksanaan:</strong> <?= date('d F Y', strtotime($event['waktu'])) ?></div>

        <div class="event-meta-price">
          <strong>Biaya Pendaftaran:</strong> 
          <?= $is_berbayar ? 'Rp' . number_format($event['biaya'], 2, ',', '.') . '/Tim' : 'Gratis' ?>
        </div>

        <?php if (!empty(trim($event['link_guide'] ?? ''))): ?>
          <div class="event-meta-guide">
            <strong>Guide Lomba / Panduan:</strong><br>
            <a href="<?= htmlspecialchars($event['link_guide']) ?>" target="_blank">Lihat Guidebook</a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Alert Jika Pendaftaran Ditutup (Manual atau Otomatis karena Tanggal Lewat) -->
    <?php if ($is_pendaftaran_tutup): ?>
      <div class="alert-box alert-danger">
        <i class="fas fa-lock fa-lg"></i>
        <div>
          <strong>Pendaftaran Ditutup:</strong> 
          <?= $is_waktu_lewat ? 'Tanggal pelaksanaan event ini sudah lewat sehingga pendaftaran otomatis ditutup.' : 'Pendaftaran untuk event ini telah ditutup oleh penyelenggara.' ?>
        </div>
      </div>
    <?php elseif ($is_kuota_habis && (!$pendaftaran_lama || $pendaftaran_lama['status_pendaftaran'] === 'Ditolak')): ?>
      <div class="alert-box alert-danger">
        <i class="fas fa-ban fa-lg"></i>
        <div>
          <strong>Pendaftaran Ditutup:</strong> Kuota pendaftaran untuk event ini telah terisi penuh (<?= $kuota_maks ?>/<?= $kuota_maks ?> peserta).
        </div>
      </div>
    <?php endif; ?>

    <!-- Alert Notifikasi Feedback -->
    <?php if (!empty($error)): ?>
      <div class="alert-box alert-danger">
        <i class="fas fa-exclamation-triangle fa-lg"></i>
        <div><?= htmlspecialchars($error) ?></div>
      </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="alert-box alert-success">
        <i class="fas fa-check-circle fa-lg"></i>
        <div><?= htmlspecialchars($success) ?></div>
      </div>
    <?php endif; ?>

    <?php if ($pendaftaran_lama && empty($success)): ?>
      <div class="alert-box alert-info">
        <i class="fas fa-info-circle fa-lg"></i>
        <div>
          Anda telah mendaftar event ini pada <strong><?= date('d M Y, H:i', strtotime($pendaftaran_lama['tanggal_daftar'])) ?></strong>.
          <br>Status Pendaftaran: <strong><?= htmlspecialchars($pendaftaran_lama['status_pendaftaran']) ?></strong>
          <?php if ($pendaftaran_lama['status_pendaftaran'] === 'Diterima'): ?>
            <span style="color: #155724; font-weight: bold;">(Selamat, berkas Anda telah diverifikasi!)</span>
          <?php elseif ($pendaftaran_lama['status_pendaftaran'] === 'Ditolak'): ?>
            <span style="color: #153e57; font-weight: bold;">(Harap periksa riwayat pendaftaran event untuk detail alasan penolakan!)</span>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Form Pendaftaran -->
    <form action="" method="POST" enctype="multipart/form-data" id="eventRegForm">
      <fieldset <?= $is_pendaftaran_tutup ? 'disabled style="border:none; padding:0; margin:0;"' : 'style="border:none; padding:0; margin:0;"' ?>>

      <!-- Nama -->
      <div class="registration-form-group">
        <label class="registration-label" for="nama">Nama Peserta / Nama Tim:</label>
        <input 
          type="text" 
          id="nama" 
          name="nama" 
          class="registration-input" 
          placeholder="Masukkan nama lengkap Anda"
          value="<?= htmlspecialchars($prefill_nama) ?>"  
          minlength="3"
        >
      </div>

      <!-- Jurusan / Program Studi / Sekolah -->
      <div class="registration-form-group">
        <label class="registration-label" for="jurusan">Jurusan / Program Studi / Sekolah:</label>
        <input 
          type="text" 
          id="jurusan" 
          name="jurusan" 
          class="registration-input" 
          placeholder="Masukkan jurusan, program studi, atau asal sekolah Anda"
          value="<?= htmlspecialchars($prefill_jurusan) ?>" 
        >
      </div>

      <!-- Kontak -->
      <div class="registration-form-group">
        <label class="registration-label" for="kontak">Kontak:</label>
        <input 
          type="text" 
          id="kontak" 
          name="kontak" 
          class="registration-input" 
          placeholder="Contoh: 081234567890 (Nomor WhatsApp Aktif)"
          value="<?= htmlspecialchars($prefill_kontak) ?>" 
        >
      </div>

      <!-- Informasi Pembayaran (BRI & QRIS) jika event berbayar -->
      <?php if ($is_berbayar): ?>
        <div class="payment-info-container">
          <!-- <div class="bank-account-row">
            <span class="bank-logo-badge"><i class="fas fa-university"></i> BANK</span>
            <span> BRI : 023823021310238331</span>
          </div> -->

          <div class="qris-section">
            <div class="qris-label-wrap">
              <span class="qris-badge"><i class="fas fa-qrcode"></i> SCAN</span>
              <span>QRIS :</span>
            </div>
            <div class="qris-qr-box">
              <img 
                src="../../assets/image/qriss.jpeg" 
                alt="QRIS Pembayaran" 
                class="qris-qr-img"
              >
              <div class="qris-caption">Scan untuk Pembayaran Instan</div>
            </div>
          </div>
        </div>

        <!-- Bukti Pembayaran File Input -->
        <div class="registration-form-group">
          <label class="registration-label" for="bukti_pembayaran">Bukti Pembayaran:</label>
          <div class="custom-file-upload-wrapper" onclick="document.getElementById('bukti_pembayaran').click();">
            <input 
              type="file" 
              id="bukti_pembayaran" 
              name="bukti_pembayaran" 
              class="file-upload-hidden"
              accept=".jpg,.jpeg,.png,.webp,.pdf"
              <?= empty($pendaftaran_lama['bukti_pembayaran']) ? '' : '' ?>
              onchange="updateFileName(this)"
            > 
            <!-- ? 'required' : '' -->
            <div class="file-upload-text" id="fileUploadLabel">
              <?= !empty($pendaftaran_lama['bukti_pembayaran']) ? htmlspecialchars($pendaftaran_lama['bukti_pembayaran']) : 'Pilih file bukti transfer (JPG, PNG, PDF, Maks 3MB)' ?>
            </div>
            <button type="button" class="btn-file-browse">Pilih File</button>
          </div>
        </div>
      <?php endif; ?>
      </fieldset>

      <!-- Tombol Submit DAFTAR -->
      <div class="submit-button-wrap">
        <?php if ($is_pendaftaran_tutup): ?>
          <button type="button" class="btn-submit-registration" disabled style="background-color: #64748b; color: #ffffff; cursor: not-allowed; box-shadow: none;">
            <i class="fas fa-lock"></i> PENDAFTARAN DITUTUP
          </button>
        <?php elseif ($is_kuota_habis && (!$pendaftaran_lama || $pendaftaran_lama['status_pendaftaran'] === 'Ditolak')): ?>
          <button type="button" class="btn-submit-registration" disabled style="background-color: #999; color: #eee; cursor: not-allowed; box-shadow: none;">
            KUOTA PENUH
          </button>
        <?php else: ?>
          <button type="submit" class="btn-submit-registration">
            <?= ($pendaftaran_lama && $pendaftaran_lama['status_pendaftaran'] === 'Ditolak') ? 'DAFTAR ULANG' : 'DAFTAR' ?>
          </button>
        <?php endif; ?>
      </div>

    </form>

  </div>

  <?php include '../../includes/footer.php'; ?>

  <script>
    function updateFileName(input) {
      const label = document.getElementById('fileUploadLabel');
      if (input.files && input.files.length > 0) {
        const file = input.files[0];
        const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
        
        // Validasi Ukuran File secara Client-side
        if (file.size > 3 * 1024 * 1024) {
          alert('Ukuran file terlalu besar! Maksimal 3 MB.');
          input.value = '';
          label.textContent = 'Pilih file bukti transfer (JPG, PNG, PDF, Maks 3MB)';
          return;
        }

        // Validasi Ekstensi File
        const allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExts.includes(ext)) {
          alert('Format file tidak didukung! Pilih format JPG, PNG, WEBP, atau PDF.');
          input.value = '';
          label.textContent = 'Pilih file bukti transfer (JPG, PNG, PDF, Maks 3MB)';
          return;
        }

        label.textContent = file.name + ' (' + fileSizeMB + ' MB)';
        label.style.color = '#111111';
        label.style.fontWeight = '600';
      } else {
        label.textContent = 'Pilih file bukti transfer (JPG, PNG, PDF, Maks 3MB)';
        label.style.color = '#555555';
        label.style.fontWeight = 'normal';
      }
    }

    // Validasi No Kontak secara Client-side
    document.getElementById('eventRegForm').addEventListener('submit', function(e) {
      const kontak = document.getElementById('kontak').value.trim();
      const phoneRegex = /^[0-9+\-\s]{8,20}$/;
      if (!phoneRegex.test(kontak)) {
        alert('Format nomor kontak tidak valid! Masukkan nomor telepon/WhatsApp yang benar (8-20 digit angka).');
        e.preventDefault();
        document.getElementById('kontak').focus();
        return false;
      }
    });
  </script>
</body>
</html>
