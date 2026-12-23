-- ============================================================
--  DATABASE WEBSITE BEM & HIMPUNAN MAHASISWA
--  Politeknik PGRI Banten (POLGRI)
--  Versi : 1.0
--  Kiblat: polgri.ac.id
--  Import : phpMyAdmin > Import > pilih file ini > Go
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ------------------------------------------------------------
--  DATABASE
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `bem_polgri` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bem_polgri`;

DROP TABLE IF EXISTS `members`;
DROP TABLE IF EXISTS `organizations`;
DROP TABLE IF EXISTS `agenda`;
DROP TABLE IF EXISTS `photos`;
DROP TABLE IF EXISTS `albums`;
DROP TABLE IF EXISTS `videos`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `prodi`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

-- ------------------------------------------------------------
--  1. PENGGUNA / ADMIN
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`    VARCHAR(50)  NOT NULL,
  `name`        VARCHAR(100) NOT NULL,
  `email`       VARCHAR(100) DEFAULT NULL,
  `password`    VARCHAR(255) NOT NULL,
  `role`        ENUM('admin','editor') NOT NULL DEFAULT 'admin',
  `avatar`      VARCHAR(255) DEFAULT NULL,
  `last_login`  DATETIME     DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  2. PENGATURAN SITUS (key - value)
-- ------------------------------------------------------------
CREATE TABLE `settings` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key`  VARCHAR(50)  NOT NULL,
  `setting_value` TEXT        DEFAULT NULL,
  `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  3. PROGRAM STUDI (mengikuti polgri.ac.id)
-- ------------------------------------------------------------
CREATE TABLE `prodi` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`        VARCHAR(20)  NOT NULL,
  `name`        VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(140) NOT NULL,
  `level`       ENUM('D3','S1') NOT NULL DEFAULT 'D3',
  `description` TEXT         DEFAULT NULL,
  `icon`        VARCHAR(40)  DEFAULT NULL,
  `color`       VARCHAR(20)  DEFAULT '#1e3a8a',
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_prodi_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  4. KATEGORI (berita / artikel)
-- ------------------------------------------------------------
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(100) NOT NULL,
  `type`        ENUM('berita','artikel') NOT NULL DEFAULT 'berita',
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  5. BERITA & ARTIKEL
-- ------------------------------------------------------------
CREATE TABLE `posts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`  INT UNSIGNED DEFAULT NULL,
  `prodi_id`     INT UNSIGNED DEFAULT NULL,
  `author_id`    INT UNSIGNED DEFAULT NULL,
  `type`         ENUM('berita','artikel') NOT NULL DEFAULT 'berita',
  `title`        VARCHAR(255) NOT NULL,
  `slug`         VARCHAR(280) NOT NULL,
  `excerpt`      VARCHAR(500) DEFAULT NULL,
  `content`      LONGTEXT     DEFAULT NULL,
  `image`        VARCHAR(255) DEFAULT NULL,
  `status`       ENUM('draft','published') NOT NULL DEFAULT 'published',
  `is_featured`  TINYINT(1)   NOT NULL DEFAULT 0,
  `views`        INT UNSIGNED NOT NULL DEFAULT 0,
  `published_at` DATETIME     DEFAULT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_posts_slug` (`slug`),
  KEY `idx_posts_type_status` (`type`,`status`),
  KEY `idx_posts_published` (`published_at`),
  KEY `idx_posts_category` (`category_id`),
  CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_posts_prodi`    FOREIGN KEY (`prodi_id`)    REFERENCES `prodi` (`id`)       ON DELETE SET NULL,
  CONSTRAINT `fk_posts_author`   FOREIGN KEY (`author_id`)   REFERENCES `users` (`id`)       ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  6. VIDEO
-- ------------------------------------------------------------
CREATE TABLE `videos` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`        VARCHAR(255) NOT NULL,
  `slug`         VARCHAR(280) NOT NULL,
  `description`  TEXT         DEFAULT NULL,
  `url`          VARCHAR(255) DEFAULT NULL,
  `thumbnail`    VARCHAR(255) DEFAULT NULL,
  `category`     VARCHAR(80)  DEFAULT 'Kampus',
  `duration`     VARCHAR(20)  DEFAULT NULL,
  `status`       ENUM('draft','published') NOT NULL DEFAULT 'published',
  `views`        INT UNSIGNED NOT NULL DEFAULT 0,
  `published_at` DATETIME     DEFAULT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_videos_slug` (`slug`),
  KEY `idx_videos_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  7. ARSIP ALBUM & 8. FOTO
-- ------------------------------------------------------------
CREATE TABLE `albums` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(200) NOT NULL,
  `slug`        VARCHAR(240) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `cover`       VARCHAR(255) DEFAULT NULL,
  `location`    VARCHAR(150) DEFAULT NULL,
  `taken_at`    DATE         DEFAULT NULL,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_albums_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `photos` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `album_id`   INT UNSIGNED NOT NULL,
  `filename`   VARCHAR(255) NOT NULL,
  `caption`    VARCHAR(255) DEFAULT NULL,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_photos_album` (`album_id`),
  CONSTRAINT `fk_photos_album` FOREIGN KEY (`album_id`) REFERENCES `albums` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  9. AGENDA KEGIATAN
-- ------------------------------------------------------------
CREATE TABLE `agenda` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(220) NOT NULL,
  `slug`        VARCHAR(260) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `image`       VARCHAR(255) DEFAULT NULL,
  `location`    VARCHAR(150) DEFAULT NULL,
  `category`    VARCHAR(80)  DEFAULT 'Kegiatan',
  `start_date`  DATE         DEFAULT NULL,
  `end_date`    DATE         DEFAULT NULL,
  `time_start`  VARCHAR(10)  DEFAULT NULL,
  `time_end`    VARCHAR(10)  DEFAULT NULL,
  `status`      ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_agenda_slug` (`slug`),
  KEY `idx_agenda_date` (`start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  10. ORGANISASI (BEM / HIMPUNAN / UKM)
-- ------------------------------------------------------------
CREATE TABLE `organizations` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`        ENUM('bem','hm','ukm') NOT NULL DEFAULT 'bem',
  `name`        VARCHAR(160) NOT NULL,
  `abbreviation` VARCHAR(30) DEFAULT NULL,
  `prodi_id`    INT UNSIGNED DEFAULT NULL,
  `slug`        VARCHAR(180) NOT NULL,
  `tagline`     VARCHAR(255) DEFAULT NULL,
  `description` TEXT         DEFAULT NULL,
  `vision`      TEXT         DEFAULT NULL,
  `mission`     TEXT         DEFAULT NULL,
  `image`       VARCHAR(255) DEFAULT NULL,
  `email`       VARCHAR(100) DEFAULT NULL,
  `instagram`   VARCHAR(100) DEFAULT NULL,
  `period`      VARCHAR(30)  DEFAULT NULL,
  `status`      TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_org_slug` (`slug`),
  KEY `idx_org_type` (`type`),
  KEY `idx_org_prodi` (`prodi_id`),
  CONSTRAINT `fk_org_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
--  11. STRUKTUR / PENGURUS ORGANISASI
-- ------------------------------------------------------------
CREATE TABLE `members` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `org_id`     INT UNSIGNED NOT NULL,
  `name`       VARCHAR(120) NOT NULL,
  `position`   VARCHAR(120) NOT NULL,
  `group_name` VARCHAR(80)  DEFAULT 'Pimpinan',
  `nim`        VARCHAR(30)  DEFAULT NULL,
  `major`      VARCHAR(120) DEFAULT NULL,
  `photo`      VARCHAR(255) DEFAULT NULL,
  `instagram`  VARCHAR(100) DEFAULT NULL,
  `email`      VARCHAR(100) DEFAULT NULL,
  `phone`      VARCHAR(30)  DEFAULT NULL,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_members_org` (`org_id`),
  CONSTRAINT `fk_members_org` FOREIGN KEY (`org_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  SEED DATA
-- ============================================================
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
--  PENGGUNA
--  Login : admin / admin123   (Administrator)
--          redaksi / redaksi123 (Editor)
-- ------------------------------------------------------------
INSERT INTO `users` (`id`,`username`,`name`,`email`,`password`,`role`) VALUES
(1,'admin','Administrator BEM','admin@bem.polgri.ac.id','$2b$10$0KOjZRJmJ2lBB13aLAmZmezr1RvczkgSMZeVee3nPxXmGPOJZcWte','admin'),
(2,'redaksi','Redaksi Media BEM','redaksi@bem.polgri.ac.id','$2b$10$YOGdHnAVkg7YOYHs0sKW4umOWkUV.dx8cw7yDq3xr5MVHNASzljAq','editor');

-- ------------------------------------------------------------
--  PENGATURAN SITUS
-- ------------------------------------------------------------
INSERT INTO `settings` (`id`,`setting_key`,`setting_value`) VALUES
(1,'site_name','BEM & Himpunan Mahasiswa POLGRI'),
(2,'site_short','BEM POLGRI'),
(3,'site_tagline','Kolaborasi Mahasiswa untuk Kampus yang Lebih Baik'),
(4,'site_description','Portal resmi Badan Eksekutif Mahasiswa, Himpunan Mahasiswa, dan UKM Politeknik PGRI Banten. Mencakup berita, artikel, agenda kegiatan, galeri album, video, dan struktur keorganisasian.'),
(5,'logo','assets/img/logo.svg'),
(6,'contact_email','bem.polgri@gmail.com'),
(7,'contact_phone','0812-3456-7890'),
(8,'campus_phone','(0254) 8493 568'),
(9,'address','Jl. Raya Serang Cilegon KM 12, Serdang, Kec. Kramatwatu, Kab. Serang, Banten 42161'),
(10,'instagram','https://instagram.com/bem.polgri'),
(11,'youtube','https://youtube.com/@polgribanten'),
(12,'tiktok','https://tiktok.com/@bem.polgri'),
(13,'twitter','https://x.com/bempolgri'),
(14,'facebook','https://facebook.com/bem.polgri'),
(15,'whatsapp','https://wa.me/6281234567890'),
(16,'period','2026/2027'),
(17,'footer_text','Dibangun dengan semangat kolaborasi oleh Pengurus BEM & Himpunan Mahasiswa Politeknik PGRI Banten.'),
(18,'registration_url','https://polgri.ac.id'),
(19,'campus_url','https://polgri.ac.id'),
(20,'maps_url','https://maps.google.com/?q=Politeknik+PGRI+Banten');

-- ------------------------------------------------------------
--  PROGRAM STUDI  (sumber: polgri.ac.id)
-- ------------------------------------------------------------
INSERT INTO `prodi` (`id`,`code`,`name`,`slug`,`level`,`description`,`icon`,`color`,`sort_order`) VALUES
(1,'S1BD','S1 - Terapan Bisnis Digital','s1-terapan-bisnis-digital','S1','Membentuk lulusan unggul dan inovatif di bidang bisnis digital, siap bersaing hingga tingkat ASEAN dengan bekal digital marketing, data analyst, dan kewirausahaan digital.','cpu','#2563eb',1),
(2,'S1MSDM','S1 - Terapan Manajemen Sumber Daya Manusia Sektor Publik','s1-terapan-msdm','S1','Menyiapkan profesional SDM yang kompeten dalam perencanaan, pengembangan, dan pengelolaan sumber daya manusia pada sektor publik maupun industri.','users','#7c3aed',2),
(3,'S1BMR','S1 - Terapan Bisnis dan Manajemen Ritel','s1-terapan-bisnis-dan-manajemen-ritel','S1','Mengembangkan keterampilan praktis dalam pengelolaan bisnis ritel, manajemen toko, pemasaran, dan kewirausahaan yang aplikatif.','shopping-cart','#0d9488',3),
(4,'D3TM','D3 - Teknik Mesin','d3-teknik-mesin','D3','Menghasilkan teknisi madya yang terampil di bidang permesinan, manufaktur, perawatan, dan rekayasa industri di kawasan industri Banten.','settings','#ea580c',4),
(5,'D3TE','D3 - Teknik Elektronika','d3-teknik-elektronika','D3','Membekali mahasiswa dengan kemampuan elektronika, telekomunikasi, IoT, robotika, dan sistem kontrol untuk kebutuhan industri 4.0.','zap','#dc2626',5),
(6,'D3MI','D3 - Manajemen Informatika','d3-manajemen-informatika','D3','Menyiapkan tenaga profesional pemrograman, jaringan, basis data, dan pengelolaan informasi yang siap kerja sejak lulus.','code','#1d4ed8',6);

-- ------------------------------------------------------------
--  KATEGORI
-- ------------------------------------------------------------
INSERT INTO `categories` (`id`,`name`,`slug`,`type`,`description`) VALUES
(1,'Kegiatan Kampus','kegiatan-kampus','berita','Liputan kegiatan kampus dan kemahasiswaan'),
(2,'Prestasi','prestasi','berita','Capaian dan penghargaan mahasiswa'),
(3,'Pengumuman','pengumuman','berita','Informasi resmi dan pengumuman penting'),
(4,'Organisasi','organisasi','berita','Kabar BEM, Himpunan, dan UKM'),
(5,'Opini','opini','artikel','Gagasan dan pendapat mahasiswa'),
(6,'Panduan','panduan','artikel','Tips, tutorial, dan panduan mahasiswa');

-- ------------------------------------------------------------
--  BERITA & ARTIKEL
-- ------------------------------------------------------------
INSERT INTO `posts` (`id`,`category_id`,`prodi_id`,`author_id`,`type`,`title`,`slug`,`excerpt`,`content`,`image`,`status`,`is_featured`,`views`,`published_at`) VALUES
(1,4,NULL,1,'berita',
'Pelantikan Pengurus BEM & Himpunan Mahasiswa Periode 2026/2027 Resmi Digelar',
'pelantikan-pengurus-bem-himpunan-mahasiswa-periode-2026-2027',
'Pengurus BEM dan enam himpunan mahasiswa program studi resmi dilantik oleh Wakil Direktur III POLGRI untuk mengemban amanah satu periode kepengurusan.',
'<p>Badan Eksekutif Mahasiswa (BEM) Politeknik PGRI Banten bersama enam Himpunan Mahasiswa program studi resmi dilantik pada Jumat, 15 Oktober 2026 di Aula Kampus POLGRI. Prosesi pelantikan dihadiri oleh Wakil Direktur III, para Ketua Program Studi, dosen pendamping kemahasiswaan, serta ratusan mahasiswa dari enam program studi.</p>
<h2>Satu Pimpinan, Enam Himpunan</h2>
<p>Pelantikan kali ini mengusung tema <strong>&quot;Kolaborasi Mahasiswa untuk Kampus yang Lebih Baik&quot;</strong>. Tema tersebut dipilih sebagai penanda semangat kepengurusan yang tidak lagi bekerja sendiri-sendiri, melainkan membangun sinergi antara BEM, himpunan di setiap prodi, serta Unit Kegiatan Mahasiswa.</p>
<p>Enam himpunan yang dilantik adalah HIMABID (Bisnis Digital), HIMASEP (Manajemen SDM Sektor Publik), HIMABER (Bisnis dan Manajemen Ritel), HMTM (Teknik Mesin), HME (Teknik Elektronika), dan HMMI (Manajemen Informatika).</p>
<blockquote>Kalian dipilih bukan karena paling pandai, tapi karena paling siap mengabdi. Jadikan organisasi sebagai ruang belajarmu yang paling jujur.</blockquote>
<h2>Janji Pengurus</h2>
<p>Dalam sambutannya, Ketua Umum BEM periode 2026/2027 menegaskan empat komitmen kepengurusan:</p>
<ul>
<li>Meningkatkan kualitas advokasi kebutuhan mahasiswa;</li>
<li>Menyelenggarakan kegiatan kemahasiswaan yang inklusif dan terbuka untuk semua prodi;</li>
<li>Membangun kewirausahaan mahasiswa melalui program UKM dan kelas kreatif;</li>
<li>Menjaga transparansi pengelolaan anggaran organisasi.</li>
</ul>
<p>Selamat bertugas kepada seluruh pengurus. Semoga amanah ini membawa dampak nyata bagi mahasiswa Politeknik PGRI Banten.</p>',
'placeholder.php?w=1200&h=675&t=Pelantikan+BEM+2026&c=1','published',1,486,'2026-10-15 09:30:00'),

(2,3,NULL,1,'berita',
'Open Recruitment Pengurus BEM, Himpunan, dan UKM Tahun Akademik 2026/2027',
'open-recruitment-pengurus-bem-himpunan-ukm-2026-2027',
'Kesempatan terbuka bagi seluruh mahasiswa POLGRI untuk bergabung menjadi pengurus BEM, himpunan prodi, dan Unit Kegiatan Mahasiswa.',
'<p>Badan Eksekutif Mahasiswa Politeknik PGRI Banten membuka pendaftaran calon pengurus untuk periode kepengurusan 2026/2027. Pendaftaran dibuka untuk seluruh mahasiswa aktif dari enam program studi, baik jenjang D3 maupun S1 Terapan.</p>
<h2>Jadwal Pendaftaran</h2>
<ul>
<li>Pendaftaran: 20 - 30 September 2026</li>
<li>Seleksi administrasi: 1 - 3 Oktober 2026</li>
<li>Wawancara dan tes tertulis: 5 - 8 Oktober 2026</li>
<li>Pengumuman: 12 Oktober 2026</li>
</ul>
<h2>Posisi yang Dibuka</h2>
<p>Tersedia posisi pada BEM (departemen internal, eksternal, kaderisasi, kewirausahaan, informasi dan komunikasi, minat bakat, sosial, advokasi), himpunan mahasiswa tiap prodi, serta 12 Unit Kegiatan Mahasiswa yang tersebar di bidang olahraga, seni, kewirausahaan, dan teknologi.</p>
<blockquote>Pendaftaran gratis. Yang dibutuhkan bukan pengalaman organisasi, tapi kemauan untuk belajar dan konsistensi.</blockquote>
<h2>Cara Mendaftar</h2>
<p>Isi formulir pendaftaran yang tersedia di sekretariat BEM lantai 2 Gedung Serbaguna, atau hubungi contact person melalui WhatsApp di nomor yang tertera pada halaman kontak. Lampirkan scan KTM, transkrip nilai sementara, dan esai singkat maksimal 500 kata tentang alasan bergabung.</p>',
'placeholder.php?w=1200&h=675&t=Open+Recruitment+2026&c=3','published',1,742,'2026-09-20 08:00:00'),

(3,1,NULL,1,'berita',
'Rekap PKKMB 2026: Hari Pertama, Cerita Pertama',
'rekap-pkkmb-2026-hari-pertama-cerita-pertama',
'Empat hari pengenalan kehidupan kampus mahasiswa baru POLGRI 2026 penuh antusiasme, dari pembekalan materi hingga kegiatan kebersamaan.',
'<p>Hari pertama, cerita pertama. Memulai langkah baru, bertemu orang-orang baru, dan menciptakan momen yang akan selalu diingat. PKKMB Politeknik PGRI Banten 2026 berlangsung pada 14 - 17 September 2026 dengan diikuti oleh ratusan mahasiswa baru dari enam program studi.</p>
<h2>Awal dari Segalanya</h2>
<p>Selama empat hari, mahasiswa baru mendapatkan pembekalan materi kebangsaan, etika kehidupan kampus, pengenalan organisasi kemahasiswaan, hingga kegiatan kebersamaan yang dirancang untuk mempererat keakraban antar prodi.</p>
<p>Pada sesi pengenalan organisasi, pengurus BEM dan himpunan memperkenalkan struktur keorganisasian sekaligus membuka ruang tanya jawab. Banyak mahasiswa baru yang tertarik untuk langsung mendaftar sebagai anggota himpunan di prodi masing-masing.</p>
<h2>Pesan untuk Maba</h2>
<blockquote>Jangan takut salah, jangan takut bertanya. Empat tahun ke depan kalian akan bertumbuh di tempat yang sama, jadi mulailah dengan berani.</blockquote>
<p>Sampai jumpa di kegiatan berikutnya, dan jangan lupa absen di kolom komentar: momen PKKMB hari ke berapa yang paling berkesan buat kamu?</p>',
'placeholder.php?w=1200&h=675&t=PKKMB+2026&c=2','published',0,391,'2026-09-14 10:00:00'),

(4,1,NULL,2,'berita',
'BEM POLGRI Gelar Bakti Sosial dan Donor Darah di Kramatwatu',
'bem-polgri-gelar-bakti-sosial-dan-donor-darah-kramatwatu',
'Aksi sosial pengurus BEM bersama PMI Kabupaten Serang menyalurkan bantuan dan menerima pendonor darah dari mahasiswa serta warga sekitar kampus.',
'<p>Sebagai bagian dari program kerja Departemen Sosial dan Pengabdian Mahasiswa, BEM Politeknik PGRI Banten menyelenggarakan bakti sosial sekaligus donor darah pada Sabtu, 8 November 2026 di area aula kampus dan balai Desa Kramatwatu.</p>
<h2>Kolaborasi dengan PMI</h2>
<p>Kegiatan ini bekerja sama dengan Palang Merah Indonesia (PMI) Kabupaten Serang. Dalam satu hari, terkumpul 64 kantong darah dari mahasiswa, dosen, dan warga sekitar kampus. Selain donor darah, panitia juga membagikan paket sembako untuk 120 kepala keluarga di wilayah Kecamatan Kramatwatu.</p>
<h2>Kegiatan Pendukung</h2>
<ul>
<li>Pemeriksaan gula darah dan tekanan darah gratis;</li>
<li>Donor darah bersama PMI Kabupaten Serang;</li>
<li>Penyaluran paket sembako kepada warga terdampak;</li>
<li>Pembagian buku dan alat tulis untuk anak sekolah dasar.</li>
</ul>
<p>Ketua Umum BEM menyampaikan bahwa bakti sosial akan dijadikan agenda rutin tiap semester sebagai wujud kepedulian mahasiswa terhadap lingkungan sekitar kampus.</p>',
'placeholder.php?w=1200&h=675&t=Bakti+Sosial&c=4','published',0,512,'2026-11-08 14:00:00'),

(5,2,4,1,'berita',
'HMTM POLGRI Raih Juara II Lomba Karya Tulis Ilmiah Tingkat Provinsi Banten',
'hmtm-polgri-juara-ii-lomba-karya-tulis-ilmiah-provinsi',
'Tim Himpunan Mahasiswa Teknik Mesin POLGRI meraih juara II pada lomba karya tulis ilmiah tingkat provinsi dengan inovasi mesin pencacah sampah organik.',
'<p>Kabar membanggakan datang dari Himpunan Mahasiswa Teknik Mesin (HMTM) Politeknik PGRI Banten. Tim yang terdiri dari tiga mahasiswa program studi D3 Teknik Mesin meraih <strong>Juara II</strong> Lomba Karya Tulis Ilmiah tingkat Provinsi Banten pada 3 November 2026 di Serang.</p>
<h2>Inovasi Mesin Pencacah Sampah Organik</h2>
<p>Karya tulis berjudul &quot;Rancang Bangun Mesin Pencacah Sampah Organik Berdaya Rendah untuk Pemukiman Padat&quot; berhasil melampaui 42 peserta dari berbagai perguruan tinggi se-Banten. Mesin ini dirancang hemat energi, mudah diproduksi, dan cocok untuk pengolahan sampah skala rumah tangga.</p>
<blockquote>Kami menguji prototipe langsung di workshop kampus selama dua bulan. Yang membedakan adalah sisi kepraktisannya bagi warga.</blockquote>
<h2>Dukungan Kampus</h2>
<p>Tim berterima kasih kepada dosen pembimbing dan BEM POLGRI yang telah membantu pendanaan pembuatan prototipe. Kemenangan ini sekaligus menjadi modal bagi HMTM untuk tampil pada ajang nasional tahun depan.</p>',
'placeholder.php?w=1200&h=675&t=Juara+KTI&c=5','published',1,628,'2026-11-03 16:20:00'),

(6,1,4,2,'berita',
'Kunjungan Industri Mahasiswa Teknik Mesin ke PT Chandra Asri Petrochemical',
'kunjungan-industri-teknik-mesin-pt-chandra-asri-petrochemical',
'Program kerja tahunan HMTM membawa mahasiswa mengenal langsung proses produksi dan budaya kerja di salah satu petrokimia terbesar di Banten.',
'<p>Kunjungan industri merupakan salah satu program kerja yang dilaksanakan setiap tahun di setiap program studi Politeknik PGRI Banten. Peserta kunjungan industri kali ini merupakan seluruh mahasiswa program studi D3 Teknik Mesin yang dilaksanakan pada 12 Februari 2026 di PT Chandra Asri Petrochemical, Cilegon.</p>
<h2>Tujuan Kegiatan</h2>
<p>Kunjungan ini bertujuan meningkatkan pengetahuan dan wawasan mahasiswa tentang dunia industri, menumbuhkan kepercayaan diri, serta memberikan pengalaman langsung tentang dunia kerja yang sesungguhnya.</p>
<ul>
<li>Pengenalan proses produksi dan sistem kontrol pabrik;</li>
<li>Diskusi bersama engineer tentang standar keselamatan kerja (K3);</li>
<li>Pengamatan penerapan perawatan mesin preventif dan prediktif;</li>
<li>Sesi tanya jawab seputar peluang karier lulusan politeknik.</li>
</ul>
<p>Setelah kegiatan selesai, peserta wajib membuat laporan kunjungan sebagai syarat memperoleh sertifikat. Secara keseluruhan peserta cukup aktif dalam mengikuti kegiatan, terbukti dari diskusi dan tanya jawab sepanjang kunjungan.</p>',
'placeholder.php?w=1200&h=675&t=Kunjungan+Industri&c=6','published',0,405,'2026-02-12 09:00:00'),

(7,1,NULL,1,'berita',
'Seminar Parenting dan Karier Mahasiswa Sukses Digelar di Aula Kampus',
'seminar-parenting-dan-karier-mahasiswa-sukses-digelar',
'Lebih dari 200 peserta menghadiri seminar yang mempertemukan mahasiswa, orang tua, dan praktisi karier untuk membahas masa depan generasi muda.',
'<p>Aula Kampus Politeknik PGRI Banten kembali dipenuhi peserta pada 21 Mei 2026 dalam kegiatan <strong>Seminar Parenting dan Karier Mahasiswa</strong> yang diinisiasi oleh BEM bersama Unit Pelaksana Teknis Kemahasiswaan.</p>
<h2>Memahami Anak dari Sisi Orang Tua</h2>
<p>Sesi pertama membahas komunikasi orang tua dan anak di era digital. Narasumber menekankan pentingnya pendampingan tanpa mengambil alih keputusan mahasiswa dalam memilih jalur karier.</p>
<h2>Menyiapkan Karier Sejak Dini</h2>
<p>Sesi kedua membedah jalur karier lulusan politeknik, mulai dari magang, bekerja, hingga membuka usaha. Materi dilengkapi dengan klinik CV dan simulasi wawancara kerja yang dibuka untuk umum.</p>
<blockquote>Karier bukan sesuatu yang tiba-tiba datang setelah lulus, tapi hasil dari keputusan kecil yang diambil sejak semester pertama.</blockquote>
<p>Acara berlangsung pukul 08.00 - 12.00 WIB dan ditutup dengan pemberian sertifikat kepada seluruh peserta.</p>',
'placeholder.php?w=1200&h=675&t=Seminar+Karier&c=2','published',0,367,'2026-05-21 12:00:00'),

(8,1,NULL,1,'berita',
'Wisuda ke IX POLGRI: 100 Wisudawan Naik Panggung dengan Status Telah Bekerja',
'wisuda-ke-ix-polgri-100-wisudawan-naik-panggung-status-telah-bekerja',
'Wisuda Politeknik PGRI Banten ke IX berlangsung di Hotel Royal Krakatau dengan jargon Kuliah Dicariin Kerja yang dibuktikan langsung saat pengambilan sijil.',
'<p>Politeknik PGRI Banten menggelar wisuda ke IX pada Kamis, 26 November 2026 di Hotel Royal Krakatau, Kota Cilegon. Kegiatan dihadiri sekitar 400 tamu undangan, mulai dari pejabat daerah, mitra perusahaan, hingga pengurus PGRI dari seluruh Provinsi Banten.</p>
<h2>Lulusan Vokasi untuk Dunia yang Berkelanjutan</h2>
<p>Tema wisuda tahun ini menekankan peran lulusan vokasi bukan sekadar pengguna teknologi, melainkan pencipta. Sejumlah plakat penghargaan bahkan dibuat dari barang bekas hasil daur ulang workshop kampus.</p>
<p>Menariknya, setiap wisudawan yang naik panggung menyebutkan nama perusahaan tempat mereka bekerja sebelum menyelesaikan studi. Sekitar 80 persen lulusan sudah bekerja bahkan sebelum hari wisuda.</p>
<blockquote>Karena di kami jargonnya sebelum wisuda sudah bekerja. Itu yang membedakan kami.</blockquote>
<h2>Penandatanganan Kerja Sama</h2>
<p>Acara juga diramaikan dengan penandatanganan Nota Kesepahaman antara POLGRI dengan sejumlah perusahaan untuk penyediaan sumber daya manusia berkualitas, sejalan dengan jargon kampus <strong>&quot;Kuliah Dicariin Kerja&quot;</strong>.</p>',
'placeholder.php?w=1200&h=675&t=Wisuda+IX&c=1','published',1,854,'2026-11-26 15:00:00'),

(9,3,NULL,2,'berita',
'Pengumuman Jadwal Konsultasi Akademik dan Pembimbingan Skripsi Semester Ganjil 2026/2027',
'pengumuman-jadwal-konsultasi-akademik-pembimbingan-skripsi-2026-2027',
'Bagi mahasiswa tingkat akhir, perhatikan jadwal konsultasi per program studi yang berlaku mulai awal Januari 2027.',
'<p>Sehubungan dengan berakhirnya perkuliahan semester ganjil tahun akademik 2026/2027, disampaikan pengumuman jadwal konsultasi akademik dan pembimbingan skripsi bagi seluruh mahasiswa tingkat akhir.</p>
<h2>Jadwal per Program Studi</h2>
<ul>
<li><strong>Teknik Mesin &amp; Teknik Elektronika</strong> - Senin dan Rabu, 10.00 - 14.00 WIB, Ruang Workshop;</li>
<li><strong>Manajemen Informatika</strong> - Selasa dan Kamis, 13.00 - 16.00 WIB, Laboratorium Komputer;</li>
<li><strong>Bisnis Digital, MSDM Sektor Publik, Bisnis dan Manajemen Ritel</strong> - Rabu dan Jumat, 09.00 - 12.00 WIB, Ruang Diskusi Lantai 2.</li>
</ul>
<h2>Ketentuan</h2>
<p>Mahasiswa wajib membawa proposal terbaru, buku catatan bimbingan, serta bukti pembayaran UKT. Konsultasi dilakukan dengan sistem antrean melalui sekretariat prodi masing-masing.</p>
<blockquote>Permohonan perubahan jadwal paling lambat disampaikan tiga hari kerja sebelum jadwal konsultasi.</blockquote>
<p>Demikian pengumuman ini disampaikan untuk menjadi perhatian bersama.</p>',
'placeholder.php?w=1200&h=675&t=Pengumuman+Akademik&c=3','published',0,233,'2026-12-05 08:30:00'),

(10,5,NULL,1,'artikel',
'5 Manfaat Mengikuti Organisasi Mahasiswa sebagai Bekal Karier',
'5-manfaat-mengikuti-organisasi-mahasiswa-bekal-karier',
'Bukan sekadar CV yang lebih tebal, pengalaman organisasi mengasah kemampuan yang sesungguhnya dicari oleh dunia kerja.',
'<p>Banyak mahasiswa ragu bergabung dengan organisasi karena khawatir waktu belajar terganggu. Padahal, pengalaman di BEM, himpunan, maupun UKM justru menjadi bekal yang paling sulit dicari di ruang kelas.</p>
<h2>1. Kemampuan Berkomunikasi</h2>
<p>Menyusun proposal, mempresentasikan gagasan di rapat, dan menghadapi perbedaan pendapat melatih cara menyampaikan pikiran dengan jelas dan santun.</p>
<h2>2. Manajemen Waktu</h2>
<p>Menyelesaikan laporan organisasi di tengah tenggat kuliah memaksa kamu belajar memprioritaskan. Kemampuan ini langsung terpakai saat bekerja.</p>
<h2>3. Jaringan yang Luas</h2>
<p>Teman satu angkatan, senior, dosen pendamping, hingga mitra perusahaan yang datang ke kampus adalah jaringan yang tumbuh secara alami.</p>
<h2>4. Kemampuan Memimpin</h2>
<p>Tidak harus menjadi ketua. Mengkoordinasikan satu acara kecil saja sudah melatih kemampuan membagi peran, mengambil keputusan, dan bertanggung jawab atas hasil.</p>
<h2>5. Portofolio Nyata</h2>
<p>Konsep acara, laporan kegiatan, karya publikasi, hingga prestasi yang diraih bersama tim menjadi bukti konkret saat sesi wawancara kerja.</p>
<blockquote>CV menceritakan apa yang pernah kamu kerjakan. Organisasi menunjukkan bagaimana kamu mengerjakannya.</blockquote>
<p>Intinya bukan menambah banyak kegiatan, tapi memilih satu dua peran dan menekuninya dengan sungguh-sungguh.</p>',
'placeholder.php?w=1200&h=675&t=Manfaat+Organisasi&c=4','published',0,917,'2026-06-18 10:00:00'),

(11,6,NULL,2,'artikel',
'Tips Membagi Waktu antara Kuliah, Organisasi, dan Istirahat',
'tips-membagi-waktu-kuliah-organisasi-istirahat',
'Formula sederhana untuk tetap produktif tanpa mengorbankan kesehatan dan nilai akademik.',
'<p>Jadwal kuliah padat, rapat organisasi berbarengan, tugas menumpuk. Terdengar familiar? Berikut cara membagi waktu yang realistis untuk mahasiswa yang aktif di organisasi.</p>
<h2>Gunakan Metode Blok Waktu</h2>
<p>Bagi hari menjadi blok besar: blok kuliah, blok organisasi, blok belajar, dan blok istirahat. Hindari mencampur aktivitas dalam satu blok agar fokus tidak terpecah.</p>
<h2>Tandai Tenggat di Satu Tempat</h2>
<p>Gunakan satu kalender digital untuk semua tenggat. Dengan melihat seluruh beban dalam satu layar, kamu bisa menentukan mana yang harus dikerjakan lebih dulu.</p>
<h2>Komunikasikan Jadwal ke Tim</h2>
<p>Jika ada ujian atau tugas mendesak, sampaikan sejak awal. Tim yang baik akan memahami, dan kamu tetap bisa menyelesaikan tanggung jawab setelahnya.</p>
<h2>Jangan Lewatkan Tidur</h2>
<blockquote>Tidur bukan waktu terbuang. Tidur cukup adalah cara termurah untuk menjaga daya ingat dan suasana hati.</blockquote>
<h2>Tiga Aturan Praktis</h2>
<ul>
<li>Maksimal dua organisasi besar dalam satu semester;</li>
<li>Kerjakan tugas sehari setelah diberikan, jangan menunggu;</li>
<li>Sisakan satu hari penuh tanpa agenda organisasi untuk memulihkan diri.</li>
</ul>
<p>Kunci dari semuanya adalah konsistensi, bukan kecepatan.</p>',
'placeholder.php?w=1200&h=675&t=Manajemen+Waktu&c=5','published',0,1104,'2026-07-02 09:00:00'),

(12,6,NULL,1,'artikel',
'Panduan Praktis Menjadi Ketua Himpunan yang Efektif',
'panduan-praktis-menjadi-ketua-himpunan-efektif',
'Dari menyusun program kerja hingga menjaga tim tetap solid, berikut panduan ringkas untuk pengurus baru.',
'<p>Jabatan ketua himpunan datang bersama tanggung jawab yang besar. Pengalaman berikut dirangkum dari pengurus terdahulu agar kamu bisa memulai dengan lebih siap.</p>
<h2>1. Mulai dari Data</h2>
<p>Ketahui jumlah anggota, keuangan, dan program kerja sebelumnya sebelum menyusun rencana baru. Keputusan tanpa data hanya akan menghasilkan program yang menggantung.</p>
<h2>2. Delegasikan dengan Jelas</h2>
<p>Setiap koordinator harus tugas, tenggat, dan kewenangannya. Delegasi tanpa kejelasan hanya memindahkan beban dari ketua ke bawahan secara tidak adil.</p>
<h2>3. Rapat Itu Penting, tapi Ringkas</h2>
<p>Gunakan agenda tetap, batasi 60 menit, dan akhiri dengan daftar tugas yang terdokumentasi.</p>
<h2>4. Jaga Komunikasi ke Prodi</h2>
<p>Jalin hubungan baik dengan dosen pengampu, kaprodi, dan UPT kemahasiswaan. Dukungan mereka menentukan kelancaran program kerja.</p>
<h2>5. Dokumentasikan Semuanya</h2>
<blockquote>Program yang tidak didokumentasi akan hilang begitu pengurus berganti. Arsip adalah warisan terbaikmu.</blockquote>
<p>Terakhir, ingat bahwa organisasi adalah tempat belajar, bukan tempat menunjukkan kekuasaan. Pemimpin yang didengar adalah yang melayani lebih dulu.</p>',
'placeholder.php?w=1200&h=675&t=Panduan+Ketua&c=6','published',0,645,'2026-08-19 11:00:00'),

(13,5,NULL,2,'artikel',
'Advokasi Kesejahteraan Mahasiswa: Suara Kami di Meja Rapat Kampus',
'advokasi-kesejahteraan-mahasiswa-suara-kami-di-meja-rapat-kampus',
'Bagaimana BEM memperjuangkan kepentingan mahasiswa mulai dari isu UKT hingga fasilitas kampus.',
'<p>Advokasi adalah bagian inti dari tugas BEM. Bukan sekadar menuntut, melainkan membawa data, argumen, dan solusi ke meja rapat bersama pengelola kampus.</p>
<h2>Apa yang Diperjuangkan?</h2>
<ul>
<li>Keringanan dan kejelasan skema pembayaran UKT;</li>
<li>Fasilitas lab dan perpustakaan yang memadai;</li>
<li>Kebijakan magang dan kerja sama industri yang terbuka;</li>
<li>Ruang aman bagi mahasiswa dari perundungan.</li>
</ul>
<h2>Cara Kerja Advokasi</h2>
<p>Dimulai dari pengumpulan aspirasi melalui formulir daring, dilanjutkan verifikasi data, lalu disampaikan dalam forum bersama. Jika tidak selesai di tingkat kampus, isu diteruskan ke tingkat yayasan.</p>
<blockquote>Suara mahasiswa akan didengar ketika datang dengan data, bukan hanya dengan emosi.</blockquote>
<p>Hasil nyata dari advokasi tahun ini antara lain penambahan jam operasional perpustakaan dan pembukaan klinik legal mahasiswa setiap dua minggu sekali. Terus kirimkan aspirasimu melalui kanal resmi BEM.</p>',
'placeholder.php?w=1200&h=675&t=Advokasi+Mahasiswa&c=1','published',0,472,'2026-09-25 13:00:00');

-- ------------------------------------------------------------
--  VIDEO (thumbnail diambil dari YouTube)
-- ------------------------------------------------------------
INSERT INTO `videos` (`id`,`title`,`slug`,`description`,`url`,`thumbnail`,`category`,`duration`,`status`,`views`,`published_at`) VALUES
(1,'Wisuda POLGRI Banten 2025','wisuda-polgri-banten-2025','Momen wisuda Politeknik PGRI Banten tahun 2025 dengan jargon Kuliah Dicariin Kerja.','https://www.youtube.com/watch?v=c6cXi595jtw','https://i.ytimg.com/vi/c6cXi595jtw/hqdefault.jpg','Wisuda','04:16','published',1240,'2025-11-27 10:00:00'),
(2,'Mars Politeknik PGRI Banten (Lyric Video)','mars-politeknik-pgri-banten-lyric-video','Lagu mars resmi Politeknik PGRI Banten lengkap dengan lirik untuk latihan upacara dan kegiatan kampus.','https://www.youtube.com/watch?v=DkhiZVBgz8E','https://i.ytimg.com/vi/DkhiZVBgz8E/hqdefault.jpg','Kampus','03:11','published',860,'2025-08-17 09:00:00'),
(3,'Cinematic Kampus Politeknik PGRI Banten','cinematic-kampus-politeknik-pgri-banten','Potret kegiatan mahasiswa, fasilitas kampus, dan suasana belajar yang terekam dalam balutan sinematik.','https://www.youtube.com/watch?v=d-xA-9FHF7k','https://i.ytimg.com/vi/d-xA-9FHF7k/hqdefault.jpg','Kampus','02:12','published',975,'2026-01-20 11:00:00'),
(4,'Cara Penggunaan Smart Campus untuk Mahasiswa','cara-penggunaan-smart-campus-mahasiswa','Panduan singkat mengakses portal akademik, e-learning, dan layanan digital POLGRI bagi mahasiswa baru.','https://www.youtube.com/watch?v=cRweRSux3m4','https://i.ytimg.com/vi/cRweRSux3m4/hqdefault.jpg','Panduan','17:31','published',1533,'2026-03-05 14:00:00'),
(5,'Promosi Penerimaan Mahasiswa Baru POLGRI','promosi-penerimaan-mahasiswa-baru-polgri','Informasi pendaftaran, jalur masuk, dan beasiswa yang ditawarkan Politeknik PGRI Banten.','https://www.youtube.com/watch?v=NvI6fNHQMrU','https://i.ytimg.com/vi/NvI6fNHQMrU/hqdefault.jpg','Kampus','00:26','published',640,'2026-06-11 08:00:00'),
(6,'Bumper Opening Wisuda Politeknik PGRI Banten 2025','bumper-opening-wisuda-politeknik-pgri-banten-2025','Opening cinematic resmi rangkaian wisuda Politeknik PGRI Banten 2025.','https://www.youtube.com/watch?v=LSBIlWtgCAY','https://i.ytimg.com/vi/LSBIlWtgCAY/hqdefault.jpg','Wisuda','00:48','published',410,'2025-12-02 10:00:00'),
(7,'Rekaman Rapat Kerja BEM Periode 2026/2027','rekaman-rapat-kerja-bem-2026-2027','Dokumentasi rapat kerja penyusunan program tahunan pengurus BEM Politeknik PGRI Banten.','https://www.youtube.com/watch?v=','placeholder.php?w=800&h=450&t=Rekaman+Rapat&c=3','Organisasi','00:00','draft',0,'2026-10-20 09:00:00');

-- ------------------------------------------------------------
--  ARSIP ALBUM & FOTO
-- ------------------------------------------------------------
INSERT INTO `albums` (`id`,`title`,`slug`,`description`,`cover`,`location`,`taken_at`,`status`) VALUES
(1,'Pelantikan BEM & Himpunan Mahasiswa 2026','pelantikan-bem-himpunan-mahasiswa-2026','Dokumentasi prosesi pelantikan pengurus BEM dan enam himpunan mahasiswa periode 2026/2027.','placeholder.php?w=1000&h=600&t=Pelantikan+2026&c=1','Aula Kampus POLGRI','2026-10-15','published'),
(2,'PKKMB 2026: Hari Pertama, Cerita Pertama','pkkmb-2026-hari-pertama','Momen pengenalan kehidupan kampus mahasiswa baru Politeknik PGRI Banten angkatan 2026.','placeholder.php?w=1000&h=600&t=PKKMB+2026&c=2','Aula & Halaman Kampus','2026-09-14','published'),
(3,'Bakti Sosial & Donor Darah Kramatwatu','bakti-sosial-donor-darah-kramatwatu','Aksi sosial pengurus BEM bersama PMI Kabupaten Serang untuk warga sekitar kampus.','placeholder.php?w=1000&h=600&t=Bakti+Sosial&c=4','Desa Kramatwatu','2026-11-08','published'),
(4,'Turnamen Olahraga Antar Prodi (PORDA) 2026','turnamen-olahraga-antar-prodi-porda-2026','Pekan olahraga mahasiswa antar program studi yang diikuti seluruh himpunan.','placeholder.php?w=1000&h=600&t=PORDA+2026&c=5','Lapangan Kampus','2026-10-17','published'),
(5,'Kunjungan Industri Teknik Mesin ke Chandra Asri','kunjungan-industri-teknik-mesin-chandra-asri','Dokumentasi kunjungan industri mahasiswa D3 Teknik Mesin ke PT Chandra Asri Petrochemical.','placeholder.php?w=1000&h=600&t=Kunjungan+Industri&c=6','PT Chandra Asri Petrochemical','2026-02-12','published'),
(6,'Workshop Portofolio Digital & Personal Branding','workshop-portofolio-digital-personal-branding','Pelatihan penyusunan portofolio daring dan personal branding untuk mahasiswa.','placeholder.php?w=1000&h=600&t=Workshop+Portofolio&c=3','Laboratorium Komputer','2026-05-25','published');

INSERT INTO `photos` (`id`,`album_id`,`filename`,`caption`,`sort_order`) VALUES
(1,1,'placeholder.php?w=800&h=600&t=Sambutan&c=1','Sambutan pembukaan pelantikan',0),
(2,1,'placeholder.php?w=800&h=600&t=Prosesi&c=2','Prosesi pengambilan sumpah pengurus',1),
(3,1,'placeholder.php?w=800&h=600&t=Penyerahan&c=3','Penyerahan pataka kepada Ketua Umum',2),
(4,1,'placeholder.php?w=800&h=600&t=Ketua+Umum&c=4','Sambutan Ketua Umum BEM periode 2026/2027',3),
(5,1,'placeholder.php?w=800&h=600&t=Himpunan&c=5','Ketua himpunan menerima surat keputusan',4),
(6,1,'placeholder.php?w=800&h=600&t=Foto+Bersama&c=6','Foto bersama seluruh pengurus',5),
(7,1,'placeholder.php?w=800&h=600&t=UKM&c=1','Perwakilan UKM memperkenalkan kegiatan',6),
(8,1,'placeholder.php?w=800&h=600&t=Penutup&c=2','Penutupan dan doa bersama',7),
(9,2,'placeholder.php?w=800&h=600&t=Upacara&c=3','Upacara pembukaan PKKMB',0),
(10,2,'placeholder.php?w=800&h=600&t=Materi&c=4','Penyampaian materi kebangsaan',1),
(11,2,'placeholder.php?w=800&h=600&t=Kelompok&c=5','Diskusi kelompok peserta',2),
(12,2,'placeholder.php?w=800&h=600&t=Permainan&c=6','Permainan keakraban antar prodi',3),
(13,2,'placeholder.php?w=800&h=600&t=Org+Kampus&c=1','Pengenalan organisasi kemahasiswaan',4),
(14,2,'placeholder.php?w=800&h=600&t=Penutupan&c=2','Penutupan PKKMB 2026',5),
(15,3,'placeholder.php?w=800&h=600&t=Donor+Darah&c=4','Kegiatan donor darah bersama PMI',0),
(16,3,'placeholder.php?w=800&h=600&t=Registrasi&c=5','Registrasi pendonor',1),
(17,3,'placeholder.php?w=800&h=600&t=Tim+Medis&c=6','Tim medis PMI Kabupaten Serang',2),
(18,3,'placeholder.php?w=800&h=600&t=Sembako&c=1','Penyaluran paket sembako',3),
(19,3,'placeholder.php?w=800&h=600&t=Warga&c=2','Antusiasme warga Desa Kramatwatu',4),
(20,3,'placeholder.php?w=800&h=600&t=Volunteer&c=3','Relawan mahasiswa BEM',5),
(21,4,'placeholder.php?w=800&h=600&t=Futsal&c=5','Pertandingan futsal antar prodi',0),
(22,4,'placeholder.php?w=800&h=600&t=Bulu+Tangkis&c=6','Final bulu tangkis putri',1),
(23,4,'placeholder.php?w=800&h=600&t=Basket&c=1','Pertandingan basket putra',2),
(24,4,'placeholder.php?w=800&h=600&t=Upacara&c=2','Pembukaan pekan olahraga',3),
(25,4,'placeholder.php?w=800&h=600&t=Juara&c=3','Penyerahan piala juara umum',4),
(26,4,'placeholder.php?w=800&h=600&t=Tim&c=4','Foto bersama kontingen prodi',5),
(27,5,'placeholder.php?w=800&h=600&t=Pabrik&c=6','Pengamatan area produksi',0),
(28,5,'placeholder.php?w=800&h=600&t=Engineer&c=1','Sesi diskusi dengan engineer',1),
(29,5,'placeholder.php?w=800&h=600&t=K3&c=2','Simulasi standar keselamatan kerja',2),
(30,5,'placeholder.php?w=800&h=600&t=Diskusi&c=3','Tanya jawab mahasiswa',3),
(31,5,'placeholder.php?w=800&h=600&t=Romobongan&c=4','Rombongan mahasiswa Teknik Mesin',4),
(32,5,'placeholder.php?w=800&h=600&t=Penutup&c=5','Penutupan kunjungan industri',5),
(33,6,'placeholder.php?w=800&h=600&t=Materi&c=3','Materi personal branding',0),
(34,6,'placeholder.php?w=800&h=600&t=Praktik&c=4','Praktik penyusunan portofolio',1),
(35,6,'placeholder.php?w=800&h=600&t=Mentoring&c=5','Sesi mentoring satu per satu',2),
(36,6,'placeholder.php?w=800&h=600&t=Presentasi&c=6','Presentasi hasil peserta',3);

-- ------------------------------------------------------------
--  AGENDA KEGIATAN
-- ------------------------------------------------------------
INSERT INTO `agenda` (`id`,`title`,`slug`,`description`,`image`,`location`,`category`,`start_date`,`end_date`,`time_start`,`time_end`,`status`) VALUES
(1,'Seminar Parenting dan Karier Mahasiswa','seminar-parenting-dan-karier-mahasiswa','Seminar kolaborasi mahasiswa dan orang tua membahas pendampingan karier di era digital.','placeholder.php?w=900&h=506&t=Seminar+Karier&c=2','Aula Kampus POLGRI','Kegiatan','2026-05-20','2026-05-20','08.00','12.00','published'),
(2,'Workshop Portofolio Digital dan Personal Branding','workshop-portofolio-digital-dan-personal-branding','Pelatihan penyusunan portofolio daring untuk menyiapkan mahasiswa menghadapi dunia kerja.','placeholder.php?w=900&h=506&t=Workshop+Portofolio&c=3','Laboratorium Komputer','Pelatihan','2026-05-25','2026-05-25','09.00','11.30','published'),
(3,'Pelantikan Pengurus BEM & Himpunan 2026/2027','pelantikan-pengurus-bem-himpunan-2026-2027','Prosesi pelantikan resmi pengurus BEM, enam himpunan mahasiswa, dan UKM periode 2026/2027.','placeholder.php?w=900&h=506&t=Pelantikan&c=1','Aula Kampus POLGRI','Organisasi','2026-10-15','2026-10-15','09.00','12.00','published'),
(4,'Pekan Olahraga Antar Prodi (PORDA) 2026','pekan-olahraga-antar-prodi-porda-2026','Turnamen futsal, bulu tangkis, dan basket antar himpunan mahasiswa sebagai ajang keakraban.','placeholder.php?w=900&h=506&t=PORDA+2026&c=5','Lapangan Kampus POLGRI','Olahraga','2026-10-17','2026-10-18','08.00','17.00','published'),
(5,'Bakti Sosial dan Donor Darah Kramatwatu','bakti-sosial-dan-donor-darah-kramatwatu','Aksi sosial bersama PMI Kabupaten Serang meliputi donor darah dan penyaluran sembako.','placeholder.php?w=900&h=506&t=Bakti+Sosial&c=4','Aula Kampus & Desa Kramatwatu','Sosial','2026-11-08','2026-11-08','08.00','15.00','published'),
(6,'Rapat Kerja Daerah & Kaderisasi UKM','rapat-kerja-daerah-dan-kaderisasi-ukm','Penyusunan program kerja tahunan sekaligus pelatihan dasar kepengurusan bagi pengurus baru UKM.','placeholder.php?w=900&h=506&t=Rapat+Kerja&c=6','Aula Kampus POLGRI','Organisasi','2027-01-24','2027-01-25','08.00','16.00','published'),
(7,'Seminar Kewirausahaan: Dari Ide Jadi Bisnis','seminar-kewirausahaan-dari-ide-jadi-bisnis','Seminar bersama praktisi UMKM dan alumni tentang membangun usaha sejak masih kuliah.','placeholder.php?w=900&h=506&t=Kewirausahaan&c=3','Aula Kampus POLGRI','Seminar','2027-02-12','2027-02-12','09.00','12.00','published'),
(8,'Pentas Seni & Malam Keakraban Mahasiswa','pentas-seni-dan-malam-keakraban-mahasiswa','Puncak kegiatan tahunan UKM seni dengan penampilan band, tari tradisional, dan teater mahasiswa.','placeholder.php?w=900&h=506&t=Pentas+Seni&c=2','Panggung Terbuka Kampus','Seni','2027-02-27','2027-02-27','19.00','23.00','published');

-- ------------------------------------------------------------
--  ORGANISASI : BEM + HIMPUNAN (per prodi) + UKM
-- ------------------------------------------------------------
INSERT INTO `organizations` (`id`,`type`,`name`,`abbreviation`,`prodi_id`,`slug`,`tagline`,`description`,`vision`,`mission`,`image`,`email`,`instagram`,`period`,`status`,`sort_order`) VALUES
(1,'bem','Badan Eksekutif Mahasiswa Politeknik PGRI Banten','BEM POLGRI',NULL,'bem-politeknik-pgri-banten','Kolaborasi Mahasiswa untuk Kampus yang Lebih Baik','BEM POLGRI merupakan lembaga kemahasiswaan tingkat kampus yang menaungi seluruh himpunan mahasiswa program studi dan Unit Kegiatan Mahasiswa. BEM berfungsi sebagai wadah aspirasi, penggerak kegiatan kemahasiswaan, dan jembatan antara mahasiswa dengan pengelola kampus.','Terwujudnya mahasiswa POLGRI yang kritis, kolaboratif, dan berdaya saing serta mampu memberi dampak nyata bagi kampus dan masyarakat.','1. Menampung dan menyalurkan aspirasi mahasiswa secara terbuka; 2. Menyelenggarakan kegiatan kemahasiswaan yang inklusif; 3. Membangun kewirausahaan dan minat bakat mahasiswa; 4. Menjaga transparansi pengelolaan organisasi; 5. Memperkuat sinergi antar himpunan dan UKM.','placeholder.php?w=600&h=600&t=BEM&c=1','bem.polgri@gmail.com','bem.polgri','2026/2027',1,1),

(2,'hm','Himpunan Mahasiswa Bisnis Digital','HIMABID',1,'himabid','Wirausaha Digital Muda yang Berkarakter','Wadah mahasiswa S1 Terapan Bisnis Digital untuk mengembangkan kompetensi di bidang pemasaran digital, data analitik, dan kewirausahaan digital.','Menjadi himpunan yang produktif, kreatif, dan siap melahirkan lulusan unggul di bidang bisnis digital.','1. Mengadakan pelatihan digital marketing; 2. Menggelar kelas kewirausahaan; 3. Mengikuti kompetisi bisnis dan startup; 4. menjalin kerja sama dengan industri digital.','placeholder.php?w=600&h=600&t=HIMABID&c=2','himabid@bem.polgri.ac.id','himabid.polgri','2026/2027',1,2),

(3,'hm','Himpunan Mahasiswa Manajemen Sumber Daya Manusia Sektor Publik','HIMASEP',2,'himasep','Profesional SDM untuk Sektor Publik','Wadah mahasiswa S1 Terapan MSDM Sektor Publik dalam mengembangkan kemampuan pengelolaan manusia, rekrutmen, dan pengembangan organisasi.','Menjadi himpunan yang profesional, analitis, dan peduli terhadap isu ketenagakerjaan.','1. Pelatihan rekrutmen dan seleksi; 2. Simulasi wawancara kerja; 3. Seminar ketenagakerjaan; 4. Konseling karier mahasiswa.','placeholder.php?w=600&h=600&t=HIMASEP&c=3','himasep@bem.polgri.ac.id','himasep.polgri','2026/2027',1,3),

(4,'hm','Himpunan Mahasiswa Bisnis dan Manajemen Ritel','HIMABER',3,'himaber','Maju Bersama dalam Dunia Ritel','Wadah mahasiswa S1 Terapan Bisnis dan Manajemen Ritel untuk memahami operasional ritel, manajemen toko, dan pelayanan pelanggan.','Menjadi himpunan yang tangguh, terampil, dan siap bersaing di industri ritel.','1. Praktik lapangan toko dan gudang; 2. Pelatihan display dan merchandising; 3. Studi banding perusahaan ritel; 4. Kompetisi manajemen ritel.','placeholder.php?w=600&h=600&t=HIMABER&c=4','himaber@bem.polgri.ac.id','himaber.polgri','2026/2027',1,4),

(5,'hm','Himpunan Mahasiswa Teknik Mesin','HMTM',4,'hmtm','Bergerak, Berkarya, Berinovasi','Wadah mahasiswa D3 Teknik Mesin untuk mengasah keterampilan permesinan, manufaktur, dan rekayasa industri.','Menjadi himpunan yang unggul dalam keterampilan teknis dan kreativitas rekayasa.','1. Praktikum dan latihan teknik tambahan; 2. Lomba karya tulis ilmiah; 3. Kunjungan industri tahunan; 4. Bengkel bersama mahasiswa.','placeholder.php?w=600&h=600&t=HMTM&c=5','hmtm@bem.polgri.ac.id','hmtm.polgri','2026/2027',1,5),

(6,'hm','Himpunan Mahasiswa Teknik Elektronika','HME',5,'hme','Mengalirkan Ide lewat Teknologi','Wadah mahasiswa D3 Teknik Elektronika yang fokus pada elektronika, telekomunikasi, IoT, dan sistem kendali.','Menjadi himpunan yang inovatif dan adaptif terhadap perkembangan teknologi.','1. Pelatihan IoT dan robotika; 2. Kompetisi elektronika terapan; 3. Workshop solder dan perakitan; 4. Demo karya mahasiswa.','placeholder.php?w=600&h=600&t=HME&c=6','hme@bem.polgri.ac.id','hme.polgri','2026/2027',1,6),

(7,'hm','Himpunan Mahasiswa Manajemen Informatika','HMMI',6,'hmmi','Koding untuk Masa Depan','Wadah mahasiswa D3 Manajemen Informatika untuk mengembangkan kemampuan pemrograman, jaringan, dan pengelolaan informasi.','Menjadi himpunan yang kompeten dalam teknologi informasi dan siap kerja.','1. Bootcamp pemrograman; 2. Kompetisi hackathon dan lomba web; 3. Kelas jaringan dan basis data; 4. Pengembangan proyek bersama.','placeholder.php?w=600&h=600&t=HMMI&c=1','hmmi@bem.polgri.ac.id','hmmi.polgri','2026/2027',1,7),

(8,'ukm','UKM Futsal','UKM Futsal',NULL,'ukm-futsal','Lapangan Adalah Rumah Kedua','Wadah mahasiswa pencinta futsal untuk berlatih, bertanding, dan menjaga kebugaran.','Menjadi tim futsal kampus yang disiplin dan berprestasi.','1. Latihan rutin dua kali seminggu; 2. Turnamen internal antar prodi; 3. Eksebisi dengan kampus lain.','placeholder.php?w=600&h=600&t=Futsal&c=5','ukm.futsal@bem.polgri.ac.id','ukmfutsal.polgri','2026/2027',1,8),

(9,'ukm','UKM Basket','UKM Basket',NULL,'ukm-basket','Tinggi Mimpi, Tinggi Main','Wadah mahasiswa yang ingin mengembangkan bakat dan keterampilan bermain bola basket.','Menjadi basket kampus yang solid dan sportif.','1. Latihan dan pembinaan dasar; 2. Kompetisi antar kampus; 3. Pengabdian lewat coaching clinic.','placeholder.php?w=600&h=600&t=Basket&c=2','ukm.basket@bem.polgri.ac.id','ukmbasket.polgri','2026/2027',1,9),

(10,'ukm','UKM Bulu Tangkis','UKM Bulu Tangkis',NULL,'ukm-bulu-tangkis','Slam dan Rebut Kemenangan','Wadah mahasiswa pencinta bulu tangkis untuk berlatih dan berkompetisi.','Menjadi wadah pembinaan bulu tangkis yang berprestasi.','1. Latihan rutin bersama pelatih; 2. Turnamen internal kampus; 3. Pengabdian ke sekolah dasar.','placeholder.php?w=600&h=600&t=Bulu+Tangkis&c=3','ukm.bulutangkis@bem.polgri.ac.id','ukmbulutangkis.polgri','2026/2027',1,10),

(11,'ukm','UKM Pencak Silat','UKM Pencak Silat',NULL,'ukm-pencak-silat','Memelihara Budaya, Menjaga Diri','Wadah pembinaan pencak silat sebagai bentuk pelestarian budaya bela diri Nusantara.','Menjaga dan mengembangkan pencak silat di lingkungan kampus.','1. Latihan rutin jurus dan tanding; 2. Ikut kejuaraan tingkat daerah; 3. Pertunjukan pada kegiatan kampus.','placeholder.php?w=600&h=600&t=Pencak+Silat&c=4','ukm.silat@bem.polgri.ac.id','ukmsilat.polgri','2026/2027',1,11),

(12,'ukm','UKM Karate','UKM Karate',NULL,'ukm-karate','Disiplin, Fokus, Menang','Wadah mahasiswa yang ingin belajar karate sekaligus membangun disiplin dan ketangguhan mental.','Melahirkan karateka kampus yang berprestasi dan berbudi luhur.','1. Latihan kihon dan kumite; 2. Persiapan kejuaraan; 3. Sertifikasi sabuk bagi pemula.','placeholder.php?w=600&h=600&t=Karate&c=5','ukm.karate@bem.polgri.ac.id','ukmkarate.polgri','2026/2027',1,12),

(13,'ukm','UKM Tari dan Seni Budaya','UKM Tari Seni Budaya',NULL,'ukm-tari-dan-seni-budaya','Lestarikan, Tampilkan, Banggakan','Wadah pengembangan seni tari dan budaya untuk menjaga warisan tradisi Banten.','Menjadi wadah seni yang kreatif dan melestarikan budaya lokal.','1. Latihan tari tradisional dan modern; 2. Pentas pada kegiatan kampus; 3. Kolaborasi dengan sanggar seni daerah.','placeholder.php?w=600&h=600&t=Tari+Seni&c=6','ukm.seni@bem.polgri.ac.id','ukmtari.polgri','2026/2027',1,13),

(14,'ukm','UKM Musik','UKM Musik',NULL,'ukm-musik','Satu Irama, Satu Kampus','Wadah mahasiswa berkarya di bidang musik mulai dari band, akustik, hingga produksi audio.','Menjadi wadah kreatif mahasiswa dalam bermusik.','1. Latihan band dan vokal; 2. Pentas musik kegiatan kampus; 3. Produksi lagu mars dan himne kampus.','placeholder.php?w=600&h=600&t=Musik&c=1','ukm.musik@bem.polgri.ac.id','ukmmusik.polgri','2026/2027',1,14),

(15,'ukm','UKM Fotografi dan Videografi','UKM Fotografi Videografi',NULL,'ukm-fotografi-videografi','Abadikan Momen, Ceritakan Kisah','Wadah mahasiswa yang hobi memotret dan merekam video untuk mendokumentasikan kegiatan kampus.','Menjadi tim dokumentasi profesional dari kalangan mahasiswa.','1. Kelas fotografi dan editing; 2. Liputan kegiatan kampus; 3. Pameran foto tahunan.','placeholder.php?w=600&h=600&t=Fotografi&c=2','ukm.foto@bem.polgri.ac.id','ukmfoto.polgri','2026/2027',1,15),

(16,'ukm','UKM Jurnalistik dan Media Digital','UKM Jurnalistik Media Digital',NULL,'ukm-jurnalistik-media-digital','Tulis, Sampaikan, Berdampak','Wadah mahasiswa yang tertarik pada penulisan berita, publikasi, dan pengelolaan media digital kampus.','Menjadi jurnalis kampus yang kritis, faktual, dan independen.','1. Pelatihan penulisan berita; 2. Pengelolaan media sosial kampus; 3. Terbitan buletin bulanan.','placeholder.php?w=600&h=600&t=Jurnalistik&c=3','ukm.jurnalistik@bem.polgri.ac.id','ukmjurnalistik.polgri','2026/2027',1,16),

(17,'ukm','UKM Kewirausahaan','UKM Kewirausahaan',NULL,'ukm-kewirausahaan','Ide Jadi Usaha','Wadah mahasiswa yang ingin membangun usaha sejak masa kuliah melalui praktik bisnis nyata.','Melahirkan wirausaha muda yang mandiri dan berdaya saing.','1. Kelas bisnis dan keuangan; 2. Bazar dan jualan rutin; 3. Pendampingan usaha mahasiswa.','placeholder.php?w=600&h=600&t=Kewirausahaan&c=4','ukm.wirausaha@bem.polgri.ac.id','ukmusaha.polgri','2026/2027',1,17),

(18,'ukm','UKM Bahasa Inggris','UKM Bahasa Inggris',NULL,'ukm-bahasa-inggris','Speak Up, Move Forward','Wadah peningkatan kemampuan berbahasa Inggris melalui praktik langsung yang menyenangkan.','Menjadi komunitas mahasiswa yang percaya diri berbahasa Inggris.','1. English club mingguan; 2. Persiapan TOEIC dan IELTS; 3. Debating dan public speaking.','placeholder.php?w=600&h=600&t=Bahasa+Inggris&c=5','ukm.english@bem.polgri.ac.id','ukmenglish.polgri','2026/2027',1,18),

(19,'ukm','UKM Robotika dan IoT','UKM Robotika IoT',NULL,'ukm-robotika-iot','Rakit, Program, Menangkan','Wadah mahasiswa yang gemar merakit robot dan perangkat IoT untuk kompetisi dan karya terapan.','Menjadi pusat inovasi robotika mahasiswa POLGRI.','1. Workshop perakitan dan pemrograman; 2. Persiapan lomba robotika; 3. Proyek IoT untuk kampus.','placeholder.php?w=600&h=600&t=Robotika&c=6','ukm.robotika@bem.polgri.ac.id','ukmrobotika.polgri','2026/2027',1,19),

(20,'ukm','UKM Pramuka','UKM Pramuka',NULL,'ukm-pramuka','Pramuka Penggerak, Mahasiswa Tangguh','Wadah pembinaan karakter, kepemimpinan, dan keterampilan bertahan hidup melalui kegiatan kepramukaan.','Menjadi wadah pembinaan regenerasi pramuka yang tangguh dan peduli lingkungan.','1. Latihan dasar kepramukaan; 2. Perkemahan dan jelajah alam; 3. Pengabdian kebencanaan.','placeholder.php?w=600&h=600&t=Pramuka&c=1','ukm.pramuka@bem.polgri.ac.id','ukmpramuka.polgri','2026/2027',1,20),

(21,'ukm','UKM Kerohanian Islam','UKM Kerohanian Islam',NULL,'ukm-kerohanian-islam','Berilmu, Beramal, Berakhlak','Wadah pembinaan kerohanian dan kegiatan keagamaan bagi mahasiswa muslim POLGRI.','Menjadi himpunan yang menjadikan akhlak sebagai fondasi ilmu.','1. Kajian rutin pekanan; 2. Tahsin dan hafalan; 3. Aksi sosial dan bakti sosial.','placeholder.php?w=600&h=600&t=Rohis&c=2','ukm.rohis@bem.polgri.ac.id','ukmrohis.polgri','2026/2027',1,21);

-- ------------------------------------------------------------
--  STRUKTUR PENGURUS : BEM, HIMPUNAN, UKM
--  (foto dikosongkan -> sistem menampilkan inisial otomatis)
-- ------------------------------------------------------------
INSERT INTO `members` (`id`,`org_id`,`name`,`position`,`group_name`,`nim`,`major`,`instagram`,`sort_order`) VALUES
-- ===== BEM : PIMPINAN =====
(1,1,'Rafi Ahmad Fadillah','Ketua Umum','Pimpinan','26101001','S1 Terapan Bisnis Digital','rafi.fadillah',1),
(2,1,'Nadia Safitri','Wakil Ketua Umum','Pimpinan','26104012','S1 Terapan Manajemen SDM Sektor Publik','nadia.safitri',2),
(3,1,'Muhammad Rizky Ramadhan','Sekretaris Jenderal','Pimpinan','26106008','D3 Manajemen Informatika','rizky.ramadhan',3),
(4,1,'Alya Putri Ramadhani','Wakil Sekretaris Jenderal','Pimpinan','26101021','S1 Terapan Bisnis Digital',NULL,4),
(5,1,'Dimas Prasetyo','Bendahara Umum','Pimpinan','26105004','D3 Teknik Elektronika','dimas.prasetyo',5),
(6,1,'Salsabila Nur Aini','Wakil Bendahara Umum','Pimpinan','26102017','S1 Terapan Bisnis dan Manajemen Ritel',NULL,6),
-- ===== BEM : DEPARTEMEN =====
(7,1,'Gilang Ramadhan','Ketua Departemen Internal & Keprodi','Departemen','26106011','D3 Manajemen Informatika',NULL,1),
(8,1,'Putri Aulia','Sekretaris Departemen Internal & Keprodi','Departemen','26101033','S1 Terapan Bisnis Digital',NULL,2),
(9,1,'Fajar Nugroho','Ketua Departemen Eksternal & Kerja Sama','Departemen','26104009','S1 Terapan Manajemen SDM Sektor Publik','fajar.nugroho',3),
(10,1,'Rani Oktaviani','Sekretaris Departemen Eksternal & Kerja Sama','Departemen','26102026','S1 Terapan Bisnis dan Manajemen Ritel',NULL,4),
(11,1,'Bagas Setiawan','Ketua Departemen Kaderisasi & Pengembangan SDM','Departemen','26105015','D3 Teknik Elektronika',NULL,5),
(12,1,'Dinda Permatasari','Sekretaris Departemen Kaderisasi & Pengembangan SDM','Departemen','26101044','S1 Terapan Bisnis Digital','dinda.prm',6),
(13,1,'Yusuf Maulana','Ketua Departemen Kewirausahaan & Ekonomi Mahasiswa','Departemen','26101027','S1 Terapan Bisnis Digital','yusuf.maulana',7),
(14,1,'Intan Permata','Sekretaris Departemen Kewirausahaan & Ekonomi Mahasiswa','Departemen','26102031','S1 Terapan Bisnis dan Manajemen Ritel',NULL,8),
(15,1,'Arif Budiman','Ketua Departemen Informasi & Komunikasi','Departemen','26106019','D3 Manajemen Informatika','arif.budiman',9),
(16,1,'Laila Hasna','Sekretaris Departemen Informasi & Komunikasi','Departemen','26101052','S1 Terapan Bisnis Digital',NULL,10),
(17,1,'Reza Alfarizi','Ketua Departemen Minat, Bakat & Olahraga','Departemen','26105022','D3 Teknik Elektronika',NULL,11),
(18,1,'Tiara Salsabila','Sekretaris Departemen Minat, Bakat & Olahraga','Departemen','26103014','S1 Terapan Bisnis dan Manajemen Ritel',NULL,12),
(19,1,'Andika Pratama','Ketua Departemen Sosial & Pengabdian Masyarakat','Departemen','26104028','S1 Terapan Manajemen SDM Sektor Publik',NULL,13),
(20,1,'Melati Anggraini','Sekretaris Departemen Sosial & Pengabdian Masyarakat','Departemen','26106024','D3 Manajemen Informatika',NULL,14),
(21,1,'Naufal Hakim','Ketua Departemen Advokasi & Kesejahteraan Mahasiswa','Departemen','26105037','D3 Teknik Elektronika','naufal.hakim',15),
(22,1,'Zahra Aulia','Sekretaris Departemen Advokasi & Kesejahteraan Mahasiswa','Departemen','26101061','S1 Terapan Bisnis Digital',NULL,16),

-- ===== HIMPUNAN MAHASISWA =====
(23,2,'Reza Maulana Yusuf','Ketua Umum','Pimpinan','26101007','S1 Terapan Bisnis Digital','reza.mly',1),
(24,2,'Anisa Rahmawati','Wakil Ketua Umum','Pimpinan','26101019','S1 Terapan Bisnis Digital',NULL,2),
(25,2,'Farhan Abdillah','Sekretaris','Pimpinan','26101025','S1 Terapan Bisnis Digital',NULL,3),
(26,2,'Gita Lestari','Bendahara','Pimpinan','26101038','S1 Terapan Bisnis Digital',NULL,4),
(27,2,'Yoga Pratama','Koordinator Bidang Kaderisasi','Bidang','26101047','S1 Terapan Bisnis Digital',NULL,1),
(28,3,'Sinta Dewi Lestari','Ketua Umum','Pimpinan','26104003','S1 Terapan Manajemen SDM Sektor Publik','sinta.dl',1),
(29,3,'Bagus Hermawan','Wakil Ketua Umum','Pimpinan','26104016','S1 Terapan Manajemen SDM Sektor Publik',NULL,2),
(30,3,'Rara Ayu Wulandari','Sekretaris','Pimpinan','26104029','S1 Terapan Manajemen SDM Sektor Publik',NULL,3),
(31,3,'Ilham Sobri','Bendahara','Pimpinan','26104034','S1 Terapan Manajemen SDM Sektor Publik',NULL,4),
(32,3,'Nabila Zahra','Koordinator Bidang Kaderisasi','Bidang','26104048','S1 Terapan Manajemen SDM Sektor Publik',NULL,1),
(33,4,'Adit Kurniawan','Ketua Umum','Pimpinan','26102005','S1 Terapan Bisnis dan Manajemen Ritel','adit.krn',1),
(34,4,'Winda Marlina','Wakil Ketua Umum','Pimpinan','26102013','S1 Terapan Bisnis dan Manajemen Ritel',NULL,2),
(35,4,'Rizal Firmansyah','Sekretaris','Pimpinan','26102022','S1 Terapan Bisnis dan Manajemen Ritel',NULL,3),
(36,4,'Mira Andini','Bendahara','Pimpinan','26102036','S1 Terapan Bisnis dan Manajemen Ritel',NULL,4),
(37,4,'Galih Saputra','Koordinator Bidang Kaderisasi','Bidang','26102045','S1 Terapan Bisnis dan Manajemen Ritel',NULL,1),
(38,5,'Iwan Setiawan','Ketua Umum','Pimpinan','26105002','D3 Teknik Mesin','iwan.setiawan',1),
(39,5,'Dedi Kurniadi','Wakil Ketua Umum','Pimpinan','26105018','D3 Teknik Mesin',NULL,2),
(40,5,'Rina Marlina','Sekretaris','Pimpinan','26105026','D3 Teknik Mesin',NULL,3),
(41,5,'Asep Saepudin','Bendahara','Pimpinan','26105033','D3 Teknik Mesin',NULL,4),
(42,5,'Hendra Gunawan','Koordinator Bidang Kaderisasi','Bidang','26105041','D3 Teknik Mesin',NULL,1),
(43,6,'Fajar Rizki Pratama','Ketua Umum','Pimpinan','26105006','D3 Teknik Elektronika','fajar.rizki',1),
(44,6,'Lutfi Hakim','Wakil Ketua Umum','Pimpinan','26105011','D3 Teknik Elektronika',NULL,2),
(45,6,'Dewi Anggraeni','Sekretaris','Pimpinan','26105029','D3 Teknik Elektronika',NULL,3),
(46,6,'Tio Ramadhan','Bendahara','Pimpinan','26105039','D3 Teknik Elektronika',NULL,4),
(47,6,'Zaki Mubarak','Koordinator Bidang Kaderisasi','Bidang','26105044','D3 Teknik Elektronika',NULL,1),
(48,7,'Bayu Permadi','Ketua Umum','Pimpinan','26106004','D3 Manajemen Informatika','bayu.permadi',1),
(49,7,'Salsa Nabila','Wakil Ketua Umum','Pimpinan','26106012','D3 Manajemen Informatika',NULL,2),
(50,7,'Rendi Saputra','Sekretaris','Pimpinan','26106021','D3 Manajemen Informatika',NULL,3),
(51,7,'Ayu Wulandari','Bendahara','Pimpinan','26106035','D3 Manajemen Informatika',NULL,4),
(52,7,'Ilham Nur Hidayat','Koordinator Bidang Kaderisasi','Bidang','26106042','D3 Manajemen Informatika',NULL,1),

-- ===== UKM =====
(53,8,'Rendi Febrian','Ketua Umum','Pengurus','26105023','D3 Teknik Mesin',NULL,1),
(54,8,'Angga Putra Wirawan','Wakil Ketua','Pengurus','26106007','D3 Manajemen Informatika',NULL,2),
(55,9,'Galih Pratama','Ketua Umum','Pengurus','26101014','S1 Terapan Bisnis Digital',NULL,1),
(56,9,'Bima Arya Nugraha','Wakil Ketua','Pengurus','26105031','D3 Teknik Elektronika',NULL,2),
(57,10,'Fitri Handayani','Ketua Umum','Pengurus','26102009','S1 Terapan Bisnis dan Manajemen Ritel',NULL,1),
(58,10,'Yoga Adi Wicaksono','Wakil Ketua','Pengurus','26106026','D3 Manajemen Informatika',NULL,2),
(59,11,'Umar Syarif','Ketua Umum','Pengurus','26105013','D3 Teknik Mesin',NULL,1),
(60,11,'Ilham Maulana','Wakil Ketua','Pengurus','26104027','S1 Terapan Manajemen SDM Sektor Publik',NULL,2),
(61,12,'Danu Wicaksono','Ketua Umum','Pengurus','26105036','D3 Teknik Elektronika',NULL,1),
(62,12,'Sari Indah Lestari','Wakil Ketua','Pengurus','26101049','S1 Terapan Bisnis Digital',NULL,2),
(63,13,'Ayu Widyanti','Ketua Umum','Pengurus','26102016','S1 Terapan Bisnis dan Manajemen Ritel',NULL,1),
(64,13,'Putri Anggun Sari','Wakil Ketua','Pengurus','26104032','S1 Terapan Manajemen SDM Sektor Publik',NULL,2),
(65,14,'Aldi Syahputra','Ketua Umum','Pengurus','26106003','D3 Manajemen Informatika',NULL,1),
(66,14,'Nanda Rizky Ramdani','Wakil Ketua','Pengurus','26105045','D3 Teknik Mesin',NULL,2),
(67,15,'Raka Pradana','Ketua Umum','Pengurus','26106015','D3 Manajemen Informatika',NULL,1),
(68,15,'Dhea Amelia Putri','Wakil Ketua','Pengurus','26101037','S1 Terapan Bisnis Digital',NULL,2),
(69,16,'Fahmi Ardiansyah','Ketua Umum','Pengurus','26101024','S1 Terapan Bisnis Digital',NULL,1),
(70,16,'Keisha Anindya','Wakil Ketua','Pengurus','26104039','S1 Terapan Manajemen SDM Sektor Publik',NULL,2),
(71,17,'Hafidz Ramadhan','Ketua Umum','Pengurus','26102012','S1 Terapan Bisnis dan Manajemen Ritel',NULL,1),
(72,17,'Larasati Dewi','Wakil Ketua','Pengurus','26101043','S1 Terapan Bisnis Digital',NULL,2),
(73,18,'Cindy Ardilla','Ketua Umum','Pengurus','26104021','S1 Terapan Manajemen SDM Sektor Publik',NULL,1),
(74,18,'Revalina Putri Wijaya','Wakil Ketua','Pengurus','26102030','S1 Terapan Bisnis dan Manajemen Ritel',NULL,2),
(75,19,'Nanda Prakoso','Ketua Umum','Pengurus','26105009','D3 Teknik Elektronika',NULL,1),
(76,19,'Satria Wibowo','Wakil Ketua','Pengurus','26106028','D3 Manajemen Informatika',NULL,2),
(77,20,'Adi Nurcahyo','Ketua Umum','Pengurus','26105017','D3 Teknik Mesin',NULL,1),
(78,20,'Ratna Sari Wulandari','Wakil Ketua','Pengurus','26104035','S1 Terapan Manajemen SDM Sektor Publik',NULL,2),
(79,21,'Abdul Karim','Ketua Umum','Pengurus','26106018','D3 Manajemen Informatika',NULL,1),
(80,21,'Hana Fadhilah Rahma','Wakil Ketua','Pengurus','26101055','S1 Terapan Bisnis Digital',NULL,2);

-- ============================================================
--  SEED SELESAI
-- ============================================================

