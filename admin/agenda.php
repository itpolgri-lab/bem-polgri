<?php
/**
 * =============================================================
 *  ADMIN - AGENDA KEGIATAN (CRUD)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Agenda Kegiatan';
$active    = 'agenda';
$action    = $_GET['action'] ?? 'list';

/* ============================================================
 *  AKSI POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');

    if ($do === 'bulk-delete') {
        $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));
        if (!$ids) {
            flash('warning', 'Tidak ada agenda yang dipilih.');
            redirect('admin/agenda.php');
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        foreach (fetchAll("SELECT id, image FROM agenda WHERE id IN ({$ph})", $ids) as $row) {
            delete_upload($row['image']);
        }
        q("DELETE FROM agenda WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' agenda berhasil dihapus.');
        redirect('admin/agenda.php');
    }

    if ($do === 'toggle-status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] === 'published' ? 'published' : 'draft';
        q('UPDATE agenda SET status = ? WHERE id = ?', [$status, $id]);
        flash('success', 'Status agenda diperbarui.');
        redirect('admin/agenda.php');
    }

    if ($do === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $row = fetchOne('SELECT id, image FROM agenda WHERE id = ?', [$id]);
        if ($row) {
            delete_upload($row['image']);
            q('DELETE FROM agenda WHERE id = ?', [$id]);
            flash('success', 'Agenda berhasil dihapus.');
        } else {
            flash('error', 'Agenda tidak ditemukan.');
        }
        redirect('admin/agenda.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $location    = trim((string) ($_POST['location'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? '')) ?: 'Kegiatan';
        $startDate   = trim((string) ($_POST['start_date'] ?? ''));
        $endDate     = trim((string) ($_POST['end_date'] ?? ''));
        $timeStart   = trim((string) ($_POST['time_start'] ?? ''));
        $timeEnd     = trim((string) ($_POST['time_end'] ?? ''));
        $status      = $_POST['status'] === 'draft' ? 'draft' : 'published';

        if ($title === '') {
            flash('error', 'Judul agenda wajib diisi.');
            redirect('admin/agenda.php?action=create');
        }
        if ($startDate === '') {
            flash('error', 'Tanggal mulai wajib diisi.');
            redirect('admin/agenda.php?action=create');
        }
        $startSql = date('Y-m-d', strtotime($startDate) ?: time());
        $endSql   = $endDate !== '' ? date('Y-m-d', strtotime($endDate) ?: time()) : $startSql;
        if ($endSql < $startSql) {
            flash('error', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
            redirect('admin/agenda.php?action=create');
        }

        $slug = unique_slug('agenda', $slugInput !== '' ? slugify($slugInput) : slugify($title), $do === 'update' ? $id : null);

        $imageName = '';
        if (!empty($_FILES['image'])) {
            $up = upload_image($_FILES['image'], 'agenda');
            if (!$up['ok']) {
                flash('error', $up['error']);
                redirect($do === 'update' ? 'admin/agenda.php?action=edit&id=' . $id : 'admin/agenda.php?action=create');
            }
            $imageName = $up['name'];
        }
        $existing = $do === 'update' ? fetchOne('SELECT image FROM agenda WHERE id = ?', [$id]) : null;
        if ($imageName === '' && $existing !== null) {
            $imageName = $existing['image'];
        } elseif ($imageName !== '' && $existing !== null) {
            delete_upload($existing['image']);
        }

        if ($do === 'create') {
            q('INSERT INTO agenda (title, slug, description, image, location, category, start_date, end_date, time_start, time_end, status)
               VALUES (?,?,?,?,?,?,?,?,?,?,?)',
              [$title, $slug, $description, $imageName, $location, $category, $startSql, $endSql, $timeStart, $timeEnd, $status]);
            flash('success', 'Agenda berhasil ditambahkan.');
            redirect('admin/agenda.php');
        }

        q('UPDATE agenda SET title=?, slug=?, description=?, image=?, location=?, category=?,
                            start_date=?, end_date=?, time_start=?, time_end=?, status=? WHERE id=?',
          [$title, $slug, $description, $imageName, $location, $category, $startSql, $endSql, $timeStart, $timeEnd, $status, $id]);
        flash('success', 'Agenda berhasil diperbarui.');
        redirect('admin/agenda.php?action=edit&id=' . $id);
    }

    redirect('admin/agenda.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM agenda WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Agenda tidak ditemukan.');
            redirect('admin/agenda.php');
        }
        $pageTitle = 'Ubah Agenda';
    } else {
        $pageTitle = 'Tambah Agenda';
    }

    $kategoriAgenda = fetchAll("SELECT DISTINCT category FROM agenda WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC");

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6">
        <a href="<?= url('admin/agenda.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    <form method="post" enctype="multipart/form-data" data-validate class="grid gap-6 xl:grid-cols-12">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>

        <div class="space-y-6 xl:col-span-8">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Detail Agenda</h2>

                <div class="mt-5">
                    <label class="field-label" for="title">Judul Agenda <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" class="field !text-base !font-bold" required
                           data-slug-source="#slug" placeholder="Contoh: Seminar Nasional Teknologi 2027"
                           value="<?= e($row['title'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="slug">Slug (URL)</label>
                    <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                           placeholder="otomatis-dari-judul" value="<?= e($row['slug'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="description">Deskripsi Kegiatan</label>
                    <textarea id="description" name="description" rows="6" class="field"
                              placeholder="Jelaskan tujuan, rangkaian, dan informasi lain tentang kegiatan..."><?= e($row['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-4">
            <!-- Waktu & Tempat -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Waktu &amp; Tempat</h2>

                <div class="mt-5">
                    <label class="field-label" for="start_date">Tanggal Mulai <span class="text-rose-500">*</span></label>
                    <input type="date" id="start_date" name="start_date" class="field" required
                           value="<?= e($row['start_date'] ?? date('Y-m-d')) ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="end_date">Tanggal Selesai <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="date" id="end_date" name="end_date" class="field"
                           value="<?= e($row['end_date'] ?? '') ?>">
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div>
                        <label class="field-label" for="time_start">Jam Mulai</label>
                        <input type="time" id="time_start" name="time_start" class="field"
                               value="<?= e($row['time_start'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="time_end">Jam Selesai</label>
                        <input type="time" id="time_end" name="time_end" class="field"
                               value="<?= e($row['time_end'] ?? '') ?>">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="location">Lokasi</label>
                    <input type="text" id="location" name="location" class="field" list="lokasiList"
                           placeholder="Auditorium POLGRI Banten" value="<?= e($row['location'] ?? '') ?>">
                    <datalist id="lokasiList">
                        <option value="Auditorium POLGRI Banten"><option value="Aula Utama">
                        <option value="Lapangan Utama"><option value="Ruang Kuliah"><option value="Daring (Online)">
                    </datalist>
                </div>
            </div>

            <!-- Publikasi -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Publikasi</h2>

                <div class="mt-5">
                    <label class="field-label" for="status">Status</label>
                    <select id="status" name="status" class="field">
                        <option value="published" <?= ($row['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Terbit</option>
                        <option value="draft" <?= ($row['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draf</option>
                    </select>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="category">Kategori Kegiatan</label>
                    <input type="text" id="category" name="category" class="field" list="kategoriAgenda"
                           value="<?= e($row['category'] ?? 'Kegiatan') ?>">
                    <datalist id="kategoriAgenda">
                        <?php foreach ($kategoriAgenda as $k): ?>
                            <option value="<?= e($k['category']) ?>">
                        <?php endforeach; ?>
                        <option value="Kegiatan"><option value="Akademik"><option value="Sosial">
                        <option value="Olahraga"><option value="Seni"><option value="Kerja Sama">
                    </datalist>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="image">Gambar Sampul</label>
                    <img id="imagePreview"
                         src="<?= e(image_url($row['image'] ?? '', 480, 300, 'Pratinjau Agenda')) ?>"
                         alt="Pratinjau gambar" class="h-32 w-full rounded-xl border border-slate-200 object-cover">
                    <input type="file" name="image" id="image" accept="image/*" data-preview="#imagePreview"
                           class="field mt-3 !p-2.5 !text-xs">
                    <p class="mt-1.5 text-xs text-slate-400">Kosongkan jika tidak diganti.</p>
                </div>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                    </button>
                    <a href="<?= url('admin/agenda.php') ?>" class="btn-light">Batal</a>
                </div>
            </div>
        </div>
    </form>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ============================================================
 *  HAPUS GET + DAFTAR
 * ============================================================ */
if ($action === 'delete') {
    $id  = (int) ($_GET['id'] ?? 0);
    $row = fetchOne('SELECT id, image FROM agenda WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['image']);
        q('DELETE FROM agenda WHERE id = ?', [$id]);
        flash('success', 'Agenda berhasil dihapus.');
    } else {
        flash('error', 'Agenda tidak ditemukan.');
    }
    redirect('admin/agenda.php');
}

$statusFilter = (string) ($_GET['status'] ?? '');   // upcoming | running | past | draft | published
$cari         = trim((string) ($_GET['q'] ?? ''));
$pageNum      = max(1, (int) ($_GET['page'] ?? 1));

$where  = ['1=1'];
$params = [];
switch ($statusFilter) {
    case 'upcoming':
        $where[] = "status = 'published' AND start_date >= CURDATE()";
        break;
    case 'running':
        $where[] = "status = 'published' AND start_date <= CURDATE() AND (end_date IS NULL OR end_date >= CURDATE())";
        break;
    case 'past':
        $where[] = "status = 'published' AND (end_date IS NOT NULL AND end_date < CURDATE())";
        break;
    case 'draft':
        $where[] = "status = 'draft'";
        break;
    case 'published':
        $where[] = "status = 'published'";
        break;
}
if ($cari !== '') {
    $where[] = '(title LIKE ? OR description LIKE ? OR location LIKE ? OR category LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM agenda WHERE {$whereSql}", $params);
$pg    = paginate($total, 12, $pageNum);

$agendas = fetchAll(
    "SELECT * FROM agenda WHERE {$whereSql}
      ORDER BY start_date ASC, time_start ASC, id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

include __DIR__ . '/includes/header.php';
?>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex flex-wrap gap-2">
            <?php
            $filters = [
                ''         => 'Semua',
                'upcoming' => 'Akan Datang',
                'running'  => 'Berlangsung',
                'past'     => 'Selesai',
                'draft'    => 'Draf',
            ];
            foreach ($filters as $key => $label):
                $qs = array_merge($_GET, ['status' => $key]);
                if ($key === '') { unset($qs['status']); }
                $on = $statusFilter === $key;
            ?>
                <a href="?<?= e(http_build_query($qs)) ?>"
                   class="rounded-full border px-4 py-2 text-xs font-bold transition
                          <?= $on ? 'border-transparent bg-gradient-to-r from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/25' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" class="ml-auto flex gap-2">
            <?php if ($statusFilter !== ''): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($cari) ?>" class="field !w-44 !py-2.5 !text-xs" placeholder="Cari agenda...">
            <button type="submit" class="btn btn-primary !px-4 !py-2.5 !text-xs">Cari</button>
            <?php if ($cari !== '' || $statusFilter !== ''): ?>
                <a href="?" class="btn btn-xs border border-slate-200 bg-white text-slate-500">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="bulk-delete">

        <div class="overflow-x-auto">
            <table class="w-full min-w-[950px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-check-all="#wrapTabel" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua">
                        </th>
                        <th class="w-24 px-3 py-3">Tanggal</th>
                        <th class="px-3 py-3">Agenda</th>
                        <th class="w-40 px-3 py-3">Lokasi</th>
                        <th class="w-28 px-3 py-3">Kategori</th>
                        <th class="w-24 px-3 py-3">Status</th>
                        <th class="w-24 px-3 py-3">Terbit</th>
                        <th class="w-32 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="wrapTabel" class="divide-y divide-slate-100">
                    <?php if ($agendas): ?>
                        <?php foreach ($agendas as $row):
                            $status   = agenda_status($row);
                            $statusBadge = match ($status) {
                                'berlangsung' => 'badge-live',
                                'akan-datang' => 'badge-brand',
                                default       => 'bg-slate-200 text-slate-600',
                            };
                        ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <input type="checkbox" data-check-item value="<?= (int) $row['id'] ?>"
                                           class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                           aria-label="Pilih <?= e($row['title']) ?>">
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="flex h-14 w-14 flex-col items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-indigo-800 text-white">
                                        <span class="font-display text-lg font-extrabold leading-none"><?= e(format_date($row['start_date'], 'day')) ?></span>
                                        <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider text-white/75"><?= e(format_date($row['start_date'], 'mon')) ?></span>
                                    </span>
                                    <span class="mt-1 block text-center text-[10px] font-bold text-slate-400">
                                        <?= e(format_date($row['start_date'], 'Y')) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <a href="<?= url('admin/agenda.php?action=edit&id=' . (int) $row['id']) ?>"
                                       class="block max-w-sm truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                        <?= e($row['title']) ?>
                                    </a>
                                    <span class="mt-0.5 flex items-center gap-2 text-xs text-slate-400">
                                        <span class="badge <?= $statusBadge ?>"><?= e(agenda_status_label($status)) ?></span>
                                        <?php if (!empty($row['time_start'])): ?>
                                            <span><?= e($row['time_start']) ?><?= !empty($row['time_end']) ? '–' . e($row['time_end']) : '' ?> WIB</span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['end_date']) && $row['end_date'] !== $row['start_date']): ?>
                                            <span>s/d <?= e(format_date($row['end_date'])) ?></span>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block truncate text-xs font-semibold text-slate-600"><?= e($row['location'] ?? '-') ?></span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="badge bg-gold-100 text-gold-700"><?= e($row['category'] ?? 'Kegiatan') ?></span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <form method="post" data-inline-toggle class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="toggle-status">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <select name="status" aria-label="Status agenda"
                                                class="rounded-full border-0 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wider ring-1 ring-inset focus:ring-2
                                                       <?= $row['status'] === 'published' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' ?>">
                                            <option value="published" <?= $row['status'] === 'published' ? 'selected' : '' ?>>Terbit</option>
                                            <option value="draft" <?= $row['status'] === 'draft' ? 'selected' : '' ?>>Draf</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-3 py-3.5 text-xs font-semibold text-slate-500">
                                    <?= $row['status'] === 'published' ? e(format_date($row['created_at'])) : '—' ?>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="<?= url('agenda.php') ?>#agenda-<?= (int) $row['id'] ?>" target="_blank" rel="noopener"
                                           title="Lihat di situs"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                        <a href="<?= url('admin/agenda.php?action=edit&id=' . (int) $row['id']) ?>" title="Ubah"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <a href="<?= url('admin/agenda.php?action=delete&id=' . (int) $row['id']) ?>"
                                           data-confirm="Hapus agenda &quot;<?= e($row['title']) ?>&quot;?" data-confirm-title="Hapus Agenda"
                                           title="Hapus"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z"/></svg>
                                </span>
                                <p class="mt-4 text-sm font-bold text-slate-700">Agenda tidak ditemukan</p>
                                <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau tambahkan agenda baru.</p>
                                <a href="<?= url('admin/agenda.php?action=create') ?>" class="btn btn-primary mt-5 !px-4 !py-2.5 !text-xs">Tambah Agenda</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 agenda dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua agenda terpilih?" data-confirm-title="Hapus Massal"
                    class="btn btn-xs bg-rose-500 text-white hover:bg-rose-600">Hapus Terpilih</button>
        </div>
    </form>
</div>

<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <p class="text-xs font-semibold text-slate-500">
        Halaman <?= (int) $pg['page'] ?> dari <?= (int) $pg['pages'] ?> (<?= (int) $pg['total'] ?> agenda)
    </p>
    <?= page_links($pg) ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
