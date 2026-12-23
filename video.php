<?php
/**
 * =============================================================
 *  VIDEO KAMPUS - Daftar video + modal pemutar
 *  Filter kategori (?kategori=), pencarian, paginasi (?page=) 9/halaman
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Video Kampus';
$pageDescription = 'Dokumentasi video kegiatan Politeknik PGRI Banten: wisuda, PKKMB, pelantikan pengurus, panduan smart campus, hingga promosi penerimaan mahasiswa baru.';
$active          = 'video';

$kategori = trim((string) ($_GET['kategori'] ?? ''));
$cari     = trim((string) ($_GET['q'] ?? ''));
$pageNum  = max(1, (int) ($_GET['page'] ?? 1));

$where  = ["v.status = 'published'"];
$params = [];

if ($kategori !== '') {
    $where[]  = 'v.category = ?';
    $params[] = $kategori;
}
if ($cari !== '') {
    $where[] = '(v.title LIKE ? OR v.description LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM videos v WHERE {$whereSql}", $params);
$pg    = paginate($total, 9, $pageNum);

$videos = fetchAll(
    "SELECT v.* FROM videos v
      WHERE {$whereSql}
      ORDER BY v.published_at DESC, v.id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

$kategoriList = fetchAll(
    "SELECT DISTINCT category FROM videos
      WHERE status = 'published' AND category IS NOT NULL AND category <> ''
      ORDER BY category ASC"
);

$kategoriAktif = $kategori;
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
      <span class="text-white">Video</span>
    </nav>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal>Video Kampus</h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60" data-reveal data-delay="70">
      Saksikan langsung keseruan dan kemeriahan kegiatan mahasiswa Politeknik PGRI Banten —
      dari wisuda hingga dokumentasi kegiatan himpunan dan UKM.
    </p>

    <div class="mx-auto mt-8 flex max-w-xl gap-2" data-reveal data-delay="140">
      <label class="sr-only" for="cariVideo">Cari video</label>
      <input type="search" name="q" id="cariVideo" value="<?= e($cari) ?>" class="field !border-white/20 !bg-white/10 !text-white placeholder:!text-white/45"
             placeholder="Cari video, misal: wisuda, PKKMB..." form="formCariVideo">
      <button type="submit" form="formCariVideo" class="btn-gold shrink-0">Cari</button>
    </div>
    <form id="formCariVideo" action="<?= url('video.php') ?>" method="get" class="hidden">
      <?php if ($kategoriAktif !== ''): ?>
        <input type="hidden" name="kategori" value="<?= e($kategoriAktif) ?>">
      <?php endif; ?>
    </form>
  </div>
</section>

<!-- ================= FILTER KATEGORI ================= -->
<section class="border-b border-slate-100 bg-slate-50 py-5">
  <div class="container-x">
    <div class="flex flex-wrap items-center gap-2.5" data-reveal>
      <span class="mr-1 text-xs font-extrabold uppercase tracking-widest text-slate-400">Kategori:</span>

      <a href="<?= url('video.php') ?>"
         class="rounded-full border px-4 py-2 text-xs font-bold transition
                <?= $kategoriAktif === '' ? 'border-transparent bg-gradient-to-r from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/25' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' ?>">
        Semua Video
      </a>

      <?php foreach ($kategoriList as $kat): ?>
        <a href="<?= url('video.php') ?>?kategori=<?= urlencode($kat['category']) ?>"
           class="rounded-full border px-4 py-2 text-xs font-bold transition
                  <?= $kategoriAktif === $kat['category'] ? 'border-transparent bg-gradient-to-r from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/25' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' ?>">
          <?= e($kat['category']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= GRID VIDEO ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Arsip Video</span>
        <h2 class="section-title mt-4">Tonton Kegiatannya</h2>
      </div>
      <p class="text-sm font-semibold text-slate-500">
        Menampilkan <span class="font-extrabold text-slate-800"><?= count($videos) ?></span>
        dari <span class="font-extrabold text-slate-800"><?= (int) $pg['total'] ?></span> video
        <?php if ($cari !== ''): ?> untuk &ldquo;<?= e($cari) ?>&rdquo;<?php endif; ?>
        <?php if ($kategoriAktif !== ''): ?> kategori <?= e($kategoriAktif) ?><?php endif; ?>
      </p>
    </div>

    <?php if ($videos): ?>
      <div class="mt-10 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
        <?php foreach ($videos as $video): ?>
          <button type="button"
                  class="group block overflow-hidden rounded-2xl border border-slate-100 bg-white text-left shadow-soft transition duration-300 hover:-translate-y-1.5 hover:border-brand-100 hover:shadow-lift"
                  data-video="<?= e(video_embed($video['url']) ?? '') ?>"
                  data-video-title="<?= e($video['title']) ?>">
            <div class="relative aspect-video overflow-hidden bg-slate-900">
              <img src="<?= e(video_thumbnail($video)) ?>" alt="<?= e($video['title']) ?>" loading="lazy"
                   class="h-full w-full object-cover opacity-90 transition duration-700 group-hover:scale-110 group-hover:opacity-100">
              <span class="absolute inset-0 bg-gradient-to-t from-night/85 via-transparent to-transparent"></span>

              <span class="absolute left-1/2 top-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-brand-700 shadow-xl transition duration-300 group-hover:scale-110">
                <svg class="ml-1 h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
              </span>

              <span class="badge badge-soft absolute bottom-3 left-3"><?= e($video['category'] ?? 'Kampus') ?></span>
              <?php if (!empty($video['duration'])): ?>
                <span class="absolute bottom-3 right-3 rounded-md bg-night/85 px-2 py-1 text-[11px] font-bold text-white">
                  <?= e($video['duration']) ?>
                </span>
              <?php endif; ?>
            </div>

            <div class="p-5">
              <h3 class="line-clamp-2 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                <?= e($video['title']) ?>
              </h3>
              <?php if (!empty($video['description'])): ?>
                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-500">
                  <?= e(excerpt($video['description'], 110)) ?>
                </p>
              <?php endif; ?>
              <p class="mt-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                <span><?= e(format_date($video['published_at'])) ?></span>
                <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                <span><?= short_number((int) $video['views']) ?>x ditonton</span>
              </p>
            </div>
          </button>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card mt-10 p-10 text-center sm:p-14" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
        </span>
        <h3 class="mt-5 text-lg font-extrabold text-slate-900">Video tidak ditemukan</h3>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Belum ada video yang cocok dengan pilihanmu. Coba ubah kategori atau kata kunci pencarian.
        </p>
        <a href="<?= url('video.php') ?>" class="btn-light mt-6">Tampilkan Semua Video</a>
      </div>
    <?php endif; ?>

    <div class="mt-12">
      <?= page_links($pg, $kategoriAktif !== '' ? ['kategori' => $kategoriAktif] : []) ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
