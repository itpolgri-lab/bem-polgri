<?php
/**
 * =============================================================
 *  TENTANG - Profil BEM, visi & misi, program studi, cara bergabung
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Tentang';
$pageDescription = 'Mengenal Badan Eksekutif Mahasiswa dan Himpunan Mahasiswa Politeknik PGRI Banten: profil, visi, misi, landasan organisasi, program studi, dan cara bergabung.';
$active          = 'tentang';

$bem = fetchOne("SELECT * FROM organizations WHERE type = 'bem' ORDER BY sort_order ASC LIMIT 1");

$prodiList = fetchAll(
    'SELECT * FROM prodi WHERE status = 1 ORDER BY sort_order ASC, id ASC'
);

$totalPengurus  = (int) fetchVal('SELECT COUNT(*) FROM members');
$totalUKM       = (int) fetchVal("SELECT COUNT(*) FROM organizations WHERE type = 'ukm' AND status = 1");
$totalHimpunan  = (int) fetchVal("SELECT COUNT(*) FROM organizations WHERE type = 'hm' AND status = 1");
$totalBerita    = (int) fetchVal("SELECT COUNT(*) FROM posts WHERE status = 'published'");

$periode = get_setting('period', '2026/2027');

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="page-hero">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-20 top-0 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="absolute -left-16 bottom-0 h-64 w-64 rounded-full bg-gold-400/15 blur-3xl"></div>
  <div class="container-x relative py-16 text-center sm:py-20">
    <nav class="flex items-center justify-center gap-2 text-xs font-bold uppercase tracking-widest text-white/50" aria-label="Breadcrumb" data-reveal>
      <a href="<?= url('index.php') ?>" class="transition hover:text-gold-400">Beranda</a>
      <span aria-hidden="true">/</span>
      <span class="text-white">Tentang</span>
    </nav>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal>
      Tentang Kami
    </h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60" data-reveal data-delay="70">
      Mengenal lebih dekat wadah aspirasi mahasiswa Politeknik PGRI Banten —
      sejarah, landasan, dan komitmen kami dalam melayani seluruh mahasiswa.
    </p>

    <div class="mx-auto mt-9 grid max-w-3xl grid-cols-2 gap-4 sm:grid-cols-4" data-reveal data-delay="140">
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= count($prodiList) ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Program Studi</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= $totalHimpunan ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Himpunan</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= $totalUKM ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Unit Kegiatan</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= $totalPengurus ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Pengurus Aktif</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= PROFIL ================= -->
<section class="py-16 lg:py-20">
  <div class="container-x">
    <div class="grid items-start gap-12 lg:grid-cols-12">

      <div class="lg:col-span-7" data-reveal="left">
        <span class="section-label">Profil Organisasi</span>
        <h2 class="section-title mt-4">
          <?= e($bem['name'] ?? 'Badan Eksekutif Mahasiswa') ?>
        </h2>
        <p class="mt-3 font-display text-lg font-bold text-brand-700">
          Periode <?= e($periode) ?>
        </p>

        <?php if (!empty($bem['description'])): ?>
          <div class="prose-content mt-6"><?= clean_html($bem['description']) ?></div>
        <?php else: ?>
          <div class="prose-content mt-6">
            <p>
              Badan Eksekutif Mahasiswa (BEM) Politeknik PGRI Banten merupakan organisasi kemahasiswaan
              tingkat politeknik yang menjadi wakil resmi seluruh mahasiswa dalam menyuarakan aspirasi,
              menjalin komunikasi dengan pihak kampus, serta menyelenggarakan kegiatan kemahasiswaan
              yang bersifat akademik, sosial, dan pengembangan diri.
            </p>
            <p>
              Bersama enam Himpunan Mahasiswa program studi dan Unit Kegiatan Mahasiswa, BEM berkomitmen
              mewujudkan lingkungan kampus yang aktif, kolaboratif, dan inspiratif bagi seluruh mahasiswa
              Politeknik PGRI Banten.
            </p>
          </div>
        <?php endif; ?>

        <!-- Visi & Misi -->
        <div class="mt-8 grid gap-5 sm:grid-cols-2">
          <?php if (!empty($bem['vision'])): ?>
            <div class="rounded-3xl border border-brand-100 bg-brand-50 p-6">
              <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-brand-700 shadow-sm">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
              </span>
              <h3 class="mt-4 font-display text-base font-extrabold text-slate-900">Visi</h3>
              <p class="mt-2 text-sm leading-relaxed text-slate-700"><?= e($bem['vision']) ?></p>
            </div>
          <?php endif; ?>

          <?php if (!empty($bem['mission'])): ?>
            <div class="rounded-3xl border border-gold-100 bg-gold-50 p-6">
              <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-gold-600 shadow-sm">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
              </span>
              <h3 class="mt-4 font-display text-base font-extrabold text-slate-900">Misi</h3>
              <div class="mt-2 text-sm leading-relaxed text-slate-700"><?= nl2br(e($bem['mission'])) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Landasan / AD-ART -->
      <aside class="lg:col-span-5" data-reveal="right">
        <div class="sticky top-28 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-800 to-night p-7 text-white shadow-lift">
          <div class="hero-grid absolute inset-0 opacity-60"></div>
          <div class="relative">
            <span class="badge bg-white/15 text-gold-300">Landasan Organisasi</span>
            <h3 class="mt-4 font-display text-xl font-extrabold">AD-ART &amp; Kepemimpinan</h3>

            <ul class="mt-5 space-y-4 text-sm text-white/70">
              <li class="flex gap-3">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold-400 text-night">
                  <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span><b class="text-white">Musyawarah Mahasiswa</b> — pemilihan pengurus dilakukan secara demokratis melalui forum musyawarah.</span>
              </li>
              <li class="flex gap-3">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold-400 text-night">
                  <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span><b class="text-white">Anggaran Dasar</b> — mengacu pada anggaran dasar organisasi kemahasiswaan tingkat politeknik.</span>
              </li>
              <li class="flex gap-3">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold-400 text-night">
                  <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span><b class="text-white">Laporan Pertanggungjawaban</b> — setiap periode kepengurusan wajib mempertanggungjawabkan program kerja.</span>
              </li>
              <li class="flex gap-3">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold-400 text-night">
                  <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span><b class="text-white">Transparansi</b> — seluruh kegiatan dan penggunaan anggaran dipublikasikan kepada mahasiswa.</span>
              </li>
            </ul>

            <a href="<?= url('struktur.php') ?>" class="btn-gold mt-7 w-full">
              Lihat Struktur Kepengurusan
              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<!-- ================= PROGRAM STUDI ================= -->
<section class="bg-slate-50 py-16 lg:py-20">
  <div class="container-x">
    <div class="mx-auto max-w-2xl text-center" data-reveal>
      <span class="section-label">Akademik</span>
      <h2 class="section-title mt-4">Program Studi</h2>
      <p class="section-lead mx-auto text-center">
        Enam program studi yang menaungi himpunan mahasiswa di Politeknik PGRI Banten.
      </p>
    </div>

    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
      <?php foreach ($prodiList as $p): ?>
        <div class="group relative overflow-hidden rounded-3xl border border-slate-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1.5 hover:shadow-lift">
          <span class="absolute right-0 top-0 h-24 w-24 -translate-y-8 translate-x-8 rounded-full bg-brand-50 transition duration-500 group-hover:scale-150"></span>

          <div class="relative flex items-start justify-between gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-white shadow-lg"
                  style="background: linear-gradient(135deg, <?= e($p['color']) ?>, #141c52)">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21.5a12 12 0 01-6.16-10.92L12 14z"/></svg>
            </span>
            <span class="badge <?= $p['level'] === 'S1' ? 'bg-gold-100 text-gold-600' : 'bg-brand-100 text-brand-700' ?>">
              <?= e($p['level']) ?>
            </span>
          </div>

          <p class="relative mt-4 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
            Kode <?= e($p['code']) ?>
          </p>
          <h3 class="relative mt-1 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
            <?= e($p['name']) ?>
          </h3>
          <p class="relative mt-2 line-clamp-3 text-sm leading-relaxed text-slate-500">
            <?= e($p['description']) ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= CARA BERGABUNG ================= -->
<section class="py-16 lg:py-20">
  <div class="container-x">
    <div class="mx-auto max-w-2xl text-center" data-reveal>
      <span class="section-label">Bergabung</span>
      <h2 class="section-title mt-4">Cara Bergabung dengan Kami</h2>
      <p class="section-lead mx-auto text-center">
        Empat langkah sederhana untuk menjadi bagian dari BEM, himpunan, maupun UKM.
      </p>
    </div>

    <div class="relative mt-14">
      <!-- Garis penghubung -->
      <span class="absolute left-0 right-0 top-10 hidden h-px bg-gradient-to-r from-transparent via-brand-300 to-transparent lg:block" aria-hidden="true"></span>

      <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4" data-stagger="100">
        <?php
        $langkah = [
            ['Pantau Informasi', 'Pantau halaman berita dan agenda untuk mengetahui jadwal pendaftaran pengurus setiap periode.', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10'],
            ['Isi Formulir', 'Lengkapi formulir pendaftaran yang disediakan panitia seleksi atau melalui tautan resmi kami.', 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z'],
            ['Ikuti Seleksi', 'Ikuti rangkaian seleksi berupa wawancara, tes tulis, atau pengemasan sesuai ketentuan organisasi.', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
            ['Mulai Berkontribusi', 'Selamat! Kamu resmi menjadi bagian organisasi dan mulai menjalankan program kerja bersama.', 'M13 10V3L4 14h7v7l9-11h-7z'],
        ];
        foreach ($langkah as $i => [$judul, $teks, $ikon]): ?>
          <div class="relative text-center" data-reveal data-delay="<?= $i * 90 ?>">
            <span class="relative z-10 mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-gradient-to-br from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/30 ring-4 ring-white">
              <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="<?= $ikon ?>"/>
              </svg>
              <span class="absolute -right-1.5 -top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-gold-400 font-display text-xs font-extrabold text-night">
                <?= $i + 1 ?>
              </span>
            </span>
            <h3 class="mt-5 font-display text-base font-extrabold text-slate-900"><?= e($judul) ?></h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-500"><?= e($teks) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="mt-14 flex flex-wrap justify-center gap-3" data-reveal>
      <a href="<?= e(get_setting('registration_url', url('berita.php'))) ?>" target="_blank" rel="noopener" class="btn-primary">
        Informasi Pendaftaran
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
      </a>
      <a href="<?= url('berita.php') ?>" class="btn-light">Baca Berita Terbaru</a>
    </div>
  </div>
</section>

<!-- ================= KONTAK ================= -->
<section class="bg-slate-50 py-16">
  <div class="container-x">
    <div class="mx-auto max-w-2xl text-center" data-reveal>
      <span class="section-label">Hubungi Kami</span>
      <h2 class="section-title mt-4">Sekretariat &amp; Kontak</h2>
    </div>

    <div class="mx-auto mt-10 grid max-w-4xl gap-5 sm:grid-cols-3" data-stagger="80">
      <a href="<?= e(get_setting('maps_url', '#')) ?>" target="_blank" rel="noopener"
         class="card card-hover group p-6 text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-100 text-brand-700 transition group-hover:from-brand-600 group-hover:to-indigo-700 group-hover:text-white">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </span>
        <h3 class="mt-4 font-display text-sm font-extrabold text-slate-900">Alamat</h3>
        <p class="mt-2 text-sm leading-relaxed text-slate-500"><?= e(get_setting('address')) ?></p>
      </a>

      <a href="mailto:<?= e(get_setting('contact_email')) ?>"
         class="card card-hover group p-6 text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gold-100 text-gold-600 transition group-hover:from-gold-400 group-hover:to-gold-500 group-hover:text-night">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </span>
        <h3 class="mt-4 font-display text-sm font-extrabold text-slate-900">Email</h3>
        <p class="mt-2 text-sm text-slate-500"><?= e(get_setting('contact_email')) ?></p>
      </a>

      <a href="tel:<?= preg_replace('/[^0-9+]/', '', get_setting('campus_phone')) ?>"
         class="card card-hover group p-6 text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-100 text-brand-700 transition group-hover:from-brand-600 group-hover:to-indigo-700 group-hover:text-white">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.6a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.15l-1.7.85a12 12 0 005.6 5.6l.85-1.7a1 1 0 011.15-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2A16 16 0 013 5z"/></svg>
        </span>
        <h3 class="mt-4 font-display text-sm font-extrabold text-slate-900">Telepon Kampus</h3>
        <p class="mt-2 text-sm text-slate-500"><?= e(get_setting('campus_phone')) ?></p>
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
