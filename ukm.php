<?php
/**
 * =============================================================
 *  UNIT KEGIATAN MAHASISWA (UKM)
 *  Grid 14 UKM dengan anchor id="{slug}"
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Unit Kegiatan Mahasiswa (UKM)';
$pageDescription = 'Empat belas Unit Kegiatan Mahasiswa Politeknik PGRI Banten: olahraga, seni, kewirausahaan, teknologi, keagamaan, hingga pengabdian masyarakat.';
$active          = 'ukm';

$cari = trim((string) ($_GET['q'] ?? ''));

$where  = ["type = 'ukm'", 'status = 1'];
$params = [];

if ($cari !== '') {
    $where[] = '(name LIKE ? OR abbreviation LIKE ? OR description LIKE ? OR tagline LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$ukmList = fetchAll(
    "SELECT * FROM organizations
      WHERE {$whereSql}
      ORDER BY sort_order ASC, id ASC",
    $params
);

foreach ($ukmList as $i => $u) {
    $ukmList[$i]['members'] = fetchAll(
        'SELECT * FROM members WHERE org_id = ? ORDER BY group_name ASC, sort_order ASC, id ASC LIMIT 4',
        [(int) $u['id']]
    );
    $ukmList[$i]['member_count'] = (int) fetchVal('SELECT COUNT(*) FROM members WHERE org_id = ?', [(int) $u['id']]);
}

$totalUKM = (int) fetchVal("SELECT COUNT(*) FROM organizations WHERE type = 'ukm' AND status = 1");

/* Ikon berdasarkan kata kunci nama UKM */
function ukm_icon(string $name): string
{
    $n = mb_strtolower($name);
    $pairs = [
        ['futsal|sepak|bola|olahraga|basket|voli|badminton|tenis|panahan|taekwondo|pencak', 'M13 10V3L4 14h7v7l9-11h-7z'],
        ['seni|musik|band|vokal|tari|dansa|teater|foto|gambar', 'M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['wirausaha|kewirausahaan|entrepreneur|bisnis|dagang|usaha', 'M3 3h18v4H3V3zm0 6h7v12H3V9zm10 0h8v12h-8V9z'],
        ['teknik|teknologi|informatika|komputer|robot|coding|program|it\b', 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4'],
        ['agama|rohani|islami|keristen|muslim|quran|talhah|ukhwah', 'M12 3v18M5 8h14M7 12h10M9 16h6'],
        ['penalaran|debat|riset|ilmiah|karya tulis|akademik|literasi|MUN', 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        ['peduli|sosial|lingkungan|alam|bakti|pengabdian|kesehatan|pmi|donor', 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        ['jurnalis|pers|media|cetak|wartawan|redaksi', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10'],
        ['pramuka|mapala|petualang|outdoor|mountaineering|camp', 'M3.055 10.955a7 7 0 019.89-9.89M21 12a9 9 0 11-18 0 9 9 0 0118 0zM3 21l7-7 4 4 7-7'],
    ];
    foreach ($pairs as [$pattern, $path]) {
        if (preg_match('/' . $pattern . '/i', $n)) {
            return $path;
        }
    }
    return 'M13 10V3L4 14h7v7l9-11h-7z';
}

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
      <span class="text-white">Unit Kegiatan Mahasiswa</span>
    </nav>
    <span class="badge bg-white/10 text-gold-300 mt-5" data-reveal><?= $totalUKM ?> Unit Kegiatan</span>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal data-delay="70">
      Unit Kegiatan Mahasiswa
    </h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60" data-reveal data-delay="140">
      Wadah pengembangan minat dan bakat mahasiswa Politeknik PGRI Banten —
      dari olahraga, seni, kewirausahaan, hingga teknologi dan pengabdian masyarakat.
    </p>

    <div class="mx-auto mt-8 flex max-w-xl gap-2" data-reveal data-delay="200">
      <label class="sr-only" for="cariUKM">Cari UKM</label>
      <input type="search" name="q" id="cariUKM" value="<?= e($cari) ?>"
             class="field !border-white/20 !bg-white/10 !text-white placeholder:!text-white/45"
             placeholder="Cari UKM, misal: futsal, musik, jurnalistik..." form="formCariUKM">
      <button type="submit" form="formCariUKM" class="btn-gold shrink-0">Cari</button>
    </div>
    <form id="formCariUKM" action="<?= url('ukm.php') ?>" method="get" class="hidden"></form>
  </div>
</section>

<!-- ================= GRID UKM ================= -->
<section class="py-14 lg:py-16">
  <div class="container-x">
    <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
      <div>
        <span class="section-label">Minat &amp; Bakat</span>
        <h2 class="section-title mt-4">Temukan UKM-Mu</h2>
      </div>
      <p class="text-sm font-semibold text-slate-500">
        Menampilkan <span class="font-extrabold text-slate-800"><?= count($ukmList) ?></span>
        dari <span class="font-extrabold text-slate-800"><?= $totalUKM ?></span> unit kegiatan
        <?php if ($cari !== ''): ?> untuk &ldquo;<?= e($cari) ?>&rdquo;<?php endif; ?>
      </p>
    </div>

    <?php if ($ukmList): ?>
      <div class="mt-10 space-y-7">
        <?php foreach ($ukmList as $u): ?>
          <article id="<?= e($u['slug']) ?>"
                   class="group card scroll-mt-32 overflow-hidden transition duration-300 hover:border-brand-200 hover:shadow-lift"
                   data-reveal>
            <div class="grid gap-0 lg:grid-cols-[1fr_320px]">

              <!-- Isi utama -->
              <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-start gap-4">
                  <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-50 to-indigo-100 text-brand-700 shadow-sm transition duration-300 group-hover:from-brand-600 group-hover:to-indigo-700 group-hover:text-white group-hover:shadow-lg group-hover:shadow-brand-600/30">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="<?= ukm_icon($u['name']) ?>"/>
                    </svg>
                  </span>

                  <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                      <h3 class="font-display text-xl font-extrabold leading-snug text-slate-900 transition group-hover:text-brand-700">
                        <?= e($u['name']) ?>
                      </h3>
                      <?php if (!empty($u['abbreviation'])): ?>
                        <span class="badge badge-brand"><?= e($u['abbreviation']) ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($u['tagline'])): ?>
                      <p class="mt-1.5 text-sm font-semibold italic text-brand-600">&ldquo;<?= e($u['tagline']) ?>&rdquo;</p>
                    <?php endif; ?>
                  </div>

                  <div class="flex shrink-0 flex-col items-end gap-1">
                    <span class="font-display text-2xl font-extrabold text-brand-600"><?= (int) $u['member_count'] ?></span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pengurus</span>
                  </div>
                </div>

                <?php if (!empty($u['description'])): ?>
                  <p class="mt-5 text-sm leading-relaxed text-slate-600">
                    <?= e(excerpt($u['description'], 340)) ?>
                  </p>
                <?php endif; ?>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                  <?php if (!empty($u['vision'])): ?>
                    <div class="rounded-2xl border border-brand-100 bg-brand-50/70 p-4">
                      <p class="text-[10px] font-extrabold uppercase tracking-widest text-brand-700">Visi</p>
                      <p class="mt-2 line-clamp-4 text-xs leading-relaxed text-slate-700"><?= e($u['vision']) ?></p>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($u['mission'])): ?>
                    <div class="rounded-2xl border border-gold-100 bg-gold-50/70 p-4">
                      <p class="text-[10px] font-extrabold uppercase tracking-widest text-gold-600">Misi</p>
                      <p class="mt-2 line-clamp-4 text-xs leading-relaxed text-slate-700"><?= nl2br(e(excerpt($u['mission'], 220))) ?></p>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="mt-5 flex flex-wrap gap-2">
                  <?php if (!empty($u['email'])): ?>
                    <a href="mailto:<?= e($u['email']) ?>" class="btn btn-xs border border-slate-200 bg-white text-slate-600 transition hover:border-brand-300 hover:text-brand-700">
                      <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                      Email
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($u['instagram'])): ?>
                    <a href="<?= e($u['instagram']) ?>" target="_blank" rel="noopener" class="btn btn-xs border border-slate-200 bg-white text-slate-600 transition hover:border-brand-300 hover:text-brand-700">
                      <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><?= social_icon('instagram') ?></svg>
                      Instagram
                    </a>
                  <?php endif; ?>
                  <?php if (!empty($u['period'])): ?>
                    <span class="btn btn-xs cursor-default border border-slate-200 bg-slate-50 text-slate-500">
                      Periode <?= e($u['period']) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Pengurus -->
              <aside class="border-t border-slate-100 bg-slate-50 p-6 sm:p-8 lg:border-l lg:border-t-0">
                <p class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">Pengurus Inti</p>

                <?php if ($u['members']): ?>
                  <ul class="mt-4 space-y-3">
                    <?php foreach ($u['members'] as $m): ?>
                      <li class="flex items-center gap-3">
                        <span class="block h-11 w-11 shrink-0 overflow-hidden rounded-xl">
                          <?= avatar_html($m['name'], $m['photo'] ?? '', 160, 160, 'h-11 w-11') ?>
                        </span>
                        <span class="min-w-0">
                          <span class="block truncate text-sm font-extrabold text-slate-900"><?= e($m['name']) ?></span>
                          <span class="block truncate text-[11px] font-bold uppercase tracking-wider text-brand-600"><?= e($m['position']) ?></span>
                        </span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php else: ?>
                  <p class="mt-4 rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500">
                    Data pengurus belum diunggah.
                  </p>
                <?php endif; ?>
              </aside>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card mt-10 p-10 text-center sm:p-14" data-reveal>
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
          <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </span>
        <h3 class="mt-5 text-lg font-extrabold text-slate-900">UKM tidak ditemukan</h3>
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">
          Tidak ada unit kegiatan yang cocok dengan kata kunci &ldquo;<?= e($cari) ?>&rdquo;.
        </p>
        <a href="<?= url('ukm.php') ?>" class="btn-light mt-6">Tampilkan Semua UKM</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
