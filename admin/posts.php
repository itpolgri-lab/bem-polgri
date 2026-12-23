<?php
/**
 * =============================================================
 *  ADMIN - BERITA & ARTIKEL (CRUD)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user       = require_login();
$pageTitle  = 'Berita & Artikel';
$active     = 'posts';
$action     = $_GET['action'] ?? 'list';

/* ============================================================
 *  AKSI POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');

    /* ---------- BULK HAPUS ---------- */
    if ($do === 'bulk-delete') {
        $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
        $ids = array_values(array_filter($ids));
        if (!$ids) {
            flash('warning', 'Tidak ada konten yang dipilih.');
            redirect('admin/posts.php');
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = fetchAll("SELECT id, image FROM posts WHERE id IN ({$placeholders})", $ids);
        foreach ($rows as $row) {
            delete_upload($row['image']);
        }
        q("DELETE FROM posts WHERE id IN ({$placeholders})", $ids);
        flash('success', count($rows) . ' konten berhasil dihapus.');
        redirect('admin/posts.php');
    }

    /* ---------- TOGGLE STATUS ---------- */
    if ($do === 'toggle-status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] === 'published' ? 'published' : 'draft';
        q('UPDATE posts SET status = ?, updated_at = ? WHERE id = ?', [$status, now(), $id]);
        flash('success', 'Status konten diperbarui menjadi ' . ($status === 'published' ? 'Terbit' : 'Draf') . '.');
        redirect('admin/posts.php?' . http_build_query(array_diff_key($_GET, ['action' => 1])));
    }

    /* ---------- HAPUS ---------- */
    if ($do === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $row = fetchOne('SELECT id, image FROM posts WHERE id = ?', [$id]);
        if ($row) {
            delete_upload($row['image']);
            q('DELETE FROM posts WHERE id = ?', [$id]);
            flash('success', 'Konten berhasil dihapus.');
        } else {
            flash('error', 'Konten tidak ditemukan.');
        }
        redirect('admin/posts.php');
    }

    /* ---------- SIMPAN (CREATE / UPDATE) ---------- */
    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $type        = $_POST['type'] === 'artikel' ? 'artikel' : 'berita';
        $title       = trim((string) ($_POST['title'] ?? ''));
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $prodiId     = (int) ($_POST['prodi_id'] ?? 0);
        $excerpt     = trim((string) ($_POST['excerpt'] ?? ''));
        $content     = clean_html((string) ($_POST['content'] ?? ''));
        $status      = $_POST['status'] === 'draft' ? 'draft' : 'published';
        $featured    = !empty($_POST['is_featured']) ? 1 : 0;
        $publishedAt = str_replace('T', ' ', trim((string) ($_POST['published_at'] ?? '')));

        if ($title === '') {
            flash('error', 'Judul wajib diisi.');
            redirect('admin/posts.php?action=create');
        }
        if ($content === '') {
            flash('error', 'Isi konten wajib diisi.');
            redirect('admin/posts.php?action=create');
        }
        if ($publishedAt === '' || $publishedAt === ' ') {
            $publishedAt = now();
        } else {
            $publishedAt = date('Y-m-d H:i:s', strtotime($publishedAt) ?: time());
        }

        $slug = $slugInput !== '' ? slugify($slugInput) : slugify($title);
        $slug = unique_slug('posts', $slug, $do === 'update' ? $id : null);

        /* Gambar */
        $imageName = '';
        if (!empty($_FILES['image'])) {
            $up = upload_image($_FILES['image'], 'post');
            if (!$up['ok']) {
                flash('error', $up['error']);
                redirect($do === 'update' ? 'admin/posts.php?action=edit&id=' . $id : 'admin/posts.php?action=create');
            }
            $imageName = $up['name'];
        }

        $existing = $do === 'update' ? fetchOne('SELECT image FROM posts WHERE id = ?', [$id]) : null;
        if ($imageName === '' && $existing !== null) {
            $imageName = $existing['image'];
        } elseif ($imageName !== '' && $existing !== null) {
            delete_upload($existing['image']);
        }

        $params = [
            $type,
            $title,
            $slug,
            $excerpt !== '' ? $excerpt : excerpt(strip_tags($content), 200),
            $content,
            $imageName,
            $status,
            $featured,
            $publishedAt,
            $categoryId > 0 ? $categoryId : null,
            $prodiId > 0 ? $prodiId : null,
        ];

        if ($do === 'create') {
            $params[] = $user['id'];
            q('INSERT INTO posts (type, title, slug, excerpt, content, image, status, is_featured,
                                 published_at, category_id, prodi_id, author_id)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', $params);
            flash('success', 'Konten berhasil dibuat.');
            redirect('admin/posts.php');
        }

        $params[] = $id;
        q('UPDATE posts SET type=?, title=?, slug=?, excerpt=?, content=?, image=?, status=?,
                            is_featured=?, published_at=?, category_id=?, prodi_id=?, updated_at=?
             WHERE id=?', array_merge($params, [now()]));
        flash('success', 'Konten berhasil diperbarui.');
        redirect('admin/posts.php?action=edit&id=' . $id);
    }

    redirect('admin/posts.php');
}

/* ============================================================
 *  DATA
 * ============================================================ */
$kategoriList = fetchAll('SELECT * FROM categories ORDER BY type ASC, name ASC');
$prodiList    = fetchAll('SELECT * FROM prodi WHERE status = 1 ORDER BY sort_order ASC');

/* ---------- Form create / edit ---------- */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne(
            'SELECT p.*, c.name AS category_name FROM posts p
              LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [(int) ($_GET['id'] ?? 0)]
        );
        if (!$row) {
            flash('error', 'Konten tidak ditemukan.');
            redirect('admin/posts.php');
        }
        $pageTitle = 'Ubah Konten';
    } else {
        $pageTitle = 'Tulis Konten';
    }

    include __DIR__ . '/includes/header.php';
    ?>

    <!-- Tombol kembali -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="<?= url('admin/posts.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar
        </a>
        <?php if ($isEdit): ?>
            <a href="<?= url('detail.php?slug=' . urlencode($row['slug'])) ?>" target="_blank" rel="noopener"
               class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                Lihat di Situs
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            </a>
        <?php endif; ?>
    </div>

    <form method="post" enctype="multipart/form-data" data-validate class="grid gap-6 xl:grid-cols-12">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <?php endif; ?>

        <!-- ========== KOLOM UTAMA ========== -->
        <div class="space-y-6 xl:col-span-8">
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Isi Konten</h2>

                <div class="mt-5">
                    <label class="field-label" for="title">Judul <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" class="field !text-base !font-bold"
                           required data-slug-source="#slug"
                           placeholder="Masukkan judul konten..."
                           value="<?= e($row['title'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="slug">Slug (URL)</label>
                    <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                           placeholder="otomatis-dari-judul"
                           value="<?= e($row['slug'] ?? '') ?>">
                    <p class="mt-1.5 text-xs text-slate-400">
                        Kosongkan untuk mengambil dari judul. Contoh: <code class="rounded bg-slate-100 px-1">detail.php?slug=judul-konten</code>
                    </p>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="excerpt">Ringkasan</label>
                    <textarea id="excerpt" name="excerpt" rows="3" maxlength="500"
                              data-maxcount="#excerptCount"
                              class="field resize-none"
                              placeholder="Ringkasan singkat yang tampil di daftar berita..."><?= e($row['excerpt'] ?? '') ?></textarea>
                    <p class="mt-1 text-right text-xs font-semibold text-slate-400" id="excerptCount"></p>
                </div>
            </div>

            <!-- Editor -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Isi Artikel</h2>
                    <span class="text-[11px] font-semibold text-slate-400">Gunakan tombol di bawah untuk memformat teks</span>
                </div>

                <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="flex flex-wrap gap-1 border-b border-slate-200 bg-slate-50 p-2" data-editor-toolbar-for="content">
                        <?php
                        $tools = [
                            ['bold', 'B', 'font-extrabold', null],
                            ['italic', 'I', 'italic', null],
                            ['underline', 'U', 'underline', null],
                            ['formatBlock', 'H2', 'font-extrabold', '<h2>'],
                            ['formatBlock', 'H3', 'font-bold', '<h3>'],
                            ['insertUnorderedList', '• Daftar', '', null],
                            ['insertOrderedList', '1. Daftar', '', null],
                            ['createLink', 'Tautan', '', null],
                            ['removeFormat', 'Hapus Format', '', null],
                        ];
                        foreach ($tools as [$cmd, $label, $cls, $val]): ?>
                            <button type="button" data-cmd="<?= e($cmd) ?>"
                                    <?= $val !== null ? 'data-val="' . e($val) . '"' : '' ?>
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 <?= e($cls) ?>">
                                <?= e($label) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div contenteditable="true" data-editor="content"
                         data-editor-toolbar="[data-editor-toolbar-for='content']"
                         class="prose-content min-h-[360px] p-5 focus:outline-none"
                         role="textbox" aria-multiline="true"
                         aria-label="Isi artikel"><?= clean_html($row['content'] ?? '') ?></div>
                </div>
            </div>
        </div>

        <!-- ========== KOLOM SAMPING ========== -->
        <div class="space-y-6 xl:col-span-4">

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
                    <label class="field-label" for="published_at">Tanggal Terbit</label>
                    <input type="datetime-local" id="published_at" name="published_at" class="field"
                           value="<?= e(!empty($row['published_at']) ? date('Y-m-d\TH:i', strtotime($row['published_at'])) : date('Y-m-d\TH:i')) ?>">
                </div>

                <label class="mt-5 flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 transition hover:border-brand-300">
                    <input type="checkbox" name="is_featured" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                           <?= !empty($row['is_featured']) ? 'checked' : '' ?>>
                    <span>
                        <span class="block text-sm font-bold text-slate-700">Jadikan konten pilihan</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Ditandai badge emas di daftar berita.</span>
                    </span>
                </label>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan Perubahan' : 'Terbitkan' ?>
                    </button>
                    <a href="<?= url('admin/posts.php') ?>" class="btn-light">Batal</a>
                </div>
            </div>

            <!-- Gambar -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Gambar Sampul</h2>

                <div class="mt-4">
                    <img id="imagePreview"
                         src="<?= e(image_url($row['image'] ?? '', 480, 300, 'Pratinjau Gambar')) ?>"
                         alt="Pratinjau gambar"
                         class="h-40 w-full rounded-xl border border-slate-200 object-cover">
                </div>

                <div class="mt-3">
                    <input type="file" name="image" id="image" accept="image/*" data-preview="#imagePreview" class="field !p-2.5 !text-xs">
                    <p class="mt-1.5 text-xs text-slate-400">Format: JPG, PNG, WEBP, GIF, atau SVG. Maks 4 MB.<?= $isEdit ? ' Kosongkan jika tidak diganti.' : '' ?></p>
                </div>
            </div>

            <!-- Kategori -->
            <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Klasifikasi</h2>

                <div class="mt-5">
                    <label class="field-label" for="type">Jenis Konten</label>
                    <select id="type" name="type" class="field">
                        <option value="berita" <?= ($row['type'] ?? 'berita') === 'berita' ? 'selected' : '' ?>>Berita</option>
                        <option value="artikel" <?= ($row['type'] ?? '') === 'artikel' ? 'selected' : '' ?>>Artikel</option>
                    </select>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" class="field">
                        <option value="0">— Tanpa kategori —</option>
                        <?php foreach ($kategoriList as $kat): ?>
                            <option value="<?= (int) $kat['id'] ?>" data-type="<?= e($kat['type']) ?>"
                                    <?= (int) ($row['category_id'] ?? 0) === (int) $kat['id'] ? 'selected' : '' ?>>
                                <?= e($kat['name']) ?> (<?= e($kat['type'] === 'artikel' ? 'Artikel' : 'Berita') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="prodi_id">Program Studi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <select id="prodi_id" name="prodi_id" class="field">
                        <option value="0">— Umum / seluruh kampus —</option>
                        <?php foreach ($prodiList as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) ($row['prodi_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </form>

    <script>
    // Saring pilihan kategori sesuai jenis konten
    (function () {
      var type = document.getElementById('type');
      var cat  = document.getElementById('category_id');
      if (!type || !cat) return;
      function sync() {
        Array.prototype.forEach.call(cat.options, function (opt) {
          if (!opt.value || !opt.dataset.type) return;
          opt.hidden = opt.dataset.type !== type.value;
          if (opt.hidden && opt.selected) cat.value = '0';
        });
      }
      type.addEventListener('change', sync);
      sync();
    })();
    </script>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ---------- HAPUS LEWAT GET (dari tombol aksi) ---------- */
if ($action === 'delete') {
    $id  = (int) ($_GET['id'] ?? 0);
    $row = fetchOne('SELECT id, image FROM posts WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['image']);
        q('DELETE FROM posts WHERE id = ?', [$id]);
        flash('success', 'Konten berhasil dihapus.');
    } else {
        flash('error', 'Konten tidak ditemukan.');
    }
    redirect('admin/posts.php');
}

/* ---------- FILTER & PAGINASI ---------- */
$typeFilter   = (string) ($_GET['type'] ?? '');
$statusFilter = (string) ($_GET['status'] ?? '');
$cari         = trim((string) ($_GET['q'] ?? ''));
$pageNum      = max(1, (int) ($_GET['page'] ?? 1));

$where  = ['1=1'];
$params = [];

if (in_array($typeFilter, ['berita', 'artikel'], true)) {
    $where[]  = 'p.type = ?';
    $params[] = $typeFilter;
}
if (in_array($statusFilter, ['draft', 'published'], true)) {
    $where[]  = 'p.status = ?';
    $params[] = $statusFilter;
}
if ($cari !== '') {
    $where[] = '(p.title LIKE ? OR p.slug LIKE ? OR p.excerpt LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM posts p WHERE {$whereSql}", $params);
$pg    = paginate($total, 10, $pageNum);

$posts = fetchAll(
    "SELECT p.*, c.name AS category_name, u.name AS author_name
       FROM posts p
       LEFT JOIN categories c ON c.id = p.category_id
       LEFT JOIN users u ON u.id = p.author_id
      WHERE {$whereSql}
      ORDER BY p.created_at DESC, p.id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
);

include __DIR__ . '/includes/header.php';
?>

<!-- ============ FILTER ============ -->
<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <div class="flex flex-wrap gap-2">
            <?php
            $filterType = [
                ''          => 'Semua',
                'berita'    => 'Berita',
                'artikel'   => 'Artikel',
            ];
            foreach ($filterType as $key => $label):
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

        <div class="ml-auto flex flex-wrap items-center gap-2">
            <form method="get" class="flex gap-2">
                <?php if ($typeFilter !== ''): ?><input type="hidden" name="type" value="<?= e($typeFilter) ?>"><?php endif; ?>
                <select name="status" class="field !w-auto !py-2.5 !text-xs" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Terbit</option>
                    <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draf</option>
                </select>
                <input type="search" name="q" value="<?= e($cari) ?>" class="field !w-44 !py-2.5 !text-xs"
                       placeholder="Cari judul...">
                <button type="submit" class="btn btn-primary !px-4 !py-2.5 !text-xs">Cari</button>
                <?php if ($cari !== '' || $statusFilter !== ''): ?>
                    <a href="?" class="btn btn-xs border border-slate-200 bg-white text-slate-500">Reset</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- ============ TABEL ============ -->
    <form method="post" id="bulkForm">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="bulk-delete">

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-check-all="#wrapTabel" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500" aria-label="Pilih semua">
                        </th>
                        <th class="w-20 px-3 py-3">Gambar</th>
                        <th class="px-3 py-3">Judul</th>
                        <th class="w-28 px-3 py-3">Kategori</th>
                        <th class="w-32 px-3 py-3">Penulis</th>
                        <th class="w-24 px-3 py-3">Status</th>
                        <th class="w-20 px-3 py-3 text-right">Views</th>
                        <th class="w-32 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="wrapTabel" class="divide-y divide-slate-100">
                    <?php if ($posts): ?>
                        <?php foreach ($posts as $post): ?>
                            <tr class="group transition hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 align-middle">
                                    <input type="checkbox" data-check-item value="<?= (int) $post['id'] ?>"
                                           class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                           aria-label="Pilih <?= e($post['title']) ?>">
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block h-12 w-16 overflow-hidden rounded-lg bg-slate-100">
                                        <img src="<?= e(image_url($post['image'], 160, 120, $post['title'])) ?>"
                                             alt="" loading="lazy" class="h-full w-full object-cover">
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <a href="<?= url('admin/posts.php?action=edit&id=' . (int) $post['id']) ?>"
                                       class="block max-w-sm truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                        <?= e($post['title']) ?>
                                    </a>
                                    <span class="mt-0.5 block max-w-sm truncate text-xs text-slate-400">
                                        /<?= e($post['slug']) ?>
                                        <?php if (!empty($post['is_featured'])): ?>
                                            <span class="ml-1 font-bold text-gold-600">★ pilihan</span>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="badge <?= $post['type'] === 'artikel' ? 'bg-gold-100 text-gold-700' : 'bg-brand-100 text-brand-700' ?>">
                                        <?= e($post['category_name'] ?? ($post['type'] === 'artikel' ? 'Artikel' : 'Berita')) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="block truncate text-xs font-semibold text-slate-600"><?= e($post['author_name'] ?? '-') ?></span>
                                    <span class="block text-[11px] text-slate-400"><?= e(format_date($post['created_at'])) ?></span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <form method="post" data-inline-toggle class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="toggle-status">
                                        <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                                        <select name="status" aria-label="Status konten"
                                                class="rounded-full border-0 px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-wider ring-1 ring-inset focus:ring-2
                                                       <?= $post['status'] === 'published'
                                                           ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                                                           : 'bg-slate-100 text-slate-600 ring-slate-200' ?>">
                                            <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Terbit</option>
                                            <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Draf</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="px-3 py-3.5 text-right text-xs font-bold text-slate-500">
                                    <?= short_number((int) $post['views']) ?>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="<?= url('detail.php?slug=' . urlencode($post['slug'])) ?>" target="_blank" rel="noopener"
                                           title="Lihat di situs"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                        <a href="<?= url('admin/posts.php?action=edit&id=' . (int) $post['id']) ?>"
                                           title="Ubah"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </a>
                                        <a href="<?= url('admin/posts.php?action=delete&id=' . (int) $post['id']) ?>"
                                           data-confirm="Hapus &quot;<?= e($post['title']) ?>&quot;? Konten dan gambarnya akan dihapus permanen."
                                           data-confirm-title="Hapus Konten"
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
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10"/></svg>
                                </span>
                                <p class="mt-4 text-sm font-bold text-slate-700">Konten tidak ditemukan</p>
                                <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau tulis konten baru.</p>
                                <a href="<?= url('admin/posts.php?action=create') ?>" class="btn btn-primary mt-5 !px-4 !py-2.5 !text-xs">Tulis Konten</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Bilah aksi massal -->
        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 data dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua konten terpilih? Tindakan ini tidak dapat dibatalkan."
                    data-confirm-title="Hapus Massal"
                    class="btn btn-xs bg-rose-500 text-white hover:bg-rose-600">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Hapus Terpilih
            </button>
        </div>
    </form>
</div>

<!-- ============ PAGINASI ============ -->
<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <p class="text-xs font-semibold text-slate-500">
        Total <span class="font-extrabold text-slate-800"><?= (int) $pg['total'] ?></span> konten,
        halaman <?= (int) $pg['page'] ?> dari <?= (int) $pg['pages'] ?>
    </p>
    <?= page_links($pg) ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
