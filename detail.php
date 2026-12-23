<?php
/**
 * =============================================================
 *  DETAIL BERITA / ARTIKEL (detail.php?slug=xxx)
 *  Menampilkan satu postingan, menaikkan jumlah dilihat,
 *  posting terkait, navigasi sebelumnya/berikutnya, dan
 *  halaman 404 apabila slug tidak ditemukan.
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$post = null;

if ($slug !== '') {
    $post = fetchOne(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.type AS category_type,
                u.name AS author_name, u.avatar AS author_avatar
           FROM posts p
           LEFT JOIN categories c ON c.id = p.category_id
           LEFT JOIN users u ON u.id = p.author_id
          WHERE p.slug = ? AND p.status = 'published'",
        [$slug]
    );
}

/* ============================================================
 *  KONDISI : KONTEN TIDAK DITEMUKAN
 * ============================================================ */
if ($post === null) {
    http_response_code(404);
    $pageTitle       = 'Konten Tidak Ditemukan';
    $pageDescription = 'Halaman yang kamu cari tidak ditemukan atau sudah tidak tersedia.';
    $active          = '';

    include __DIR__ . '/includes/header.php';
    ?>

    <section class="page-hero">
      <div class="hero-grid absolute inset-0"></div>
      <div class="absolute -right-20 top-0 h-72 w-72 rounded-full bg-rose-500/20 blur-3xl"></div>
      <div class="container-x relative py-16 text-center sm:py-20">
        <nav class="flex items-center justify-center gap-2 text-xs font-bold uppercase tracking-widest text-white/50" aria-label="Breadcrumb">
          <a href="<?= url('index.php') ?>" class="transition hover:text-gold-400">Beranda</a>
          <span aria-hidden="true">/</span>
          <span class="text-white">Konten Tidak Ditemukan</span>
        </nav>
        <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance">Konten Tidak Ditemukan</h1>
        <p class="mx-auto mt-4 max-w-2xl text-white/60">
          Maaf, berita atau artikel yang kamu minta tidak tersedia di situs ini.
        </p>
      </div>
    </section>

    <section class="py-20 lg:py-24">
      <div class="container-x">
        <div class="card mx-auto max-w-xl p-10 text-center" data-reveal>
          <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </span>
          <h2 class="mt-5 font-display text-xl font-extrabold text-slate-900">Konten tidak ditemukan</h2>
          <p class="mt-3 text-sm leading-relaxed text-slate-500">
            Kemungkinan tautannya salah ketik, sudah dipindahkan, atau kontennya telah dicabut oleh redaksi.
            Silakan kembali atau telusuri konten lain.
          </p>
          <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="<?= url('index.php') ?>" class="btn-primary">Kembali ke Beranda</a>
            <a href="<?= url('berita.php') ?>" class="btn-light">Lihat Berita Terbaru</a>
          </div>
        </div>
      </div>
    </section>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ============================================================
 *  KONDISI : KONTEN ADA
 * ============================================================ */
view_count_up((int) $post['id']);

$jenisLabel = $post['type'] === 'artikel' ? 'Artikel' : 'Berita';
$typeKey    = $post['type'] === 'artikel' ? 'artikel' : 'berita';
$active     = $post['type'] === 'artikel' ? 'artikel' : 'detail';

$pageTitle       = $post['title'];
$pageDescription = $post['excerpt'] !== null && $post['excerpt'] !== ''
    ? $post['excerpt']
    : excerpt($post['content'], 155);

$viewCount  = (int) $post['views'] + 1;
$publishedAt = $post['published_at'] ?? $post['created_at'];

/* ---------- Tautan absolut untuk dibagikan ---------- */
$scheme    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$shareUrl  = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1') . url('detail.php?slug=' . urlencode($post['slug']));
$shareText = $post['title'];

/* ---------- Posting terkait (kategori sama, maks. 3) ---------- */
$excludeIds = [(int) $post['id']];
$related    = [];

if (!empty($post['category_id'])) {
    $related = fetchAll(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
           FROM posts p
           LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published' AND p.type = ? AND p.category_id = ? AND p.id <> ?
          ORDER BY p.published_at DESC, p.id DESC
          LIMIT 3",
        [$post['type'], (int) $post['category_id'], (int) $post['id']]
    );
}

foreach ($related as $rel) {
    $excludeIds[] = (int) $rel['id'];
}

if (count($related) < 3) {
    $inIds = implode(',', array_fill(0, count($excludeIds), '?'));
    $need  = 3 - count($related);
    $more  = fetchAll(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
           FROM posts p
           LEFT JOIN categories c ON c.id = p.category_id
          WHERE p.status = 'published' AND p.type = ? AND p.id NOT IN ({$inIds})
          ORDER BY p.published_at DESC, p.id DESC
          LIMIT {$need}",
        array_merge([$post['type']], $excludeIds)
    );
    $related = array_merge($related, $more);
}

/* ---------- Posting sebelumnya / berikutnya ---------- */
$prev = fetchOne(
    "SELECT id, slug, title, published_at FROM posts
      WHERE status = 'published' AND type = ? AND COALESCE(published_at, created_at) < ?
      ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT 1",
    [$post['type'], $publishedAt]
);

$next = fetchOne(
    "SELECT id, slug, title, published_at FROM posts
      WHERE status = 'published' AND type = ? AND COALESCE(published_at, created_at) > ?
      ORDER BY COALESCE(published_at, created_at) ASC, id ASC LIMIT 1",
    [$post['type'], $publishedAt]
);

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO / BREADCRUMB ================= -->
<section class="page-hero">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-20 top-0 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="container-x relative py-12 sm:py-16">
    <nav class="flex flex-wrap items-center justify-center gap-2 text-xs font-bold uppercase tracking-widest text-white/50" aria-label="Breadcrumb" data-reveal>
      <a href="<?= url('index.php') ?>" class="transition hover:text-gold-400">Beranda</a>
      <span aria-hidden="true">/</span>
      <a href="<?= url($typeKey === 'artikel' ? 'artikel.php' : 'berita.php') ?>" class="transition hover:text-gold-400"><?= e($jenisLabel) ?></a>
      <?php if (!empty($post['category_slug'])): ?>
        <span aria-hidden="true">/</span>
        <a href="<?= url(($typeKey === 'artikel' ? 'artikel.php?kategori=' : 'berita.php?kategori=') . urlencode($post['category_slug'])) ?>" class="transition hover:text-gold-400">
          <?= e($post['category_name']) ?>
        </a>
      <?php endif; ?>
      <span aria-hidden="true">/</span>
      <span class="max-w-[14rem] truncate text-white sm:max-w-md"><?= e($post['title']) ?></span>
    </nav>

    <div class="mx-auto mt-8 max-w-4xl text-center" data-reveal data-delay="70">
      <?php if (!empty($post['category_name'])): ?>
        <span class="badge badge-gold"><?= e($post['category_name']) ?></span>
      <?php endif; ?>
      <h1 class="mt-4 text-3xl font-extrabold leading-[1.15] text-white sm:text-4xl lg:text-5xl text-balance">
        <?= e($post['title']) ?>
      </h1>

      <div class="mt-6 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-semibold uppercase tracking-wider text-white/55">
        <span class="inline-flex items-center gap-2">
          <span class="flex h-7 w-7 items-center justify-center overflow-hidden rounded-full bg-white/15">
            <?= avatar_html($post['author_name'] ?? 'Redaksi', $post['author_avatar'] ?? '', 64, 64, 'h-7 w-7') ?>
          </span>
          <?= e($post['author_name'] ?? 'Redaksi BEM POLGRI') ?>
        </span>
        <span class="h-1 w-1 rounded-full bg-white/30"></span>
        <span><?= e(format_date($post['published_at'], 'full')) ?></span>
        <span class="h-1 w-1 rounded-full bg-white/30"></span>
        <span><?= number_format($viewCount, 0, ',', '.') ?>x dibaca</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= KONTEN ================= -->
<article class="py-12 lg:py-16">
  <div class="container-x">
    <div class="mx-auto max-w-3xl">

      <!-- Gambar utama -->
      <div class="overflow-hidden rounded-3xl border border-slate-100 shadow-soft" data-reveal>
        <img src="<?= e(image_url($post['image'], 1200, 675, $post['title'])) ?>"
             alt="<?= e($post['title']) ?>" class="aspect-[16/9] w-full object-cover" width="1200" height="675">
      </div>

      <!-- Aksi bagikan -->
      <div class="mt-8 flex flex-wrap items-center gap-3 border-y border-slate-100 py-5" data-reveal>
        <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Bagikan</span>

        <a href="https://wa.me/?text=<?= rawurlencode($shareText . ' ' . $shareUrl) ?>" target="_blank" rel="noopener"
           class="btn btn-xs bg-emerald-500 text-white shadow-md shadow-emerald-500/25 hover:bg-emerald-600"
           aria-label="Bagikan ke WhatsApp">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><?= social_icon('whatsapp') ?></svg>
          WhatsApp
        </a>

        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener"
           class="btn btn-xs bg-blue-600 text-white shadow-md shadow-blue-600/25 hover:bg-blue-700"
           aria-label="Bagikan ke Facebook">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><?= social_icon('facebook') ?></svg>
          Facebook
        </a>

        <a href="https://twitter.com/intent/tweet?url=<?= rawurlencode($shareUrl) ?>&text=<?= rawurlencode($shareText) ?>"
           target="_blank" rel="noopener"
           class="btn btn-xs bg-slate-950 text-white shadow-md shadow-slate-900/25 hover:bg-slate-800"
           aria-label="Bagikan ke X">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><?= social_icon('twitter') ?></svg>
          X
        </a>

        <button type="button" id="copyLink"
                class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700"
                aria-label="Salin tautan">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
          Salin Tautan
        </button>
      </div>

      <!-- Isi konten -->
      <div class="prose-content mt-9" data-reveal data-delay="70">
        <?= clean_html((string) $post['content']) ?>
      </div>

      <!-- Penulis -->
      <div class="mt-10 flex items-center gap-4 rounded-2xl border border-slate-100 bg-slate-50 p-5">
        <span class="block h-14 w-14 shrink-0 overflow-hidden rounded-2xl">
          <?= avatar_html($post['author_name'] ?? 'Redaksi', $post['author_avatar'] ?? '', 200, 200, 'h-14 w-14') ?>
        </span>
        <div class="min-w-0">
          <p class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Ditulis oleh</p>
          <p class="truncate font-display font-extrabold text-slate-900"><?= e($post['author_name'] ?? 'Redaksi BEM POLGRI') ?></p>
          <p class="text-xs font-semibold text-slate-500"><?= e(format_date($post['published_at'], 'full')) ?></p>
        </div>
      </div>

      <!-- Navigasi sebelumnya / berikutnya -->
      <nav class="mt-10 grid gap-4 sm:grid-cols-2" aria-label="Navigasi postingan">
        <?php if ($prev): ?>
          <a href="<?= url('detail.php?slug=' . urlencode($prev['slug'])) ?>"
             class="group card card-hover flex flex-col p-5">
            <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">&larr; Sebelumnya</span>
            <span class="mt-2 line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
              <?= e($prev['title']) ?>
            </span>
          </a>
        <?php else: ?>
          <span class="hidden sm:block"></span>
        <?php endif; ?>

        <?php if ($next): ?>
          <a href="<?= url('detail.php?slug=' . urlencode($next['slug'])) ?>"
             class="group card card-hover flex flex-col p-5 text-right sm:col-start-2">
            <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Berikutnya &rarr;</span>
            <span class="mt-2 line-clamp-2 text-sm font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
              <?= e($next['title']) ?>
            </span>
          </a>
        <?php endif; ?>
      </nav>

    </div>
  </div>
</article>

<!-- ================= POSTING TERKAIT ================= -->
<?php if ($related): ?>
<section class="border-t border-slate-100 bg-slate-50 py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Masih Segar</span>
        <h2 class="section-title mt-4">Posting Terkait</h2>
      </div>
      <a href="<?= url($typeKey === 'artikel' ? 'artikel.php' : 'berita.php') ?>" class="btn-light">
        Lihat Semua <?= e($jenisLabel) ?>
      </a>
    </div>

    <div class="mt-10 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
      <?php foreach ($related as $rel): ?>
        <a href="<?= url('detail.php?slug=' . urlencode($rel['slug'])) ?>"
           class="group card card-hover flex flex-col overflow-hidden">
          <div class="relative aspect-[16/9] overflow-hidden bg-slate-100">
            <img src="<?= e(image_url($rel['image'], 800, 450, $rel['title'])) ?>"
                 alt="<?= e($rel['title']) ?>" loading="lazy"
                 class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
            <span class="badge badge-soft absolute bottom-3 left-3"><?= e($rel['category_name'] ?? $jenisLabel) ?></span>
          </div>
          <div class="flex flex-1 flex-col p-6">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              <?= e(format_date($rel['published_at'])) ?>
            </div>
            <h3 class="mt-3 line-clamp-2 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
              <?= e($rel['title']) ?>
            </h3>
            <p class="mt-3 line-clamp-2 flex-1 text-sm leading-relaxed text-slate-500">
              <?= e($rel['excerpt'] !== null && $rel['excerpt'] !== '' ? $rel['excerpt'] : excerpt($rel['content'])) ?>
            </p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<script>
(function () {
  var shareUrl  = <?= json_encode($shareUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var button    = document.getElementById('copyLink');
  if (!button) return;

  function notify(ok) {
    if (typeof window.toast === 'function') {
      window.toast(ok ? 'success' : 'warning', ok ? 'Tautan berhasil disalin.' : 'Gagal menyalin tautan.');
    } else if (ok) {
      alert('Tautan berhasil disalin.');
    }
  }

  function fallbackCopy() {
    var area = document.createElement('textarea');
    area.value = shareUrl;
    area.setAttribute('readonly', 'readonly');
    area.style.position = 'fixed';
    area.style.opacity  = '0';
    document.body.appendChild(area);
    area.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
    document.body.removeChild(area);
    notify(ok);
  }

  button.addEventListener('click', function () {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(shareUrl).then(function () { notify(true); }, fallbackCopy);
    } else {
      fallbackCopy();
    }
  });
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
