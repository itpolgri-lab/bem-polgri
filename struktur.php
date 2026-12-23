<?php
/**
 * =============================================================
 *  STRUKTUR ORGANISASI - BEM & Himpunan Mahasiswa
 *  Tab: BEM | Himpunan (data-tabs / data-tab / data-tab-panel)
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

$pageTitle       = 'Struktur Organisasi BEM & Himpunan Mahasiswa';
$pageDescription = 'Struktur kepengurusan Badan Eksekutif Mahasiswa dan enam Himpunan Mahasiswa program studi Politeknik PGRI Banten periode ' . get_setting('period', '2026/2027') . '.';
$active          = 'struktur';

$tabAktif = (string) ($_GET['tab'] ?? 'bem');
if (!in_array($tabAktif, ['bem', 'hm'], true)) {
    $tabAktif = 'bem';
}

/* ---------- BEM ---------- */
$bem = fetchOne(
    "SELECT * FROM organizations WHERE type = 'bem' ORDER BY sort_order ASC LIMIT 1"
);

$anggotaBEM = [];
if ($bem) {
    $anggotaBEM = fetchAll(
        'SELECT * FROM members WHERE org_id = ? ORDER BY group_name ASC, sort_order ASC, id ASC',
        [(int) $bem['id']]
    );
}

$grupBEM = [];
foreach ($anggotaBEM as $m) {
    $grupBEM[$m['group_name'] ?? 'Pimpinan'][] = $m;
}
// Pastikan Pimpinan dulu
$urutanGrup = [];
if (isset($grupBEM['Pimpinan'])) {
    $urutanGrup['Pimpinan'] = $grupBEM['Pimpinan'];
}
foreach ($grupBEM as $nama => $isi) {
    if ($nama !== 'Pimpinan') {
        $urutanGrup[$nama] = $isi;
    }
}

/* ---------- HIMPUNAN ---------- */
$himpunan = fetchAll(
    "SELECT o.*, p.name AS prodi_name, p.code AS prodi_code, p.level AS prodi_level,
            p.color AS prodi_color, p.description AS prodi_description,
            (SELECT COUNT(*) FROM members WHERE org_id = o.id) AS member_count
       FROM organizations o
       LEFT JOIN prodi p ON p.id = o.prodi_id
      WHERE o.type = 'hm'
      ORDER BY o.sort_order ASC, o.id ASC"
);

foreach ($himpunan as $i => $hm) {
    $himpunan[$i]['members'] = fetchAll(
        'SELECT * FROM members WHERE org_id = ? ORDER BY group_name ASC, sort_order ASC, id ASC',
        [(int) $hm['id']]
    );
}

$totalPengurus = (int) fetchVal('SELECT COUNT(*) FROM members');
$periode       = get_setting('period', '2026/2027');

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
      <span class="text-white">Struktur Organisasi</span>
    </nav>
    <span class="badge bg-white/10 text-gold-300 mt-5" data-reveal>Periode <?= e($periode) ?></span>
    <h1 class="mt-4 text-3xl font-extrabold text-white sm:text-5xl text-balance" data-reveal data-delay="70">
      Struktur BEM &amp; Himpunan Mahasiswa
    </h1>
    <p class="mx-auto mt-4 max-w-2xl text-white/60" data-reveal data-delay="140">
      Dipilih melalui musyawarah mahasiswa untuk memimpin, melayani, dan menampung aspirasi
      seluruh mahasiswa Politeknik PGRI Banten.
    </p>

    <div class="mx-auto mt-9 grid max-w-xl grid-cols-3 gap-4" data-reveal data-delay="200">
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= count($anggotaBEM) ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Pengurus BEM</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= count($himpunan) ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Himpunan</p>
      </div>
      <div class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
        <p class="font-display text-2xl font-extrabold text-white"><?= $totalPengurus ?></p>
        <p class="mt-1 text-[10px] font-bold uppercase tracking-wider text-white/50">Total Pengurus</p>
      </div>
    </div>
  </div>
</section>

<!-- ================= TAB ================= -->
<div data-tabs>

<section class="sticky top-[72px] z-30 border-b border-slate-100 bg-white/95 py-5 shadow-sm backdrop-blur">
  <div class="container-x">
    <div class="flex flex-wrap items-center gap-3" role="tablist" aria-label="Pilih struktur organisasi">
      <button type="button" role="tab" data-tab="bem"
              aria-selected="<?= $tabAktif === 'bem' ? 'true' : 'false' ?>"
              class="tab-btn<?= $tabAktif === 'bem' ? ' is-active' : '' ?>">
        <span class="inline-flex items-center gap-2">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3"/></svg>
          Badan Eksekutif Mahasiswa
        </span>
      </button>

      <button type="button" role="tab" data-tab="hm"
              aria-selected="<?= $tabAktif === 'hm' ? 'true' : 'false' ?>"
              class="tab-btn<?= $tabAktif === 'hm' ? ' is-active' : '' ?>">
        <span class="inline-flex items-center gap-2">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21.5a12 12 0 01-6.16-10.92L12 14z"/></svg>
          Himpunan Mahasiswa (<?= count($himpunan) ?>)
        </span>
      </button>
    </div>
  </div>
</section>

<!-- ================= PANEL: BEM ================= -->
<div data-tab-panel="bem" class="<?= $tabAktif !== 'bem' ? 'hidden' : '' ?>">
  <?php if ($bem): ?>
    <!-- Profil BEM -->
    <section class="relative overflow-hidden bg-slate-50 py-16">
      <div class="container-x">
        <div class="grid items-center gap-10 lg:grid-cols-12">
          <div class="lg:col-span-7" data-reveal="left">
            <span class="section-label">Profil Organisasi</span>
            <h2 class="section-title mt-4"><?= e($bem['name']) ?></h2>
            <?php if (!empty($bem['tagline'])): ?>
              <p class="mt-3 font-display text-lg font-bold text-brand-700">&ldquo;<?= e($bem['tagline']) ?>&rdquo;</p>
            <?php endif; ?>
            <?php if (!empty($bem['description'])): ?>
              <div class="prose-content mt-5"><?= clean_html($bem['description']) ?></div>
            <?php endif; ?>
            <div class="mt-6 flex flex-wrap gap-3 text-sm font-bold text-slate-600">
              <?php if (!empty($bem['period'])): ?>
                <span class="badge badge-brand">Periode <?= e($bem['period']) ?></span>
              <?php endif; ?>
              <?php if (!empty($bem['email'])): ?>
                <a href="mailto:<?= e($bem['email']) ?>" class="badge badge-soft transition hover:border-brand-300 hover:text-brand-700"><?= e($bem['email']) ?></a>
              <?php endif; ?>
              <?php if (!empty($bem['instagram'])): ?>
                <a href="<?= e($bem['instagram']) ?>" target="_blank" rel="noopener" class="badge badge-soft transition hover:border-brand-300 hover:text-brand-700">Instagram <?= e(preg_replace('#^@#', '', (string) $bem['instagram'])) ?></a>
              <?php endif; ?>
            </div>
          </div>

          <div class="lg:col-span-5" data-reveal="right">
            <div class="grid gap-4 sm:grid-cols-2">
              <?php if (!empty($bem['vision'])): ?>
                <div class="rounded-3xl border border-slate-100 bg-white p-6 shadow-soft sm:col-span-2">
                  <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-100 text-brand-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                  </span>
                  <h3 class="mt-4 font-display text-base font-extrabold text-slate-900">Visi</h3>
                  <p class="mt-2 text-sm leading-relaxed text-slate-600"><?= e($bem['vision']) ?></p>
                </div>
              <?php endif; ?>

              <?php if (!empty($bem['mission'])): ?>
                <div class="rounded-3xl border border-slate-100 bg-white p-6 shadow-soft sm:col-span-2">
                  <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gold-100 text-gold-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                  </span>
                  <h3 class="mt-4 font-display text-base font-extrabold text-slate-900">Misi</h3>
                  <div class="mt-2 text-sm leading-relaxed text-slate-600"><?= nl2br(e($bem['mission'])) ?></div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Pengurus BEM -->
    <section class="py-16 lg:py-20">
      <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
          <span class="section-label">Kepengurusan</span>
          <h2 class="section-title mt-4">Susunan Pengurus BEM</h2>
          <p class="section-lead mx-auto text-center">
            Periode <?= e($periode) ?> — <?= count($anggotaBEM) ?> pengurus siap melayani mahasiswa.
          </p>
        </div>

        <?php foreach ($urutanGrup as $namaGrup => $anggota): ?>
          <div class="mt-12">
            <div class="flex items-center gap-4" data-reveal>
              <span class="h-px flex-1 bg-gradient-to-r from-slate-200 to-transparent"></span>
              <h3 class="font-display text-sm font-extrabold uppercase tracking-[.2em] text-brand-700">
                <?= e($namaGrup) ?>
              </h3>
              <span class="h-px flex-1 bg-gradient-to-l from-slate-200 to-transparent"></span>
            </div>

            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" data-stagger="70">
              <?php foreach ($anggota as $m): ?>
                <div class="group rounded-3xl border border-slate-100 bg-white p-6 text-center shadow-sm transition duration-300 hover:-translate-y-1.5 hover:border-brand-200 hover:shadow-lift">
                  <span class="relative mx-auto block h-24 w-24 overflow-hidden rounded-2xl">
                    <?= avatar_html($m['name'], $m['photo'] ?? '', 300, 300, 'h-24 w-24') ?>
                    <span class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-slate-900/5"></span>
                  </span>

                  <p class="mt-4 font-display text-base font-extrabold leading-snug text-slate-900">
                    <?= e($m['name']) ?>
                  </p>
                  <p class="mt-1.5 text-xs font-extrabold uppercase tracking-wider text-brand-600">
                    <?= e($m['position']) ?>
                  </p>

                  <div class="mt-4 border-t border-slate-100 pt-3 text-xs font-semibold text-slate-500">
                    <?php if (!empty($m['major'])): ?>
                      <p class="truncate"><?= e($m['major']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($m['nim'])): ?>
                      <p class="mt-1 text-slate-400">NIM <?= e($m['nim']) ?></p>
                    <?php endif; ?>
                  </div>

                  <?php if (!empty($m['instagram']) || !empty($m['email'])): ?>
                    <div class="mt-4 flex justify-center gap-2">
                      <?php if (!empty($m['instagram'])): ?>
                        <a href="<?= e($m['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram <?= e($m['name']) ?>"
                           class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><?= social_icon('instagram') ?></svg>
                        </a>
                      <?php endif; ?>
                      <?php if (!empty($m['email'])): ?>
                        <a href="mailto:<?= e($m['email']) ?>" aria-label="Email <?= e($m['name']) ?>"
                           class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-400 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </a>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php else: ?>
    <section class="py-20">
      <div class="container-x text-center">
        <p class="text-slate-500">Data struktur BEM belum tersedia.</p>
      </div>
    </section>
  <?php endif; ?>
</div>

<!-- ================= PANEL: HIMPUNAN ================= -->
<div data-tab-panel="hm" id="himpunan" class="<?= $tabAktif !== 'hm' ? 'hidden' : '' ?>">
  <section class="bg-slate-50 py-16 lg:py-20">
    <div class="container-x">
      <div class="mx-auto max-w-2xl text-center" data-reveal>
        <span class="section-label">Per Program Studi</span>
        <h2 class="section-title mt-4">Himpunan Mahasiswa</h2>
        <p class="section-lead mx-auto text-center">
          Setiap program studi memiliki himpunan mahasiswa sebagai wadah aspirasi,
          pengembangan diri, dan penyaluran kreativitas mahasiswa.
        </p>
      </div>

      <div class="mt-12 space-y-8">
        <?php foreach ($himpunan as $hm): ?>
          <article class="overflow-hidden rounded-3xl border border-slate-100 bg-white shadow-soft" data-reveal>
            <!-- Kepala kartu -->
            <div class="relative overflow-hidden bg-gradient-to-r from-brand-700 via-brand-800 to-night p-6 sm:p-8">
              <div class="hero-grid absolute inset-0 opacity-70"></div>
              <div class="relative flex flex-wrap items-start justify-between gap-5">
                <div class="flex items-start gap-4">
                  <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/15 font-display text-lg font-extrabold text-white ring-1 ring-inset ring-white/25 backdrop-blur">
                    <?= e($hm['abbreviation'] ?? initials($hm['name'])) ?>
                  </span>
                  <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <h3 class="font-display text-xl font-extrabold text-white"><?= e($hm['name']) ?></h3>
                      <?php if (!empty($hm['abbreviation'])): ?>
                        <span class="badge bg-gold-400 text-night"><?= e($hm['abbreviation']) ?></span>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($hm['prodi_name'])): ?>
                      <p class="mt-1.5 text-sm font-semibold text-white/65">
                        <?= e($hm['prodi_name']) ?>
                        <?php if (!empty($hm['prodi_code'])): ?>
                          <span class="text-white/40">&middot; <?= e($hm['prodi_code']) ?></span>
                        <?php endif; ?>
                      </p>
                    <?php endif; ?>
                    <?php if (!empty($hm['tagline'])): ?>
                      <p class="mt-2 text-sm italic text-gold-300">&ldquo;<?= e($hm['tagline']) ?>&rdquo;</p>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="flex flex-col items-end gap-2">
                  <?php if (!empty($hm['prodi_level'])): ?>
                    <span class="badge <?= $hm['prodi_level'] === 'S1' ? 'bg-gold-400 text-night' : 'bg-white/15 text-white' ?>">
                      <?= e($hm['prodi_level']) ?>
                    </span>
                  <?php endif; ?>
                  <span class="text-xs font-bold text-white/50"><?= (int) $hm['member_count'] ?> Pengurus</span>
                </div>
              </div>
            </div>

            <!-- Isi -->
            <div class="p-6 sm:p-8">
              <div class="grid gap-8 lg:grid-cols-12">
                <!-- Info -->
                <div class="lg:col-span-4">
                  <?php if (!empty($hm['description'])): ?>
                    <p class="text-sm leading-relaxed text-slate-600"><?= e(excerpt($hm['description'], 400)) ?></p>
                  <?php endif; ?>

                  <?php if (!empty($hm['vision'])): ?>
                    <div class="mt-5 rounded-2xl border border-brand-100 bg-brand-50 p-4">
                      <p class="text-[11px] font-extrabold uppercase tracking-widest text-brand-700">Visi</p>
                      <p class="mt-2 text-sm leading-relaxed text-slate-700"><?= e($hm['vision']) ?></p>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($hm['mission'])): ?>
                    <div class="mt-4 rounded-2xl border border-gold-100 bg-gold-50 p-4">
                      <p class="text-[11px] font-extrabold uppercase tracking-widest text-gold-600">Misi</p>
                      <p class="mt-2 text-sm leading-relaxed text-slate-700"><?= nl2br(e($hm['mission'])) ?></p>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($hm['email']) || !empty($hm['instagram'])): ?>
                    <div class="mt-5 flex flex-wrap gap-2">
                      <?php if (!empty($hm['email'])): ?>
                        <a href="mailto:<?= e($hm['email']) ?>" class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">Email</a>
                      <?php endif; ?>
                      <?php if (!empty($hm['instagram'])): ?>
                        <a href="<?= e($hm['instagram']) ?>" target="_blank" rel="noopener" class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">Instagram</a>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Pengurus -->
                <div class="lg:col-span-8">
                  <p class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400">Susunan Pengurus</p>

                  <?php if ($hm['members']): ?>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                      <?php foreach ($hm['members'] as $m): ?>
                        <div class="group flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-3.5 transition duration-300 hover:border-brand-200 hover:bg-white hover:shadow-soft">
                          <span class="block h-14 w-14 shrink-0 overflow-hidden rounded-xl">
                            <?= avatar_html($m['name'], $m['photo'] ?? '', 200, 200, 'h-14 w-14') ?>
                          </span>
                          <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-slate-900"><?= e($m['name']) ?></p>
                            <p class="mt-0.5 truncate text-[11px] font-bold uppercase tracking-wider text-brand-600">
                              <?= e($m['position']) ?>
                            </p>
                            <?php if (!empty($m['major'])): ?>
                              <p class="mt-0.5 truncate text-[11px] font-semibold text-slate-400"><?= e($m['major']) ?></p>
                            <?php endif; ?>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php else: ?>
                    <p class="mt-4 rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                      Data pengurus himpunan ini belum diunggah.
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</div>

</div><!-- /data-tabs -->

<!-- ================= CTA ================= -->
<section class="py-16">
  <div class="container-x">
    <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-brand-700 to-night p-8 text-center sm:p-12" data-reveal>
      <span class="badge bg-white/15 text-gold-300">Gabung &amp; Berkontribusi</span>
      <h2 class="mt-4 font-display text-2xl font-extrabold text-white sm:text-3xl">
        Ingin bergabung dalam kepengurusan?
      </h2>
      <p class="mx-auto mt-3 max-w-xl text-sm text-white/65 sm:text-base">
        Buka pendaftaran pengurus baru setiap periode kepengurusan. Pantau informasinya
        pada halaman berita dan agenda kami.
      </p>
      <div class="mt-7 flex flex-wrap justify-center gap-3">
        <a href="<?= url('berita.php') ?>" class="btn-gold">Lihat Informasi Pendaftaran</a>
        <a href="<?= url('ukm.php') ?>" class="btn-ghost">Jelajahi Unit Kegiatan</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
