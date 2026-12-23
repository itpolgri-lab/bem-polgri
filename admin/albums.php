<?php
/**
 * =============================================================
 *  ADMIN - ALBUM & FOTO (CRUD + unggah massal)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Album & Foto';
$active    = 'albums';
$action    = $_GET['action'] ?? 'list';

/* ============================================================
 *  AKSI POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');

    /* ---------- HAPUS MASSAL ALBUM ---------- */
    if ($do === 'bulk-delete') {
        $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));
        if (!$ids) {
            flash('warning', 'Tidak ada album yang dipilih.');
            redirect('admin/albums.php');
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        foreach (fetchAll("SELECT id, cover FROM albums WHERE id IN ({$ph})", $ids) as $alb) {
            delete_upload($alb['cover']);
            foreach (fetchAll('SELECT filename FROM photos WHERE album_id = ?', [(int) $alb['id']]) as $ph2) {
                delete_upload($ph2['filename']);
            }
        }
        q("DELETE FROM photos WHERE album_id IN ({$ph})", $ids);
        q("DELETE FROM albums WHERE id IN ({$ph})", $ids);
        flash('success', count($ids) . ' album beserta fotonya dihapus.');
        redirect('admin/albums.php');
    }

    /* ---------- HAPUS ALBUM ---------- */
    if ($do === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $row = fetchOne('SELECT id, cover FROM albums WHERE id = ?', [$id]);
        if ($row) {
            delete_upload($row['cover']);
            foreach (fetchAll('SELECT filename FROM photos WHERE album_id = ?', [$id]) as $p) {
                delete_upload($p['filename']);
            }
            q('DELETE FROM photos WHERE album_id = ?', [$id]);
            q('DELETE FROM albums WHERE id = ?', [$id]);
            flash('success', 'Album berhasil dihapus.');
        } else {
            flash('error', 'Album tidak ditemukan.');
        }
        redirect('admin/albums.php');
    }

    /* ---------- SIMPAN ALBUM ---------- */
    if ($do === 'create' || $do === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $slugInput   = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $location    = trim((string) ($_POST['location'] ?? ''));
        $takenAt     = trim((string) ($_POST['taken_at'] ?? ''));
        $status      = $_POST['status'] === 'draft' ? 'draft' : 'published';

        if ($title === '') {
            flash('error', 'Judul album wajib diisi.');
            redirect('admin/albums.php?action=create');
        }

        $slug = unique_slug('albums', $slugInput !== '' ? slugify($slugInput) : slugify($title), $do === 'update' ? $id : null);

        $coverName = '';
        if (!empty($_FILES['cover'])) {
            $up = upload_image($_FILES['cover'], 'album');
            if (!$up['ok']) {
                flash('error', $up['error']);
                redirect($do === 'update' ? 'admin/albums.php?action=edit&id=' . $id : 'admin/albums.php?action=create');
            }
            $coverName = $up['name'];
        }
        $existing = $do === 'update' ? fetchOne('SELECT cover FROM albums WHERE id = ?', [$id]) : null;
        if ($coverName === '' && $existing !== null) {
            $coverName = $existing['cover'];
        } elseif ($coverName !== '' && $existing !== null) {
            delete_upload($existing['cover']);
        }

        $takenAtSql = $takenAt !== '' ? date('Y-m-d', strtotime($takenAt) ?: time()) : null;

        if ($do === 'create') {
            q('INSERT INTO albums (title, slug, description, cover, location, taken_at, status)
               VALUES (?,?,?,?,?,?,?)',
              [$title, $slug, $description, $coverName, $location, $takenAtSql, $status]);
            $newId = (int) db()->lastInsertId();
            flash('success', 'Album berhasil dibuat. Sekarang tambahkan fotonya.');
            redirect('admin/albums.php?action=photos&id=' . $newId);
        }

        q('UPDATE albums SET title=?, slug=?, description=?, cover=?, location=?, taken_at=?, status=? WHERE id=?',
          [$title, $slug, $description, $coverName, $location, $takenAtSql, $status, $id]);
        flash('success', 'Album berhasil diperbarui.');
        redirect('admin/albums.php');
    }

    /* ---------- UNGGAH FOTO ---------- */
    if ($do === 'upload-photos') {
        $albumId = (int) ($_POST['album_id'] ?? 0);
        $album   = fetchOne('SELECT id, title FROM albums WHERE id = ?', [$albumId]);
        if (!$album) {
            flash('error', 'Album tidak ditemukan.');
            redirect('admin/albums.php');
        }
        if (empty($_FILES['photos']) || !is_array($_FILES['photos']['name'])) {
            flash('warning', 'Pilih minimal satu foto untuk diunggah.');
            redirect('admin/albums.php?action=photos&id=' . $albumId);
        }

        $count     = count($_FILES['photos']['name']);
        $ok        = 0;
        $maxSort   = (int) fetchVal('SELECT COALESCE(MAX(sort_order), 0) FROM photos WHERE album_id = ?', [$albumId]);
        $coverAuto = (bool) fetchVal('SELECT cover FROM albums WHERE id = ?', [$albumId]);

        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $up = upload_image([
                'name'     => $_FILES['photos']['name'][$i],
                'type'     => $_FILES['photos']['type'][$i],
                'tmp_name' => $_FILES['photos']['tmp_name'][$i],
                'error'    => $_FILES['photos']['error'][$i],
                'size'     => $_FILES['photos']['size'][$i],
            ], 'photo');
            if (!$up['ok']) {
                flash('error', 'Foto "' . basename($_FILES['photos']['name'][$i]) . '": ' . $up['error']);
                redirect('admin/albums.php?action=photos&id=' . $albumId);
            }
            $maxSort++;
            q('INSERT INTO photos (album_id, filename, caption, sort_order) VALUES (?,?,?,?)',
              [$albumId, $up['name'], '', $maxSort]);
            $ok++;

            // Sampul otomatis jika belum ada
            if (!$coverAuto) {
                q('UPDATE albums SET cover = ? WHERE id = ?', [$up['name'], $albumId]);
                $coverAuto = true;
            }
        }

        flash('success', $ok . ' foto berhasil diunggah ke album "' . $album['title'] . '".');
        redirect('admin/albums.php?action=photos&id=' . $albumId);
    }

    /* ---------- UBAH CAPTION FOTO ---------- */
    if ($do === 'update-caption') {
        $photoId = (int) ($_POST['photo_id'] ?? 0);
        $albumId = (int) ($_POST['album_id'] ?? 0);
        $caption = trim((string) ($_POST['caption'] ?? ''));
        q('UPDATE photos SET caption = ? WHERE id = ?', [$caption, $photoId]);
        flash('success', 'Keterangan foto diperbarui.');
        redirect('admin/albums.php?action=photos&id=' . $albumId);
    }

    /* ---------- HAPUS FOTO ---------- */
    if ($do === 'delete-photo') {
        $photoId = (int) ($_POST['photo_id'] ?? 0);
        $albumId = (int) ($_POST['album_id'] ?? 0);
        $row     = fetchOne('SELECT id, filename FROM photos WHERE id = ? AND album_id = ?', [$photoId, $albumId]);
        if ($row) {
            delete_upload($row['filename']);
            q('DELETE FROM photos WHERE id = ?', [$photoId]);
            // Jika foto terhapus adalah sampul, ganti sampul
            $album = fetchOne('SELECT cover FROM albums WHERE id = ?', [$albumId]);
            if ($album && $album['cover'] === $row['filename']) {
                $next = fetchVal('SELECT filename FROM photos WHERE album_id = ? ORDER BY sort_order ASC LIMIT 1', [$albumId]);
                q('UPDATE albums SET cover = ? WHERE id = ?', [$next ?: null, $albumId]);
            }
            flash('success', 'Foto berhasil dihapus.');
        } else {
            flash('error', 'Foto tidak ditemukan.');
        }
        redirect('admin/albums.php?action=photos&id=' . $albumId);
    }

    /* ---------- JADIKAN SAMBUL ---------- */
    if ($do === 'set-cover') {
        $photoId = (int) ($_POST['photo_id'] ?? 0);
        $albumId = (int) ($_POST['album_id'] ?? 0);
        $row     = fetchOne('SELECT filename FROM photos WHERE id = ? AND album_id = ?', [$photoId, $albumId]);
        if ($row) {
            q('UPDATE albums SET cover = ? WHERE id = ?', [$row['filename'], $albumId]);
            flash('success', 'Sampul album diperbarui.');
        } else {
            flash('error', 'Foto tidak ditemukan.');
        }
        redirect('admin/albums.php?action=photos&id=' . $albumId);
    }

    /* ---------- URUTKAN FOTO ---------- */
    if ($do === 'move-photo') {
        $photoId = (int) ($_POST['photo_id'] ?? 0);
        $albumId = (int) ($_POST['album_id'] ?? 0);
        $dir     = $_POST['dir'] === 'up' ? 'up' : 'down';
        $row     = fetchOne('SELECT id, sort_order FROM photos WHERE id = ? AND album_id = ?', [$photoId, $albumId]);
        if ($row) {
            $cmp   = $dir === 'up' ? '<' : '>';
            $order = $dir === 'up' ? 'DESC' : 'ASC';
            $other = fetchOne(
                "SELECT id, sort_order FROM photos WHERE album_id = ? AND sort_order {$cmp} ? ORDER BY sort_order {$order} LIMIT 1",
                [$albumId, (int) $row['sort_order']]
            );
            if ($other) {
                q('UPDATE photos SET sort_order = ? WHERE id = ?', [(int) $other['sort_order'], $photoId]);
                q('UPDATE photos SET sort_order = ? WHERE id = ?', [(int) $row['sort_order'], $other['id']]);
            }
        }
        redirect('admin/albums.php?action=photos&id=' . $albumId);
    }

    redirect('admin/albums.php');
}

/* ============================================================
 *  HALAMAN FOTO DALAM ALBUM
 * ============================================================ */
if ($action === 'photos') {
    $album = fetchOne('SELECT * FROM albums WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
    if (!$album) {
        flash('error', 'Album tidak ditemukan.');
        redirect('admin/albums.php');
    }
    $pageTitle = 'Foto: ' . $album['title'];
    $photos    = fetchAll('SELECT * FROM photos WHERE album_id = ? ORDER BY sort_order ASC, id ASC', [(int) $album['id']]);
    $totalFoto = count($photos);

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="<?= url('admin/albums.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar Album
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="<?= url('galeri.php') ?>" target="_blank" rel="noopener"
               class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                Lihat di Situs
            </a>
            <a href="<?= url('admin/albums.php?action=edit&id=' . (int) $album['id']) ?>"
               class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                Ubah Album
            </a>
        </div>
    </div>

    <!-- Info album -->
    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
        <div class="flex flex-wrap items-center gap-5 border-b border-slate-100 p-5">
            <span class="block h-20 w-28 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                <img src="<?= e(image_url($album['cover'], 400, 300, $album['title'])) ?>" alt="" class="h-full w-full object-cover">
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-display text-lg font-extrabold text-slate-900"><?= e($album['title']) ?></h2>
                    <span class="badge <?= $album['status'] === 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' ?>">
                        <?= $album['status'] === 'published' ? 'Terbit' : 'Draf' ?>
                    </span>
                </div>
                <p class="mt-1 text-xs font-semibold text-slate-500">
                    <?= $totalFoto ?> foto
                    <?php if (!empty($album['location'])): ?> · <?= e($album['location']) ?><?php endif; ?>
                    <?php if (!empty($album['taken_at'])): ?> · Diambil <?= e(format_date($album['taken_at'])) ?><?php endif; ?>
                </p>
            </div>
        </div>

        <!-- Unggah foto -->
        <form method="post" enctype="multipart/form-data" class="p-5">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="upload-photos">
            <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">

            <label class="field-label" for="photos">Unggah Foto (boleh pilih banyak sekaligus)</label>
            <input type="file" name="photos[]" id="photos" multiple accept="image/*"
                   class="field !p-3 text-sm">
            <p class="mt-1.5 text-xs text-slate-400">
                Tahan <b>Ctrl</b> (Windows) / <b>Cmd</b> (Mac) untuk memilih lebih dari satu file.
                Format: JPG, PNG, WEBP, GIF, atau SVG. Maksimal 4 MB per file.
            </p>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Unggah Foto
                </button>
                <span class="text-xs font-semibold text-slate-400">Foto baru otomatis ditambahkan di urutan paling bawah.</span>
            </div>
        </form>
    </div>

    <!-- Grid foto -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">
                Daftar Foto (<?= $totalFoto ?>)
            </h2>
            <span class="text-xs font-semibold text-slate-400">Klik ikon ★ untuk mengganti sampul album</span>
        </div>

        <?php if ($photos): ?>
            <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                <?php foreach ($photos as $i => $photo): ?>
                    <?php $isCover = $photo['filename'] === $album['cover']; ?>
                    <div class="group overflow-hidden rounded-2xl border <?= $isCover ? 'border-gold-400 ring-2 ring-gold-400/40' : 'border-slate-100' ?> bg-white">
                        <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                            <img src="<?= e(image_url($photo['filename'], 600, 450, 'Foto ' . ($i + 1))) ?>"
                                 alt="<?= e($photo['caption'] ?: 'Foto ' . ($i + 1)) ?>" loading="lazy"
                                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            <?php if ($isCover): ?>
                                <span class="badge badge-gold absolute left-2 top-2">Sampul</span>
                            <?php endif; ?>
                        </div>

                        <div class="p-3.5">
                            <form method="post" class="flex gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="do" value="update-caption">
                                <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                                <input type="text" name="caption" value="<?= e($photo['caption'] ?? '') ?>"
                                       class="field !w-full !rounded-lg !border-slate-200 !px-3 !py-2 !text-xs"
                                       placeholder="Tambah keterangan...">
                                <button type="submit" class="btn btn-xs shrink-0 border border-slate-200 bg-white text-slate-500 hover:border-brand-300 hover:text-brand-700">Simpan</button>
                            </form>

                            <div class="mt-2.5 flex items-center gap-1.5">
                                <form method="post" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="do" value="move-photo">
                                    <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                    <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                                    <input type="hidden" name="dir" value="up">
                                    <button type="submit" title="Geser ke atas"
                                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-brand-300 hover:text-brand-700 <?= $i === 0 ? 'pointer-events-none opacity-40' : '' ?>">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                    </button>
                                </form>
                                <form method="post" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="do" value="move-photo">
                                    <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                    <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                                    <input type="hidden" name="dir" value="down">
                                    <button type="submit" title="Geser ke bawah"
                                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-brand-300 hover:text-brand-700 <?= $i === count($photos) - 1 ? 'pointer-events-none opacity-40' : '' ?>">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                </form>

                                <?php if (!$isCover): ?>
                                    <form method="post" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="set-cover">
                                        <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                        <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                                        <button type="submit" title="Jadikan sampul album"
                                                class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-gold-400 hover:text-gold-600">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" class="ml-auto inline" data-confirm="Hapus foto ini dari album? File gambar juga akan dihapus." data-confirm-title="Hapus Foto">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="do" value="delete-photo">
                                    <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                    <input type="hidden" name="album_id" value="<?= (int) $album['id'] ?>">
                                    <button type="submit" title="Hapus foto"
                                            class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-14 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </span>
                <p class="mt-4 text-sm font-bold text-slate-700">Belum ada foto di album ini</p>
                <p class="mt-1 text-xs text-slate-500">Gunakan formulir di atas untuk mengunggah foto pertama.</p>
            </div>
        <?php endif; ?>
    </div>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ============================================================
 *  FORM CREATE / EDIT ALBUM
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM albums WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Album tidak ditemukan.');
            redirect('admin/albums.php');
        }
        $pageTitle = 'Ubah Album';
    } else {
        $pageTitle = 'Buat Album';
    }

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6">
        <a href="<?= url('admin/albums.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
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
                <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Detail Album</h2>

                <div class="mt-5">
                    <label class="field-label" for="title">Judul Album <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" class="field !text-base !font-bold" required
                           data-slug-source="#slug" placeholder="Contoh: PKKMB 2026 Hari Pertama"
                           value="<?= e($row['title'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="slug">Slug (URL)</label>
                    <input type="text" id="slug" name="slug" class="field font-mono !text-sm"
                           placeholder="otomatis-dari-judul" value="<?= e($row['slug'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="5" class="field"
                              placeholder="Ceritakan tentang kegiatan yang terdokumentasi..."><?= e($row['description'] ?? '') ?></textarea>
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
                    <label class="field-label" for="location">Lokasi</label>
                    <input type="text" id="location" name="location" class="field"
                           placeholder="Gedung Utama, Auditorium..." value="<?= e($row['location'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="taken_at">Tanggal Kegiatan</label>
                    <input type="date" id="taken_at" name="taken_at" class="field"
                           value="<?= e($row['taken_at'] ?? '') ?>">
                </div>

                <div class="mt-4">
                    <label class="field-label" for="cover">Sampul Album</label>
                    <img id="imagePreview"
                         src="<?= e(image_url($row['cover'] ?? '', 480, 300, 'Pratinjau Sampul')) ?>"
                         alt="Pratinjau sampul" class="h-36 w-full rounded-xl border border-slate-200 object-cover">
                    <input type="file" name="cover" id="cover" accept="image/*" data-preview="#imagePreview"
                           class="field mt-3 !p-2.5 !text-xs">
                    <p class="mt-1.5 text-xs text-slate-400">Kosongkan jika tidak diganti. Sampul juga bisa diatur dari halaman foto.</p>
                </div>

                <div class="mt-5 flex gap-2">
                    <button type="submit" class="btn-primary flex-1">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <?= $isEdit ? 'Simpan' : 'Buat Album' ?>
                    </button>
                    <a href="<?= url('admin/albums.php') ?>" class="btn-light">Batal</a>
                </div>

                <?php if ($isEdit): ?>
                    <a href="<?= url('admin/albums.php?action=photos&id=' . (int) $row['id']) ?>"
                       class="btn btn mt-3 w-full justify-center border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
                        Kelola Foto (<?= (int) fetchVal('SELECT COUNT(*) FROM photos WHERE album_id = ?', [(int) $row['id']]) ?>)
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

/* ============================================================
 *  HAPUS GET + DAFTAR ALBUM
 * ============================================================ */
if ($action === 'delete') {
    $id  = (int) ($_GET['id'] ?? 0);
    $row = fetchOne('SELECT id, cover FROM albums WHERE id = ?', [$id]);
    if ($row) {
        delete_upload($row['cover']);
        foreach (fetchAll('SELECT filename FROM photos WHERE album_id = ?', [$id]) as $p) {
            delete_upload($p['filename']);
        }
        q('DELETE FROM photos WHERE album_id = ?', [$id]);
        q('DELETE FROM albums WHERE id = ?', [$id]);
        flash('success', 'Album berhasil dihapus.');
    } else {
        flash('error', 'Album tidak ditemukan.');
    }
    redirect('admin/albums.php');
}

$cari    = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');

$where  = ['1=1'];
$params = [];
if (in_array($statusFilter, ['draft', 'published'], true)) {
    $where[]  = 'status = ?';
    $params[] = $statusFilter;
}
if ($cari !== '') {
    $where[] = '(title LIKE ? OR description LIKE ? OR location LIKE ?)';
    $like    = '%' . $cari . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) fetchVal("SELECT COUNT(*) FROM albums WHERE {$whereSql}", $params);
$pg    = paginate($total, 12, max(1, (int) ($_GET['page'] ?? 1)));

$albums = fetchAll(
    "SELECT a.*, (SELECT COUNT(*) FROM photos WHERE album_id = a.id) AS photo_count
       FROM albums a
      WHERE {$whereSql}
      ORDER BY a.created_at DESC, a.id DESC
      LIMIT {$pg['offset']}, {$pg['per']}",
    $params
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
            <input type="search" name="q" value="<?= e($cari) ?>" class="field !w-52 !py-2.5 !text-xs" placeholder="Cari album...">
            <button type="submit" class="btn btn-primary !px-4 !py-2.5 !text-xs">Cari</button>
            <?php if ($cari !== '' || $statusFilter !== ''): ?>
                <a href="?" class="btn btn-xs border border-slate-200 bg-white text-slate-500">Reset</a>
            <?php endif; ?>
        </form>
        <div class="ml-auto">
            <span class="text-xs font-semibold text-slate-500">
                Total <b class="text-slate-800"><?= (int) $pg['total'] ?></b> album
            </span>
        </div>
    </div>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="bulk-delete">

        <?php if ($albums): ?>
            <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                <?php foreach ($albums as $alb): ?>
                    <div class="group overflow-hidden rounded-2xl border border-slate-100 bg-white transition duration-300 hover:border-brand-200 hover:shadow-lift">
                        <a href="<?= url('admin/albums.php?action=photos&id=' . (int) $alb['id']) ?>"
                           class="relative block aspect-[16/10] overflow-hidden bg-slate-100">
                            <img src="<?= e(image_url($alb['cover'], 640, 400, $alb['title'])) ?>"
                                 alt="<?= e($alb['title']) ?>" loading="lazy"
                                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            <span class="absolute inset-0 bg-gradient-to-t from-night/70 via-transparent to-transparent"></span>
                            <span class="badge badge-soft absolute bottom-2 left-2"><?= (int) $alb['photo_count'] ?> Foto</span>
                            <span class="absolute right-2 top-2 badge <?= $alb['status'] === 'published' ? 'bg-emerald-500 text-white' : 'bg-slate-800 text-white' ?>">
                                <?= $alb['status'] === 'published' ? 'Terbit' : 'Draf' ?>
                            </span>
                        </a>

                        <div class="p-4">
                            <h3 class="line-clamp-1 text-sm font-extrabold text-slate-900"><?= e($alb['title']) ?></h3>
                            <p class="mt-1 line-clamp-2 text-xs text-slate-500">
                                <?php if (!empty($alb['location'])): ?>📍 <?= e($alb['location']) ?><?php endif; ?>
                                <?php if (!empty($alb['taken_at'])): ?>
                                    <?= !empty($alb['location']) ? ' · ' : '' ?><?= e(format_date($alb['taken_at'])) ?>
                                <?php endif; ?>
                                <?php if (empty($alb['location']) && empty($alb['taken_at'])): ?>
                                    <?= e(excerpt($alb['description'] ?? '', 70)) ?>
                                <?php endif; ?>
                            </p>

                            <div class="mt-3 flex items-center gap-1.5">
                                <input type="checkbox" data-check-item value="<?= (int) $alb['id'] ?>"
                                       class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                       aria-label="Pilih <?= e($alb['title']) ?>">
                                <a href="<?= url('admin/albums.php?action=photos&id=' . (int) $alb['id']) ?>"
                                   class="btn btn-xs ml-auto border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">Foto</a>
                                <a href="<?= url('admin/albums.php?action=edit&id=' . (int) $alb['id']) ?>"
                                   class="btn btn-xs border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">Ubah</a>
                                <a href="<?= url('admin/albums.php?action=delete&id=' . (int) $alb['id']) ?>"
                                   data-confirm="Hapus album &quot;<?= e($alb['title']) ?>&quot; beserta seluruh fotonya?" data-confirm-title="Hapus Album"
                                   class="btn btn-xs border border-slate-200 bg-white text-slate-500 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">Hapus</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-14 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </span>
                <p class="mt-4 text-sm font-bold text-slate-700">Album tidak ditemukan</p>
                <a href="<?= url('admin/albums.php?action=create') ?>" class="btn btn-primary mt-5 !px-4 !py-2.5 !text-xs">Buat Album</a>
            </div>
        <?php endif; ?>

        <div data-bulk-bar class="hidden sticky bottom-4 z-20 mx-5 mb-5 items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3.5 text-white shadow-lift">
            <span class="text-sm font-bold"><span data-bulk-count>0 album dipilih</span></span>
            <button type="submit" data-confirm="Hapus semua album terpilih beserta fotonya?" data-confirm-title="Hapus Massal"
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
