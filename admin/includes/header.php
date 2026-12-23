<?php
/**
 * =============================================================
 *  LAYOUT ADMIN (bagian atas: head, sidebar, topbar, buka <main>)
 *  Halaman admin wajib menyetel $active dan $pageTitle sebelum include.
 * =============================================================
 */

$currentUser = require_login();
$pageTitle   = $pageTitle ?? 'Dashboard';
$active      = $active ?? '';

/** Item menu sidebar: [kunci, label, href, ikon SVG, grup] */
$menu = [
    ['UTAMA', null, null, null],
    ['dashboard', 'Dashboard', 'admin/index.php', 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10'],
    ['KONTEN', null, null, null],
    ['posts', 'Berita & Artikel', 'admin/posts.php', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10'],
    ['videos', 'Video', 'admin/videos.php', 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
    ['albums', 'Album & Foto', 'admin/albums.php', 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
    ['agenda', 'Agenda Kegiatan', 'admin/agenda.php', 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z'],
    ['ORGANISASI', null, null, null],
    ['organizations', 'Struktur Organisasi', 'admin/organizations.php', 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3'],
    ['members', 'Data Pengurus', 'admin/members.php', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
    ['prodi', 'Program Studi', 'admin/prodi.php', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.42A12 12 0 0112 21.5a12 12 0 01-6.16-10.92L12 14z'],
    ['categories', 'Kategori', 'admin/categories.php', 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z'],
    ['SISTEM', null, null, null],
    ['users', 'Pengguna', 'admin/users.php', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
    ['settings', 'Pengaturan', 'admin/settings.php', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
];
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> | Admin <?= e(get_setting('site_short', 'BEM POLGRI')) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= APP_VERSION ?>">
</head>
<body class="bg-slate-100 font-sans antialiased">

<div class="flex min-h-screen">

  <!-- ================= SIDEBAR ================= -->
  <aside id="adminSidebar"
         class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-night text-white transition-transform duration-300 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
    <div class="flex h-[72px] shrink-0 items-center gap-3 border-b border-white/10 px-6">
      <img src="<?= url('assets/img/logo-white.svg') ?>" alt="Logo" class="h-10 w-10">
      <span class="leading-tight">
        <span class="block font-display text-sm font-extrabold text-white">Panel Admin</span>
        <span class="block text-[10px] font-bold uppercase tracking-[.18em] text-gold-400">BEM POLGRI</span>
      </span>
      <button type="button" data-sidebar-close class="ml-auto text-white/50 hover:text-white lg:hidden" aria-label="Tutup menu">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Menu admin">
      <?php foreach ($menu as [$key, $label, $href, $icon]): ?>
        <?php if ($label === null): ?>
          <p class="mb-2 mt-5 px-3 text-[10px] font-extrabold uppercase tracking-[.2em] text-white/35"><?= e($key) ?></p>
        <?php else: ?>
          <a href="<?= url($href) ?>"
             class="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition
                    <?= $active === $key ? 'bg-gradient-to-r from-brand-600 to-indigo-700 text-white shadow-lg shadow-brand-600/30' : 'text-white/60 hover:bg-white/10 hover:text-white' ?>">
            <svg class="h-4.5 w-4.5 h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="<?= $icon ?>"/>
            </svg>
            <?= e($label) ?>
            <?php if ($active === $key): ?>
              <span class="ml-auto h-1.5 w-1.5 rounded-full bg-gold-400"></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="shrink-0 border-t border-white/10 p-4">
      <a href="<?= url('index.php') ?>" target="_blank" rel="noopener"
         class="mb-2 flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/5 px-4 py-2.5 text-xs font-bold text-white/75 transition hover:bg-white/15 hover:text-white">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        Lihat Situs
      </a>
      <a href="<?= url('admin/logout.php') ?>"
         class="flex w-full items-center justify-center gap-2 rounded-xl bg-rose-500/15 px-4 py-2.5 text-xs font-bold text-rose-400 transition hover:bg-rose-500 hover:text-white">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        Keluar
      </a>
    </div>
  </aside>

  <!-- Overlay sidebar mobile -->
  <div id="sidebarOverlay" class="fixed inset-0 z-40 hidden bg-slate-950/50 backdrop-blur-sm lg:hidden"></div>

  <!-- ================= KONTEN ================= -->
  <div class="flex min-w-0 flex-1 flex-col">

    <!-- Topbar -->
    <header class="sticky top-0 z-30 flex h-[72px] items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur-xl sm:px-6">
      <button type="button" data-sidebar-open class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-brand-300 hover:text-brand-700 lg:hidden" aria-label="Buka menu">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>

      <div class="min-w-0">
        <p class="truncate font-display text-base font-extrabold text-slate-900 sm:text-lg"><?= e($pageTitle) ?></p>
        <p class="hidden text-xs font-semibold text-slate-400 sm:block">
          <?= e(format_date(now(), 'full')) ?>
        </p>
      </div>

      <div class="ml-auto flex items-center gap-2 sm:gap-3">
        <a href="<?= url('admin/posts.php?action=create') ?>" class="btn btn-primary hidden !px-4 !py-2.5 sm:inline-flex">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
          Tulis Konten
        </a>

        <div class="group relative">
          <button type="button" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white py-1.5 pl-1.5 pr-3 transition hover:border-brand-300">
            <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-lg bg-gradient-to-br from-brand-500 to-indigo-700 text-xs font-extrabold text-white">
              <?= e(initials($currentUser['name'])) ?>
            </span>
            <span class="hidden text-left leading-tight sm:block">
              <span class="block text-xs font-extrabold text-slate-800"><?= e($currentUser['name']) ?></span>
              <span class="block text-[10px] font-bold uppercase tracking-wider text-brand-600"><?= e($currentUser['role']) ?></span>
            </span>
            <svg class="h-3.5 w-3.5 text-slate-400 transition group-hover:rotate-180" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
          </button>
          <div class="invisible absolute right-0 top-full z-50 w-52 pt-3 opacity-0 transition-all duration-200 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
            <div class="rounded-2xl border border-slate-100 bg-white p-2 shadow-lift">
              <div class="border-b border-slate-100 px-3 py-2">
                <p class="truncate text-xs font-bold text-slate-800"><?= e($currentUser['email'] ?? '-') ?></p>
                <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400"><?= e($currentUser['username']) ?></p>
              </div>
              <a href="<?= url('admin/settings.php') ?>" class="mt-1 block rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-brand-50 hover:text-brand-700">Pengaturan Situs</a>
              <a href="<?= url('admin/logout.php') ?>" class="block rounded-xl px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">Keluar</a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Konten halaman -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8">
