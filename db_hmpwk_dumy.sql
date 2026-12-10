-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 10 Dec 2026 pada 13.12
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_hmpwk`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `departemen` varchar(100) NOT NULL,
  `tahun_kepengurusan` varchar(20) NOT NULL,
  `gambar` varchar(255) DEFAULT 'default.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `nama`, `jabatan`, `departemen`, `tahun_kepengurusan`, `gambar`) VALUES
(24, 'Benediktus Flori', 'Ketua Himpunan', 'TERAS', '2026', 'anggota_1794120052_321.jpg'),
(25, 'Ghinda Maulana Fitra', 'Wakil Ketua Himpunan', 'TERAS', '2026', 'anggota_1794120706_869.jpg'),
(26, 'Rini Amalia', 'Sekretaris 1', 'TERAS', '2026', 'anggota_1794120713_849.jpg'),
(27, 'Destrid Amelia Putri', 'Sekretaris 2', 'TERAS', '2026', 'anggota_1794120721_493.jpg'),
(28, 'Keysha Ayu Vahrensi', 'Bendahara 1', 'TERAS', '2026', 'anggota_1794120729_931.jpg'),
(29, 'Masayu Zasqila Salsa Nabila', 'Bendahara 2', 'TERAS', '2026', 'anggota_1794120748_744.jpg'),
(30, 'Muhammad Fatih Al Fadil', 'Kepala Departemen', 'PSDM (Pengembangan Sumber Daya Mahasiswa)', '2026', 'anggota_1794120835_304.jpg'),
(31, 'Nayla Aurelia Putri', 'Ketua Divisi Kaderisasi', 'PSDM (Pengembangan Sumber Daya Mahasiswa)', '2026', 'anggota_1794120913_571.jpg'),
(33, 'Jessica Dwi Saputri', 'Kepala Departemen', 'KOMINFO (Komunikasi, Media & Informasi)', '2026', 'anggota_1794120984_356.jpg'),
(34, 'Amirah Attamimi', 'Kepala Departemen', 'MIKAT (Minat dan Bakat)', '2026', 'anggota_1794121088_732.jpg'),
(35, 'Muhamad Rayhan Mangenre', 'Kepala Departemen', 'AGSOS (Agama dan Sosial)', '2026', 'anggota_1794121173_508.jpg'),
(36, 'Monica Wulan Patricia', 'Kepala Departemen', 'TRIPEN (Tri Dharma Perguruan Tinggi)', '2026', 'anggota_1794121212_776.jpg'),
(37, 'Naszwa Fittria', 'Kepala Departemen', 'SEKMA (Kesekretariatan Mahasiswa)', '2026', 'anggota_1794121257_925.jpg'),
(38, 'Muh. Dzaki Aszani', 'Kepala Departemen', 'HUMAKESMA (Hubungan Masyarakat dan Kesejahteraan Masyarakat)', '2026', 'anggota_1794121298_661.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `berita`
--

CREATE TABLE `berita` (
  `id_berita` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `deskripsi` text NOT NULL,
  `gambar` varchar(225) NOT NULL,
  `tanggal` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `berita`
--

INSERT INTO `berita` (`id_berita`, `judul`, `deskripsi`, `gambar`, `tanggal`) VALUES
(1, 'Mahasiswa PWK Unjuk Gigi Lewat Konsep Kota Tahan Bencana', 'Tim mahasiswa Perencanaan Wilayah dan Kota (PWK) kembali mengukir prestasi gemilang di tingkat nasional lewat inovasi penataan ruang berkelanjutan. Dalam ajang kompetisi desain kawasan yang diselenggarakan baru-baru ini, mereka berhasil merancang masterplan wilayah pesisir berbasis mitigasi bencana dan teknologi Smart City.\r\n\r\nPendekatan yang diusung memadukan analisis pemetaan Spasial (GIS) dengan tata kelola lingkungan terpadu untuk menekan risiko banjir rob sekaligus memberdayakan ekonomi masyarakat lokal. Pencapaian ini membuktikan bahwa peran mahasiswa PWK sangat strategis dalam menghadirkan solusi nyata bagi tantangan penataan ruang dan pembangunan perkotaan masa depan.', 'gis2.png', '2026-09-26'),
(2, 'Selamat & Sukses atas Prestasi TIM Mahasiswi PWK ', 'Bangga dan mengapresiasi pencapaian luar biasa dari tim mahasiswa Perencanaan Wilayah dan Kota (PWK) yang berhasil meraih penghargaan dalam ajang Sayembara Perencanaan & Desain Kawasan Nasional.\r\n\r\nInovasi bertajuk penataan kawasan ramah lingkungan dan berbasis teknologi sistem informasi geografis (GIS) ini membuktikan komitmen civitas akademika dalam menciptakan ruang kota yang inklusif, aman, dan berkelanjutan.\r\n\r\nSemoga prestasi ini terus menginspirasi dan membawa dampak positif bagi kemajuan pembangunan wilayah di Indonesia!\r\n\r\nBangga dan mengapresiasi pencapaian luar biasa dari tim mahasiswa Perencanaan Wilayah dan Kota (PWK) yang berhasil meraih penghargaan dalam ajang Sayembara Perencanaan & Desain Kawasan Nasional.\r\n\r\nInovasi bertajuk penataan kawasan ramah lingkungan dan berbasis teknologi sistem informasi geografis (GIS) ini membuktikan komitmen civitas akademika dalam menciptakan ruang kota yang inklusif, aman, dan berkelanjutan.', 'juara.png', '2026-09-29'),
(3, 'Pemerintah Kota dan PWK Resmikan Program Pemukiman Tangguh Bencana', 'Pemerintah Kota bersama Civitas Akademika PWK meresmikan program percontohan kawasan pemukiman tangguh bencana di area pesisir. Program ini dirancang untuk memperkuat daya tahan masyarakat lokal terhadap risiko abrasi dan banjir rob yang kian meningkat akibat perubahan iklim global. Dalam skema ini, dilakukan penataan ulang struktur tata ruang permukiman, pembuatan sabuk hijau berbasis tanaman mangrove, serta instalasi sistem peringatan dini banjir secara real-time. Selain perbaikan fisik, program ini juga membekali warga lokal melalui pelatihan mitigasi bencana terpadu dan simulasi evakuasi mandiri. Kolaborasi ini diharapkan dapat menjadi percontohan nasional dalam mengintegrasikan keilmuan penataan ruang dengan kearifan lokal guna mewujudkan kawasan pesisir yang aman, adaptif, tangguh, dan berkelanjutan bagi generasi mendatang.', 'perumahan.png', '2026-09-22'),
(4, 'HMPWK Gelar Lokakarya Pemetaan Spasial Lanjut Berbasis GIS', 'Himpunan Mahasiswa Perencanaan Wilayah dan Kota sukses menggelar lokakarya pemetaan spasial berbasis Geographic Information System (GIS) tingkat lanjut. Acara ini dihadiri oleh ratusan peserta dari berbagai kalangan akademisi dan praktisi tata ruang dari seluruh Indonesia. Lokakarya ini menghadirkan berbagai materi esensial, mulai dari analisis overlay tata guna lahan, pengolahan citra satelit resolusi tinggi, hingga pemodelan proyeksi pertumbuhan kawasan perkotaan berbasis data spasial real-time. Peserta juga diajak untuk melakukan praktik langsung menyusun peta zonasi serta mengidentifikasi potensi konflik pemanfaatan ruang di wilayah perkotaan. Kegiatan ini bertujuan memperkuat kapasitas teknis mahasiswa PWK agar siap menghadapi tantangan kompleksitas perencanaan pembangunan kota berbasis digital di masa kini.', 'gis.png', '2026-09-23'),
(5, 'Kajian RTH Perkotaan: Luas Terbuka Hijau Masih di Bawah Target Ideal', 'Tim peneliti PWK merilis laporan kajian komprehensif terkait efektivitas penyediaan Ruang Terbuka Hijau (RTH) di kawasan pusat perkotaan. Kajian yang berlangsung selama enam bulan ini menemukan bahwa proporsi RTH saat ini masih berada di bawah target ideal 30 persen dari total luas wilayah perkotaan. Dampaknya, terjadi peningkatan fenomena Urban Heat Island (UHI) serta penurunan kualitas resapan air tanah yang memicu genangan saat musim hujan. Tim peneliti merekomendasikan strategi konsolidasi lahan, pemanfaatan ruang vertikal seperti rooftop garden, serta pengoptimalan sempadan sungai sebagai RTH produktif. Hasil studi ini diharapkan dapat menjadi rujukan utama bagi pemerintah daerah dalam merumuskan kebijakan tata ruang yang lebih responsif terhadap isu lingkungan hidup.', 'luasanhijau.png', '2026-09-15'),
(6, 'Diskusi Publik HMPWK Bedah Tantangan Ketahanan Pangan Perkotaan', 'Departemen Kajian dan Keilmuan HMPWK sukses menyelenggarakan diskusi publik bertajuk Tantangan Urbanisasi Masa Depan dan Ketahanan Pangan Perkotaan. Diskusi ini menghadirkan para pakar perencanaan kota, akademisi, serta pejabat dari dinas tata ruang daerah untuk membedah dampak alih fungsi lahan pertanian produktif di pinggiran kota. Pesatnya laju konversi lahan menjadi kawasan permukiman dan industri dinilai merusak keseimbangan ekosistem serta mengancam ketahanan pangan lokal. Dalam diskusi interaktif ini, para narasumber menyepakati pentingnya penetapan Kawasan Pertanian Pangan Berkelanjutan (KP2B) dalam dokumen RTRW secara tegas. Rekomendasi dari forum ini akan disusun dalam bentuk policy brief dan diserahkan resmi kepada pemerintah daerah.', 'pangan.png', '2026-09-25');

-- --------------------------------------------------------

--
-- Struktur dari tabel `events`
--

CREATE TABLE `events` (
  `id_event` int(11) NOT NULL,
  `nama_event` varchar(150) NOT NULL,
  `jenis_event` varchar(30) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `waktu` date NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `kuota` int(11) DEFAULT 0,
  `pendaftaran_dibuka` tinyint(1) NOT NULL DEFAULT 1,
  `biaya` int(11) DEFAULT 0,
  `link_guide` text NOT NULL,
  `link_gc` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `events`
--

INSERT INTO `events` (`id_event`, `nama_event`, `jenis_event`, `deskripsi`, `waktu`, `gambar`, `kuota`, `pendaftaran_dibuka`, `biaya`, `link_guide`, `link_gc`) VALUES
(1, 'Seminar URBANATION 2026', 'Seminar', 'URBANITION 2026 (atau terkadang disebut Urbanation) merupakan ajang kompetisi bergengsi tingkat nasional yang berfokus pada pemetaan spasial dan observasi lingkungan perkotaan. Lomba ini dirancang sebagai wadah ilmiah bagi mahasiswa maupun generasi muda kreatif untuk terjun langsung menganalisis realitas tatanan kota modern. Rangkaian acara ini memadukan studi komparatif lapangan (lomba) dengan peningkatan wawasan teoritis melalui seminar nasional dari praktisi tata kota, salah satunya dari instansi kedinasan seperti Dinas Cipta Karya, Tata Ruang, dan Pertanahan.\r\n\r\nBerikut adalah deskripsi lengkap, linimasa, dan fokus utama kompetisi URBANITION 2026:\r\n\r\nTema UtamaTahun ini, URBANITION mengusung tema \"Dynamics of Urban Settlements\" (Dinamika Permukiman Perkotaan). \r\n\r\nTema ini menantang para peserta untuk membedah, memetakan, dan mencari solusi atas berbagai kompleksitas kawasan hunian perkotaan mulai dari tata guna lahan, kepadatan penduduk, hingga aspek keberlanjutan lingkungan.\r\n\r\nMekanisme & Bentuk LombaKompetisi ini menuntut kerja tim yang analitis dan solutif melalui tiga tahapan utama:\r\n1. Survei Lapangan (Field Survey): Peserta melakukan observasi langsung ke titik wilayah yang ditentukan untuk mengumpulkan data spasial, sosial, dan fisik lingkungan perkotaan.\r\n2. Analisis Spasial & Pemetaan: Data yang diperoleh di lapangan diolah menggunakan metode pemetaan terukur guna menganalisis dinamika serta permasalahan permukiman kota.\r\n3. Presentasi Final & Seminar: Tim yang berhasil lolos ke babak final akan mempresentasikan temuan serta solusi desain/kebijakan mereka di hadapan dewan juri, yang kemudian dirangkaikan dengan seminar interaktif.\r\n\r\nLinimasa Kegiatan (Timeline)Aktivitas kompetisi ini berjalan secara intensif dengan jadwal sebagai berikut:\r\nPendaftaran Peserta: 10 Maret – 8 April 2026 Technical Meeting (TM): 10 April 2026 Survei Lapangan Serentak: 17 April 2026 Presentasi Final, Seminar, & Pengumuman Juara: 18 April 2026\r\n\r\nOutput Lomba bagi Peserta Melalui ajang ini, peserta tidak hanya berkompetisi memperebutkan gelar juara, tetapi juga mendapatkan pengalaman praktis dalam pemetaan tata kota (spatial mapping), memperluas jaringan (networking) dengan sesama pemerhati tata ruang, serta mendapatkan sertifikasi dan ilmu langsung dari pakar tata ruang melalui sesi seminar.', '2026-12-30', 'urbanation.png', 1, 0, 0, '', 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing'),
(3, 'Seminar Nasional Penataan Ruang 2026', 'Seminar', 'Seminar Nasional Penataan Ruang 2026 merupakan forum ilmiah bergengsi yang menghadirkan akademisi, praktisi tata ruang, serta perwakilan instansi pemerintah untuk mendiskusikan dinamika regulasi tata ruang terbaru. Acara ini membedah isu-isu strategis seputar implementasi Peraturan Daerah tentang RTRW, tantangan integrasi kesesuaian kegiatan pemanfaatan ruang (KKPR), serta pemanfaatan teknologi digital dalam pengawasan ruang. Peserta akan mendapatkan pemahaman mendalam mengenai arah kebijakan penataan ruang nasional, teknik analisis regulasi, serta peluang keterlibatan publik dalam proses perencanaan. Seminar ini dirancang interaktif dengan sesi tanya jawab langsung serta pameran hasil studi kasus perencanaan tata ruang daerah dari berbagai wilayah di Indonesia.', '2026-12-26', 'tataruang.png', 150, 1, 0, '', 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing'),
(4, 'Lomba Karya Tulis Ilmiah Perencanaan Kota 2026', 'Lomba', 'Lomba Karya Tulis Ilmiah (LKTI) Perencanaan Kota Tingkat Nasional mengundang seluruh mahasiswa S1 se-Indonesia untuk menyalurkan gagasan kreatif dan solutif terkait penataan kota masa depan. Mengusung tema Inovasi Tata Ruang Ramah Lingkungan dan Berkelanjutan, kompetisi ini menantang peserta untuk merumuskan konsep perencanaan kawasan yang adaptif terhadap perubahan iklim dan inklusif bagi seluruh lapisan masyarakat. Tahapan lomba terdiri dari seleksi abstrak, pengumpulan full paper, hingga presentasi finalis di hadapan juri pakar tata ruang. Selain meraih hadiah total puluhan juta rupiah, karya-karya terbaik peserta akan dipublikasikan dalam prosiding ber-ISBN dan direkomendasikan kepada dinas terkait.', '2027-01-02', 'kti.png', 80, 1, 50000, 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing', 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing'),
(5, 'Seminar Smart City & Sustainable Urban Future 2026', 'Seminar', 'Seminar Perencanaan Smart City & Sustainable Urban Future menghadirkan para ahli perencanaan kota dan praktisi teknologi informasi untuk membahas transformasi digital dalam tata kelola perkotaan modern. Seminar ini berfokus pada implementasi teknologi Internet of Things (IoT) untuk pemantauan lingkungan, pengelolaan transportasi cerdas, serta pengolahan Big Data geospasial demi mendukung pengambilan keputusan berbasis bukti (evidence-based planning). Peserta akan menyimak pemaparan materi simulasi analisis data perkotaan, studi kasus penerapan Smart Governance di kota-kota besar dunia, serta diskusi interaktif mengenai strategi integrasi infrastruktur digital dengan dokumen perencanaan ruang nasional.', '2026-12-30', 'smartcity.png', 1, 0, 0, '', 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing'),
(6, 'Lomba Desain Kawasan Pesisir Tangguh Bencana 2026', 'Lomba', 'Lomba Desain Kawasan Pesisir Tangguh Bencana Tingkat Nasional menantang mahasiswa Perencanaan Wilayah dan Kota untuk merancang masterplan kawasan pesisir yang adaptif terhadap ancaman kenaikan permukaan air laut. Peserta dituntut menyusun tata ruang kawasan terpadu yang memadukan perlindungan ekosistem mangrove, penataan permukiman nelayan, dan penyediaan infrastruktur pemecah gelombang. Penilaian berfokus pada kedalaman analisis geospasial, kebaruan ide, fleksibilitas desain terhadap risiko abrasi, serta kelayakan ekonomi warga lokal. Seluruh tim finalis akan berkesempatan mempresentasikan karya rancangannya secara langsung di depan dewan juri ahli dan praktisi perencanaan tata ruang nasional.', '2026-12-31', 'desain.png', 50, 1, 75000, 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing', 'https://drive.google.com/file/d/1xzzRXrW6j4Z8b1zY0dWtNE_ERQ8PVsRM/view?usp=sharing');

-- --------------------------------------------------------

--
-- Struktur dari tabel `galeri`
--

CREATE TABLE `galeri` (
  `id_galeri` int(11) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `gambar` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `galeri`
--

INSERT INTO `galeri` (`id_galeri`, `keterangan`, `tanggal`, `gambar`) VALUES
(1, 'Duta Kartini', '2026-04-02', 'galeri_1794126248_661.jpg'),
(4, 'MAKRAB', '2026-02-01', 'galeri_1794126150_653.jpg'),
(6, 'Buka Bersama 2026', '2026-03-20', 'galeri_1794126288_283.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kabinet`
--

CREATE TABLE `kabinet` (
  `id_kabinet` int(11) NOT NULL,
  `nama_kabinet` varchar(150) NOT NULL,
  `deskripsi` text NOT NULL,
  `gambar` varchar(255) NOT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kabinet`
--

INSERT INTO `kabinet` (`id_kabinet`, `nama_kabinet`, `deskripsi`, `gambar`, `is_aktif`, `created_at`) VALUES
(3, 'Kabinet Api Lentera', 'Kabinet Api Lentera menggambarkan keseimbangan antara semangat yang menyala dan arah yang jelas. Kabinet ini berkomitmen menjadikan HMPWK sebagai ruang bertumbuh yang progresif, berintegritas, dan berdaya saing, sekaligus mampu memberi terang bagi seluruh mahasiswa PWK dalam proses akademik, organisasi, dan implementasi terhadap Tri Dharma Perguruan Tinggi.', 'kabinet_1796904225_323.jpg', 1, '2026-12-10 19:03:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `media_partner`
--

CREATE TABLE `media_partner` (
  `id_partner` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `logo` varchar(255) NOT NULL,
  `link` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `media_partner`
--

INSERT INTO `media_partner` (`id_partner`, `nama`, `logo`, `link`) VALUES
(1, 'Himpunan Teknologi Informasi UBB', 'hmti.png', 'https://www.instagram.com/hmti_ubb?utm_source=ig_web_button_share_sheet&stkn=ZDNlZDc0MzIxNw=='),
(2, 'BEM Fakultas Teknik UBB', 'bemfst.png', 'https://www.instagram.com/bemfst_ubb?utm_source=ig_web_button_share_sheet&stkn=ZDNlZDc0MzIxNw=='),
(3, 'Himpunan Mahasiswa Teknik Pertambangan UBB', 'himata.png', 'https://www.instagram.com/himataubb?utm_source=ig_web_button_share_sheet&stkn=ZDNlZDc0MzIxNw=='),
(6, 'Himpunan Teknologi Informasi UBB', 'hmti.png', 'https://www.instagram.com/hmti_ubb?utm_source=ig_web_button_share_sheet&stkn=ZDNlZDc0MzIxNw==');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran_event`
--

CREATE TABLE `pendaftaran_event` (
  `id_pendaftaran` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama` varchar(150) DEFAULT NULL,
  `jurusan` varchar(150) DEFAULT NULL,
  `kontak` varchar(50) DEFAULT NULL,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status_pendaftaran` enum('Pending','Diterima','Ditolak') DEFAULT 'Pending',
  `catatan` text DEFAULT NULL,
  `tanggal_daftar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pendaftaran_event`
--

INSERT INTO `pendaftaran_event` (`id_pendaftaran`, `event_id`, `user_id`, `nama`, `jurusan`, `kontak`, `bukti_pembayaran`, `status_pendaftaran`, `catatan`, `tanggal_daftar`) VALUES
(6, 1, 6, 'Rama', 'Perencanaan Wilayah dan Kota', '084546272289', NULL, 'Ditolak', 'Mohon Maaf, Kuota seminar telah terisi penuh, untuk pengembalian dana silahkan hubungi 084282827331 dengan melampirkan ss riwayat pendaftaran ini', '2026-10-14 20:44:03'),
(7, 5, 6, 'Rama', 'Perencanaan Wilayah dan Kota', '084546272289', NULL, 'Diterima', '', '2026-10-14 20:55:42'),
(10, 5, 5, 'Vegy', 'Teknologi Informasi', '081438073407', NULL, 'Ditolak', 'Mohon Maaf, Kuota seminar telah terisi penuh, untuk pengembalian dana silahkan hubungi 084282827331 dengan melampirkan ss riwayat pendaftaran ini', '2026-10-16 11:56:47'),
(11, 4, 15, 'Raditya Baswara', 'Teknologi Informasi', '0856787892886', 'bukti_4_15_1792338759.jpeg', 'Diterima', NULL, '2026-10-18 22:52:39'),
(12, 6, 16, 'Monica Wulan Patricia', 'Perencanaan Wilayah dan Kota', '085260288272', 'bukti_6_16_1792420122.jpg', 'Diterima', NULL, '2026-10-19 21:28:42'),
(13, 6, 14, 'Muhammad Albar', 'Teknologi Informasi', '0856787892886', 'bukti_6_14_1792492429.jpg', 'Ditolak', 'Mohon Maaf, Kuota seminar telah terisi penuh, untuk pengembalian dana silahkan hubungi 084282827331 dengan melampirkan ss riwayat pendaftaran ini', '2026-10-20 17:33:49'),
(14, 3, 14, 'Muhammad Albar', 'Teknologi Informasi', '0856787892886', NULL, 'Diterima', NULL, '2026-10-20 17:38:50'),
(18, 6, 22, 'Benediktus Flori', 'Perencanaan Wilayah dan Kota', '082182102954', 'bukti_6_22_1794302967.jpg', 'Diterima', NULL, '2026-11-10 16:29:27'),
(19, 6, 23, 'M. Alkhaafidh', 'Perencanaan Wilayah dan Kota', '083157678277', 'bukti_6_23_1794317187.jpg', 'Diterima', NULL, '2026-11-10 20:26:27'),
(21, 4, 24, 'Septiandi Darmawan', 'Teknologi Informasi', '083157678277', 'bukti_4_24_1794382270.png', 'Pending', 'Admin akan mengkonfirmasi pendaftaran anda paling lama dalam waktu 24 jam', '2026-11-11 14:31:10'),
(22, 6, 13, 'Muhamad Danil', 'Teknologi Informasi', '083157678277', 'bukti_6_13_1794382418.png', 'Pending', 'Admin akan mengkonfirmasi pendaftaran anda paling lama dalam waktu 24 jam', '2026-11-11 14:33:38'),
(25, 6, 5, 'vegy', 'Teknologi Informasi', '084546272289', 'bukti_6_5_1796897829.jpg', 'Diterima', NULL, '2026-12-10 17:17:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengumuman`
--

CREATE TABLE `pengumuman` (
  `id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `isi` text NOT NULL,
  `target` enum('semua','anggota','non_anggota') NOT NULL DEFAULT 'semua',
  `tanggal` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengumuman`
--

INSERT INTO `pengumuman` (`id`, `judul`, `isi`, `target`, `tanggal`, `created_at`) VALUES
(1, 'Rapat Koordinasi Pengurus HIMA PWK', 'Diharapkan kehadiran seluruh fungsionaris pengurus harian dalam persiapan tengah tahunan program kerja pada:\r\n\r\n20 Juni 2026, 15.00 WIB, Studio PWK', 'anggota', '2026-06-13', '2026-10-27 20:46:41'),
(4, 'Pengumuman Workshop Planer Ahli', 'Pendaftaran workshop menjadi planer yang hebat oleh bapak Karstunio resmi dibuka hari ini.', 'semua', '2026-08-20', '2026-10-27 20:46:41'),
(5, 'Rapat Lokarya Vol 5 - Bagian 3 (Persiapan H-2 Minggu)', 'Rapat akan membahas mengenai kemajuan persiapan dari masing-masing divisi.\r\n\r\nDrescode: bebas pantas\r\nTempat: gazebo FST\r\nWaktu: 1 Novemner 2026, 15.00 WIB. \r\n\r\nMohon untuk dapat hadir tepat waktu.', 'anggota', '2026-10-27', '2026-10-27 21:05:02'),
(8, 'Perayaan Malam Puncak Annual Event Planner x Planner Exhibition', 'Mari bergabung bersama kami dalam perayaan Annual Event Planner x Planner Exhibition di Alun Alun Merdeka Pangkal Pinang pada 20 November 2026 pukul 19.00 WIB.', 'non_anggota', '2026-10-27', '2026-10-27 21:07:47'),
(9, 'Pembagian Penghargaan Kepengurusan', 'Dalam rangka mengapresiasi para anggota kami mengajak para anggota pengurus untuk hadir dalam acara penghargaan kepengurusan 2025/2026 Pada:\r\n\r\n10 November 2026, 08.00 WIB, Studio PWK\r\n\r\nCatatatn: harap menggunakan PDH dan bisa hadir tepat waktu', 'anggota', '2026-10-27', '2026-10-27 21:07:52');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesan_kontak`
--

CREATE TABLE `pesan_kontak` (
  `id_pesan` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `tanggal_kirim` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pesan_kontak`
--

INSERT INTO `pesan_kontak` (`id_pesan`, `nama`, `email`, `pesan`, `tanggal_kirim`) VALUES
(1, 'Ahmad Fauzi', 'ahmad.fauzi@gmail.com', 'Halo pengurus HMPWK, kami dari himpunan universitas tetangga ingin mengajak kerja sama studi banding.', '2026-10-29 20:58:14'),
(2, 'Siti Nurhaliza', 'sitinur@gmail.com', 'Selamat siang, apakah seminar nasional PWK terbuka untuk mahasiswa dari luar UBB? Terima kasih.', '2026-10-28 20:58:14'),
(3, 'Askar', 'askar@gmail.com', 'hallo kak aku mau gabung hmpwk gimana caranya ya', '2026-10-29 21:12:40'),
(5, 'vernando', 'vernando@gmail.com', 'halo kak tes', '2026-11-04 01:03:23'),
(7, 'dd', 'vegyganteng131106@gmail.com', 'a', '2026-11-04 01:11:42'),
(8, 'Benediktus Flori', 'vegyganteng131106@gmail.com', 'aaa', '2026-11-10 20:31:27'),
(9, 'Benediktus Flori', 'vegyganteng131106@gmail.com', 'aaa', '2026-11-10 20:31:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `planknow`
--

CREATE TABLE `planknow` (
  `id_plan` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `isi` text NOT NULL,
  `gambar` varchar(225) NOT NULL,
  `tanggal` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `planknow`
--

INSERT INTO `planknow` (`id_plan`, `judul`, `isi`, `gambar`, `tanggal`) VALUES
(1, 'Aktivitas pertambangan timah ilegal di perairan Pantai Pasir Padi, Kota Pangkalpinang, terus menuai polemik.', 'Kehadiran ratusan Ponton Isap Produksi (PIP) jenis rajuk-tower secara masif telah memicu ketegangan sosial, ancaman kerusakan lingkungan yang nyata, hingga masalah penegakan hukum akibat operasional ilegal di luar Wilayah Izin Usaha Pertambangan (WIUP) resmi.\r\n\r\nKonflik Wilayah IUP dan Modus OperasionalAktivitas penambangan ini menuai kritik tajam karena posisinya yang sangat dekat dengan kawasan wisata, yakni berkisar 3 mil laut dari garis pantai. Investigasi lapangan mengungkapkan bahwa ratusan ponton milik badan usaha (CV) diduga sengaja dialihkan untuk menambang di depan perairan Pasir Padi secara ilegal.Pihak perusahaan pelat merah menegaskan bahwa PT Timah Tbk tidak memiliki izin operasional di wilayah Pantai Pasir Padi, melainkan di area tetangga, yaitu Laut Sampur. Namun, para oknum penambang memanfaatkan kedekatan geografis ini untuk \"bermain mata\", beroperasi melampaui batas koordinat, dan mengeksploitasi cadangan timah secara ilegal di kawasan Pasir Padi yang bukan haknya.\r\n\r\nDampak Lingkungan dan Pariwisata yang TeramputasiSebagai satu-satunya pantai wisata andalan di ibu kota Provinsi Kepulauan Bangka Belitung, Pantai Pasir Padi kini menghadapi kerusakan ekologis yang mengkhawatirkan.\r\n1. Pencemaran Air Laut: Pada saat air pasang, air laut yang dulunya bersih berubah menjadi keruh pekat dan berlumpur akibat limbah pembuangan tailing dari ratusan ponton.\r\n2. Abrasi dan Ekosistem: Operasional kapal isap memicu abrasi pantai yang parah dan menghancurkan terumbu karang serta biota laut di sekitar wilayah Tanjung Bunga hingga Sampur.\r\n3. Kerugian Pelaku Wisata: Pelaku usaha perhotelan, rumah makan, pariwisata bahari, hingga nelayan tradisional mengeluhkan penurunan pendapatan secara drastis karena wisatawan enggan berkunjung ke pantai yang telah tercemar.\r\n4. Dilema Sosial: \"Perut\" Warga vs Penegakan HukumDi balik isu lingkungan, muncul paradoks ekonomi yang memicu polarisasi di tengah masyarakat.\r\n\r\nSebagian aliansi warga masyarakat pesisir di sekitar Tanjung Bunga sempat membela aktivitas tersebut dengan alasan tuntutan isi perut dan kebutuhan ekonomi. Mereka mengklaim telah menerima dana kompensasi langsung dari operasional ponton-ponton tersebut untuk menyambung hidup.Kondisi sosial di lapangan juga semakin kompleks dengan munculnya isu saling tuduh terkait sosok koordinator lapangan (korlap) tambang ilegal. Serta penertiban berkala dari aparat gabungan yang mendeteksi adanya kerawanan sosial lain di kalangan pekerja tambang, termasuk penyalahgunaan narkotika di pesisir pantai tersebut.Respons Pemerintah dan Langkah HukumPemerintah Kota Pangkalpinang bersama kepolisian berulang kali mengambil tindakan tegas untuk meredam keresahan. Aparat terus melakukan verifikasi titik koordinat operasional tambang di perairan Sampur dan Tanjung Bunga guna memastikan tidak ada lagi ponton siluman yang menyeberang ke zona wisata Pasir Padi. Pihak berwenang menegaskan bahwa segala bentuk penambangan di luar IUP resmi merupakan tindak pidana murni yang merugikan negara dan merusak masa depan ekowisata daerah.', 'ti.png', '2026-09-26'),
(2, 'Penerapan Konsep Transit-Oriented Development (TOD) di Perkotaan', 'Transit-Oriented Development (TOD) merupakan konsep perencanaan kawasan perkotaan yang memaksimalkan pemanfaatan transportasi publik dan memusatkan hunian, area komersial, serta fasilitas umum dalam jarak tempuh berjalan kaki. Implementasi TOD bertujuan untuk mengurangi ketergantungan masyarakat pada kendaraan pribadi, menekan tingkat emisi karbon, serta mengurai kemacetan lalu lintas yang berkepanjangan di kawasan metropolitan. Dalam penerapannya, kawasan TOD memprioritaskan integrasi antarmoda transportasi, penyediaan pedisterian yang nyaman, serta pengembangan kawasan dengan pola pemanfaatan ruang campuran (mixed-use). Konsep ini tidak hanya menciptakan efisiensi pergerakan masyarakat, tetapi juga mampu mendorong pertumbuhan ekonomi lokal secara inklusif dan berkelanjutan di sekitar stasiun utama.', 'tod.png', '2026-09-26'),
(3, 'Urgensi Penyediaan Ruang Terbuka Hijau (RTH) Bagi Ekosistem Kota', 'Ruang Terbuka Hijau (RTH) memiliki peran vital dalam menjaga keseimbangan ekologis, sosial, dan estetika suatu kawasan perkotaan. Selain berfungsi sebagai paru-paru kota yang menyerap emisi karbon dioksida dan menghasilkan oksigen, RTH juga berperan penting sebagai area resapan air hujan untuk mencegah ancaman banjir tahunan. Dari dimensi sosial, RTH menyediakan ruang publik yang inklusif untuk interaksi warga, rekreasi, serta aktivitas olahraga yang mendukung kesehatan mental dan fisik masyarakat. Undang-Undang Penataan Ruang mewajibkan setiap kota menyediakan RTH minimal 30 persen dari total luas wilayahnya. Namun, keterbatasan lahan akibat pesatnya pembangunan kerap menjadi kendala utama yang memerlukan solusi inovatif seperti pembuatan taman atap dan hutan kota.', 'ruanghijau.png', '2026-09-23'),
(4, 'Strategi Penanganan Permukiman Kumuh Berbasis Masyarakat', 'Penanganan kawasan permukiman kumuh (slum area) membutuhkan pendekatan holistik dan berkelanjutan yang tidak hanya fokus pada perbaikan infrastruktur fisik, tetapi juga aspek sosial-ekonomi masyarakat. Program konsolidasi tanah dan peremajaan permukiman harus melibatkan partisipasi aktif warga lokal agar solusi yang dihadirkan tepat sasaran dan sesuai dengan kebutuhan riil di lapangan. Penataan kawasan kumuh mencakup perbaikan sanitasi lingkungan, penyediaan akses air bersih yang layak, penataan jaringan drainase, serta pembukaan akses jalan lingkungan. Langkah ini penting untuk meningkatkan derajat kesehatan masyarakat serta mengintegrasikan kembali kawasan marjinal ke dalam tatanan fungsi kota yang aman, sehat, produktif, dan berkeadilan sosial.', 'pemungkimankumuh.png', '2026-09-24'),
(5, 'Peran Sistem Informasi Geografis (SIG) dalam Perencanaan Tata Ruang', 'Sistem Informasi Geografis (SIG atau GIS) telah menjadi instrumen esensial dalam proses perencanaan, pemantauan, dan evaluasi penataan ruang wilayah perkotaan. Teknologi ini memungkinkan para perencana untuk melakukan pemetaan spasial multidimensi, menganalisis perubahan penggunaan lahan dari waktu ke waktu, serta mensimulasikan dampak keputusan tata ruang terhadap lingkungan. Dengan integrasi data geospasial yang akurat, pembuat kebijakan dapat mengidentifikasi zonasi rawan bencana, menentukan lokasi optimal untuk pembangunan infrastruktur publik, serta mengontrol laju alih fungsi lahan. Pemanfaatan GIS secara efektif meningkatkan transparansi, akurasi, dan kualitas keputusan perencanaan ruang demi terwujudnya pembangunan yang berkelanjutan.', 'gis.png', '2026-09-25');

-- --------------------------------------------------------

--
-- Struktur dari tabel `proker`
--

CREATE TABLE `proker` (
  `id_proker` int(11) NOT NULL,
  `nama_proker` varchar(200) NOT NULL,
  `deskripsi` text NOT NULL,
  `departemen` varchar(150) NOT NULL DEFAULT 'Badan Pengurus Harian',
  `gambar` varchar(255) DEFAULT 'default.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `proker`
--

INSERT INTO `proker` (`id_proker`, `nama_proker`, `deskripsi`, `departemen`, `gambar`) VALUES
(5, 'ANNUAL EVENT PLANNER IV', 'Program kerja ANNUAL EVENT PLANNER IV merupakan agenda tahunan Himpunan Mahasiswa Perencanaan Wilayah dan Kota (HMPWK) Universitas Bangka Belitung yang bertujuan untuk menjadi wadah kreatif, edukatif, dan kolaboratif bagi seluruh anggota, alumni, serta masyarakat umum. Kegiatan ini dirancang sebagai rangkaian acara yang memadukan seminar, workshop, kompetisi, dan hiburan dengan tema besar yang relevan terhadap isu-isu pembangunan wilayah, perencanaan kota, serta pengembangan komunitas.', 'TERAS', 'proker_1794123083_334.jpg'),
(6, 'PLANNER EXEBITION III', 'PLANNER EXHIBITION III adalah kegiatan pameran tahunan yang diselenggarakan oleh mahasiswa Program Studi Perencanaan Wilayah dan Kota (PWK) Himpunan Mahasiswa PWK Universitas Bangka Belitung. Acara ini bertujuan untuk menampilkan hasil karya studio perencanaan yang telah dikerjakan selama satu tahun akademik, sebagai bentuk apresiasi terhadap kreativitas, inovasi, dan kemampuan teknis mahasiswa dalam merancang konsep tata ruang dan pembangunan wilayah.', 'TERAS', 'proker_1794123145_526.jpg'),
(7, 'BINA DESA', 'Program Bina Desa Himpunan Mahasiswa Perencanaan Wilayah dan Kota (HMPWK) Universitas Bangka Belitung merupakan kegiatan pengabdian masyarakat yang bertujuan untuk mendorong pembangunan desa secara berkelanjutan melalui pendekatan partisipatif. Kegiatan ini mengajak mahasiswa untuk terjun langsung ke lapangan, bekerja sama dengan pemerintah desa, masyarakat, dan mitra terkait dalam merancang serta melaksanakan program yang bermanfaat bagi warga.', 'TERAS', 'proker_1794123177_317.jpg'),
(8, 'ARAK ARAKAN', 'Arak-Arakan HMPWK UBB adalah program kerja tahunan yang diselenggarakan oleh Himpunan Mahasiswa Perencanaan Wilayah dan Kota (HMPWK) Universitas Bangka Belitung sebagai bentuk apresiasi dan perayaan bagi para wisudawan. Kegiatan ini menjadi momen penuh semangat, kebersamaan, dan kreativitas, di mana seluruh anggota himpunan, alumni, serta mahasiswa turut berpartisipasi dalam mengiringi wisudawan menuju lokasi acara wisuda.', 'PSDM (Pengembangan Sumber Daya Mahasiswa)', 'proker_1794123326_588.jpg'),
(9, 'Video Profil HMPWK', 'Program kerja yang bertujuan untuk memperkenalkan profil, identitas, serta kegiatan HMPWK, dalam bentuk publikasikan video singkat.', 'KOMINFO (Komunikasi, Media & Informasi)', 'proker_1794124321_240.jpg'),
(11, 'Information Reminder', 'Penyampaian informasi terkini terkait hal-hal penting seputar Program Studi Perencanaan Wilayah dan Kota (PWK). Kerja sama dengan TRIPEN yang dinamakan PLANKNOW', 'KOMINFO (Komunikasi, Media & Informasi)', 'proker_1794123723_340.jpg'),
(12, 'PWK berbagi', 'Program kerja PWK berbagi merupakan proker yang diman dilaksanakan pada bulan suci Ramadan. Proker tersebut bertujuan untuk memberikan sedikit rezeki yang kida dapat kepada orang yang membutuhkan dengan harapan apapun yang kita bagikan akan mendapatkan karunia dari Tuhan Yang Maha Esa.', 'AGSOS (Agama dan Sosial)', 'proker_1794123793_197.jpg'),
(13, 'PlanKnow', 'Penyampaian informasi berupa materi maupun sekedar fyi yang akan di bagikan di media sosial HMPWK.', 'TRIPEN (Tri Dharma Perguruan Tinggi)', 'proker_1794123992_128.jpg'),
(15, 'Bea-Share', 'Mencari informasi beasiswa dan Membagikan lewat Instagram HmpwkUBB', 'HUMAKESMA (Hubungan Masyarakat dan Kesejahteraan Masyarakat)', 'proker_1794124474_784.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `surat`
--

CREATE TABLE `surat` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_lengkap` varchar(150) DEFAULT NULL,
  `nim` varchar(30) DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `jenis_surat` varchar(100) NOT NULL,
  `perihal` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `file_pengajuan` varchar(255) DEFAULT NULL,
  `file_balasan` varchar(255) DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `status` enum('Diajukan','Proses','Selesai','Ditolak') DEFAULT 'Diajukan',
  `tanggal_pengajuan` timestamp NOT NULL DEFAULT current_timestamp(),
  `tanggal_selesai` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `surat`
--

INSERT INTO `surat` (`id`, `user_id`, `nama_lengkap`, `nim`, `no_hp`, `jenis_surat`, `perihal`, `keterangan`, `file_pengajuan`, `file_balasan`, `catatan_admin`, `status`, `tanggal_pengajuan`, `tanggal_selesai`) VALUES
(1, 6, 'Rama', '1102422045', '083157678277', 'Surat Izin Kegiatan Makrab', 'Permohonan Makrab', 'Untuk makrab himpunan kak', NULL, 'surat_1_1792594469.pdf', '', 'Selesai', '2026-10-21 21:06:58', '2026-10-21 16:54:29'),
(3, 5, 'Vegy', '1102411054', '083157678277', 'Surat Keterangan aktif Organisasi', 'untuk beasiswa', 'untuk beasiswa', NULL, NULL, '', 'Proses', '2026-10-21 21:34:07', '2026-10-27 16:44:31'),
(6, 6, 'Rama', '1102422045', '083157678277', 'Surat Rekomendasi', 'Permohonan Makrab', '', NULL, NULL, 'tolong perjelas jenis surat dan perihalnya, tidak singkron ini', 'Ditolak', '2026-10-27 18:36:56', NULL),
(7, 6, 'Rama', '1102422045', '083157678277', 'Surat Tugas', 'Musyawarah Wilayah', 'Tanggal keberangkatan dinas  20-26 November, surat sudah harus selesai tanggal 18 November', NULL, NULL, '', 'Proses', '2026-10-27 18:40:28', '2026-11-08 05:04:19'),
(12, 18, 'mentari', '12312345', '083157678277', 'Surat Keterangan Aktif Organisasi', 'untuk beasiswa', 'TES', NULL, 'surat_12_1793858309.docx', '', 'Selesai', '2026-11-05 12:57:34', '2026-11-05 06:58:29'),
(13, 18, 'mentari', '12312345', '083157678277', 'Surat Rekomendasi', 'tes', 'tes', NULL, NULL, 'data kurang', 'Ditolak', '2026-11-05 12:59:49', NULL),
(15, 22, 'Benediktus Flori', '1092411026', '086856887788', 'Surat Rekomendasi', 'surat pernikahan rekomendasi rama dan rini dan jesica', 'tangggal 3', NULL, 'surat_15_1794303133.docx', '', 'Selesai', '2026-11-10 16:31:28', '2026-11-10 10:32:13'),
(16, 23, 'M. Alkhaafidh', '1092411038', '083157678277', 'Surat Keterangan Aktif Organisasi', 'Permohonan Makrab', '', NULL, 'surat_16_1794317380.docx', '', 'Selesai', '2026-11-10 20:28:52', '2026-11-10 14:29:40'),
(20, 6, 'Rama', '1102422045', '083157678277', 'Surat Keterangan Aktif Organisasi', 'beasiswa', '', NULL, 'surat_20_1796001855.pdf', '', 'Selesai', '2026-11-30 08:23:23', '2026-11-30 02:24:15'),
(21, 6, 'Rama', '1102422045', '083157678277', 'Surat Keterangan Aktif Organisasi', 'Surat untuk mendaftar beasiswa', '', NULL, NULL, NULL, 'Diajukan', '2026-12-10 17:20:49', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `nim` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('sekretaris','pubdok','anggota','non_anggota') NOT NULL DEFAULT 'non_anggota',
  `jurusan` varchar(100) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `foto` varchar(255) DEFAULT 'default.png',
  `status_verifikasi` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`);

--
-- Indeks untuk tabel `berita`
--
ALTER TABLE `berita`
  ADD PRIMARY KEY (`id_berita`);

--
-- Indeks untuk tabel `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id_event`);

--
-- Indeks untuk tabel `galeri`
--
ALTER TABLE `galeri`
  ADD PRIMARY KEY (`id_galeri`);

--
-- Indeks untuk tabel `kabinet`
--
ALTER TABLE `kabinet`
  ADD PRIMARY KEY (`id_kabinet`);

--
-- Indeks untuk tabel `media_partner`
--
ALTER TABLE `media_partner`
  ADD PRIMARY KEY (`id_partner`);

--
-- Indeks untuk tabel `pendaftaran_event`
--
ALTER TABLE `pendaftaran_event`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pesan_kontak`
--
ALTER TABLE `pesan_kontak`
  ADD PRIMARY KEY (`id_pesan`);

--
-- Indeks untuk tabel `planknow`
--
ALTER TABLE `planknow`
  ADD PRIMARY KEY (`id_plan`);

--
-- Indeks untuk tabel `proker`
--
ALTER TABLE `proker`
  ADD PRIMARY KEY (`id_proker`);

--
-- Indeks untuk tabel `surat`
--
ALTER TABLE `surat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT untuk tabel `berita`
--
ALTER TABLE `berita`
  MODIFY `id_berita` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `events`
--
ALTER TABLE `events`
  MODIFY `id_event` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `galeri`
--
ALTER TABLE `galeri`
  MODIFY `id_galeri` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `kabinet`
--
ALTER TABLE `kabinet`
  MODIFY `id_kabinet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `media_partner`
--
ALTER TABLE `media_partner`
  MODIFY `id_partner` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `pendaftaran_event`
--
ALTER TABLE `pendaftaran_event`
  MODIFY `id_pendaftaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT untuk tabel `pengumuman`
--
ALTER TABLE `pengumuman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `pesan_kontak`
--
ALTER TABLE `pesan_kontak`
  MODIFY `id_pesan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `planknow`
--
ALTER TABLE `planknow`
  MODIFY `id_plan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `proker`
--
ALTER TABLE `proker`
  MODIFY `id_proker` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT untuk tabel `surat`
--
ALTER TABLE `surat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pendaftaran_event`
--
ALTER TABLE `pendaftaran_event`
  ADD CONSTRAINT `pendaftaran_event_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id_event`) ON DELETE CASCADE,
  ADD CONSTRAINT `pendaftaran_event_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `surat`
--
ALTER TABLE `surat`
  ADD CONSTRAINT `surat_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;