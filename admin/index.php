<?php
/**
 * =============================================================
 *  DASHBOARD ADMIN
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user = require_login();

$pageTitle = 'Dashboard';
$active    = 'dashboard';

/* ---------- Statistik ---------- */
$stats = [
    [
        'label'  => 'Berita Terbit',
        'value'  => (int) fetchVal("SELECT COUNT(*) FROM posts WHERE status = 'published' AND type = 'berita'"),
        'draft'  => (int) fetchVal("SELECT COUNT(*) FROM posts WHERE status = 'draft' AND type = 'berita'"),
        'href'   => 'admin/posts.php?type=berita',
        'icon'   => 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10',
        'tone'   => 'from-brand-500 to-indigo-700',
        'soft'   => 'bg-brand-100 text-brand-700',
    ],
    [
        'label'  => 'Artikel Terbit',
        'value'  => (int) fetchVal("SELECT COUNT(*) FROM posts WHERE status = 'published' AND type = 'artikel'"),
        'draft'  => (int) fetchVal("SELECT COUNT(*) FROM posts WHERE status = 'draft' AND type = 'artikel'"),
        'href'   => 'admin/posts.php?type=artikel',
        'icon'   => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        'tone'   => 'from-gold-400 to-gold-600',
        'soft'   => 'bg-gold-100 text-gold-700',
    ],
    [
        'label'  => 'Video',
        'value'  => (int) fetchVal("SELECT COUNT(*) FROM videos WHERE status = 'published'"),
        'draft'  => (int) fetchVal("SELECT COUNT(*) FROM videos WHERE status = 'draft'"),
        'href'   => 'admin/videos.php',
        'icon'   => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z',
        'tone'   => 'from-indigo-500 to-violet-700',
        'soft'   => 'bg-indigo-100 text-indigo-700',
    ],
    [
        'label'  => 'Album & Foto',
        'value'  => (int) fetchVal('SELECT COUNT(*) FROM albums'),
        'draft'  => (int) fetchVal('SELECT COUNT(*) FROM photos') . ' foto',
        'href'   => 'admin/albums.php',
        'icon'   => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
        'tone'   => 'from-emerald-500 to-teal-700',
        'soft'   => 'bg-emerald-100 text-emerald-700',
    ],
    [
        'label'  => 'Agenda Akan Datang',
        'value'  => (int) fetchVal("SELECT COUNT(*) FROM agenda WHERE status = 'published' AND start_date >= CURDATE()"),
        'draft'  => (int) fetchVal("SELECT COUNT(*) FROM agenda WHERE status = 'draft'") . ' draf',
        'href'   => 'admin/agenda.php',
        'icon'   => 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
        'tone'   => 'from-rose-500 to-pink-700',
        'soft'   => 'bg-rose-100 text-rose-700',
    ],
    [
        'label'  => 'Pengurus Aktif',
        'value'  => (int) fetchVal('SELECT COUNT(*) FROM members'),
        'draft'  => (int) fetchVal('SELECT COUNT(*) FROM organizations') . ' organisasi',
        'href'   => 'admin/members.php',
        'icon'   => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3',
        'tone'   => 'from-sky-500 to-blue-700',
        'soft'   => 'bg-sky-100 text-sky-700',
    ],
];

/* ---------- Data terbaru ---------- */
$beritaTerbaru = fetchAll(
    "SELECT p.*, c.name AS category_name
       FROM posts p
       LEFT JOIN categories c ON c.id = p.category_id
      ORDER BY p.created_at DESC
      LIMIT 6"
);

$agendaTerdekat = fetchAll(
    "SELECT * FROM agenda
      WHERE status = 'published'
      ORDER BY (end_date >= CURDATE()) DESC, start_date ASC
      LIMIT 5"
);

$albumTerbaru = fetchAll(
    "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
       FROM albums a
      ORDER BY a.created_at DESC
      LIMIT 4"
);

$videoTerbaru = fetchAll(
    'SELECT * FROM videos ORDER BY created_at DESC LIMIT 3'
);

$totalKonten = (int) fetchVal('SELECT COUNT(*) FROM posts');
$totalViews  = (int) fetchVal('SELECT SUM(views) FROM posts');

include __DIR__ . '/includes/header.php';
?>

<!-- ============ STATISTIK ============ -->
<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    <?php foreach ($stats as $i => $s): ?>
        <a href="<?= url($s['href']) ?>"
           class="group relative overflow-hidden rounded-2xl border border-slate-100 bg-white p-5 shadow-soft transition duration-300 hover:-translate-y-1 hover:shadow-lift"
           data-reveal data-delay="<?= $i * 50 ?>">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400"><?= e($s['label']) ?></p>
                    <p class="mt-2 font-display text-3xl font-extrabold text-slate-900"><?= (int) $s['value'] ?></p>
                    <p class="mt-1 text-xs font-semibold text-slate-500">
                        <?php if (is_int($s['draft'])): ?>
                            <?= $s['draft'] ?> draf menunggu
                        <?php else: ?>
                            <?= e((string) $s['draft']) ?>
                        <?php endif; ?>
                    </p>
                </div>
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br <?= e($s['tone']) ?> text-white shadow-lg shadow-slate-900/10 transition duration-300 group-hover:scale-110">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="<?= $s['icon'] ?>"/>
                    </svg>
                </span>
            </div>

            <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-extrabold text-brand-600">
                Kelola
                <svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
            </span>

            <span class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-gradient-to-br <?= e($s['tone']) ?> opacity-[.07] transition duration-500 group-hover:scale-150"></span>
        </a>
    <?php endforeach; ?>
</div>

<!-- ============ RINGKASAN + AKSI CEPAT ============ -->
<div class="mt-6 grid gap-6 xl:grid-cols-12">

    <!-- Kolom utama -->
    <div class="xl:col-span-8">

        <!-- Berita terbaru -->
        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft" data-reveal>
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="font-display text-base font-extrabold text-slate-900">Konten Terbaru</h2>
                    <p class="text-xs font-semibold text-slate-400">Berita &amp; artikel yang baru ditambahkan</p>
                </div>
                <a href="<?= url('admin/posts.php') ?>" class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                    Lihat Semua
                </a>
            </div>

            <?php if ($beritaTerbaru): ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($beritaTerbaru as $post): ?>
                        <a href="<?= url('admin/posts.php?action=edit&id=' . (int) $post['id']) ?>"
                           class="group flex items-center gap-4 px-6 py-3.5 transition hover:bg-slate-50">
                            <span class="block h-12 w-16 shrink-0 overflow-hidden rounded-lg bg-slate-100">
                                <img src="<?= e(image_url($post['image'], 240, 180, $post['title'])) ?>"
                                     alt="" loading="lazy" class="h-full w-full object-cover">
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="badge <?= $post['type'] === 'artikel' ? 'bg-gold-100 text-gold-700' : 'bg-brand-100 text-brand-700' ?>">
                                        <?= e($post['type'] === 'artikel' ? 'Artikel' : 'Berita') ?>
                                    </span>
                                    <?php if ($post['status'] === 'draft'): ?>
                                        <span class="badge bg-slate-200 text-slate-600">Draf</span>
                                    <?php endif; ?>
                                    <?php if (!empty($post['is_featured'])): ?>
                                        <span class="badge badge-gold">Pilihan</span>
                                    <?php endif; ?>
                                </span>
                                <span class="mt-1.5 block truncate text-sm font-extrabold text-slate-900 transition group-hover:text-brand-700">
                                    <?= e($post['title']) ?>
                                </span>
                            </span>

                            <span class="hidden shrink-0 text-right text-xs font-semibold text-slate-400 sm:block">
                                <span class="block"><?= e(format_date($post['created_at'])) ?></span>
                                <span class="mt-0.5 block text-slate-300"><?= short_number((int) $post['views']) ?>x dibaca</span>
                            </span>

                            <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-brand-600" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="p-8 text-center text-sm text-slate-500">Belum ada konten.</div>
            <?php endif; ?>
        </div>

        <!-- Agenda terdekat -->
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft" data-reveal>
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="font-display text-base font-extrabold text-slate-900">Agenda Terdekat</h2>
                    <p class="text-xs font-semibold text-slate-400">Jadwal kegiatan yang akan datang</p>
                </div>
                <a href="<?= url('admin/agenda.php') ?>" class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                    Kelola Agenda
                </a>
            </div>

            <?php if ($agendaTerdekat): ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($agendaTerdekat as $row):
                        $status = agenda_status($row);
                        $badge  = match ($status) {
                            'berlangsung' => 'badge-live',
                            'akan-datang' => 'badge-brand',
                            default       => 'bg-slate-200 text-slate-600',
                        };
                    ?>
                        <div class="flex items-center gap-4 px-6 py-3.5">
                            <span class="flex h-13 w-14 h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-indigo-800 text-white shadow-md shadow-brand-600/20">
                                <span class="font-display text-lg font-extrabold leading-none"><?= e(format_date($row['start_date'], 'day')) ?></span>
                                <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider text-white/75"><?= e(format_date($row['start_date'], 'mon')) ?></span>
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="badge <?= $badge ?>"><?= e(agenda_status_label($status)) ?></span>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400"><?= e($row['category'] ?? 'Kegiatan') ?></span>
                                </span>
                                <span class="mt-1 block truncate text-sm font-extrabold text-slate-900"><?= e($row['title']) ?></span>
                                <span class="mt-0.5 block truncate text-xs font-semibold text-slate-500">
                                    <?= e($row['location'] ?? '-') ?> · <?= e(($row['time_start'] ?? '') !== '' ? $row['time_start'] . ' WIB' : '-') ?>
                                </span>
                            </span>

                            <a href="<?= url('admin/agenda.php?action=edit&id=' . (int) $row['id']) ?>"
                               class="btn btn-xs shrink-0 border border-slate-200 bg-white text-slate-500 hover:border-brand-300 hover:text-brand-700">
                                Ubah
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="p-8 text-center text-sm text-slate-500">Belum ada agenda.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kolom samping -->
    <div class="xl:col-span-4">

        <!-- Aksi cepat -->
        <div class="overflow-hidden rounded-2xl bg-gradient-to-br from-brand-700 via-brand-800 to-night p-6 text-white shadow-lift" data-reveal>
            <div class="hero-grid absolute inset-0 opacity-60"></div>
            <div class="relative">
                <span class="badge bg-white/15 text-gold-300">Aksi Cepat</span>
                <h2 class="mt-3 font-display text-lg font-extrabold">Buat Konten Baru</h2>

                <div class="mt-5 space-y-2.5">
                    <a href="<?= url('admin/posts.php?action=create') ?>"
                       class="flex items-center gap-3 rounded-xl border border-white/12 bg-white/10 p-3 transition hover:bg-white/20">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-400/40">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                        </span>
                        <span class="text-sm font-bold">Tulis Berita / Artikel</span>
                    </a>
                    <a href="<?= url('admin/videos.php?action=create') ?>"
                       class="flex items-center gap-3 rounded-xl border border-white/12 bg-white/10 p-3 transition hover:bg-white/20">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gold-400/40 text-gold-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        </span>
                        <span class="text-sm font-bold">Tambah Video</span>
                    </a>
                    <a href="<?= url('admin/albums.php?action=create') ?>"
                       class="flex items-center gap-3 rounded-xl border border-white/12 bg-white/10 p-3 transition hover:bg-white/20">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-400/40 text-emerald-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                        </span>
                        <span class="text-sm font-bold">Buat Album Foto</span>
                    </a>
                    <a href="<?= url('admin/agenda.php?action=create') ?>"
                       class="flex items-center gap-3 rounded-xl border border-white/12 bg-white/10 p-3 transition hover:bg-white/20">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-rose-400/40 text-rose-200">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                        </span>
                        <span class="text-sm font-bold">Jadwalkan Agenda</span>
                    </a>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-white/12 pt-5">
                    <div>
                        <p class="font-display text-2xl font-extrabold"><?= $totalKonten ?></p>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/50">Total Konten</p>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-extrabold"><?= short_number($totalViews) ?></p>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-white/50">Total Dibaca</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Album terbaru -->
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft" data-reveal>
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-display text-sm font-extrabold text-slate-900">Album Terbaru</h2>
                <a href="<?= url('admin/albums.php') ?>" class="text-xs font-extrabold text-brand-600 hover:text-brand-800">Semua</a>
            </div>
            <div class="grid grid-cols-2 gap-2 p-4">
                <?php foreach ($albumTerbaru as $alb): ?>
                    <a href="<?= url('admin/albums.php?action=photos&id=' . (int) $alb['id']) ?>"
                       class="group relative block aspect-square overflow-hidden rounded-xl bg-slate-100">
                        <img src="<?= e(image_url($alb['cover'], 400, 400, $alb['title'])) ?>"
                             alt="<?= e($alb['title']) ?>" loading="lazy"
                             class="h-full w-full object-cover transition duration-500 group-hover:scale-110">
                        <span class="absolute inset-0 bg-gradient-to-t from-night/85 to-transparent opacity-0 transition group-hover:opacity-100"></span>
                        <span class="absolute bottom-2 left-2 right-2 truncate text-[10px] font-bold text-white opacity-0 transition group-hover:opacity-100">
                            <?= e($alb['title']) ?>
                        </span>
                        <span class="badge badge-soft absolute left-1.5 top-1.5 !px-2 !py-0.5 !text-[9px]"><?= (int) $alb['photo_count'] ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if (count($albumTerbaru) < 4): for ($i = count($albumTerbaru); $i < 4; $i++): ?>
                    <a href="<?= url('admin/albums.php?action=create') ?>"
                       class="flex aspect-square items-center justify-center rounded-xl border-2 border-dashed border-slate-200 text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                    </a>
                <?php endfor; endif; ?>
            </div>
        </div>

        <!-- Video terbaru -->
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft" data-reveal>
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-display text-sm font-extrabold text-slate-900">Video Terbaru</h2>
                <a href="<?= url('admin/videos.php') ?>" class="text-xs font-extrabold text-brand-600 hover:text-brand-800">Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($videoTerbaru as $v): ?>
                    <a href="<?= url('admin/videos.php?action=edit&id=' . (int) $v['id']) ?>" class="group flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50">
                        <span class="relative block h-11 w-16 shrink-0 overflow-hidden rounded-lg bg-slate-900">
                            <img src="<?= e(video_thumbnail($v)) ?>" alt="" loading="lazy" class="h-full w-full object-cover">
                            <span class="absolute inset-0 flex items-center justify-center bg-night/40">
                                <svg class="h-3.5 w-3.5 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-extrabold text-slate-900 transition group-hover:text-brand-700"><?= e($v['title']) ?></span>
                            <span class="mt-0.5 block text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                <?= e($v['category'] ?? 'Kampus') ?> · <?= e(format_date($v['created_at'])) ?>
                            </span>
                        </span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$videoTerbaru): ?>
                    <p class="p-5 text-center text-xs text-slate-500">Belum ada video.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
