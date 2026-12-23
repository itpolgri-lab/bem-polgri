<?php
/**
 * =============================================================
 *  ADMIN - DATA PENGURUS (CRUD)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Data Pengurus';
$active    = 'members';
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
            flash('warning', 'Tidak ada pengurus yang dipilih.');
            redirect('admin/members.php');
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        foreach (fetchAll("SELECT photo FROM members WHERE id IN ({$ph}) AND photo IS NOT NULL AND photo <> ''", $ids) as $row) {
            delete_upload($row['photo']);
        }
        q("DELETE FROM members WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' pengurus berhasil dihapus.');
        redirect('admin/members.php');
    }

    if ($do === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $row = fetchOne('SELECT id, photo FROM members WHERE id = ?', [$id]);
        if ($row) {
            delete_upload($row['photo']);
            q('DELETE FROM members WHERE id = ?', [$id]);
            flash('success', 'Pengurus berhasil dihapus.');
        } else {
            flash('error', 'Pengurus tidak ditemukan.');
        }
        redirect('admin/members.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id        = (int) ($_POST['id'] ?? 0);
        $orgId     = (int) ($_POST['org_id'] ?? 0);
        $name      = trim((string) ($_POST['name'] ?? ''));
        $position  = trim((string) ($_POST['position'] ?? ''));
        $groupName = trim((string) ($_POST['group_name'] ?? '')) ?: 'Pimpinan';
        $nim       = trim((string) ($_POST['nim'] ?? ''));
        $major     = trim((string) ($_POST['major'] ?? ''));
        $instagram = trim((string) ($_POST['instagram'] ?? ''));
        $email     = trim((string) ($_POST['email'] ?? ''));
        $phone     = trim((string) ($_POST['phone'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            flash('error', 'Nama pengurus wajib diisi.');
            redirect('admin/members.php?action=create');
        }
        if ($position === '') {
            flash('error', 'Jabatan wajib diisi.');
            redirect('admin/members.php?action=create');
        }
        if ($orgId <= 0) {
            flash('error', 'Organisasi wajib dipilih.');
            redirect('admin/members.php?action=create');
        }
        $org = fetchOne('SELECT id, name FROM organizations WHERE id = ?', [$orgId]);
        if (!$org) {
            flash('error', 'Organisasi tidak ditemukan.');
            redirect('admin/members.php?action=create');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
            redirect('admin/members.php?action=create');
        }

        $photoName = '';
        if (!empty($_FILES['photo'])) {
            $up = upload_image($_FILES['photo'], 'member');
            if (!$up['ok']) {
                flash('error', $up['error']);
                redirect($do === 'update' ? 'admin/members.php?action=edit&id=' . $id : 'admin/members.php?action=create');
            }
            $photoName = $up['name'];
        }
        $existing = $do === 'update' ? fetchOne('SELECT photo FROM members WHERE id = ?', [$id]) : null;
        if ($photoName === '' && $existing !== null) {
            $photoName = $existing['photo'];
        } elseif ($photoName !== '' && $existing !== null) {
            delete_upload($existing['photo']);
        }

        $params = [
            $orgId, $name, $position, $groupName,
            $nim !== '' ? $nim : null, $major !== '' ? $major : null, $photoName,
            $instagram !== '' ? $instagram : null, $email !== '' ? $email : null,
            $phone !== '' ? $phone : null, $sortOrder,
        ];

        if ($do === 'create') {
            q('INSERT INTO members (org_id, name, position, group_name, nim, major, photo,
                                   instagram, email, phone, sort_order)
               VALUES (?,?,?,?,?,?,?,?,?,?,?)', $params);
            flash('success', 'Pengurus "' . $name . '" berhasil ditambahkan ke ' . $org['name'] . '.');
            redirect('admin/members.php?org_id=' . $orgId);
        }

        q('UPDATE members SET org_id=?, name=?, position=?, group_name=?, nim=?, major=?, photo=?,
                              instagram=?, email=?, phone=?, sort_order=? WHERE id=?',
          array_merge($params, [$id]));
        flash('success', 'Data pengurus berhasil diperbarui.');
        redirect('admin/members.php?org_id=' . $orgId);
    }

    redirect('admin/members.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
$orgList = fetchAll(
    "SELECT o.*, p.name AS prodi_name,
            (SELECT COUNT(*) FROM members WHERE org_id = o.id) AS member_count
       FROM organizations o
       LEFT JOIN prodi p ON p.id = o.prodi_id
      ORDER BY FIELD(o.type, 'bem', 'hm', 'ukm'), o.sort_order ASC, o.name ASC"
);

if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM members WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Pengurus tidak ditemukan.');
            redirect('admin/members.php');
        }
        $pageTitle = 'Ubah Pengurus';
    } else {
        $pageTitle = 'Tambah Pengurus';
        $presetOrg = (int) ($_GET['org_id'] ?? 0);
    }

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6">
        <a href="<?= url('admin/members.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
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
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Data Diri</h2>

                <div class="mt-5">
                    <label class="field-label" for="name">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" class="field !text-base !font-bold" required
                           placeholder="Nama lengkap pengurus" value="<?= e($row['name'] ?? '') ?>">
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="nim">NIM <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" id="nim" name="nim" class="field" placeholder="2210xxxxxx"
                               value="<?= e($row['nim'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="major">Program Studi / Jurusan</label>
                        <input type="text" id="major" name="major" class="field" list="majorList"
                               placeholder="D3 Teknik Mesin" value="<?= e($row['major'] ?? '') ?>">
                        <datalist id="majorList">
                            <?php foreach (fetchAll('SELECT name FROM prodi ORDER BY sort_order ASC') as $p): ?>
                                <option value="<?= e($p['name']) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="field" placeholder="nama@polgri.ac.id"
                               value="<?= e($row['email'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="phone">No. Telepon</label>
                        <input type="text" id="phone" name="phone" class="field" placeholder="0812xxxxxxx"
                               value="<?= e($row['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="instagram">Instagram</label>
                    <input type="url" id="instagram" name="instagram" class="field"
                           placeholder="https://instagram.com/username" value="<?= e($row['instagram'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Kepangkatan</h2>

                <div class="mt-5">
                    <label class="field-label" for="org_id">Organisasi <span class="text-rose-500">*</span></label>
                    <select id="org_id" name="org_id" class="field" required>
                        <option value="0">— Pilih organisasi —</option>
                        <?php foreach ($orgList as $org): ?>
                            <option value="<?= (int) $org['id'] ?>"
                                <?= (int) ($row['org_id'] ?? $presetOrg ?? 0) === (int) $org['id'] ? 'selected' : '' ?>>
                                <?= e($org['name']) ?> (<?= (int) $org['member_count'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="position">Jabatan <span class="text-rose-500">*</span></label>
                    <input type="text" id="position" name="position" class="field" required list="jabatanList"
                           placeholder="Ketua Umum" value="<?= e($row['position'] ?? '') ?>">
                    <datalist id="jabatanList">
                        <option value="Ketua Umum"><option value="Wakil Ketua Umum">
                        <option value="Sekretaris Umum"><option value="Bendahara Umum">
                        <option value="Ketua Bidang"><option value="Anggota">
                    </datalist>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="group_name">Kelompok / Bidang</label>
                    <input type="text" id="group_name" name="group_name" class="field" list="kelompokList"
                           placeholder="Pimpinan" value="<?= e($row['group_name'] ?? 'Pimpinan') ?>">
                    <datalist id="kelompokList">
                        <option value="Pimpinan"><option value="Kesekretariatan">
                        <option value="Keuangan"><option value="Bidang Akademik">
                        <option value="Bidang Minat & Bakat"><option value="Bidang Sosial">
                        <option value="Bidang Humas"><option value="Bidang Pengabdian">
                    </datalist>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="sort_order">Urutan Tampil</label>
                    <input type="number" id="sort_order" name="sort_order" class="field"
                           value="<?= e($row['sort_order'] ?? '0') ?>">
                </div>

                <div class="mt-5">
                    <label class="field-label" for="photo">Foto Pengurus</label>
                    <img id="imagePreview"
                         src="<?= e(image_url($row['photo'] ?? '', 400, 400, $row['name'] ?? 'Foto')) ?>"
                         alt="Pratinjau foto" class="h-44 w-full rounded-xl border border-slate-200 object-cover">
                    <input type="file" name="photo" id="photo" accept="image/*" data-preview="#imagePreview"
                           class="field mt-3 !p-2.5 !text-xs">
                    <p class="mt-1.5 text-xs text-slate-400">Kosongkan jika tidak diganti. Tanpa foto, sistem menampilkan inisial nama.</p>
                </div>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                    </button>
                    <a href="<?= url('admin/members.php') ?>" class="btn-light">Batal</a>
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
    $row = fetchOne('SELECT id, photo, org_id FROM members WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['photo']);
        q('DELETE FROM members WHERE id = ?', [$id]);
        flash('success', 'Pengurus berhasil dihapus.');
        redirect('admin/members.php?org_id=' . (int) $row['org_id']);
    }
    flash('error', 'Pengurus tidak ditemukan.');
    redirect('admin/members.php');
}

$orgFilter = (int) ($_GET['org_id'] ?? 0);
$cari      = trim((string) ($_GET['q'] ?? ''));
$pageNum   = max(1, (int) ($_GET['page'] ?? 1));

$where  = ['1=1'];
$params = [];
if ($orgFilter > 0) {
    $where[]  = 'm.org_id = ?';
    $params[] = $orgFilter;
}
if ($cari !== '') {
    $where[] = '(m.name LIKE ? OR m.position LIKE ? OR m.major LIKE ? OR m.nim LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM members m WHERE {$whereSql}", $params);
$pg    = paginate($total, 15, $pageNum);

$members = fetchAll(
    "SELECT m.*, o.name AS org_name, o.type AS org_type
       FROM members m
       JOIN organizations o ON o.id = m.org_id
      WHERE {$whereSql}
      ORDER BY FIELD(o.type, 'bem', 'hm', 'ukm'), o.sort_order ASC,
               m.group_name ASC, m.sort_order ASC, m.id ASC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

$orgAktif = $orgFilter > 0 ? fetchOne('SELECT * FROM organizations WHERE id = ?', [$orgFilter]) : null;

include __DIR__ . '/includes/header.php';
?>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <form method="get" class="flex flex-wrap items-center gap-2">
            <select name="org_id" class="field !w-auto !max-w-64 !py-2.5 !text-xs" onchange="this.form.submit()">
                <option value="0">Semua organisasi</option>
                <?php foreach ($orgList as $org): ?>
                    <option value="<?= (int) $org['id'] ?>" <?= $orgFilter === (int) $org['id'] ? 'selected' : '' ?>>
                        <?= e($org['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="search" name="q" value="<?= e($cari) ?>" class="field !w-44 !py-2.5 !text-xs" placeholder="Cari nama/jabatan...">
            <button type="submit" class="btn btn-primary !px-4 !py-2.5 !text-xs">Cari</button>
            <?php if ($cari !== '' || $orgFilter > 0): ?>
                <a href="?" class="btn btn-xs border border-slate-200 bg-white text-slate-500">Reset</a>
            <?php endif; ?>
        </form>

        <div class="ml-auto flex items-center gap-3">
            <?php if ($orgAktif): ?>
                <a href="<?= url('admin/organizations.php?action=edit&id=' . (int) $orgAktif['id']) ?>"
                   class="btn btn-xs border border-slate-200 bg-white text-slate-500 hover:border-brand-300 hover:text-brand-700">
                    Ubah Organisasi
                </a>
            <?php endif; ?>
            <span class="text-xs font-semibold text-slate-500">
                Total <b class="text-slate-800"><?= (int) $pg['total'] ?></b> pengurus
            </span>
        </div>
    </div>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="bulk-delete">

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-check-all="#wrapTabel" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua">
                        </th>
                        <th class="w-20 px-3 py-3">Foto</th>
                        <th class="px-3 py-3">Nama &amp; Jabatan</th>
                        <th class="w-56 px-3 py-3">Organisasi</th>
                        <th class="w-44 px-3 py-3">Kelompok</th>
                        <th class="w-28 px-3 py-3 text-right">Urutan</th>
                        <th class="w-32 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="wrapTabel" class="divide-y divide-slate-100">
                    <?php if ($members): ?>
                        <?php foreach ($members as $m): ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <input type="checkbox" data-check-item value="<?= (int) $m['id'] ?>"
                                           class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                           aria-label="Pilih <?= e($m['name']) ?>">
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block h-12 w-12 overflow-hidden rounded-xl bg-slate-100">
                                        <?= avatar_html($m['name'], $m['photo'] ?? '', 160, 160, 'h-12 w-12') ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <a href="<?= url('admin/members.php?action=edit&id=' . (int) $m['id']) ?>"
                                       class="block max-w-sm truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                        <?= e($m['name']) ?>
                                    </a>
                                    <span class="mt-0.5 block max-w-sm truncate text-xs font-bold uppercase tracking-wider text-brand-600">
                                        <?= e($m['position']) ?>
                                    </span>
                                    <?php if (!empty($m['major'])): ?>
                                        <span class="mt-0.5 block max-w-sm truncate text-[11px] text-slate-400"><?= e($m['major']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="badge <?= $m['org_type'] === 'bem' ? 'bg-brand-100 text-brand-700' : ($m['org_type'] === 'hm' ? 'bg-indigo-100 text-indigo-700' : 'bg-gold-100 text-gold-700') ?>">
                                        <?= e($m['org_name']) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block truncate text-xs font-semibold text-slate-600"><?= e($m['group_name'] ?? '-') ?></span>
                                </td>
                                <td class="px-3 py-3.5 text-right text-xs font-bold text-slate-500">
                                    <?= (int) $m['sort_order'] ?>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="<?= url('admin/members.php?action=edit&id=' . (int) $m['id']) ?>" title="Ubah"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <a href="<?= url('admin/members.php?action=delete&id=' . (int) $m['id']) ?>"
                                           data-confirm="Hapus pengurus &quot;<?= e($m['name']) ?>&quot;?" data-confirm-title="Hapus Pengurus"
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
                                <p class="mt-4 text-sm font-bold text-slate-700">Pengurus tidak ditemukan</p>
                                <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau tambahkan pengurus baru.</p>
                                <a href="<?= url('admin/members.php?action=create') ?>" class="btn btn-primary mt-5 !px-4 !py-2.5 !text-xs">Tambah Pengurus</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 pengurus dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua pengurus terpilih?" data-confirm-title="Hapus Massal"
                    class="btn btn-xs bg-rose-500 text-white hover:bg-rose-600">Hapus Terpilih</button>
        </div>
    </form>
</div>

<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <p class="text-xs font-semibold text-slate-500">
        Halaman <?= (int) $pg['page'] ?> dari <?= (int) $pg['pages'] ?>
    </p>
    <?= page_links($pg) ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
