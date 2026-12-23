<?php
/**
 * =============================================================
 *  ADMIN - PROGRAM STUDI (CRUD)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Program Studi';
$active    = 'prodi';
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
            flash('warning', 'Tidak ada program studi yang dipilih.');
            redirect('admin/prodi.php');
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $terpakai = (int) fetchVal("SELECT COUNT(*) FROM organizations WHERE prodi_id IN ({$ph})", $ids);
        if ($terpakai > 0) {
            flash('error', 'Tidak dapat menghapus: ada ' . $terpakai . ' organisasi/himpunan yang masih terkait. Lepaskan dulu relasinya.');
            redirect('admin/prodi.php');
        }
        $posts = (int) fetchVal("SELECT COUNT(*) FROM posts WHERE prodi_id IN ({$ph})", $ids);
        if ($posts > 0) {
            flash('error', 'Tidak dapat menghapus: ada ' . $posts . ' konten yang masih terkait program studi ini.');
            redirect('admin/prodi.php');
        }
        q("DELETE FROM prodi WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' program studi berhasil dihapus.');
        redirect('admin/prodi.php');
    }

    if ($do === 'toggle-status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] === '1' ? 1 : 0;
        q('UPDATE prodi SET status = ? WHERE id = ?', [$status, $id]);
        flash('success', 'Status program studi diperbarui.');
        redirect('admin/prodi.php');
    }

    if ($do === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ((int) fetchVal('SELECT COUNT(*) FROM organizations WHERE prodi_id = ?', [$id]) > 0) {
            flash('error', 'Tidak dapat menghapus: himpunan masih terkait program studi ini.');
            redirect('admin/prodi.php');
        }
        if ((int) fetchVal('SELECT COUNT(*) FROM posts WHERE prodi_id = ?', [$id]) > 0) {
            flash('error', 'Tidak dapat menghapus: masih ada konten terkait program studi ini.');
            redirect('admin/prodi.php');
        }
        q('DELETE FROM prodi WHERE id = ?', [$id]);
        flash('success', 'Program studi berhasil dihapus.');
        redirect('admin/prodi.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $code        = trim((string) ($_POST['code'] ?? ''));
        $name        = trim((string) ($_POST['name'] ?? ''));
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $level       = $_POST['level'] === 'S1' ? 'S1' : 'D3';
        $description = trim((string) ($_POST['description'] ?? ''));
        $icon        = trim((string) ($_POST['icon'] ?? ''));
        $color       = trim((string) ($_POST['color'] ?? '#1e3a8a'));
        $sortOrder   = (int) ($_POST['sort_order'] ?? 0);
        $status      = !empty($_POST['status']) ? 1 : 0;

        if ($name === '') {
            flash('error', 'Nama program studi wajib diisi.');
            redirect('admin/prodi.php?action=create');
        }
        if ($code === '') {
            flash('error', 'Kode program studi wajib diisi.');
            redirect('admin/prodi.php?action=create');
        }
        if (!preg_match('/^#[0-9a-fA-F]{3,8}$/', $color)) {
            $color = '#1e3a8a';
        }

        $slug = unique_slug('prodi', $slugInput !== '' ? slugify($slugInput) : slugify($name), $do === 'update' ? $id : null);

        if ($do === 'create') {
            q('INSERT INTO prodi (code, name, slug, level, description, icon, color, sort_order, status)
               VALUES (?,?,?,?,?,?,?,?,?)',
              [$code, $name, $slug, $level, $description, $icon, $color, $sortOrder, $status]);
            flash('success', 'Program studi berhasil ditambahkan.');
            redirect('admin/prodi.php');
        }

        q('UPDATE prodi SET code=?, name=?, slug=?, level=?, description=?, icon=?, color=?, sort_order=?, status=? WHERE id=?',
          [$code, $name, $slug, $level, $description, $icon, $color, $sortOrder, $status, $id]);
        flash('success', 'Program studi berhasil diperbarui.');
        redirect('admin/prodi.php');
    }

    redirect('admin/prodi.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM prodi WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Program studi tidak ditemukan.');
            redirect('admin/prodi.php');
        }
        $pageTitle = 'Ubah Program Studi';
    } else {
        $pageTitle = 'Tambah Program Studi';
    }

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6">
        <a href="<?= url('admin/prodi.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    <form method="post" data-validate class="grid gap-6 xl:grid-cols-12">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>

        <div class="space-y-6 xl:col-span-8">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Identitas Program Studi</h2>

                <div class="mt-5">
                    <label class="field-label" for="name">Nama Program Studi <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" class="field !text-base !font-bold" required
                           data-slug-source="#slug"
                           placeholder="Contoh: S1 Terapan Bisnis Digital"
                           value="<?= e($row['name'] ?? '') ?>">
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="field-label" for="code">Kode <span class="text-rose-500">*</span></label>
                        <input type="text" id="code" name="code" class="field" required placeholder="BD"
                               value="<?= e($row['code'] ?? '') ?>">
                    </div>
                    <div>
                        <label class="field-label" for="level">Jenjang</label>
                        <select id="level" name="level" class="field">
                            <option value="S1" <?= ($row['level'] ?? 'D3') === 'S1' ? 'selected' : '' ?>>S1 (Terapan)</option>
                            <option value="D3" <?= ($row['level'] ?? 'D3') === 'D3' ? 'selected' : '' ?>>D3 (Diploma)</option>
                        </select>
                    </div>
                    <div>
                        <label class="field-label" for="slug">Slug</label>
                        <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                               placeholder="otomatis-dari-nama" value="<?= e($row['slug'] ?? '') ?>">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="5" class="field"
                              placeholder="Jelaskan kompetensi utama lulusan program studi..."><?= e($row['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-4">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Tampilan</h2>

                <div class="mt-5">
                    <label class="field-label" for="color">Warna Ikon</label>
                    <div class="flex gap-3">
                        <input type="color" id="color" name="color" value="<?= e($row['color'] ?? '#1e3a8a') ?>"
                               class="h-11 w-20 cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                        <input type="text" value="<?= e($row['color'] ?? '#1e3a8a') ?>" readonly
                               class="field !w-32 font-mono !text-xs text-slate-500">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="sort_order">Urutan Tampil</label>
                    <input type="number" id="sort_order" name="sort_order" class="field"
                           value="<?= e($row['sort_order'] ?? '0') ?>">
                </div>

                <label class="mt-5 flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 transition hover:border-brand-300">
                    <input type="checkbox" name="status" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           <?= ($row['status'] ?? 1) ? 'checked' : '' ?>>
                    <span>
                        <span class="block text-sm font-bold text-slate-700">Tampilkan di situs</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Muncul di halaman Tentang &amp; pilihan prodi.</span>
                    </span>
                </label>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                    </button>
                    <a href="<?= url('admin/prodi.php') ?>" class="btn-light">Batal</a>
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
    $id = (int) ($_GET['id'] ?? 0);
    if ((int) fetchVal('SELECT COUNT(*) FROM organizations WHERE prodi_id = ?', [$id]) > 0) {
        flash('error', 'Tidak dapat menghapus: himpunan masih terkait program studi ini.');
        redirect('admin/prodi.php');
    }
    if ((int) fetchVal('SELECT COUNT(*) FROM posts WHERE prodi_id = ?', [$id]) > 0) {
        flash('error', 'Tidak dapat menghapus: masih ada konten terkait program studi ini.');
        redirect('admin/prodi.php');
    }
    q('DELETE FROM prodi WHERE id = ?', [$id]);
    flash('success', 'Program studi berhasil dihapus.');
    redirect('admin/prodi.php');
}

$prodiList = fetchAll(
    "SELECT p.*,
            (SELECT COUNT(*) FROM organizations WHERE prodi_id = p.id) AS org_count,
            (SELECT COUNT(*) FROM posts WHERE prodi_id = p.id) AS post_count
       FROM prodi p
      ORDER BY FIELD(p.level, 'S1', 'D3'), p.sort_order ASC, p.id ASC"
);

include __DIR__ . '/includes/header.php';
?>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Daftar Program Studi</h2>
            <p class="mt-0.5 text-xs font-semibold text-slate-400">Nama prodi mengikuti referensi resmi polgri.ac.id</p>
        </div>
        <span class="ml-auto text-xs font-semibold text-slate-500">
            Total <b class="text-slate-800"><?= count($prodiList) ?></b> program studi
        </span>
    </div>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="bulk-delete">

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-check-all="#wrapTabel" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua">
                        </th>
                        <th class="w-20 px-3 py-3">Kode</th>
                        <th class="px-3 py-3">Nama Program Studi</th>
                        <th class="w-24 px-3 py-3">Jenjang</th>
                        <th class="w-24 px-3 py-3 text-center">Himpunan</th>
                        <th class="w-24 px-3 py-3 text-center">Konten</th>
                        <th class="w-24 px-3 py-3">Status</th>
                        <th class="w-28 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="wrapTabel" class="divide-y divide-slate-100">
                    <?php foreach ($prodiList as $p): ?>
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <input type="checkbox" data-check-item value="<?= (int) $p['id'] ?>"
                                       class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                       aria-label="Pilih <?= e($p['name']) ?>">
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="badge bg-slate-100 font-mono text-slate-600"><?= e($p['code']) ?></span>
                            </td>
                            <td class="px-3 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white shadow-sm"
                                          style="background: linear-gradient(135deg, <?= e($p['color']) ?>, #141c52)">
                                        <svg class="h-4.5 w-4.5 h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21.5a12 12 0 01-6.16-10.92L12 14z"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <a href="<?= url('admin/prodi.php?action=edit&id=' . (int) $p['id']) ?>"
                                           class="block max-w-sm truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                            <?= e($p['name']) ?>
                                        </a>
                                        <span class="mt-0.5 block max-w-sm truncate text-xs text-slate-400"><?= e(excerpt($p['description'] ?? '', 70)) ?></span>
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="badge <?= $p['level'] === 'S1' ? 'bg-gold-100 text-gold-700' : 'bg-brand-100 text-brand-700' ?>"><?= e($p['level']) ?></span>
                            </td>
                            <td class="px-3 py-3.5 text-center text-xs font-bold text-slate-600"><?= (int) $p['org_count'] ?></td>
                            <td class="px-3 py-3.5 text-center text-xs font-bold text-slate-600"><?= (int) $p['post_count'] ?></td>
                            <td class="px-3 py-3.5">
                                <form method="post" data-inline-toggle class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="do" value="toggle-status">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <select name="status" aria-label="Status prodi"
                                            class="rounded-full border-0 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wider ring-1 ring-inset focus:ring-2
                                                   <?= $p['status'] ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' ?>">
                                        <option value="1" <?= $p['status'] ? 'selected' : '' ?>>Aktif</option>
                                        <option value="0" <?= !$p['status'] ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="<?= url('admin/prodi.php?action=edit&id=' . (int) $p['id']) ?>" title="Ubah"
                                       class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <a href="<?= url('admin/prodi.php?action=delete&id=' . (int) $p['id']) ?>"
                                       data-confirm="Hapus &quot;<?= e($p['name']) ?>&quot;?" data-confirm-title="Hapus Program Studi"
                                       title="Hapus"
                                       class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 prodi dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua program studi terpilih?" data-confirm-title="Hapus Massal"
                    class="btn btn-xs bg-rose-500 text-white hover:bg-rose-600">Hapus Terpilih</button>
        </div>
    </form>
</div>

<p class="mt-5 text-xs font-semibold text-slate-400">
    Program studi tidak dapat dihapus jika masih terhubung dengan himpunan mahasiswa maupun konten.
</p>

<?php include __DIR__ . '/includes/footer.php'; ?>
