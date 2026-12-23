<?php
/**
 * =============================================================
 *  AGENDA KEGIATAN
 *  Filter status (?status=), pencarian, anchor id="agenda-{id}"
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Agenda Kegiatan';
$pageDescription = 'Jadwal kegiatan BEM, himpunan mahasiswa, dan UKM Politeknik PGRI Banten: seminar, pelantikan, bakti sosial, turnamen, hingga rapat kerja.';
$active          = 'agenda';

$statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'semua')));
$cari         = trim((string) ($_GET['q'] ?? ''));

$allowed = ['semua', 'akan-datang', 'berlangsung', 'selesai'];
if (!in_array($statusFilter, $allowed, true)) {
    $statusFilter = 'semua';
}

$where  = ["a.status = 'published'"];
$params = [];

if ($cari !== '') {
    $where[] = '(a.title LIKE ? OR a.description LIKE ? OR a.location LIKE ? OR a.category LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$semuaAgenda = fetchAll(
    "SELECT a.* FROM agenda a WHERE {$whereSql}
      ORDER BY (a.end_date >= CURDATE()) DESC, a.start_date ASC, a.id DESC",
    $params
);

// Kelompokkan berdasarkan status
$kelompok = ['berlangsung' => [], 'akan-datang' => [], 'selesai' => []];
foreach ($semuaAgenda as $row) {
    $kelompok[agenda_status($row)][] = $row;
}

$tampil = $statusFilter === 'semua' ? $semuaAgenda : $kelompok[$statusFilter];

$badgeClass = function (string $status): string {
    return match ($status) {
        'berlangsung' => 'badge-live',
        'akan-datang' => 'badge-brand',
        default       => 'bg-slate-200 text-slate-600',
    };
};

$hitungSemua = count($semuaAgenda);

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
      <span class="text-white">Agenda</span>
    </nav>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal>Agenda Kegiatan</h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60" data-reveal data-delay="70">
      Catat tanggalnya dan ikuti kegiatan bersama seluruh mahasiswa Politeknik PGRI Banten —
      seminar, pelantikan, bakti sosial, turnamen, hingga rapat kerja organisasi.
    </p>

    <!-- Stat cepat -->
    <div class="mx-auto mt-9 grid max-w-2xl grid-cols-3 gap-4" data-reveal data-delay="140">
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= count($kelompok['akan-datang']) ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Akan Datang</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= count($kelompok['berlangsung']) ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Berlangsung</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= count($kelompok['selesai']) ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Selesai</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= FILTER ================= -->
<section class="border-b border-slate-100 bg-slate-50 py-5">
  <div class="container-x flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex flex-wrap items-center gap-2.5" data-reveal>
      <span class="mr-1 text-xs font-extrabold uppercase tracking-widest text-slate-400">Status:</span>

      <?php
      $opsi = [
          'semua'        => 'Semua (' . $hitungSemua . ')',
          'akan-datang'  => 'Akan Datang (' . count($kelompok['akan-datang']) . ')',
          'berlangsung'  => 'Berlangsung (' . count($kelompok['berlangsung']) . ')',
          'selesai'      => 'Selesai (' . count($kelompok['selesai']) . ')',
      ];
      foreach ($opsi as $key => $label): ?>
        <a href="<?= url('agenda.php') ?><?= $key === 'semua' ? '' : '?status=' . $key ?>"
           class="rounded-full border px-4 py-2 text-xs font-bold transition
                  <?= $statusFilter === $key ? 'border-transparent bg-gradient-to-r from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/25' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' ?>">
          <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <form action="<?= url('agenda.php') ?>" method="get" class="flex w-full gap-2 sm:max-w-md" data-reveal data-delay="70">
      <?php if ($statusFilter !== 'semua'): ?>
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <?php endif; ?>
      <label class="sr-only" for="cariAgenda">Cari agenda</label>
      <input type="search" name="q" id="cariAgenda" value="<?= e($cari) ?>" class="field"
             placeholder="Cari kegiatan, misal: seminar, bakti sosial...">
      <button type="submit" class="btn-primary shrink-0">Cari</button>
    </form>
  </div>
</section>

<!-- ================= DAFTAR AGENDA ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Jadwal Kegiatan</span>
        <h2 class="section-title mt-4">Agenda Terdekat &amp; Arsip</h2>
      </div>
      <p class="text-sm font-semibold text-slate-500">
        Menampilkan <span class="font-extrabold text-slate-800"><?= count($tampil) ?></span>
        dari <span class="font-extrabold text-slate-800"><?= $hitungSemua ?></span> agenda
      </p>
    </div>

    <?php if ($tampil): ?>
      <div class="mt-10 space-y-5">
        <?php foreach ($tampil as $i => $row):
            $status   = agenda_status($row);
            $image    = image_url($row['image'], 800, 500, $row['title']);
            $jamStart = $row['time_start'] ?? '';
            $jamEnd   = $row['time_end'] ?? '';
            $jam      = trim($jamStart . ($jamEnd !== '' ? ' - ' . $jamEnd : ''));
        ?>
          <article id="agenda-<?= (int) $row['id'] ?>"
                   class="group card card-hover scroll-mt-28 overflow-hidden"
                   data-reveal data-delay="<?= min($i * 60, 300) ?>">
            <div class="grid gap-0 sm:grid-cols-[220px_1fr]">

              <!-- Gambar + tanggal -->
              <div class="relative min-h-[170px] overflow-hidden bg-slate-100">
                <img src="<?= e($image) ?>" alt="<?= e($row['title']) ?>" loading="lazy"
                     class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-night/80 via-night/20 to-transparent"></div>

                <div class="absolute left-4 top-4 flex flex-col items-center rounded-2xl bg-white/95 px-4 py-2.5 text-center shadow-lift backdrop-blur">
                  <span class="font-display text-2xl font-extrabold leading-none text-brand-700">
                    <?= e(format_date($row['start_date'], 'day')) ?>
                  </span>
                  <span class="mt-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                    <?= e(format_date($row['start_date'], 'mon')) ?>
                    <?= e(format_date($row['start_date'], 'Y')) ?>
                  </span>
                </div>

                <span class="badge <?= $badgeClass($status) ?> absolute bottom-3 left-3 shadow-lg">
                  <?= e(agenda_status_label($status)) ?>
                </span>
              </div>

              <!-- Isi -->
              <div class="p-6">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="badge bg-brand-50 text-brand-700"><?= e($row['category'] ?? 'Kegiatan') ?></span>
                  <?php if ($jam !== ''): ?>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500">
                      <svg class="h-3.5 w-3.5 text-gold-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                      <?= e($jam) ?> WIB
                    </span>
                  <?php endif; ?>
                </div>

                <h3 class="mt-3 text-xl font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                  <?= e($row['title']) ?>
                </h3>

                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-semibold text-slate-500">
                  <span class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                    <?= e(format_date($row['start_date'], 'full')) ?>
                    <?php if (!empty($row['end_date']) && $row['end_date'] !== $row['start_date']): ?>
                      &ndash; <?= e(format_date($row['end_date'], 'long')) ?>
                    <?php endif; ?>
                  </span>
                  <span class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <?= e($row['location'] !== null && $row['location'] !== '' ? $row['location'] : 'Kampus POLGRI') ?>
                  </span>
                </div>

                <?php if (!empty($row['description'])): ?>
                  <p class="mt-4 line-clamp-3 text-sm leading-relaxed text-slate-500">
                    <?= e(excerpt($row['description'], 260)) ?>
                  </p>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card mt-10 p-10 text-center sm:p-14" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
        </span>
        <h3 class="mt-5 text-lg font-extrabold text-slate-900">Agenda tidak ditemukan</h3>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Tidak ada agenda pada kategori status yang dipilih
          <?php if ($cari !== ''): ?> dengan kata kunci &ldquo;<?= e($cari) ?>&rdquo;<?php endif; ?>.
        </p>
        <a href="<?= url('agenda.php') ?>" class="btn-light mt-6">Tampilkan Semua Agenda</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
