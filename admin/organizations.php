<?php
/**
 * =============================================================
 *  ADMIN - STRUKTUR ORGANISASI (BEM / Himpunan / UKM)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Struktur Organisasi';
$active    = 'organizations';
$action    = $_GET['action'] ?? 'list';

$typeLabel = ['bem' => 'BEM', 'hm' => 'Himpunan Mahasiswa', 'ukm' => 'Unit Kegiatan Mahasiswa'];

/* ============================================================
 *  AKSI POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');

    if ($do === 'bulk-delete') {
        $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));
        if (!$ids) {
            flash('warning', 'Tidak ada organisasi yang dipilih.');
            redirect('admin/organizations.php');
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        foreach (fetchAll("SELECT id, image FROM organizations WHERE id IN ({$ph})", $ids) as $row) {
            delete_upload($row['image']);
        }
        foreach (fetchAll("SELECT photo FROM members WHERE org_id IN ({$ph}) AND photo IS NOT NULL AND photo <> ''", $ids) as $m) {
            delete_upload($m['photo']);
        }
        q("DELETE FROM members WHERE org_id IN ({$ph})", $ids);
        q("DELETE FROM organizations WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' organisasi beserta datanya dihapus.');
        redirect('admin/organizations.php');
    }

    if ($do === 'toggle-status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] === '1' ? 1 : 0;
        q('UPDATE organizations SET status = ? WHERE id = ?', [$status, $id]);
        flash('success', 'Status organisasi diperbarui.');
        redirect('admin/organizations.php');
    }

    if ($do === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $row = fetchOne('SELECT id, image FROM organizations WHERE id = ?', [$id]);
        if ($row) {
            delete_upload($row['image']);
            foreach (fetchAll('SELECT photo FROM members WHERE org_id = ?', [$id]) as $m) {
                delete_upload($m['photo']);
            }
            q('DELETE FROM members WHERE org_id = ?', [$id]);
            q('DELETE FROM organizations WHERE id = ?', [$id]);
            flash('success', 'Organisasi beserta pengurusnya dihapus.');
        } else {
            flash('error', 'Organisasi tidak ditemukan.');
        }
        redirect('admin/organizations.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $type        = in_array($_POST['type'] ?? '', ['bem', 'hm', 'ukm'], true) ? $_POST['type'] : 'ukm';
        $name        = trim((string) ($_POST['name'] ?? ''));
        $abbrev      = trim((string) ($_POST['abbreviation'] ?? ''));
        $prodiId     = (int) ($_POST['prodi_id'] ?? 0);
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $tagline     = trim((string) ($_POST['tagline'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $vision      = trim((string) ($_POST['vision'] ?? ''));
        $mission     = trim((string) ($_POST['mission'] ?? ''));
        $email       = trim((string) ($_POST['email'] ?? ''));
        $instagram   = trim((string) ($_POST['instagram'] ?? ''));
        $period      = trim((string) ($_POST['period'] ?? ''));
        $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
        $status      = !empty($_POST['status']) ? 1 : 0;

        if ($name === '') {
            flash('error', 'Nama organisasi wajib diisi.');
            redirect('admin/organizations.php?action=create');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
            redirect('admin/organizations.php?action=create');
        }

        $slug = unique_slug('organizations', $slugInput !== '' ? slugify($slugInput) : slugify($name), $do === 'update' ? $id : null);

        $imageName = '';
        if (!empty($_FILES['image'])) {
            $up = upload_image($_FILES['image'], 'org');
            if (!$up['ok']) {
                flash('error', $up['error']);
                redirect($do === 'update' ? 'admin/organizations.php?action=edit&id=' . $id : 'admin/organizations.php?action=create');
            }
            $imageName = $up['name'];
        }
        $existing = $do === 'update' ? fetchOne('SELECT image FROM organizations WHERE id = ?', [$id]) : null;
        if ($imageName === '' && $existing !== null) {
            $imageName = $existing['image'];
        } elseif ($imageName !== '' && $existing !== null) {
            delete_upload($existing['image']);
        }

        $params = [
            $type, $name, $abbrev !== '' ? $abbrev : null, $prodiId > 0 ? $prodiId : null,
            $slug, $tagline, $description, $vision, $mission, $imageName,
            $email !== '' ? $email : null, $instagram !== '' ? $instagram : null,
            $period !== '' ? $period : null, $sortOrder, $status,
        ];

        if ($do === 'create') {
            q('INSERT INTO organizations (type, name, abbreviation, prodi_id, slug, tagline, description,
                                         vision, mission, image, email, instagram, period, sort_order, status)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $params);
            $newId = (int) db()->lastInsertId();
            flash('success', 'Organisasi berhasil ditambahkan. Sekarang tambahkan pengurusnya.');
            redirect('admin/members.php?org_id=' . $newId);
        }

        q('UPDATE organizations SET type=?, name=?, abbreviation=?, prodi_id=?, slug=?, tagline=?,
                                    description=?, vision=?, mission=?, image=?, email=?, instagram=?,
                                    period=?, sort_order=?, status=? WHERE id=?',
          array_merge($params, [$id]));
        flash('success', 'Organisasi berhasil diperbarui.');
        redirect('admin/organizations.php');
    }

    redirect('admin/organizations.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM organizations WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Organisasi tidak ditemukan.');
            redirect('admin/organizations.php');
        }
        $pageTitle = 'Ubah Organisasi';
    } else {
        $pageTitle = 'Tambah Organisasi';
    }

    $prodiList = fetchAll('SELECT * FROM prodi WHERE status = 1 ORDER BY sort_order ASC');

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="<?= url('admin/organizations.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar
        </a>
        <?php if ($isEdit): ?>
            <a href="<?= url('admin/members.php?org_id=' . (int) $row['id']) ?>"
               class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                Kelola Pengurus (<?= (int) fetchVal('SELECT COUNT(*) FROM members WHERE org_id = ?', [(int) $row['id']]) ?>)
            </a>
        <?php endif; ?>
    </div>

    <form method="post" enctype="multipart/form-data" data-validate class="grid gap-6 xl:grid-cols-12">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>

        <div class="space-y-6 xl:col-span-8">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Identitas Organisasi</h2>

                <div class="mt-5">
                    <label class="field-label" for="type">Jenis Organisasi</label>
                    <select id="type" name="type" class="field">
                        <option value="bem" <?= ($row['type'] ?? '') === 'bem' ? 'selected' : '' ?>>BEM (Badan Eksekutif Mahasiswa)</option>
                        <option value="hm" <?= ($row['type'] ?? '') === 'hm' ? 'selected' : '' ?>>Himpunan Mahasiswa</option>
                        <option value="ukm" <?= ($row['type'] ?? 'ukm') === 'ukm' ? 'selected' : '' ?>>Unit Kegiatan Mahasiswa (UKM)</option>
                    </select>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="name">Nama Organisasi <span class="text-rose-500">*</span></label>
                        <input type="text" id="name" name="name" class="field !font-bold" required
                               data-slug-source="#slug" placeholder="Contoh: UKM Futsal"
                               value="<?= e($row['name'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="abbreviation">Singkatan / Akronim</label>
                        <input type="text" id="abbreviation" name="abbreviation" class="field"
                               placeholder="Contoh: UKMF" value="<?= e($row['abbreviation'] ?? '') ?>">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="slug">Slug (URL)</label>
                        <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                               placeholder="otomatis-dari-nama" value="<?= e($row['slug'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="period">Periode Kepengurusan</label>
                        <input type="text" id="period" name="period" class="field"
                               placeholder="2026/2027" value="<?= e($row['period'] ?? '') ?>">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="tagline">Tagline / Motto</label>
                    <input type="text" id="tagline" name="tagline" class="field"
                           placeholder="Satu kalimat singkat yang memotivasi" value="<?= e($row['tagline'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="5" class="field"
                              placeholder="Jelaskan peran dan kegiatan organisasi..."><?= e($row['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Visi</h2>
                    <textarea id="vision" name="vision" rows="5" class="field mt-4"
                              placeholder="Visi organisasi..."><?= e($row['vision'] ?? '') ?></textarea>
                </div>
                <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Misi</h2>
                    <textarea id="mission" name="mission" rows="5" class="field mt-4"
                              placeholder="Satu poin per baris..."><?= e($row['mission'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Pengaturan</h2>

                <div class="mt-5">
                    <label class="field-label" for="prodi_id">Program Studi <span class="font-normal text-slate-400">(untuk himpunan)</span></label>
                    <select id="prodi_id" name="prodi_id" class="field">
                        <option value="0">— Tidak terikat prodi —</option>
                        <?php foreach ($prodiList as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($row['prodi_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div>
                        <label class="field-label" for="sort_order">Urutan</label>
                        <input type="number" id="sort_order" name="sort_order" class="field"
                               value="<?= e($row['sort_order'] ?? '0') ?>">
                    </div>
                    <div class="flex items-end pb-1">
                        <label class="flex cursor-pointer items-center gap-2.5">
                            <input type="checkbox" name="status" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                   <?= ($row['status'] ?? 1) ? 'checked' : '' ?>>
                            <span class="text-sm font-bold text-slate-700">Tampilkan</span>
                        </label>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="field"
                           placeholder="organisasi@polgri.ac.id" value="<?= e($row['email'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="instagram">Instagram</label>
                    <input type="url" id="instagram" name="instagram" class="field"
                           placeholder="https://instagram.com/akun" value="<?= e($row['instagram'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="image">Logo / Gambar</label>
                    <img id="imagePreview"
                         src="<?= e(image_url($row['image'] ?? '', 480, 300, 'Pratinjau Organisasi')) ?>"
                         alt="Pratinjau gambar" class="h-32 w-full rounded-xl border border-slate-200 object-cover">
                    <input type="file" name="image" id="image" accept="image/*" data-preview="#imagePreview"
                           class="field mt-3 !p-2.5 !text-xs">
                </div>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                    </button>
                    <a href="<?= url('admin/organizations.php') ?>" class="btn-light">Batal</a>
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
    $row = fetchOne('SELECT id, image FROM organizations WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['image']);
        foreach (fetchAll('SELECT photo FROM members WHERE org_id = ?', [$id]) as $m) {
            delete_upload($m['photo']);
        }
        q('DELETE FROM members WHERE org_id = ?', [$id]);
        q('DELETE FROM organizations WHERE id = ?', [$id]);
        flash('success', 'Organisasi beserta pengurusnya dihapus.');
    } else {
        flash('error', 'Organisasi tidak ditemukan.');
    }
    redirect('admin/organizations.php');
}

$typeFilter = (string) ($_GET['type'] ?? '');
$cari       = trim((string) ($_GET['q'] ?? ''));

$where  = ['1=1'];
$params = [];
if (in_array($typeFilter, ['bem', 'hm', 'ukm'], true)) {
    $where[]  = 'o.type = ?';
    $params[] = $typeFilter;
}
if ($cari !== '') {
    $where[] = '(o.name LIKE ? OR o.abbreviation LIKE ? OR o.tagline LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$orgs = fetchAll(
    "SELECT o.*, p.name AS prodi_name,
            (SELECT COUNT(*) FROM members WHERE org_id = o.id) AS member_count
       FROM organizations o
       LEFT JOIN prodi p ON p.id = o.prodi_id
      WHERE {$whereSql}
      ORDER BY FIELD(o.type, 'bem', 'hm', 'ukm'), o.sort_order ASC, o.id ASC",
    $params
);

include __DIR__ . '/includes/header.php';
?>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex flex-wrap gap-2">
            <?php
            $filters = ['' => 'Semua', 'bem' => 'BEM', 'hm' => 'Himpunan', 'ukm' => 'UKM'];
            foreach ($filters as $key => $label):
                $qs = array_merge($_GET, ['type' => $key]);
                if ($key === '') { unset($qs['type']); }
                $on = $typeFilter === $key;
            ?>
                <a href="?<?= e(http_build_query($qs)) ?>"
                   class="rounded-full border px-4 py-2 text-xs font-bold transition
                          <?= $on ? 'border-transparent bg-gradient-to-r from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/25' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" class="ml-auto flex gap-2">
            <?php if ($typeFilter !== ''): ?><input type="hidden" name="type" value="<?= e($typeFilter) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($cari) ?>" class="field !w-44 !py-2.5 !text-xs" placeholder="Cari organisasi...">
            <button type="submit" class="btn btn-primary !px-4 !py-2.5 !text-xs">Cari</button>
            <?php if ($cari !== '' || $typeFilter !== ''): ?>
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
                        <th class="px-3 py-3">Nama Organisasi</th>
                        <th class="w-36 px-3 py-3">Jenis</th>
                        <th class="w-44 px-3 py-3">Program Studi</th>
                        <th class="w-24 px-3 py-3 text-center">Pengurus</th>
                        <th class="w-24 px-3 py-3">Status</th>
                        <th class="w-40 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="wrapTabel" class="divide-y divide-slate-100">
                    <?php if ($orgs): ?>
                        <?php foreach ($orgs as $org): ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <input type="checkbox" data-check-item value="<?= (int) $org['id'] ?>"
                                           class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                           aria-label="Pilih <?= e($org['name']) ?>">
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <span class="block h-11 w-11 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                                            <img src="<?= e(image_url($org['image'], 120, 120, $org['name'])) ?>" alt="" loading="lazy" class="h-full w-full object-cover">
                                        </span>
                                        <span class="min-w-0">
                                            <a href="<?= url('admin/organizations.php?action=edit&id=' . (int) $org['id']) ?>"
                                               class="block max-w-[18rem] truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                                <?= e($org['name']) ?>
                                            </a>
                                            <span class="mt-0.5 block max-w-[18rem] truncate text-xs text-slate-400">
                                                /<?= e($org['slug']) ?>
                                                <?php if (!empty($org['abbreviation'])): ?> · <?= e($org['abbreviation']) ?><?php endif; ?>
                                            </span>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="badge <?= $org['type'] === 'bem' ? 'bg-brand-100 text-brand-700' : ($org['type'] === 'hm' ? 'bg-indigo-100 text-indigo-700' : 'bg-gold-100 text-gold-700') ?>">
                                        <?= e($typeLabel[$org['type']] ?? strtoupper($org['type'])) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block truncate text-xs font-semibold text-slate-600"><?= e($org['prodi_name'] ?? '—') ?></span>
                                </td>
                                <td class="px-3 py-3.5 text-center">
                                    <span class="font-display text-base font-extrabold text-slate-700"><?= (int) $org['member_count'] ?></span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <form method="post" data-inline-toggle class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="toggle-status">
                                        <input type="hidden" name="id" value="<?= (int) $org['id'] ?>">
                                        <select name="status" aria-label="Status organisasi"
                                                class="rounded-full border-0 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wider ring-1 ring-inset focus:ring-2
                                                       <?= $org['status'] ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' ?>">
                                            <option value="1" <?= $org['status'] ? 'selected' : '' ?>>Aktif</option>
                                            <option value="0" <?= !$org['status'] ? 'selected' : '' ?>>Nonaktif</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="<?= url('admin/members.php?org_id=' . (int) $org['id']) ?>" title="Kelola pengurus"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3"/></svg>
                                        </a>
                                        <a href="<?= url('admin/organizations.php?action=edit&id=' . (int) $org['id']) ?>" title="Ubah"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <a href="<?= url('admin/organizations.php?action=delete&id=' . (int) $org['id']) ?>"
                                           data-confirm="Hapus &quot;<?= e($org['name']) ?>&quot; beserta seluruh data pengurusnya?" data-confirm-title="Hapus Organisasi"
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
                            <td colspan="7" class="px-5 py-16 text-center">
                                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3"/></svg>
                                </span>
                                <p class="mt-4 text-sm font-bold text-slate-700">Organisasi tidak ditemukan</p>
                                <a href="<?= url('admin/organizations.php?action=create') ?>" class="btn btn-primary mt-5 !px-4 !py-2.5 !text-xs">Tambah Organisasi</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 organisasi dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua organisasi terpilih beserta pengurusnya?" data-confirm-title="Hapus Massal"
                    class="btn btn-xs bg-rose-500 text-white hover:bg-rose-600">Hapus Terpilih</button>
        </div>
    </form>
</div>

<p class="mt-5 text-xs font-semibold text-slate-400">
    Menampilkan <?= count($orgs) ?> organisasi. Hapus massal akan ikut menghapus seluruh data pengurus di dalamnya.
</p>

<?php include __DIR__ . '/includes/footer.php'; ?>
