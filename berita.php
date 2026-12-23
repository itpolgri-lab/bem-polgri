<?php
/**
 * =============================================================
 *  BERITA KAMPUS - Daftar berita (type = berita)
 *  Filter kategori (?kategori=slug), pencarian (?q=), paginasi (?page=)
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Berita Kampus';
$pageDescription = 'Berita terbaru Politeknik PGRI Banten: kegiatan kampus, prestasi mahasiswa, pengumuman resmi, dan kabar BEM serta himpunan mahasiswa.';
$active          = 'berita';

/* ---------- Parameter ---------- */
$kategoriSlug = trim((string) ($_GET['kategori'] ?? ''));
$cari         = trim((string) ($_GET['q'] ?? ''));
$pageNum      = max(1, (int) ($_GET['page'] ?? 1));

$kategoriAktif = null;
if ($kategoriSlug !== '') {
    $kategoriAktif = fetchOne("SELECT * FROM categories WHERE slug = ? AND type = 'berita'", [$kategoriSlug]);
}

$daftarKategori = fetchAll("SELECT * FROM categories WHERE type = 'berita' ORDER BY name ASC");

/* ---------- Kondisi query ---------- */
$where  = ["p.type = 'berita'", "p.status = 'published'"];
$params = [];

if ($kategoriAktif !== null) {
    $where[]  = 'p.category_id = ?';
    $params[] = (int) $kategoriAktif['id'];
}
if ($cari !== '') {
    $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.content LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM posts p WHERE {$whereSql}", $params);
$pg    = paginate($total, 9, $pageNum);

$posts = fetchAll(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.name AS author_name
       FROM posts p
       LEFT JOIN categories c ON c.id = p.category_id
       LEFT JOIN users u ON u.id = p.author_id
      WHERE {$whereSql}
      ORDER BY p.published_at DESC, p.id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

$heroTitle = $kategoriAktif !== null ? $kategoriAktif['name'] : 'Berita Kampus';
$heroLead  = $kategoriAktif !== null && $kategoriAktif['description'] !== null && $kategoriAktif['description'] !== ''
    ? $kategoriAktif['description']
    : 'Liputan kegiatan, prestasi, pengumuman, dan kabar organisasi dari kampus Politeknik PGRI Banten.';

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="page-hero">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-20 top-0 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="container-x relative py-16 text-center sm:py-20">
    <nav class="flex items-center justify-center gap-2 text-xs font-bold uppercase tracking-widest text-white/50" aria-label="Breadcrumb">
      <a href="<?= url('index.php') ?>" class="transition hover:text-gold-400">Beranda</a>
      <span aria-hidden="true">/</span>
      <span class="text-white">Berita Kampus</span>
    </nav>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance"><?= e($heroTitle) ?></h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60"><?= e($heroLead) ?></p>
  </div>
</section>

<!-- ================= FILTER & PENCARIAN ================= -->
<section class="border-b border-slate-100 bg-slate-50 py-6">
  <div class="container-x flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-wrap items-center gap-2" data-reveal>
      <a href="<?= url('berita.php') ?>"
         class="badge <?= $kategoriAktif === null ? 'badge-brand' : 'badge-soft' ?> transition hover:-translate-y-0.5">
        Semua Berita
      </a>
      <?php foreach ($daftarKategori as $kat): ?>
        <a href="<?= url('berita.php?kategori=' . urlencode($kat['slug'])) ?>"
           class="badge <?= $kategoriAktif !== null && $kategoriAktif['id'] === $kat['id'] ? 'badge-brand' : 'badge-soft' ?> transition hover:-translate-y-0.5">
          <?= e($kat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <form action="<?= url('berita.php') ?>" method="get" class="flex w-full gap-2 lg:max-w-md" data-reveal data-delay="80">
      <?php if ($kategoriSlug !== ''): ?>
        <input type="hidden" name="kategori" value="<?= e($kategoriSlug) ?>">
      <?php endif; ?>
      <label class="sr-only" for="cariBerita">Cari berita</label>
      <input type="search" name="q" id="cariBerita" value="<?= e($cari) ?>" class="field"
             placeholder="Cari berita, misal: pelantikan...">
      <button type="submit" class="btn-primary shrink-0">Cari</button>
    </form>
  </div>
</section>

<!-- ================= DAFTAR BERITA ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Daftar Berita</span>
        <h2 class="section-title mt-4"><?= $kategoriAktif !== null ? e($kategoriAktif['name']) : 'Kabar Terbaru dari Kampus' ?></h2>
      </div>
      <p class="text-sm font-semibold text-slate-500">
        Menampilkan <span class="font-extrabold text-slate-800"><?= count($posts) ?></span>
        dari <span class="font-extrabold text-slate-800"><?= (int) $pg['total'] ?></span> berita
        <?php if ($cari !== ''): ?> untuk kata kunci &ldquo;<?= e($cari) ?>&rdquo;<?php endif; ?>
      </p>
    </div>

    <?php if ($posts): ?>
      <div class="mt-10 grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
        <?php foreach ($posts as $post): ?>
          <a href="<?= url('detail.php?slug=' . urlencode($post['slug'])) ?>"
             class="group card card-hover flex flex-col overflow-hidden">
            <div class="relative aspect-[16/9] overflow-hidden bg-slate-100">
              <img src="<?= e(image_url($post['image'], 800, 450, $post['title'])) ?>"
                   alt="<?= e($post['title']) ?>" loading="lazy"
                   class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
              <div class="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-slate-900/70 to-transparent"></div>
              <?php if (!empty($post['is_featured'])): ?>
                <span class="badge badge-gold absolute left-3 top-3">Pilihan</span>
              <?php endif; ?>
              <span class="badge badge-soft absolute bottom-3 left-3"><?= e($post['category_name'] ?? 'Berita') ?></span>
            </div>
            <div class="flex flex-1 flex-col p-6">
              <div class="flex items-center gap-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                <span><?= e(format_date($post['published_at'])) ?></span>
                <span class="h-1 w-1 rounded-full bg-slate-300"></span>
                <span><?= short_number((int) $post['views']) ?>x dibaca</span>
              </div>
              <h3 class="mt-3 line-clamp-2 text-lg font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                <?= e($post['title']) ?>
              </h3>
              <p class="mt-3 line-clamp-3 flex-1 text-sm leading-relaxed text-slate-500">
                <?= e($post['excerpt'] !== null && $post['excerpt'] !== '' ? $post['excerpt'] : excerpt($post['content'])) ?>
              </p>
              <span class="mt-5 inline-flex items-center gap-2 text-sm font-extrabold text-brand-600">
                Baca selengkapnya
                <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card mt-10 p-10 text-center sm:p-14" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10"/></svg>
        </span>
        <h3 class="mt-5 text-lg font-extrabold text-slate-900">Belum ada berita ditemukan</h3>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Coba gunakan kata kunci lain, atau pilih kategori berita yang berbeda.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
          <a href="<?= url('berita.php') ?>" class="btn-light">Lihat Semua Berita</a>
          <a href="<?= url('artikel.php') ?>" class="btn-primary">Buka Artikel &amp; Opini</a>
        </div>
      </div>
    <?php endif; ?>

    <div class="mt-12">
      <?= page_links($pg) ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
