<?php
/**
 * =============================================================
 *  GALERI - Arsip album foto
 *  Pencarian (?q=) dan paginasi (?page=) 12 album per halaman
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Galeri & Arsip Album';
$pageDescription = 'Arsip foto kegiatan mahasiswa Politeknik PGRI Banten: pelantikan, PKKMB, bakti sosial, turnamen, kunjungan industri, hingga workshop.';
$active          = 'galeri';

$cari    = trim((string) ($_GET['q'] ?? ''));
$pageNum = max(1, (int) ($_GET['page'] ?? 1));

$where  = ["a.status = 'published'"];
$params = [];

if ($cari !== '') {
    $where[] = '(a.title LIKE ? OR a.description LIKE ? OR a.location LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM albums a WHERE {$whereSql}", $params);
$pg    = paginate($total, 12, $pageNum);

$albums = fetchAll(
    "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
       FROM albums a
      WHERE {$whereSql}
      ORDER BY a.taken_at DESC, a.id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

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
      <span class="text-white">Galeri</span>
    </nav>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal>Galeri &amp; Arsip Album</h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60" data-reveal data-delay="70">
      Rekam jejak perjalanan mahasiswa Politeknik PGRI Banten — ribuan momen dari kegiatan kampus,
      himpunan, dan Unit Kegiatan Mahasiswa tersimpan rapi di sini.
    </p>
  </div>
</section>

<!-- ================= PENCARIAN ================= -->
<section class="border-b border-slate-100 bg-slate-50 py-6">
  <div class="container-x flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-3" data-reveal>
      <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
      </span>
      <div>
        <p class="font-display text-sm font-extrabold text-slate-900">Arsip Album Foto</p>
        <p class="text-xs font-semibold text-slate-500"><?= (int) $pg['total'] ?> album tersedia</p>
      </div>
    </div>

    <form action="<?= url('galeri.php') ?>" method="get" class="flex w-full gap-2 sm:max-w-md" data-reveal data-delay="70">
      <label class="sr-only" for="cariAlbum">Cari album</label>
      <input type="search" name="q" id="cariAlbum" value="<?= e($cari) ?>" class="field"
             placeholder="Cari album, misal: PKKMB, bakti sosial...">
      <button type="submit" class="btn-primary shrink-0">Cari</button>
    </form>
  </div>
</section>

<!-- ================= GRID ALBUM ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Daftar Album</span>
        <h2 class="section-title mt-4">Momen Terbaik Mahasiswa</h2>
      </div>
      <p class="text-sm font-semibold text-slate-500">
        Menampilkan <span class="font-extrabold text-slate-800"><?= count($albums) ?></span>
        dari <span class="font-extrabold text-slate-800"><?= (int) $pg['total'] ?></span> album
        <?php if ($cari !== ''): ?> untuk kata kunci &ldquo;<?= e($cari) ?>&rdquo;<?php endif; ?>
      </p>
    </div>

    <?php if ($albums): ?>
      <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" data-stagger="70">
        <?php foreach ($albums as $album): ?>
          <a href="<?= url('album.php?slug=' . urlencode($album['slug'])) ?>"
             class="group card card-hover overflow-hidden">
            <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
              <img src="<?= e(image_url($album['cover'], 800, 600, $album['title'])) ?>"
                   alt="<?= e($album['title']) ?>" loading="lazy"
                   class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
              <div class="absolute inset-0 bg-gradient-to-t from-night/80 via-transparent to-transparent"></div>
              <span class="badge badge-soft absolute bottom-3 left-3">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <?= (int) $album['photo_count'] ?> Foto
              </span>
            </div>
            <div class="p-5">
              <h3 class="line-clamp-2 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                <?= e($album['title']) ?>
              </h3>
              <p class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-slate-500">
                <span class="inline-flex items-center gap-1.5">
                  <svg class="h-3.5 w-3.5 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                  <?= e(format_date($album['taken_at'], 'long')) ?>
                </span>
                <span class="inline-flex items-center gap-1.5">
                  <svg class="h-3.5 w-3.5 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                  <?= e($album['location'] !== null && $album['location'] !== '' ? $album['location'] : 'Kampus POLGRI') ?>
                </span>
              </p>
              <span class="mt-4 inline-flex items-center gap-2 text-sm font-extrabold text-brand-600">
                Lihat Album
                <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card mt-10 p-10 text-center sm:p-14" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </span>
        <h3 class="mt-5 text-lg font-extrabold text-slate-900">Album tidak ditemukan</h3>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Tidak ada album yang cocok dengan kata kunci &ldquo;<?= e($cari) ?>&rdquo;. Coba kata kunci lain.
        </p>
        <a href="<?= url('galeri.php') ?>" class="btn-light mt-6">Lihat Semua Album</a>
      </div>
    <?php endif; ?>

    <div class="mt-12">
      <?= page_links($pg) ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
