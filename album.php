<?php
/**
 * =============================================================
 *  ALBUM - Detail album foto + lightbox
 *  Akses: album.php?slug=xxx
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$slug = trim((string) ($_GET['slug'] ?? ''));

$album = $slug !== ''
    ? fetchOne(
        "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
           FROM albums a
          WHERE a.slug = ? AND a.status = 'published'
          LIMIT 1",
        [$slug]
    )
    : null;

if ($album === null) {
    http_response_code(404);
    $pageTitle       = 'Album Tidak Ditemukan';
    $pageDescription = 'Album foto yang kamu cari tidak tersedia atau sudah dihapus.';
    $active          = 'galeri';
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="page-hero">
      <div class="hero-grid absolute inset-0"></div>
      <div class="container-x relative py-20 text-center">
        <p class="font-display text-7xl font-extrabold text-white/20">404</p>
        <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl">Album Tidak Ditemukan</h1>
        <p class="mx-auto mt-4 max-w-md text-white/60">
          Album foto yang kamu tuju tidak tersedia, mungkin sudah dipindahkan atau tidak dipublikasikan.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
          <a href="<?= url('galeri.php') ?>" class="btn-gold">Lihat Semua Album</a>
          <a href="<?= url('index.php') ?>" class="btn-ghost">Kembali ke Beranda</a>
        </div>
      </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle       = $album['title'];
$pageDescription = excerpt($album['description'], 160);
$active          = 'galeri';

$photos = fetchAll(
    'SELECT * FROM photos WHERE album_id = ? ORDER BY sort_order ASC, id ASC',
    [(int) $album['id']]
);

$lain = fetchAll(
    "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
       FROM albums a
      WHERE a.status = 'published' AND a.id != ?
      ORDER BY a.taken_at DESC
      LIMIT 3",
    [(int) $album['id']]
);

$coverUrl = image_url($album['cover'], 1200, 675, $album['title']);

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ALBUM ================= -->
<section class="page-hero">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-20 top-0 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="absolute -left-16 bottom-0 h-64 w-64 rounded-full bg-gold-400/15 blur-3xl"></div>

  <!-- Sampul sebagai latar -->
  <img src="<?= e($coverUrl) ?>" alt="" aria-hidden="true"
       class="absolute inset-0 h-full w-full object-cover opacity-20">
  <div class="absolute inset-0 bg-gradient-to-t from-night via-night/85 to-night/60"></div>

  <div class="container-x relative py-14 text-center sm:py-16">
    <nav class="flex items-center justify-center gap-2 text-xs font-bold uppercase tracking-widest text-white/50" aria-label="Breadcrumb" data-reveal>
      <a href="<?= url('index.php') ?>" class="transition hover:text-gold-400">Beranda</a>
      <span aria-hidden="true">/</span>
      <a href="<?= url('galeri.php') ?>" class="transition hover:text-gold-400">Galeri</a>
      <span aria-hidden="true">/</span>
      <span class="text-white"><?= e(excerpt($album['title'], 40)) ?></span>
    </nav>

    <span class="badge badge-gold mt-5" data-reveal><?= (int) $album['photo_count'] ?> Foto</span>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal data-delay="70">
      <?= e($album['title']) ?>
    </h1>

    <?php if (!empty($album['description'])): ?>
      <p class="mx-auto mt-4 max-w-3xl text-white/65" data-reveal data-delay="140">
        <?= e($album['description']) ?>
      </p>
    <?php endif; ?>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm font-semibold text-white/55" data-reveal data-delay="200">
      <span class="inline-flex items-center gap-2">
        <svg class="h-4 w-4 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
        <?= e(format_date($album['taken_at'], 'full')) ?>
      </span>
      <span class="inline-flex items-center gap-2">
        <svg class="h-4 w-4 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        <?= e($album['location'] !== null && $album['location'] !== '' ? $album['location'] : 'Kampus POLGRI') ?>
      </span>
      <span class="inline-flex items-center gap-2">
        <svg class="h-4 w-4 text-gold-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        Diunggah <?= e(time_ago($album['created_at'])) ?>
      </span>
    </div>

    <div class="mt-8 flex flex-wrap justify-center gap-3" data-reveal data-delay="260">
      <a href="<?= url('galeri.php') ?>" class="btn-ghost">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
        Kembali ke Galeri
      </a>
    </div>
  </div>
</section>

<!-- ================= GRID FOTO ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Isi Album</span>
        <h2 class="section-title mt-4">Dokumentasi Kegiatan</h2>
      </div>
      <p class="text-sm font-semibold text-slate-500">
        Klik foto untuk memperbesar. Gunakan tombol
        <span class="rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-bold text-slate-600">&larr;</span>
        <span class="rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 font-bold text-slate-600">&rarr;</span>
        untuk berpindah.
      </p>
    </div>

    <?php if ($photos): ?>
      <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4" data-stagger="45">
        <?php foreach ($photos as $i => $photo):
            $src = image_url($photo['filename'], 1000, 750, $album['title']);
            $caption = $photo['caption'] !== null && $photo['caption'] !== ''
                ? $photo['caption']
                : $album['title'] . ' — foto ' . ($i + 1);
        ?>
          <button type="button"
                  class="group relative block aspect-square overflow-hidden rounded-2xl border border-slate-100 bg-slate-100 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lift"
                  data-lightbox="<?= e($src) ?>"
                  data-group="album-<?= (int) $album['id'] ?>"
                  data-caption="<?= e($caption) ?>"
                  aria-label="Perbesar foto <?= $i + 1 ?>">
            <img src="<?= e($src) ?>" alt="<?= e($caption) ?>" loading="lazy"
                 class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
            <span class="absolute inset-0 bg-night/0 transition duration-300 group-hover:bg-night/35"></span>
            <span class="absolute inset-0 flex items-center justify-center opacity-0 transition duration-300 group-hover:opacity-100">
              <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white/95 text-brand-700 shadow-xl">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M11 8v6M8 11h6"/></svg>
              </span>
            </span>
            <span class="absolute bottom-2 left-2 rounded-md bg-night/70 px-2 py-0.5 text-[10px] font-bold text-white opacity-0 transition group-hover:opacity-100">
              <?= $i + 1 ?>/<?= count($photos) ?>
            </span>
          </button>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card mt-10 p-10 text-center sm:p-14" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </span>
        <h3 class="mt-5 text-lg font-extrabold text-slate-900">Belum ada foto</h3>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Album ini belum memiliki foto yang dipublikasikan. Silakan kembali lagi nanti.
        </p>
        <a href="<?= url('galeri.php') ?>" class="btn-light mt-6">Lihat Album Lain</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ================= ALBUM LAINNYA ================= -->
<?php if ($lain): ?>
<section class="border-t border-slate-100 bg-slate-50 py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Album Lainnya</span>
        <h2 class="section-title mt-4">Momen Lain yang Tak Kalah Seru</h2>
      </div>
      <a href="<?= url('galeri.php') ?>" class="btn-light">Semua Album</a>
    </div>

    <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
      <?php foreach ($lain as $other): ?>
        <a href="<?= url('album.php?slug=' . urlencode($other['slug'])) ?>" class="group card card-hover overflow-hidden">
          <div class="relative aspect-[16/10] overflow-hidden bg-slate-100">
            <img src="<?= e(image_url($other['cover'], 800, 500, $other['title'])) ?>"
                 alt="<?= e($other['title']) ?>" loading="lazy"
                 class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
            <span class="badge badge-soft absolute bottom-3 left-3"><?= (int) $other['photo_count'] ?> Foto</span>
          </div>
          <div class="p-5">
            <h3 class="line-clamp-2 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
              <?= e($other['title']) ?>
            </h3>
            <p class="mt-2 flex items-center gap-2 text-xs font-semibold text-slate-500">
              <svg class="h-3.5 w-3.5 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
              <?= e(format_date($other['taken_at'], 'long')) ?>
            </p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
