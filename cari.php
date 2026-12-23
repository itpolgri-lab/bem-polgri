<?php
/**
 * =============================================================
 *  PENCARIAN GLOBAL
 *  Mencari di posts, videos, albums, dan agenda
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Pencarian';
$pageDescription = 'Cari berita, artikel, video, album foto, dan agenda kegiatan BEM Politeknik PGRI Banten.';
$active          = 'cari';

$q    = trim((string) ($_GET['q'] ?? ''));
$hasil = ['berita' => [], 'artikel' => [], 'video' => [], 'album' => [], 'agenda' => []];

if ($q !== '') {
    $like = '%' . $q . '%';

    $hasil['berita'] = fetchAll(
        "SELECT p.*, c.name AS category_name
           FROM posts p
           LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published' AND p.type = 'berita'
            AND (p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ?)
          ORDER BY p.published_at DESC
          LIMIT 12",
        [$like, $like, $like]
    );

    $hasil['artikel'] = fetchAll(
        "SELECT p.*, c.name AS category_name
           FROM posts p
           LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published' AND p.type = 'artikel'
            AND (p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ?)
          ORDER BY p.published_at DESC
          LIMIT 12",
        [$like, $like, $like]
    );

    $hasil['video'] = fetchAll(
        "SELECT * FROM videos
          WHERE status = 'published'
            AND (title LIKE ? OR description LIKE ? OR category LIKE ?)
          ORDER BY published_at DESC
          LIMIT 12",
        [$like, $like, $like]
    );

    $hasil['album'] = fetchAll(
        "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
           FROM albums a
          WHERE a.status = 'published'
            AND (a.title LIKE ? OR a.description LIKE ? OR a.location LIKE ?)
          ORDER BY a.taken_at DESC
          LIMIT 12",
        [$like, $like, $like]
    );

    $hasil['agenda'] = fetchAll(
        "SELECT * FROM agenda
          WHERE status = 'published'
            AND (title LIKE ? OR description LIKE ? OR location LIKE ? OR category LIKE ?)
          ORDER BY start_date DESC
          LIMIT 12",
        [$like, $like, $like, $like]
    );
}

$totalHasil = array_sum(array_map('count', $hasil));

$jenisLabel = [
    'berita'  => ['Berita Kampus',   'berita.php',  'badge-brand'],
    'artikel' => ['Artikel & Opini', 'artikel.php', 'bg-gold-100 text-gold-600'],
    'video'   => ['Video',          'video.php',   'bg-indigo-100 text-indigo-700'],
    'album'   => ['Album Foto',     'galeri.php',  'bg-emerald-100 text-emerald-700'],
    'agenda'  => ['Agenda',         'agenda.php',  'bg-rose-100 text-rose-600'],
];

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="page-hero">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-20 top-0 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="absolute -left-16 bottom-0 h-64 w-64 rounded-full bg-gold-400/15 blur-3xl"></div>
  <div class="container-x relative py-14 text-center sm:py-16">
    <nav class="flex items-center justify-center gap-2 text-xs font-bold uppercase tracking-widest text-white/50" aria-label="Breadcrumb" data-reveal>
      <a href="<?= url('index.php') ?>" class="transition hover:text-gold-400">Beranda</a>
      <span aria-hidden="true">/</span>
      <span class="text-white">Pencarian</span>
    </nav>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl text-balance" data-reveal>Hasil Pencarian</h1>

    <form action="<?= url('cari.php') ?>" method="get" class="mx-auto mt-7 flex max-w-xl gap-2" data-reveal data-delay="70">
      <label class="sr-only" for="cariGlobal">Kata kunci</label>
      <input type="search" name="q" id="cariGlobal" value="<?= e($q) ?>" required
             class="field !border-white/20 !bg-white/10 !text-white placeholder:!text-white/45"
             placeholder="Cari berita, video, album, agenda...">
      <button type="submit" class="btn-gold shrink-0">Cari</button>
    </form>

    <?php if ($q !== ''): ?>
      <p class="mt-5 text-sm font-semibold text-white/60" data-reveal data-delay="140">
        <?= $totalHasil > 0
            ? 'Ditemukan <b class="text-gold-400">' . $totalHasil . '</b> hasil untuk &ldquo;' . e($q) . '&rdquo;'
            : 'Tidak ada hasil untuk &ldquo;' . e($q) . '&rdquo;' ?>
      </p>
    <?php endif; ?>
  </div>
</section>

<!-- ================= HASIL ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">

    <?php if ($q === ''): ?>
      <div class="card mx-auto max-w-2xl p-10 text-center" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
        </span>
        <h2 class="mt-5 text-xl font-extrabold text-slate-900">Apa yang ingin kamu cari?</h2>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Masukkan kata kunci untuk mencari berita, artikel, video, album foto, dan agenda kegiatan.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-2">
          <?php foreach (['PKKMB', 'pelantikan', 'wisuda', 'bakti sosial', 'kunjungan industri', 'UKM', 'seminar'] as $kw): ?>
            <a href="<?= url('cari.php') ?>?q=<?= urlencode($kw) ?>"
               class="rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
              <?= e($kw) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

    <?php elseif ($totalHasil === 0): ?>
      <div class="card mx-auto max-w-2xl p-10 text-center" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.5 9.5l5 5"/></svg>
        </span>
        <h2 class="mt-5 text-xl font-extrabold text-slate-900">Hasil tidak ditemukan</h2>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Tidak ada konten yang cocok dengan kata kunci &ldquo;<?= e($q) ?>&rdquo;.
          Coba gunakan kata kunci yang lebih umum atau periksa ejaan.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
          <a href="<?= url('cari.php') ?>" class="btn-light">Cari Lagi</a>
          <a href="<?= url('berita.php') ?>" class="btn-primary">Lihat Berita Terbaru</a>
        </div>
      </div>

    <?php else: ?>
      <!-- Navigasi cepat -->
      <div class="flex flex-wrap items-center gap-2.5" data-reveal>
        <span class="mr-1 text-xs font-extrabold uppercase tracking-widest text-slate-400">Lompat ke:</span>
        <?php foreach ($jenisLabel as $key => [$label, $href, $badge]): ?>
          <?php if (count($hasil[$key]) > 0): ?>
            <a href="#hasil-<?= e($key) ?>"
               class="rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 transition hover:border-brand-300 hover:text-brand-700">
              <?= e($label) ?>
              <span class="ml-1.5 rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-extrabold text-brand-700"><?= count($hasil[$key]) ?></span>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <?php foreach ($jenisLabel as $key => [$label, $href, $badgeClass]):
          $items = $hasil[$key];
          if (!$items) { continue; } ?>

        <div id="hasil-<?= e($key) ?>" class="mt-12 scroll-mt-32">
          <div class="flex items-center gap-3" data-reveal>
            <span class="badge <?= e($badgeClass) ?>"><?= e($label) ?></span>
            <span class="h-px flex-1 bg-slate-200"></span>
            <a href="<?= url($href) ?>" class="text-xs font-extrabold text-brand-600 transition hover:text-brand-800">
              Lihat semua <?= e(mb_strtolower($label)) ?> &rarr;
            </a>
          </div>

          <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">

            <?php if ($key === 'berita' || $key === 'artikel'): ?>
              <?php foreach ($items as $post): ?>
                <a href="<?= url('detail.php?slug=' . urlencode($post['slug'])) ?>" class="group card card-hover flex overflow-hidden">
                  <div class="relative w-28 shrink-0 overflow-hidden bg-slate-100 sm:w-32">
                    <img src="<?= e(image_url($post['image'], 400, 400, $post['title'])) ?>"
                         alt="<?= e($post['title']) ?>" loading="lazy"
                         class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
                  </div>
                  <div class="min-w-0 flex-1 p-4">
                    <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                      <span><?= e(format_date($post['published_at'])) ?></span>
                      <?php if (!empty($post['category_name'])): ?>
                        <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                        <span class="truncate"><?= e($post['category_name']) ?></span>
                      <?php endif; ?>
                    </div>
                    <h3 class="mt-1.5 line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                      <?= e($post['title']) ?>
                    </h3>
                    <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-500">
                      <?= e(excerpt($post['excerpt'] ?? $post['content'], 90)) ?>
                    </p>
                  </div>
                </a>
              <?php endforeach; ?>

            <?php elseif ($key === 'video'): ?>
              <?php foreach ($items as $video): ?>
                <button type="button"
                        class="group block overflow-hidden rounded-2xl border border-slate-100 bg-white text-left shadow-soft transition duration-300 hover:-translate-y-1 hover:shadow-lift"
                        data-video="<?= e(video_embed($video['url']) ?? '') ?>"
                        data-video-title="<?= e($video['title']) ?>">
                  <div class="relative aspect-video overflow-hidden bg-slate-900">
                    <img src="<?= e(video_thumbnail($video)) ?>" alt="<?= e($video['title']) ?>" loading="lazy"
                         class="h-full w-full object-cover opacity-90 transition duration-700 group-hover:scale-110">
                    <span class="absolute inset-0 bg-gradient-to-t from-night/80 to-transparent"></span>
                    <span class="absolute left-1/2 top-1/2 flex h-12 w-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-brand-700 shadow-lg">
                      <svg class="ml-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    </span>
                  </div>
                  <div class="p-4">
                    <h3 class="line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                      <?= e($video['title']) ?>
                    </h3>
                    <p class="mt-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                      <?= e($video['category'] ?? 'Kampus') ?> · <?= e(format_date($video['published_at'])) ?>
                    </p>
                  </div>
                </button>
              <?php endforeach; ?>

            <?php elseif ($key === 'album'): ?>
              <?php foreach ($items as $album): ?>
                <a href="<?= url('album.php?slug=' . urlencode($album['slug'])) ?>" class="group card card-hover overflow-hidden">
                  <div class="relative aspect-[16/10] overflow-hidden bg-slate-100">
                    <img src="<?= e(image_url($album['cover'], 800, 500, $album['title'])) ?>"
                         alt="<?= e($album['title']) ?>" loading="lazy"
                         class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
                    <span class="badge badge-soft absolute bottom-2.5 left-2.5"><?= (int) $album['photo_count'] ?> Foto</span>
                  </div>
                  <div class="p-4">
                    <h3 class="line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                      <?= e($album['title']) ?>
                    </h3>
                    <p class="mt-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                      <?= e(format_date($album['taken_at'], 'long')) ?>
                    </p>
                  </div>
                </a>
              <?php endforeach; ?>

            <?php else: ?>
              <?php foreach ($items as $row):
                  $status = agenda_status($row);
                  $badge  = match ($status) {
                      'berlangsung' => 'badge-live',
                      'akan-datang' => 'badge-brand',
                      default       => 'bg-slate-200 text-slate-600',
                  };
              ?>
                <a href="<?= url('agenda.php') ?>#agenda-<?= (int) $row['id'] ?>"
                   class="group card card-hover flex gap-4 p-4">
                  <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-indigo-800 text-white shadow-lg shadow-brand-600/25">
                    <span class="font-display text-lg font-extrabold leading-none"><?= e(format_date($row['start_date'], 'day')) ?></span>
                    <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider text-white/75"><?= e(format_date($row['start_date'], 'mon')) ?></span>
                  </span>
                  <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                      <span class="badge <?= $badge ?>"><?= e(agenda_status_label($status)) ?></span>
                      <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400"><?= e($row['category'] ?? 'Kegiatan') ?></span>
                    </span>
                    <span class="mt-1.5 block line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                      <?= e($row['title']) ?>
                    </span>
                    <span class="mt-1 block truncate text-xs font-semibold text-slate-500">
                      <?= e($row['location'] ?? 'Kampus POLGRI') ?>
                    </span>
                  </span>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>

          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
