<?php
/**
 * =============================================================
 *  ADMIN - VIDEO (CRUD)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Video';
$active    = 'videos';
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
            flash('warning', 'Tidak ada video yang dipilih.');
            redirect('admin/videos.php');
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        foreach (fetchAll("SELECT id, thumbnail FROM videos WHERE id IN ({$ph})", $ids) as $row) {
            delete_upload($row['thumbnail']);
        }
        q("DELETE FROM videos WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' video berhasil dihapus.');
        redirect('admin/videos.php');
    }

    if ($do === 'toggle-status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] === 'published' ? 'published' : 'draft';
        q('UPDATE videos SET status = ? WHERE id = ?', [$status, $id]);
        flash('success', 'Status video diperbarui.');
        redirect('admin/videos.php');
    }

    if ($do === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $row = fetchOne('SELECT id, thumbnail FROM videos WHERE id = ?', [$id]);
        if ($row) {
            delete_upload($row['thumbnail']);
            q('DELETE FROM videos WHERE id = ?', [$id]);
            flash('success', 'Video berhasil dihapus.');
        } else {
            flash('error', 'Video tidak ditemukan.');
        }
        redirect('admin/videos.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $url         = trim((string) ($_POST['url'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? 'Kampus')) ?: 'Kampus';
        $duration    = trim((string) ($_POST['duration'] ?? ''));
        $status      = $_POST['status'] === 'draft' ? 'draft' : 'published';
        $publishedAt = str_replace('T', ' ', trim((string) ($_POST['published_at'] ?? '')));

        if ($title === '') {
            flash('error', 'Judul video wajib diisi.');
            redirect('admin/videos.php?action=create');
        }
        if ($url !== '' && !video_embed($url)) {
            flash('error', 'URL video tidak dikenali. Gunakan tautan YouTube, Facebook, atau Vimeo.');
            redirect('admin/videos.php?action=create');
        }
        if ($publishedAt === '') {
            $publishedAt = now();
        } else {
            $publishedAt = date('Y-m-d H:i:s', strtotime($publishedAt) ?: time());
        }

        $slug = unique_slug('videos', $slugInput !== '' ? slugify($slugInput) : slugify($title), $do === 'update' ? $id : null);

        $thumbName = '';
        if (!empty($_FILES['thumbnail'])) {
            $up = upload_image($_FILES['thumbnail'], 'video');
            if (!$up['ok']) {
                flash('error', $up['error']);
                redirect($do === 'update' ? 'admin/videos.php?action=edit&id=' . $id : 'admin/videos.php?action=create');
            }
            $thumbName = $up['name'];
        }
        $existing = $do === 'update' ? fetchOne('SELECT thumbnail FROM videos WHERE id = ?', [$id]) : null;
        if ($thumbName === '' && $existing !== null) {
            $thumbName = $existing['thumbnail'];
        } elseif ($thumbName !== '' && $existing !== null) {
            delete_upload($existing['thumbnail']);
        }

        if ($do === 'create') {
            q('INSERT INTO videos (title, slug, description, url, thumbnail, category, duration, status, published_at)
               VALUES (?,?,?,?,?,?,?,?,?)',
              [$title, $slug, $description, $url, $thumbName, $category, $duration, $status, $publishedAt]);
            flash('success', 'Video berhasil ditambahkan.');
            redirect('admin/videos.php');
        }

        q('UPDATE videos SET title=?, slug=?, description=?, url=?, thumbnail=?, category=?, duration=?, status=?, published_at=? WHERE id=?',
          [$title, $slug, $description, $url, $thumbName, $category, $duration, $status, $publishedAt, $id]);
        flash('success', 'Video berhasil diperbarui.');
        redirect('admin/videos.php?action=edit&id=' . $id);
    }

    redirect('admin/videos.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM videos WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Video tidak ditemukan.');
            redirect('admin/videos.php');
        }
        $pageTitle = 'Ubah Video';
    } else {
        $pageTitle = 'Tambah Video';
    }

    $preview = $row ? (video_embed($row['url'] ?? '') ?? '') : '';

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="<?= url('admin/videos.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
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
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Detail Video</h2>

                <div class="mt-5">
                    <label class="field-label" for="title">Judul Video <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" class="field !text-base !font-bold" required
                           data-slug-source="#slug" placeholder="Contoh: Wisuda POLGRI Banten 2026"
                           value="<?= e($row['title'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="slug">Slug (URL)</label>
                    <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                           placeholder="otomatis-dari-judul" value="<?= e($row['slug'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="url">Tautan Video</label>
                    <input type="url" id="url" name="url" class="field"
                           placeholder="https://www.youtube.com/watch?v=XXXXXXXXXXX"
                           value="<?= e($row['url'] ?? '') ?>">
                    <p class="mt-1.5 text-xs text-slate-400">
                        Didukung: <b>YouTube</b>, <b>Facebook</b>, dan <b>Vimeo</b>. Thumbnail otomatis diambil dari YouTube.
                    </p>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="4" class="field"
                              placeholder="Deskripsi singkat tentang video..."><?= e($row['description'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Pratinjau embed -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Pratinjau</h2>
                <div class="mt-4 overflow-hidden rounded-xl bg-slate-900">
                    <div id="previewBox" class="relative aspect-video w-full">
                        <?php if ($preview !== ''): ?>
                            <iframe id="previewFrame" src="<?= e($preview) ?>" title="Pratinjau video"
                                    class="absolute inset-0 h-full w-full" allowfullscreen
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                        <?php else: ?>
                            <div id="previewEmpty" class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-white/50">
                                <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                <p class="text-xs font-bold uppercase tracking-wider">Masukkan tautan untuk pratinjau</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6 xl:col-span-4">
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
                    <label class="field-label" for="published_at">Tanggal Terbit</label>
                    <input type="datetime-local" id="published_at" name="published_at" class="field"
                           value="<?= e(!empty($row['published_at']) ? date('Y-m-d\TH:i', strtotime($row['published_at'])) : date('Y-m-d\TH:i')) ?>">
                </div>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                    </button>
                    <a href="<?= url('admin/videos.php') ?>" class="btn-light">Batal</a>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Klasifikasi</h2>

                <div class="mt-5">
                    <label class="field-label" for="category">Kategori</label>
                    <input type="text" id="category" name="category" class="field" list="kategoriList"
                           value="<?= e($row['category'] ?? 'Kampus') ?>">
                    <datalist id="kategoriList">
                        <option value="Kampus"><option value="Wisuda"><option value="Kegiatan">
                        <option value="Panduan"><option value="Promosi"><option value="Himpunan"><option value="UKM">
                    </datalist>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="duration">Durasi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input type="text" id="duration" name="duration" class="field" placeholder="05:32"
                           value="<?= e($row['duration'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="thumbnail">Thumbnail Kustom</label>
                    <img id="imagePreview"
                         src="<?= e($row && !empty($row['thumbnail']) ? image_url($row['thumbnail'], 480, 270, $row['title']) : placeholder(480, 270, 'Thumbnail', 2)) ?>"
                         alt="Pratinjau thumbnail" class="h-32 w-full rounded-xl border border-slate-200 object-cover">
                    <input type="file" name="thumbnail" id="thumbnail" accept="image/*" data-preview="#imagePreview"
                           class="field mt-3 !p-2.5 !text-xs">
                    <p class="mt-1.5 text-xs text-slate-400">Kosongkan untuk memakai gambar otomatis dari YouTube.</p>
                </div>
            </div>
        </div>
    </form>

    <script>
    (function () {
      var input = document.getElementById('url');
      var box   = document.getElementById('previewBox');
      if (!input || !box) return;
      input.addEventListener('input', function () {
        var v = input.value.trim();
        if (!v) return;
        // deteksi ID YouTube
        var m = v.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})/);
        var src = m ? 'https://www.youtube-nocookie.com/embed/' + m[1] + '?rel=0' : '';
        if (!src) return;
        box.innerHTML = '<iframe src="' + src + '" title="Pratinjau video" class="absolute inset-0 h-full w-full" allowfullscreen allow="autoplay; encrypted-media"></iframe>';
      });
    })();
    </script>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ============================================================
 *  HAPUS GET + DAFTAR
 * ============================================================ */
if ($action === 'delete') {
    $id  = (int) ($_GET['id'] ?? 0);
    $row = fetchOne('SELECT id, thumbnail FROM videos WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['thumbnail']);
        q('DELETE FROM videos WHERE id = ?', [$id]);
        flash('success', 'Video berhasil dihapus.');
    } else {
        flash('error', 'Video tidak ditemukan.');
    }
    redirect('admin/videos.php');
}

$statusFilter = (string) ($_GET['status'] ?? '');
$cari         = trim((string) ($_GET['q'] ?? ''));
$katFilter    = trim((string) ($_GET['kategori'] ?? ''));
$pageNum      = max(1, (int) ($_GET['page'] ?? 1));

$where  = ['1=1'];
$params = [];
if (in_array($statusFilter, ['draft', 'published'], true)) {
    $where[]  = 'status = ?';
    $params[] = $statusFilter;
}
if ($katFilter !== '') {
    $where[]  = 'category = ?';
    $params[] = $katFilter;
}
if ($cari !== '') {
    $where[] = '(title LIKE ? OR description LIKE ? OR category LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM videos WHERE {$whereSql}", $params);
$pg    = paginate($total, 10, $pageNum);

$videos = fetchAll(
    "SELECT * FROM videos WHERE {$whereSql}
      ORDER BY created_at DESC, id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

$kategoriList = fetchAll(
    "SELECT DISTINCT category FROM videos WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC"
);

include __DIR__ . '/includes/header.php';
?>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <form method="get" class="flex flex-wrap items-center gap-2">
            <select name="status" class="field !w-auto !py-2.5 !text-xs" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Terbit</option>
                <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draf</option>
            </select>
            <select name="kategori" class="field !w-auto !py-2.5 !text-xs" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= e($k['category']) ?>" <?= $katFilter === $k['category'] ? 'selected' : '' ?>>
                        <?= e($k['category']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="search" name="q" value="<?= e($cari) ?>" class="field !w-44 !py-2.5 !text-xs" placeholder="Cari video...">
            <button type="submit" class="btn btn-primary !px-4 !py-2.5 !text-xs">Cari</button>
            <?php if ($cari !== '' || $statusFilter !== '' || $katFilter !== ''): ?>
                <a href="?" class="btn btn-xs border border-slate-200 bg-white text-slate-500">Reset</a>
            <?php endif; ?>
        </form>

        <div class="ml-auto">
            <span class="text-xs font-semibold text-slate-500">
                Total <b class="text-slate-800"><?= (int) $pg['total'] ?></b> video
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
                        <th class="w-32 px-3 py-3">Thumbnail</th>
                        <th class="px-3 py-3">Judul</th>
                        <th class="w-28 px-3 py-3">Kategori</th>
                        <th class="w-24 px-3 py-3">Status</th>
                        <th class="w-20 px-3 py-3 text-right">Views</th>
                        <th class="w-32 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="wrapTabel" class="divide-y divide-slate-100">
                    <?php if ($videos): ?>
                        <?php foreach ($videos as $v): ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <input type="checkbox" data-check-item value="<?= (int) $v['id'] ?>"
                                           class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                           aria-label="Pilih <?= e($v['title']) ?>">
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="relative block h-14 w-24 overflow-hidden rounded-lg bg-slate-900">
                                        <img src="<?= e(video_thumbnail($v)) ?>" alt="" loading="lazy" class="h-full w-full object-cover">
                                        <span class="absolute inset-0 flex items-center justify-center bg-night/40">
                                            <svg class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <a href="<?= url('admin/videos.php?action=edit&id=' . (int) $v['id']) ?>"
                                       class="block max-w-sm truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                        <?= e($v['title']) ?>
                                    </a>
                                    <span class="mt-0.5 block max-w-sm truncate text-xs text-slate-400"><?= e($v['url'] !== null && $v['url'] !== '' ? $v['url'] : 'URL belum diisi') ?></span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="badge bg-indigo-100 text-indigo-700"><?= e($v['category'] ?? 'Kampus') ?></span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <form method="post" data-inline-toggle class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="toggle-status">
                                        <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                        <select name="status" aria-label="Status video"
                                                class="rounded-full border-0 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wider ring-1 ring-inset focus:ring-2
                                                       <?= $v['status'] === 'published' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' ?>">
                                            <option value="published" <?= $v['status'] === 'published' ? 'selected' : '' ?>>Terbit</option>
                                            <option value="draft" <?= $v['status'] === 'draft' ? 'selected' : '' ?>>Draf</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-3 py-3.5 text-right text-xs font-bold text-slate-500"><?= short_number((int) $v['views']) ?></td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <?php if ($v['url']): ?>
                                            <button type="button" data-video="<?= e(video_embed($v['url']) ?? '') ?>" data-video-title="<?= e($v['title']) ?>"
                                                    title="Putar"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= url('admin/videos.php?action=edit&id=' . (int) $v['id']) ?>" title="Ubah"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <a href="<?= url('admin/videos.php?action=delete&id=' . (int) $v['id']) ?>"
                                           data-confirm="Hapus &quot;<?= e($v['title']) ?>&quot;?" data-confirm-title="Hapus Video"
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
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </span>
                                <p class="mt-4 text-sm font-bold text-slate-700">Video tidak ditemukan</p>
                                <a href="<?= url('admin/videos.php?action=create') ?>" class="btn btn-primary mt-5 !px-4 !py-2.5 !text-xs">Tambah Video</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 data dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua video terpilih?" data-confirm-title="Hapus Massal"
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
