<?php
/**
 * =============================================================
 *  ADMIN - KATEGORI (CRUD)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Kategori';
$active    = 'categories';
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
            flash('warning', 'Tidak ada kategori yang dipilih.');
            redirect('admin/categories.php');
        }
        $ph        = implode(',', array_fill(0, count($ids), '?'));
        $terpakai  = (int) fetchVal("SELECT COUNT(*) FROM posts WHERE category_id IN ({$ph})", $ids);
        if ($terpakai > 0) {
            flash('error', 'Tidak dapat menghapus: ada ' . $terpakai . ' konten yang masih memakai kategori tersebut.');
            redirect('admin/categories.php');
        }
        q("DELETE FROM categories WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' kategori berhasil dihapus.');
        redirect('admin/categories.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $name        = trim((string) ($_POST['name'] ?? ''));
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $type        = $_POST['type'] === 'artikel' ? 'artikel' : 'berita';
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '') {
            flash('error', 'Nama kategori wajib diisi.');
            redirect('admin/categories.php?action=create');
        }

        $slug = unique_slug('categories', $slugInput !== '' ? slugify($slugInput) : slugify($name), $do === 'update' ? $id : null);

        if ($do === 'create') {
            q('INSERT INTO categories (name, slug, type, description) VALUES (?,?,?,?)',
              [$name, $slug, $type, $description]);
            flash('success', 'Kategori berhasil ditambahkan.');
            redirect('admin/categories.php');
        }

        q('UPDATE categories SET name=?, slug=?, type=?, description=? WHERE id=?',
          [$name, $slug, $type, $description, $id]);
        flash('success', 'Kategori berhasil diperbarui.');
        redirect('admin/categories.php');
    }

    redirect('admin/categories.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM categories WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Kategori tidak ditemukan.');
            redirect('admin/categories.php');
        }
        $pageTitle = 'Ubah Kategori';
    } else {
        $pageTitle = 'Tambah Kategori';
    }

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6">
        <a href="<?= url('admin/categories.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    <form method="post" data-validate class="max-w-2xl">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>

        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
            <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Detail Kategori</h2>

            <div class="mt-5">
                <label class="field-label" for="name">Nama Kategori <span class="text-rose-500">*</span></label>
                <input type="text" id="name" name="name" class="field !text-base !font-bold" required
                       data-slug-source="#slug" placeholder="Contoh: Pengumuman"
                       value="<?= e($row['name'] ?? '') ?>">
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="slug">Slug</label>
                    <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                           placeholder="otomatis-dari-nama" value="<?= e($row['slug'] ?? '') ?>">
                </div>
                <div>
                    <label class="field-label" for="type">Untuk Jenis Konten</label>
                    <select id="type" name="type" class="field">
                        <option value="berita" <?= (($row['type'] ?? ($_GET['type'] ?? 'berita')) === 'berita') ? 'selected' : '' ?>>Berita</option>
                        <option value="artikel" <?= (($row['type'] ?? ($_GET['type'] ?? '')) === 'artikel') ? 'selected' : '' ?>>Artikel</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="field-label" for="description">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" class="field"
                          placeholder="Keterangan singkat tentang kategori ini..."><?= e($row['description'] ?? '') ?></textarea>
            </div>

            <div class="mt-5 flex gap-2">
                <button type="submit" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                </button>
                <a href="<?= url('admin/categories.php') ?>" class="btn-light">Batal</a>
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
    if ((int) fetchVal('SELECT COUNT(*) FROM posts WHERE category_id = ?', [$id]) > 0) {
        flash('error', 'Tidak dapat menghapus: masih ada konten yang memakai kategori ini.');
        redirect('admin/categories.php');
    }
    q('DELETE FROM categories WHERE id = ?', [$id]);
    flash('success', 'Kategori berhasil dihapus.');
    redirect('admin/categories.php');
}

$kategori = fetchAll(
    'SELECT c.*, (SELECT COUNT(*) FROM posts WHERE category_id = c.id) AS post_count
       FROM categories c
      ORDER BY c.type ASC, c.name ASC'
);

include __DIR__ . '/includes/header.php';
?>

<div class="grid gap-6 lg:grid-cols-2">
    <?php foreach (['berita' => 'Kategori Berita', 'artikel' => 'Kategori Artikel'] as $type => $judul): ?>
        <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400"><?= e($judul) ?></h2>
                <a href="<?= url('admin/categories.php?action=create&type=' . $type) ?>"
                   class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                    + Tambah
                </a>
            </div>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="bulk-delete">

                <div class="divide-y divide-slate-100">
                    <?php
                    $rows = array_filter($kategori, static fn ($k) => $k['type'] === $type);
                    foreach ($rows as $k): ?>
                        <div class="group flex items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50/70">
                            <input type="checkbox" data-check-item value="<?= (int) $k['id'] ?>"
                                   class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                   aria-label="Pilih <?= e($k['name']) ?>">

                            <span class="min-w-0 flex-1">
                                <a href="<?= url('admin/categories.php?action=edit&id=' . (int) $k['id']) ?>"
                                   class="block truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                    <?= e($k['name']) ?>
                                </a>
                                <span class="mt-0.5 block truncate text-xs text-slate-400">/<?= e($k['slug']) ?></span>
                            </span>

                            <span class="badge bg-slate-100 text-slate-600"><?= (int) $k['post_count'] ?> konten</span>

                            <a href="<?= url('admin/categories.php?action=edit&id=' . (int) $k['id']) ?>" title="Ubah"
                               class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            <a href="<?= url('admin/categories.php?action=delete&id=' . (int) $k['id']) ?>"
                               data-confirm="Hapus kategori &quot;<?= e($k['name']) ?>&quot;?" data-confirm-title="Hapus Kategori"
                               title="Hapus"
                               class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </a>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <p class="px-5 py-10 text-center text-sm text-slate-500">Belum ada kategori <?= e(mb_strtolower($judul)) ?>.</p>
                    <?php endif; ?>
                </div>

                <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
                    <span class="text-sm font-bold"><span data-bulk-count>0 kategori dipilih</span></span>
                    <button type="submit" data-confirm="Hapus kategori terpilih?" data-confirm-title="Hapus Massal"
                            class="btn btn-xs bg-rose-500 text-white hover:bg-rose-600">Hapus Terpilih</button>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
</div>

<p class="mt-5 text-xs font-semibold text-slate-400">
    Kategori tidak dapat dihapus selama masih digunakan oleh konten. Ubah kategori konten terlebih dahulu.
</p>

<?php include __DIR__ . '/includes/footer.php'; ?>
