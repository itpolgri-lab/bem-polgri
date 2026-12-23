<?php
/**
 * =============================================================
 *  HALAMAN 404 - Tidak Ditemukan
 * ============================================================= */
require_once __DIR__ . '/config/config.php';

http_response_code(404);

$pageTitle       = 'Halaman Tidak Ditemukan';
$pageDescription = 'Halaman yang kamu cari tidak ditemukan. Kembali ke beranda BEM Politeknik PGRI Banten.';
$active          = '';

$saran = fetchAll(
    "SELECT slug, title, type FROM posts
      WHERE status = 'published'
      ORDER BY published_at DESC
      LIMIT 3"
);

include __DIR__ . '/includes/header.php';
?>

<section class="relative overflow-hidden bg-night py-20 text-white sm:py-28">
  <div class="hero-grid absolute inset-0"></div>
  <div class="noise absolute inset-0 opacity-[.04]"></div>
  <div class="absolute -right-24 top-10 h-80 w-80 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="absolute -left-16 bottom-0 h-72 w-72 rounded-full bg-gold-400/15 blur-3xl"></div>

  <div class="container-x relative">
    <div class="mx-auto max-w-2xl text-center" data-reveal>
      <p class="font-display text-[7rem] font-extrabold leading-none tracking-tighter text-white/12 sm:text-[10rem]">
        404
      </p>

      <span class="badge bg-white/10 text-gold-300 -mt-6 inline-flex">Halaman Tidak Ditemukan</span>

      <h1 class="mt-5 text-3xl font-extrabold leading-tight text-white sm:text-4xl text-balance">
        Ups! Halaman yang kamu cari tidak ada
      </h1>

      <p class="mx-auto mt-4 max-w-xl text-white/60">
        Mungkin tautannya salah ketik, sudah dipindahkan, atau kontennya belum dipublikasikan.
        Jangan khawatir — masih banyak konten menarik yang bisa kamu jelajahi.
      </p>

      <div class="mt-9 flex flex-wrap justify-center gap-3">
        <a href="<?= url('index.php') ?>" class="btn-gold">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"/></svg>
          Kembali ke Beranda
        </a>
        <button type="button" data-modal-open="searchModal" class="btn-ghost">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
          Cari Konten
        </button>
      </div>
    </div>

    <!-- Navigasi cepat -->
    <div class="mx-auto mt-14 grid max-w-4xl gap-4 sm:grid-cols-3" data-stagger="80">
      <a href="<?= url('berita.php') ?>" class="group rounded-2xl border border-white/12 bg-white/[.06] p-5 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-gold-400/50 hover:bg-white/[.1]">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/30 text-white">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10"/></svg>
        </span>
        <p class="mt-3 font-display text-sm font-extrabold text-white transition group-hover:text-gold-400">Berita Kampus</p>
        <p class="mt-1 text-xs text-white/50">Liputan kegiatan &amp; pengumuman</p>
      </a>

      <a href="<?= url('galeri.php') ?>" class="group rounded-2xl border border-white/12 bg-white/[.06] p-5 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-gold-400/50 hover:bg-white/[.1]">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-400/25 text-gold-300">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </span>
        <p class="mt-3 font-display text-sm font-extrabold text-white transition group-hover:text-gold-400">Galeri Album</p>
        <p class="mt-1 text-xs text-white/50">Dokumentasi foto kegiatan</p>
      </a>

      <a href="<?= url('struktur.php') ?>" class="group rounded-2xl border border-white/12 bg-white/[.06] p-5 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-gold-400/50 hover:bg-white/[.1]">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500/30 text-white">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3"/></svg>
        </span>
        <p class="mt-3 font-display text-sm font-extrabold text-white transition group-hover:text-gold-400">Struktur Organisasi</p>
        <p class="mt-1 text-xs text-white/50">BEM, himpunan &amp; pengurus</p>
      </a>
    </div>
  </div>
</section>

<!-- Berita terbaru -->
<?php if ($saran): ?>
<section class="py-14">
  <div class="container-x">
    <div class="flex items-center gap-4" data-reveal>
      <span class="section-label">Mungkin Kamu Cari</span>
      <span class="h-px flex-1 bg-slate-200"></span>
    </div>

    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
      <?php foreach ($saran as $post): ?>
        <a href="<?= url('detail.php?slug=' . urlencode($post['slug'])) ?>" class="group card card-hover flex gap-4 p-4">
          <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10"/></svg>
          </span>
          <span class="min-w-0 flex-1">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400"><?= e($post['type'] === 'artikel' ? 'Artikel' : 'Berita') ?></span>
            <span class="mt-1 block line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
              <?= e($post['title']) ?>
            </span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
