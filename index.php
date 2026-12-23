<?php
/**
 * =============================================================
 *  BERANDA - Website BEM & Himpunan Mahasiswa Politeknik PGRI Banten
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Portal Berita, Kegiatan & Struktur Organisasi';
$pageDescription = 'Portal resmi BEM, Himpunan Mahasiswa, dan UKM Politeknik PGRI Banten. Temukan berita, artikel, agenda kegiatan, arsip album, video, dan struktur keorganisasian.';
$active          = 'beranda';

/* ---------- Data ---------- */
$berita = fetchAll(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.name AS author_name
       FROM posts p
       LEFT JOIN categories c ON c.id = p.category_id
       LEFT JOIN users u ON u.id = p.author_id
      WHERE p.status = 'published'
      ORDER BY p.published_at DESC, p.id DESC
      LIMIT 6"
);

$agenda = fetchAll(
    "SELECT * FROM agenda
      WHERE status = 'published'
      ORDER BY (end_date >= CURDATE()) DESC, start_date ASC
      LIMIT 5"
);

$albums = fetchAll(
    "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
       FROM albums a
      WHERE a.status = 'published'
      ORDER BY a.taken_at DESC, a.id DESC
      LIMIT 5"
);

$videos = fetchAll(
    "SELECT * FROM videos
      WHERE status = 'published' AND url IS NOT NULL AND url <> ''
      ORDER BY published_at DESC
      LIMIT 3"
);

$pimpinan = fetchAll(
    "SELECT m.* FROM members m
       JOIN organizations o ON o.id = m.org_id
      WHERE o.type = 'bem' AND m.group_name = 'Pimpinan'
      ORDER BY m.sort_order ASC"
);

$ukm = fetchAll(
    "SELECT * FROM organizations
      WHERE type = 'ukm' AND status = 1
      ORDER BY sort_order ASC"
);

$prodi = fetchAll(
    "SELECT * FROM prodi WHERE status = 1 ORDER BY sort_order ASC"
);

$stats = [
    ['value' => count($prodi),   'label' => 'Program Studi',   'suffix' => '+'],
    ['value' => (int) fetchVal("SELECT COUNT(*) FROM organizations WHERE status = 1"), 'label' => 'Organisasi Mahasiswa', 'suffix' => ''],
    ['value' => (int) fetchVal('SELECT COUNT(*) FROM members'), 'label' => 'Pengurus Aktif', 'suffix' => ''],
    ['value' => (int) fetchVal("SELECT COUNT(*) FROM agenda WHERE status = 'published'"), 'label' => 'Agenda Kegiatan', 'suffix' => ''],
];

$tickerItems = array_map(fn($p) => $p['title'], array_slice($berita, 0, 5));

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="relative overflow-hidden bg-night pb-24 pt-16 sm:pt-20 lg:pb-32" data-parallax>
  <div class="hero-grid absolute inset-0"></div>
  <div class="noise absolute inset-0 opacity-[.035]"></div>

  <!-- Orca animasi -->
  <div data-depth="26" class="absolute -left-24 top-10 h-72 w-72 rounded-full bg-brand-500/30 blur-3xl animate-float-slow"></div>
  <div data-depth="-18" class="absolute right-0 top-1/3 h-80 w-80 rounded-full bg-indigo-500/25 blur-3xl animate-float-slow" style="animation-delay:-3s"></div>
  <div data-depth="14" class="absolute bottom-0 left-1/3 h-64 w-64 rounded-full bg-gold-400/15 blur-3xl animate-float-slow" style="animation-delay:-6s"></div>

  <div class="container-x relative">
    <div class="grid items-center gap-14 lg:grid-cols-12">

      <!-- Teks -->
      <div class="lg:col-span-6" data-reveal>
        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[.2em] text-gold-300 backdrop-blur">
          <span class="relative flex h-2 w-2">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-gold-400 opacity-75"></span>
            <span class="relative inline-flex h-2 w-2 rounded-full bg-gold-400"></span>
          </span>
          Periode <?= e(get_setting('period', '2026/2027')) ?>
        </span>

        <h1 class="mt-6 font-display text-4xl font-extrabold leading-[1.08] text-white sm:text-5xl lg:text-[3.6rem] text-balance">
          Wadah Aspirasi,<br>
          <span class="bg-gradient-to-r from-gold-300 via-gold-400 to-amber-300 bg-clip-text text-transparent">
            Kolaborasi &amp; Prestasi
          </span><br>
          Mahasiswa POLGRI
        </h1>

        <p class="mt-6 max-w-xl text-base leading-relaxed text-white/65 sm:text-lg">
          Portal resmi Badan Eksekutif Mahasiswa, enam Himpunan Mahasiswa program studi, dan
          Unit Kegiatan Mahasiswa Politeknik PGRI Banten — menyatukan berita, agenda, galeri,
          dan struktur keorganisasian dalam satu tempat.
        </p>

        <div class="mt-9 flex flex-wrap gap-3">
          <a href="<?= url('berita.php') ?>" class="btn-gold">
            Jelajahi Berita
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
          </a>
          <a href="<?= url('struktur.php') ?>" class="btn-ghost">Lihat Struktur Organisasi</a>
        </div>

        <!-- Statistik -->
        <dl class="mt-12 grid max-w-lg grid-cols-2 gap-x-6 gap-y-7 sm:grid-cols-4" data-reveal data-delay="200">
          <?php foreach ($stats as $i => $stat): ?>
            <div class="border-l border-white/15 pl-4 <?= $i === 0 ? 'border-l-0 pl-0 sm:border-l sm:pl-4' : '' ?>">
              <dt class="font-display text-3xl font-extrabold text-white">
                <span data-count="<?= (int) $stat['value'] ?>" data-suffix="<?= e($stat['suffix']) ?>">0</span>
              </dt>
              <dd class="mt-1 text-[11px] font-bold uppercase tracking-wider text-white/45"><?= e($stat['label']) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </div>

      <!-- Visual -->
      <div class="relative lg:col-span-6" data-reveal="right" data-delay="150">
        <div class="relative mx-auto max-w-lg">
          <div class="absolute -inset-4 rounded-[2rem] bg-gradient-to-br from-brand-500/40 via-transparent to-gold-400/30 blur-2xl"></div>

          <div class="relative overflow-hidden rounded-[1.75rem] border border-white/15 shadow-2xl" data-depth="8">
            <img src="<?= e(image_url(placeholder(760, 560, 'Kegiatan Mahasiswa', 1), 760, 560, 'Kegiatan Mahasiswa')) ?>"
                 alt="Suasana kegiatan mahasiswa Politeknik PGRI Banten"
                 class="aspect-[4/3] w-full object-cover" width="760" height="560">
            <div class="absolute inset-0 bg-gradient-to-t from-night/85 via-night/10 to-transparent"></div>
            <div class="absolute bottom-5 left-5 right-5">
              <span class="badge badge-gold">Kegiatan Terkini</span>
              <p class="mt-2 font-display text-lg font-bold text-white">Pelantikan BEM &amp; Himpunan Mahasiswa 2026/2027</p>
              <p class="text-xs font-semibold text-white/60">Aula Kampus POLGRI · 15 Oktober 2026</p>
            </div>
          </div>

          <!-- Kartu melayang 1 -->
          <div class="absolute -left-6 top-10 hidden rounded-2xl border border-white/15 bg-white/95 p-4 shadow-lift backdrop-blur sm:block animate-float" data-depth="22">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
              </span>
              <span>
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Agenda Berikutnya</span>
                <span class="block text-sm font-extrabold text-slate-800">Rapat Kerja &amp; Kaderisasi UKM</span>
              </span>
            </div>
          </div>

          <!-- Kartu melayang 2 -->
          <div class="absolute -right-4 bottom-12 hidden rounded-2xl border border-white/15 bg-white/95 p-4 shadow-lift backdrop-blur sm:block animate-float" style="animation-delay:-2.5s" data-depth="16">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold-100 text-gold-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3"/></svg>
              </span>
              <span>
                <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengurus Aktif</span>
                <span class="block text-sm font-extrabold text-slate-800"><?= (int) fetchVal('SELECT COUNT(*) FROM members') ?> Orang</span>
              </span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ================= TICKER BERITA ================= -->
<div class="group relative border-b border-slate-200 bg-slate-50 py-3.5">
  <div class="container-x flex items-center gap-4">
    <span class="z-10 flex shrink-0 items-center gap-2 rounded-full bg-gradient-to-r from-brand-600 to-indigo-700 px-4 py-1.5 text-[11px] font-extrabold uppercase tracking-widest text-white shadow-lg shadow-brand-600/25">
      <span class="h-1.5 w-1.5 rounded-full bg-gold-400"></span> Terbaru
    </span>
    <div class="mask-fade-x relative flex-1 overflow-hidden">
      <div class="flex w-max animate-ticker gap-10 whitespace-nowrap">
        <?php for ($i = 0; $i < 2; $i++): ?>
          <?php foreach ($tickerItems as $item): ?>
            <a href="<?= url('berita.php') ?>" class="flex items-center gap-3 text-sm font-semibold text-slate-600 transition hover:text-brand-700">
              <span class="h-1.5 w-1.5 rotate-45 bg-gold-400"></span>
              <?= e($item) ?>
            </a>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>
  </div>
</div>

<!-- ================= BERITA TERBARU ================= -->
<section class="py-20 lg:py-24">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
      <div>
        <span class="section-label">Berita &amp; Artikel</span>
        <h2 class="section-title mt-4">Kabar Terbaru dari Kampus</h2>
        <p class="section-lead">Liputan kegiatan, prestasi, pengumuman, dan gagasan mahasiswa Politeknik PGRI Banten.</p>
      </div>
      <a href="<?= url('berita.php') ?>" class="btn-light">
        Lihat Semua
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>

    <div class="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($berita as $i => $post): ?>
        <a href="<?= url('detail.php?slug=' . urlencode($post['slug'])) ?>"
           class="group card card-hover flex flex-col overflow-hidden" data-reveal data-delay="<?= $i * 70 ?>">
          <div class="relative aspect-[16/10] overflow-hidden bg-slate-100">
            <img src="<?= e(image_url($post['image'], 800, 500, $post['title'])) ?>"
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
              <?= e($post['excerpt'] ?? excerpt($post['content'])) ?>
            </p>
            <span class="mt-5 inline-flex items-center gap-2 text-sm font-extrabold text-brand-600">
              Baca selengkapnya
              <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
            </span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= AGENDA ================= -->
<section class="relative overflow-hidden bg-slate-50 py-20 lg:py-24">
  <div class="divider-dot absolute inset-0 opacity-40"></div>
  <div class="container-x relative">
    <div class="grid gap-14 lg:grid-cols-12">

      <div class="lg:col-span-7" data-reveal="left">
        <span class="section-label">Agenda Kegiatan</span>
        <h2 class="section-title mt-4">Jadwal Kegiatan Terdekat</h2>
        <p class="section-lead">Catat tanggalnya dan ikuti kegiatan bersama seluruh mahasiswa POLGRI.</p>

        <div class="mt-10 space-y-2">
          <?php foreach ($agenda as $i => $row):
              $status = agenda_status($row);
              $badgeClass = match ($status) {
                  'berlangsung' => 'badge-live',
                  'akan-datang' => 'badge-brand',
                  default       => 'bg-slate-200 text-slate-600',
              };
          ?>
            <a href="<?= url('agenda.php') ?>#agenda-<?= (int) $row['id'] ?>"
               class="group flex gap-5 rounded-2xl border border-transparent bg-white p-5 transition duration-300 hover:border-brand-100 hover:shadow-soft"
               data-reveal data-delay="<?= $i * 80 ?>">
              <div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-indigo-800 text-white shadow-lg shadow-brand-600/25 transition group-hover:-translate-y-1">
                <span class="font-display text-xl font-extrabold leading-none"><?= e(format_date($row['start_date'], 'day')) ?></span>
                <span class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/75"><?= e(format_date($row['start_date'], 'mon')) ?></span>
              </div>
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="badge <?= $badgeClass ?>"><?= e(agenda_status_label($status)) ?></span>
                  <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400"><?= e($row['category'] ?? 'Kegiatan') ?></span>
                </div>
                <h3 class="mt-2 truncate font-bold text-slate-900 transition group-hover:text-brand-700"><?= e($row['title']) ?></h3>
                <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-slate-500">
                  <span class="inline-flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/></svg>
                    <?= e($row['location'] ?? '-') ?>
                  </span>
                  <span class="inline-flex items-center gap-1.5">
                    <svg class="h-3.5 w-3.5 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <?= e(($row['time_start'] ?? '') . ($row['time_end'] ? ' - ' . $row['time_end'] : '')) ?> WIB
                  </span>
                </p>
              </div>
            </a>
          <?php endforeach; ?>
          <?php if (!$agenda): ?>
            <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada agenda kegiatan.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Kartu samping -->
      <div class="lg:col-span-5" data-reveal="right">
        <div class="sticky top-24 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-700 via-brand-800 to-night p-8 text-white shadow-lift">
          <div class="hero-grid absolute inset-0 opacity-60"></div>
          <div class="relative">
            <span class="badge bg-white/15 text-gold-300">Arsip Album</span>
            <h3 class="mt-4 font-display text-2xl font-extrabold">Momen Terbaik Mahasiswa</h3>
            <p class="mt-3 text-sm leading-relaxed text-white/65">
              Ratusan foto kegiatan pelantikan, PKKMB, bakti sosial, hingga turnamen olahraga tersimpan rapi dalam arsip album.
            </p>

            <div class="mt-6 grid grid-cols-3 gap-3">
              <?php foreach (array_slice($albums, 0, 3) as $alb): ?>
                <a href="<?= url('album.php?slug=' . urlencode($alb['slug'])) ?>" class="group relative block aspect-square overflow-hidden rounded-xl border border-white/15">
                  <img src="<?= e(image_url($alb['cover'], 400, 400, $alb['title'])) ?>" alt="<?= e($alb['title']) ?>" loading="lazy"
                       class="h-full w-full object-cover transition duration-500 group-hover:scale-110">
                  <span class="absolute inset-0 bg-night/30 opacity-0 transition group-hover:opacity-100"></span>
                </a>
              <?php endforeach; ?>
            </div>

            <a href="<?= url('galeri.php') ?>" class="btn-gold mt-6 w-full">
              Buka Arsip Album
              <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- ================= VIDEO ================= -->
<section class="py-20 lg:py-24">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
      <div>
        <span class="section-label">Video Kampus</span>
        <h2 class="section-title mt-4">Tonton Kegiatannya</h2>
        <p class="section-lead">Dokumentasi video wisuda, kegiatan mahasiswa, dan panduan kampus.</p>
      </div>
      <a href="<?= url('video.php') ?>" class="btn-light">
        Semua Video
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>

    <div class="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($videos as $i => $video): ?>
        <button type="button"
                class="group relative block overflow-hidden rounded-2xl border border-slate-100 bg-slate-900 text-left shadow-soft transition duration-300 hover:-translate-y-1.5 hover:shadow-lift"
                data-video="<?= e(video_embed($video['url']) ?? '') ?>"
                data-video-title="<?= e($video['title']) ?>"
                data-reveal data-delay="<?= $i * 90 ?>">
          <div class="relative aspect-video overflow-hidden">
            <img src="<?= e(video_thumbnail($video)) ?>" alt="<?= e($video['title']) ?>" loading="lazy"
                 class="h-full w-full object-cover opacity-90 transition duration-700 group-hover:scale-110 group-hover:opacity-100">
            <span class="absolute inset-0 bg-gradient-to-t from-night/85 via-transparent to-transparent"></span>
            <span class="absolute left-1/2 top-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-brand-700 shadow-xl transition duration-300 group-hover:scale-110">
              <svg class="ml-1 h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            </span>
            <span class="badge badge-soft absolute bottom-3 left-3"><?= e($video['category'] ?? 'Kampus') ?></span>
            <?php if (!empty($video['duration'])): ?>
              <span class="absolute bottom-3 right-3 rounded-md bg-night/85 px-2 py-1 text-[11px] font-bold text-white"><?= e($video['duration']) ?></span>
            <?php endif; ?>
          </div>
          <div class="bg-white p-5">
            <h3 class="line-clamp-2 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
              <?= e($video['title']) ?>
            </h3>
            <p class="mt-2 text-xs font-semibold uppercase tracking-wider text-slate-400">
              <?= e(format_date($video['published_at'])) ?> · <?= short_number((int) $video['views']) ?>x ditonton
            </p>
          </div>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= STRUKTUR BEM ================= -->
<section class="relative overflow-hidden bg-night py-20 text-white lg:py-24">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-32 top-0 h-96 w-96 rounded-full bg-brand-500/25 blur-3xl"></div>
  <div class="absolute -left-20 bottom-0 h-80 w-80 rounded-full bg-gold-400/15 blur-3xl"></div>

  <div class="container-x relative">
    <div class="mx-auto max-w-2xl text-center" data-reveal>
      <span class="section-label border-white/20 bg-white/10 text-gold-300">Struktur Organisasi</span>
      <h2 class="mt-4 text-3xl font-extrabold text-white sm:text-4xl">Pimpinan BEM Periode <?= e(get_setting('period')) ?></h2>
      <p class="mx-auto mt-4 text-base text-white/60 sm:text-lg">
        Dipilih melalui musyawarah mahasiswa untuk memimpin dan melayani seluruh mahasiswa Politeknik PGRI Banten.
      </p>
    </div>

    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger="90">
      <?php foreach ($pimpinan as $member): ?>
        <div class="group rounded-3xl border border-white/12 bg-white/[.06] p-6 backdrop-blur transition duration-300 hover:-translate-y-1.5 hover:border-gold-400/50 hover:bg-white/[.1]">
          <div class="flex items-center gap-4">
            <span class="relative block h-16 w-16 shrink-0 overflow-hidden rounded-2xl">
              <?= avatar_html($member['name'], $member['photo'] ?? '', 200, 200, 'h-16 w-16') ?>
              <span class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-white/25"></span>
            </span>
            <div class="min-w-0">
              <p class="truncate font-display font-extrabold text-white"><?= e($member['name']) ?></p>
              <p class="mt-0.5 truncate text-xs font-bold uppercase tracking-wider text-gold-400"><?= e($member['position']) ?></p>
            </div>
          </div>
          <p class="mt-4 border-t border-white/10 pt-4 text-xs font-semibold text-white/50">
            <?= e($member['major'] ?? '') ?>
            <?php if (!empty($member['nim'])): ?> · NIM <?= e($member['nim']) ?><?php endif; ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-11 flex flex-wrap justify-center gap-3" data-reveal>
      <a href="<?= url('struktur.php') ?>" class="btn-gold">Lengkap: BEM &amp; Himpunan</a>
      <a href="<?= url('ukm.php') ?>" class="btn-ghost">Unit Kegiatan Mahasiswa</a>
    </div>
  </div>
</section>

<!-- ================= UKM ================= -->
<section class="py-20 lg:py-24">
  <div class="container-x">
    <div class="mx-auto max-w-2xl text-center" data-reveal>
      <span class="section-label">Minat &amp; Bakat</span>
      <h2 class="section-title mt-4">Unit Kegiatan Mahasiswa</h2>
      <p class="section-lead mx-auto text-center">14 UKM siap menampung bakatmu — dari olahraga, seni, kewirausahaan, hingga teknologi.</p>
    </div>

    <div class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7" data-stagger="50">
      <?php foreach ($ukm as $org): ?>
        <a href="<?= url('ukm.php') ?>#<?= e($org['slug']) ?>"
           class="group flex flex-col items-center gap-3 rounded-2xl border border-slate-100 bg-white p-5 text-center shadow-sm transition duration-300 hover:-translate-y-1.5 hover:border-brand-200 hover:shadow-lift">
          <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-50 to-indigo-100 text-brand-700 transition duration-300 group-hover:from-brand-600 group-hover:to-indigo-700 group-hover:text-white group-hover:shadow-lg group-hover:shadow-brand-600/30">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
          </span>
          <span class="line-clamp-2 text-xs font-extrabold leading-tight text-slate-700 transition group-hover:text-brand-700">
            <?= e(preg_replace('/^UKM\s+/i', '', $org['name'])) ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="mt-10 text-center" data-reveal>
      <a href="<?= url('ukm.php') ?>" class="btn-light">
        Lihat Detail Setiap UKM
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
    </div>
  </div>
</section>

<!-- ================= PROGRAM STUDI ================= -->
<section class="bg-slate-50 py-20 lg:py-24">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-6" data-reveal>
      <div>
        <span class="section-label">Himpunan Mahasiswa</span>
        <h2 class="section-title mt-4">Enam Program Studi, Satu Semangat</h2>
        <p class="section-lead">Setiap program studi memiliki himpunan mahasiswa sebagai wadah aspirasi dan pengembangan diri.</p>
      </div>
      <a href="<?= url('struktur.php') ?>#himpunan" class="btn-light">Struktur Himpunan</a>
    </div>

    <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger="80">
      <?php foreach ($prodi as $p): ?>
        <div class="group relative overflow-hidden rounded-3xl border border-slate-100 bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-1.5 hover:shadow-lift">
          <span class="absolute right-0 top-0 h-24 w-24 -translate-y-8 translate-x-8 rounded-full bg-brand-50 transition duration-500 group-hover:scale-150"></span>
          <div class="relative flex items-start justify-between gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-white shadow-lg" style="background: linear-gradient(135deg, <?= e($p['color']) ?>, #141c52)">
              <svg class="h-5.5 w-5.5 h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21.5a12 12 0 01-6.16-10.92L12 14z"/></svg>
            </span>
            <span class="badge <?= $p['level'] === 'S1' ? 'bg-gold-100 text-gold-600' : 'bg-brand-100 text-brand-700' ?>"><?= e($p['level']) ?></span>
          </div>
          <h3 class="relative mt-4 text-base font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
            <?= e($p['name']) ?>
          </h3>
          <p class="relative mt-2 line-clamp-3 text-sm leading-relaxed text-slate-500"><?= e($p['description']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
