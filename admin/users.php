<?php
/**
 * =============================================================
 *  ADMIN - PENGGUNA (CRUD, khusus admin)
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Pengguna';
$active    = 'users';
$action    = $_GET['action'] ?? 'list';

if (!is_admin()) {
    flash('error', 'Halaman pengguna hanya dapat diakses oleh admin.');
    redirect('admin/index.php');
}

/* ============================================================
 *  AKSI POST
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');

    if ($do === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $user['id']) {
            flash('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
            redirect('admin/users.php');
        }
        $row = fetchOne('SELECT id, username FROM users WHERE id = ?', [$id]);
        if ($row) {
            $terpakai = (int) fetchVal('SELECT COUNT(*) FROM posts WHERE author_id = ?', [$id]);
            if ($terpakai > 0) {
                flash('error', 'Tidak dapat menghapus: ' . $row['username'] . ' adalah penulis ' . $terpakai . ' konten. Ubah dulu penulis konten tersebut.');
                redirect('admin/users.php');
            }
            q('DELETE FROM users WHERE id = ?', [$id]);
            flash('success', 'Pengguna "' . $row['username'] . '" berhasil dihapus.');
        } else {
            flash('error', 'Pengguna tidak ditemukan.');
        }
        redirect('admin/users.php');
    }

    if ($do === 'create' || $do === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $username = trim((string) ($_POST['username'] ?? ''));
        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role     = $_POST['role'] === 'editor' ? 'editor' : 'admin';

        if ($username === '' || $name === '') {
            flash('error', 'Username dan nama lengkap wajib diisi.');
            redirect('admin/users.php?action=create');
        }
        if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $username)) {
            flash('error', 'Username 3–50 karakter, hanya huruf, angka, titik, dan garis bawah.');
            redirect('admin/users.php?action=create');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
            redirect('admin/users.php?action=create');
        }

        /* Cek username unik */
        $dup = fetchOne(
            'SELECT id FROM users WHERE username = ?' . ($do === 'update' ? ' AND id <> ?' : ''),
            $do === 'update' ? [$username, $id] : [$username]
        );
        if ($dup) {
            flash('error', 'Username "' . $username . '" sudah dipakai.');
            redirect('admin/users.php?action=' . ($do === 'update' ? 'edit&id=' . $id : 'create'));
        }
        if ($email !== '') {
            $dupEmail = fetchOne(
                'SELECT id FROM users WHERE email = ?' . ($do === 'update' ? ' AND id <> ?' : ''),
                $do === 'update' ? [$email, $id] : [$email]
            );
            if ($dupEmail) {
                flash('error', 'Email "' . $email . '" sudah dipakai pengguna lain.');
                redirect('admin/users.php?action=' . ($do === 'update' ? 'edit&id=' . $id : 'create'));
            }
        }

        if ($do === 'create') {
            if (strlen($password) < 6) {
                flash('error', 'Password minimal 6 karakter.');
                redirect('admin/users.php?action=create');
            }
            q('INSERT INTO users (username, name, email, password, role) VALUES (?,?,?,?,?)',
              [$username, $name, $email !== '' ? $email : null, password_hash($password, PASSWORD_DEFAULT), $role]);
            flash('success', 'Pengguna "' . $username . '" berhasil ditambahkan.');
            redirect('admin/users.php');
        }

        if ($password !== '') {
            if (strlen($password) < 6) {
                flash('error', 'Password minimal 6 karakter.');
                redirect('admin/users.php?action=edit&id=' . $id);
            }
            q('UPDATE users SET username=?, name=?, email=?, password=?, role=? WHERE id=?',
              [$username, $name, $email !== '' ? $email : null, password_hash($password, PASSWORD_DEFAULT), $role, $id]);
        } else {
            q('UPDATE users SET username=?, name=?, email=?, role=? WHERE id=?',
              [$username, $name, $email !== '' ? $email : null, $role, $id]);
        }

        /* Jika admin menurunkan dirinya sendiri ke editor, paksa keluar setelah simpan */
        if ($id === (int) $user['id'] && $role === 'editor') {
            flash('warning', 'Role akunmu diubah menjadi editor. Silakan masuk kembali.');
            redirect('admin/logout.php');
        }

        flash('success', 'Pengguna berhasil diperbarui.');
        redirect('admin/users.php');
    }

    redirect('admin/users.php');
}

/* ============================================================
 *  HAPUS LEWAT GET (tombol aksi di tabel)
 * ============================================================ */
if ($action === 'delete') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id === (int) $user['id']) {
        flash('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        redirect('admin/users.php');
    }
    $row = fetchOne('SELECT id, username FROM users WHERE id = ?', [$id]);
    if ($row) {
        $terpakai = (int) fetchVal('SELECT COUNT(*) FROM posts WHERE author_id = ?', [$id]);
        if ($terpakai > 0) {
            flash('error', 'Tidak dapat menghapus: ' . $row['username'] . ' adalah penulis ' . $terpakai . ' konten.');
            redirect('admin/users.php');
        }
        q('DELETE FROM users WHERE id = ?', [$id]);
        flash('success', 'Pengguna "' . $row['username'] . '" berhasil dihapus.');
    } else {
        flash('error', 'Pengguna tidak ditemukan.');
    }
    redirect('admin/users.php');
}

/* ============================================================
 *  FORM CREATE / EDIT
 * ============================================================ */
if (in_array($action, ['create', 'edit'], true)) {
    $isEdit = $action === 'edit';
    $row    = null;

    if ($isEdit) {
        $row = fetchOne('SELECT * FROM users WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$row) {
            flash('error', 'Pengguna tidak ditemukan.');
            redirect('admin/users.php');
        }
        $pageTitle = 'Ubah Pengguna';
    } else {
        $pageTitle = 'Tambah Pengguna';
    }

    include __DIR__ . '/includes/header.php';
    ?>

    <div class="mb-6">
        <a href="<?= url('admin/users.php') ?>" class="btn btn-sm border border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M4 12h16"/></svg>
            Kembali ke Daftar
        </a>
    </div>

    <form method="post" data-validate class="max-w-2xl">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>

        <div class="rounded-2xl border border-slate-100 bg-white p-6 shadow-soft">
            <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Akun Pengguna</h2>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="username">Username <span class="text-rose-500">*</span></label>
                    <input type="text" id="username" name="username" class="field font-mono" required
                           minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.]+"
                           placeholder="admin" value="<?= e($row['username'] ?? '') ?>">
                </div>
                <div>
                    <label class="field-label" for="name">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" class="field" required
                           placeholder="Nama lengkap" value="<?= e($row['name'] ?? '') ?>">
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="field"
                           placeholder="nama@polgri.ac.id" value="<?= e($row['email'] ?? '') ?>">
                </div>
                <div>
                    <label class="field-label" for="role">Peran</label>
                    <select id="role" name="role" class="field">
                        <option value="admin" <?= ($row['role'] ?? 'admin') === 'admin' ? 'selected' : '' ?>>Admin — akses penuh</option>
                        <option value="editor" <?= ($row['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor — kelola konten saja</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label class="field-label" for="password">
                    Password <?= $isEdit ? '<span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span>' : '<span class="text-rose-500">*</span>' ?>
                </label>
                <input type="password" id="password" name="password" class="field"
                       <?= $isEdit ? '' : 'required' ?> minlength="6" autocomplete="new-password"
                       placeholder="Minimal 6 karakter">
            </div>

            <div class="mt-5 flex gap-2">
                <button type="submit" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <?= $isEdit ? 'Simpan' : 'Tambah' ?>
                </button>
                <a href="<?= url('admin/users.php') ?>" class="btn-light">Batal</a>
            </div>
        </div>
    </form>

    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$users = fetchAll(
    'SELECT u.*,
            (SELECT COUNT(*) FROM posts WHERE author_id = u.id) AS post_count
       FROM users u
      ORDER BY FIELD(u.role, "admin", "editor"), u.username ASC'
);

include __DIR__ . '/includes/header.php';
?>

<div class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
        <div>
            <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400">Daftar Pengguna</h2>
            <p class="mt-0.5 text-xs font-semibold text-slate-400">Admin: akses penuh · Editor: kelola konten</p>
        </div>
        <a href="<?= url('admin/users.php?action=create') ?>" class="btn btn-primary ml-auto !px-4 !py-2.5 !text-xs">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
            Tambah Pengguna
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead>
                <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                    <th class="w-20 px-5 py-3">Avatar</th>
                    <th class="px-3 py-3">Pengguna</th>
                    <th class="w-28 px-3 py-3">Peran</th>
                    <th class="w-24 px-3 py-3 text-center">Konten</th>
                    <th class="w-40 px-3 py-3">Login Terakhir</th>
                    <th class="w-32 px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $u): ?>
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-3.5">
                            <span class="block h-11 w-11 overflow-hidden rounded-xl">
                                <?= avatar_html($u['name'], $u['avatar'] ?? '', 120, 120, 'h-11 w-11') ?>
                            </span>
                        </td>
                        <td class="px-3 py-3.5">
                            <a href="<?= url('admin/users.php?action=edit&id=' . (int) $u['id']) ?>"
                               class="block max-w-sm truncate text-sm font-extrabold text-slate-900 transition hover:text-brand-700">
                                <?= e($u['name']) ?>
                            </a>
                            <span class="mt-0.5 block max-w-sm truncate text-xs text-slate-400">
                                @<?= e($u['username']) ?>
                                <?php if (!empty($u['email'])): ?> · <?= e($u['email']) ?><?php endif; ?>
                            </span>
                        </td>
                        <td class="px-3 py-3.5">
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-brand-100 text-brand-700' : 'bg-gold-100 text-gold-700' ?>">
                                <?= $u['role'] === 'admin' ? 'Admin' : 'Editor' ?>
                            </span>
                        </td>
                        <td class="px-3 py-3.5 text-center text-xs font-bold text-slate-600">
                            <?= (int) $u['post_count'] ?>
                        </td>
                        <td class="px-3 py-3.5 text-xs font-semibold text-slate-500">
                            <?= $u['last_login'] ? e(time_ago($u['last_login'])) . ' (' . e(format_date($u['last_login'], 'd/m/Y H:i')) . ')' : 'Belum pernah' ?>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="<?= url('admin/users.php?action=edit&id=' . (int) $u['id']) ?>" title="Ubah"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-brand-300 hover:text-brand-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                                    <form method="post" class="inline" data-confirm="Hapus pengguna &quot;<?= e($u['username']) ?>&quot;?" data-confirm-title="Hapus Pengguna">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="do" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <button type="submit" title="Hapus"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<p class="mt-5 text-xs font-semibold text-slate-400">
    Akun yang sedang kamu gunakan: <b class="text-slate-600"><?= e($user['username']) ?></b>.
    Pengguna tidak dapat dihapus jika masih menjadi penulis konten.
</p>

<?php include __DIR__ . '/includes/footer.php'; ?>
