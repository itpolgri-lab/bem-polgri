# 🎓 Website BEM & Himpunan Mahasiswa — Politeknik PGRI Banten (POLGRI)

Portal resmi **Badan Eksekutif Mahasiswa (BEM)**, **Himpunan Mahasiswa** per program studi, dan
**Unit Kegiatan Mahasiswa (UKM)** Politeknik PGRI Banten.

Dibangun dengan **PHP Native + MySQL/MariaDB + Tailwind CSS + JavaScript vanilla** — tanpa
framework, siap diunggah ke hosting shared apa pun.

---

## ✨ Fitur

| Area | Fitur |
| --- | --- |
| **Beranda** | Hero animasi, statistik berjalan, ticker berita, kartu berita, agenda + galeri, pemutar video, struktur BEM, grid UKM, program studi |
| **Berita & Artikel** | Daftar + filter kategori + pencarian + paginasi, detail dengan share (WhatsApp/Facebook/X/salin tautan), posting terkait, navigasi prev/next, penghitung views |
| **Agenda** | Filter status (akan datang / berlangsung / selesai), penanda tanggal otomatis |
| **Galeri** | Arsip album, detail album dengan **lightbox** (navigasi keyboard ←/→) |
| **Video** | Grid video + **modal pemutar** (YouTube / Facebook / Vimeo) |
| **Struktur Organisasi** | Tab BEM & Himpunan, pengurus per departemen, foto otomatis jadi avatar inisial bila belum diunggah |
| **UKM** | 14 unit kegiatan + detail visi/misi/pengurus |
| **Pencarian** | Pencarian global lintas berita, artikel, video, album, agenda |
| **Panel Admin** | Login, dashboard statistik, CRUD lengkap untuk semua konten, pengaturan situs, manajemen pengguna |
| **Animasi** | Scroll reveal, counter, parallax mouse, marquee, transisi kartu, loader halaman, toast alert, modal konfirmasi hapus |

---

## 📦 Struktur Folder

```
bem-polgri/
├── config/config.php          # Koneksi DB, BASE_URL, sesi
├── includes/
│   ├── functions.php          # Seluruh helper (DB, e(), url(), upload, CSRF, dll.)
│   ├── header.php             # Layout publik: <head>, navbar, buka <main>
│   └── footer.php             # CTA, footer, modal, toast, tutup </main>
├── database/bem_polgri.sql    # SKEMA + DATA CONTOH (siap import)
├── assets/
│   ├── css/input.css          # Sumber Tailwind (jangan dihapus)
│   ├── css/style.css          # Hasil build (dipakai halaman)
│   ├── js/app.js              # Animasi & interaksi publik
│   ├── js/admin.js            # Interaksi panel admin
│   └── img/logo.svg, logo-white.svg
├── uploads/                   # Hasil unggahan gambar dari panel admin
├── placeholder.php            # Gambar contoh (SVG) otomatis
├── admin/
│   ├── login.php, logout.php
│   ├── includes/header.php, footer.php
│   ├── index.php              # Dashboard
│   ├── posts.php              # Berita & artikel
│   ├── videos.php, albums.php, agenda.php
│   ├── organizations.php, members.php, prodi.php, categories.php
│   ├── users.php, settings.php
│   └── …
├── index.php                  # Beranda
├── berita.php, artikel.php, detail.php
├── agenda.php, galeri.php, album.php, video.php
├── struktur.php, ukm.php, tentang.php, cari.php, 404.php
├── tailwind.config.js
└── package.json               # Hanya untuk build Tailwind
```

---

## 🚀 Instalasi

### 1. Prasyarat

- PHP **8.1+** (uji di PHP 8.3) dengan ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `curl`
- MySQL 5.7+/MariaDB 10.3+
- (Opsional) Node.js — hanya untuk mengubah gaya CSS

### 2. Import Database

**Via phpMyAdmin:**

1. Buka phpMyAdmin → tab **Import**
2. Pilih `database/bem_polgri.sql` → tekan **Go**

**Via terminal:**

```bash
mysql -u root -p < database/bem_polgri.sql
```

Database `bem_polgri` beserta seluruh tabel dan data contoh akan dibuat otomatis.

### 3. Sesuaikan Konfigurasi

Buka `config/config.php` lalu sesuaikan bila perlu:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bem_polgri');
define('DB_USER', 'root');
define('DB_PASS', '');
```

`BASE_URL` terdeteksi otomatis (termasuk saat situs ditaruh di sub-folder) — jarang perlu diubah.

### 4. Jalankan

```bash
php -S localhost:8000
```

Buka `http://localhost:8000`.

> **Folder `uploads/`** harus dapat ditulis oleh web server (chmod `755`/`775` di Linux).

---

## 🔑 Akun Panel Admin

| Role | Username | Password | Hak akses |
| --- | --- | --- | --- |
| Administrator | `admin` | `admin123` | Semua halaman, termasuk pengguna & pengaturan |
| Editor | `redaksi` | `redaksi123` | Konten (berita, video, album, agenda, organisasi) |

> ⚠️ **Ganti password segera** setelah situs dipakai: **Pengguna → Edit → isi password baru**.

Akses: `http://localhost:8000/admin/login.php`

---

## 🗄️ Ringkasan Database

| Tabel | Isi |
| --- | --- |
| `users` | Akun admin/editor (password bcrypt) |
| `settings` | 20 pengaturan key–value (identitas, kontak, media sosial) |
| `prodi` | 6 program studi (mengikuti polgri.ac.id) |
| `categories` | Kategori berita & artikel |
| `posts` | Berita dan artikel |
| `videos` | Video (URL YouTube/Facebook/Vimeo) |
| `albums` / `photos` | Arsip album dan fotonya |
| `agenda` | Agenda kegiatan |
| `organizations` | BEM, 6 himpunan mahasiswa, 14 UKM |
| `members` | 80 pengurus (FK ke `organizations`) |

---

## 🎨 Mengubah Gaya (Tailwind CSS)

Sumber gaya ada di `assets/css/input.css`. Setelah mengubahnya, build ulang:

```bash
npm install          # sekali saja
npm run build
```

atau mode pantau saat pengembangan:

```bash
npm run watch
```

> File `assets/css/style.css` adalah hasil build dan **wajib ada** (sudah disertakan).

---

## ✏️ Menambah Konten

Masuk ke panel admin, lalu:

- **Berita & Artikel** → Tulis Konten (judul, kategori, gambar, editor rich-text)
- **Video** → tempel tautan YouTube/Facebook/Vimeo (thumbnail diambil otomatis)
- **Album & Foto** → buat album, lalu unggah banyak foto sekaligus
- **Agenda** → isi tanggal mulai/akhir, jam, lokasi
- **Struktur Organisasi** → kelola BEM, himpunan, dan UKM beserta visi/misi
- **Data Pengurus** → tambah pengurus per organisasi (foto boleh kosong → jadi avatar inisial)
- **Pengaturan** → nama situs, kontak, tautan media sosial, periode kepengurusan

Semua perubahan langsung tampil di situs publik.

---

## 🧩 Kode Bantuan Penting (`includes/functions.php`)

| Fungsi | Kegunaan |
| --- | --- |
| `e($str)` | Escape HTML — **wajib** untuk output database |
| `url('berita.php')` | URL absolut yang sadar sub-folder |
| `fetchAll / fetchOne / fetchVal` | Query PDO siap pakai |
| `image_url($path, $w, $h, $teks)` | Ubah kolom gambar jadi URL; kosong → placeholder |
| `upload_image($_FILES['x'])` | Validasi + simpan gambar ke `uploads/` |
| `csrf_field() / verify_csrf()` | Perlindungan CSRF |
| `flash('success', 'pesan')` | Toast notifikasi |
| `unique_slug($tabel, $slug)` | Slug unik otomatis |
| `video_embed($url)` | URL video → URL embed |
| `agenda_status($row)` | Status agenda otomatis |
| `avatar_html($nama, $foto)` | Foto pengurus / avatar inisial |

---

## ⚙️ Teknologi

- **PHP 8.1+** native (PDO, tanpa framework)
- **MySQL / MariaDB**
- **Tailwind CSS 3.4** (build lokal, tanpa CDN)
- **JavaScript vanilla** — animasi, modal, lightbox, toast, validasi
- Font: *Plus Jakarta Sans* & *Sora* (Google Fonts)

---

## 📄 Lisensi

Dibuat untuk keperluan organisasi mahasiswa Politeknik PGRI Banten.
