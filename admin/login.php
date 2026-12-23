<?php
/**
 * =============================================================
 *  LOGIN ADMIN
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

if (current_user() !== null) {
    redirect('admin/index.php');
}

$error = '';
$flashes = get_flashes();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $user = fetchOne('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1', [$username, $username]);
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            q('UPDATE users SET last_login = ? WHERE id = ?', [now(), $user['id']]);

            $redirect = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            flash('success', 'Selamat datang, ' . $user['name'] . '!');
            if ($redirect !== '' && str_contains($redirect, 'admin/')) {
                redirect($redirect);
            }
            redirect('admin/index.php');
        }
        $error = 'Username atau password tidak sesuai.';
        usleep(400000); // sedikit jeda agar tidak mudah ditebak
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin | <?= e(get_setting('site_short', 'BEM POLGRI')) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= APP_VERSION ?>">
<style>
  .login-bg {
    background:
      radial-gradient(900px 500px at 15% 10%, rgba(59,109,246,.55), transparent 60%),
      radial-gradient(700px 500px at 85% 80%, rgba(251,191,36,.28), transparent 60%),
      linear-gradient(135deg, #141c52 0%, #0a1030 55%, #141c52 100%);
  }
  .float-shape { animation: floatShape 9s ease-in-out infinite; }
  @keyframes floatShape { 0%,100%{transform:translateY(0) rotate(0)} 50%{transform:translateY(-18px) rotate(5deg)} }
</style>
</head>
<body class="min-h-screen bg-slate-50 font-sans antialiased">

<div class="grid min-h-screen lg:grid-cols-2">

  <!-- Panel kiri -->
  <div class="login-bg relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-12">
    <div class="hero-grid absolute inset-0"></div>
    <div class="float-shape absolute -right-16 top-24 h-56 w-56 rounded-full border border-white/15 bg-white/5 backdrop-blur"></div>
    <div class="float-shape absolute bottom-32 left-10 h-40 w-40 rounded-3xl bg-gradient-to-br from-gold-400/40 to-transparent backdrop-blur" style="animation-delay:-4s"></div>

    <a href="<?= url('index.php') ?>" class="relative flex items-center gap-3">
      <img src="<?= url('assets/img/logo-white.svg') ?>" alt="Logo" class="h-12 w-12">
      <span class="leading-tight">
        <span class="block font-display text-base font-extrabold text-white">Panel Admin</span>
        <span class="block text-[11px] font-bold uppercase tracking-[.2em] text-gold-400">BEM Politeknik PGRI Banten</span>
      </span>
    </a>

    <div class="relative max-w-md">
      <span class="badge bg-white/10 text-gold-300">Kontrol Penuh</span>
      <h1 class="mt-5 font-display text-4xl font-extrabold leading-tight text-white">
        Kelola konten keorganisasian dalam satu tempat.
      </h1>
      <p class="mt-4 text-sm leading-relaxed text-white/60">
        Berita, artikel, video, arsip album, agenda kegiatan, struktur BEM &amp; himpunan, hingga Unit Kegiatan Mahasiswa — semuanya bisa diperbarui dari sini.
      </p>
      <ul class="mt-7 space-y-3 text-sm text-white/70">
        <li class="flex items-center gap-3">
          <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gold-400 text-night">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          </span> Unggah gambar &amp; kelola album foto
        </li>
        <li class="flex items-center gap-3">
          <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gold-400 text-night">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          </span> Susun struktur pengurus BEM, himpunan &amp; UKM
        </li>
        <li class="flex items-center gap-3">
          <span class="flex h-6 w-6 items-center justify-center rounded-full bg-gold-400 text-night">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          </span> Tentukan berita &amp; agenda yang ditampilkan
        </li>
      </ul>
    </div>

    <p class="relative text-xs text-white/40">&copy; <?= date('Y') ?> <?= e(get_setting('site_name')) ?></p>
  </div>

  <!-- Panel kanan (form) -->
  <div class="flex items-center justify-center p-6 sm:p-10">
    <div class="w-full max-w-md">

      <a href="<?= url('index.php') ?>" class="mb-8 flex items-center gap-3 lg:hidden">
        <img src="<?= url('assets/img/logo.svg') ?>" alt="Logo" class="h-11 w-11">
        <span class="font-display text-base font-extrabold text-slate-900">BEM &amp; Himpunan POLGRI</span>
      </a>

      <span class="section-label">Masuk</span>
      <h2 class="mt-4 text-3xl font-extrabold text-slate-900">Login Admin</h2>
      <p class="mt-2 text-sm text-slate-500">Gunakan akun yang terdaftar untuk mengelola konten situs.</p>

      <?php if ($error !== ''): ?>
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
          <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <?php foreach ($flashes as $f): ?>
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-<?= $f['type'] === 'warning' ? 'amber' : 'brand' ?>-200 bg-<?= $f['type'] === 'warning' ? 'amber' : 'brand' ?>-50 p-4 text-sm text-<?= $f['type'] === 'warning' ? 'amber' : 'brand' ?>-700">
          <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <span><?= e($f['message']) ?></span>
        </div>
      <?php endforeach; ?>

      <form method="post" class="mt-8 space-y-5" autocomplete="on">
        <?= csrf_field() ?>

        <div>
          <label class="field-label" for="username">Username / Email</label>
          <div class="relative">
            <svg class="pointer-events-none absolute left-4 top-1/2 h-4.5 w-4.5 h-[18px] w-[18px] -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            <input type="text" id="username" name="username" class="field !pl-11" placeholder="admin" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between">
            <label class="field-label" for="password">Password</label>
            <button type="button" id="togglePassword" class="text-xs font-bold text-brand-600 hover:text-brand-800">Tampilkan</button>
          </div>
          <div class="relative">
            <svg class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            <input type="password" id="password" name="password" class="field !pl-11" placeholder="••••••••" required>
          </div>
        </div>

        <button type="submit" class="btn-primary w-full">
          Masuk ke Dashboard
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
      </form>

      <div class="mt-6 rounded-2xl border border-dashed border-slate-200 bg-white p-4 text-center text-xs leading-relaxed text-slate-500">
        <span class="font-bold text-slate-700">Akun demo:</span><br>
        <code class="rounded bg-slate-100 px-1.5 py-0.5 font-bold text-slate-700">admin</code> /
        <code class="rounded bg-slate-100 px-1.5 py-0.5 font-bold text-slate-700">admin123</code>
        <span class="mx-1 text-slate-300">|</span>
        <code class="rounded bg-slate-100 px-1.5 py-0.5 font-bold text-slate-700">redaksi</code> /
        <code class="rounded bg-slate-100 px-1.5 py-0.5 font-bold text-slate-700">redaksi123</code>
      </div>

      <p class="mt-6 text-center text-xs text-slate-400">
        <a href="<?= url('index.php') ?>" class="font-bold text-brand-600 hover:text-brand-800">&larr; Kembali ke situs</a>
      </p>
    </div>
  </div>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
  var input = document.getElementById('password');
  var show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  this.textContent = show ? 'Sembunyikan' : 'Tampilkan';
});
</script>
</body>
</html>
