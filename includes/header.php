<?php
/**
 * =============================================================
 *  HEADER PUBLIK
 *  Variabel opsional sebelum include:
 *    $pageTitle       : string  judul halaman
 *    $pageDescription : string  deskripsi SEO
 *    $active          : string  kunci menu aktif
 *                         (beranda|berita|artikel|agenda|galeri|video|struktur|ukm|tentang|cari)
 *    $bodyClass       : string  kelas tambahan pada <body>
 * =============================================================
 */

$pageTitle       = $pageTitle       ?? '';
$pageDescription = $pageDescription ?? '';
$active          = $active          ?? '';
$bodyClass       = $bodyClass       ?? '';

$fullTitle = $pageTitle !== ''
    ? $pageTitle . ' | ' . get_setting('site_short', 'BEM POLGRI') . ' - Politeknik PGRI Banten'
    : get_setting('site_name', 'BEM & Himpunan Mahasiswa POLGRI');

if ($pageDescription === '') {
    $pageDescription = get_setting('site_description');
}

$socialImage = url('assets/img/logo.svg');

/** Menandai menu aktif */
$isActive = function (string $key) use ($active): string {
    $group = [
        'berita'  => ['berita', 'artikel', 'detail'],
        'galeri'  => ['galeri', 'album', 'video'],
        'struktur'=> ['struktur', 'ukm'],
    ];
    if ($active === $key) {
        return ' is-active';
    }
    foreach ($group as $g => $keys) {
        if ($g === $key && in_array($active, $keys, true)) {
            return ' is-active';
        }
    }
    return '';
};
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($pageDescription) ?>">
<meta name="theme-color" content="#141c52">
<meta name="author" content="BEM Politeknik PGRI Banten">
<meta name="robots" content="index, follow">

<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(get_setting('site_name')) ?>">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e($pageDescription) ?>">
<meta property="og:image" content="<?= e($socialImage) ?>">
<meta property="og:locale" content="id_ID">
<meta name="twitter:card" content="summary_large_image">

<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
<link rel="apple-touch-icon" href="<?= url('assets/img/logo.svg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= APP_VERSION ?>">
</head>
<body class="<?= e($bodyClass) ?> overflow-x-hidden">

<!-- ============ LOADER HALAMAN ============ -->
<div id="pageLoader" class="fixed inset-0 z-[999] flex items-center justify-center bg-night transition-opacity duration-500">
  <div class="flex flex-col items-center gap-4">
    <img src="<?= url('assets/img/logo.svg') ?>" alt="" class="h-16 w-16 animate-bounce">
    <div class="h-1 w-40 overflow-hidden rounded-full bg-white/15">
      <div class="h-full w-1/3 animate-shimmer rounded-full bg-gradient-to-r from-brand-400 via-gold-400 to-brand-400"></div>
    </div>
    <p class="text-xs font-bold uppercase tracking-[.3em] text-white/60">Memuat</p>
  </div>
</div>

<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-bold">
  Lompat ke konten
</a>

<!-- ============ NAVBAR ============ -->
<header id="navbar" class="sticky top-0 z-50 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl transition-all duration-300">
  <div class="container-x flex h-[72px] items-center justify-between gap-4">

    <!-- Logo -->
    <a href="<?= url('index.php') ?>" class="group flex shrink-0 items-center gap-3">
      <span class="relative flex h-11 w-11 items-center justify-center overflow-hidden rounded-2xl shadow-lg shadow-brand-600/25 transition-transform duration-300 group-hover:-translate-y-0.5 group-hover:rotate-3">
        <img src="<?= url('assets/img/logo.svg') ?>" alt="Logo BEM POLGRI" class="h-11 w-11">
      </span>
      <span class="flex flex-col leading-none">
        <span class="font-display text-[15px] font-extrabold tracking-tight text-slate-900 sm:text-base">
          BEM &amp; Himpunan
        </span>
        <span class="mt-1 text-[10px] font-bold uppercase tracking-[.2em] text-brand-600">
          Politeknik PGRI Banten
        </span>
      </span>
    </a>

    <!-- Menu utama (desktop) -->
    <nav class="hidden items-center lg:flex" aria-label="Menu utama">
      <a href="<?= url('index.php') ?>" class="nav-link<?= $isActive('beranda') ?>">Beranda</a>

      <div class="group relative">
        <button type="button" class="nav-link flex items-center gap-1<?= $isActive('berita') ?>" aria-haspopup="true">
          Berita
          <svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:rotate-180" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
        </button>
        <div class="invisible absolute left-0 top-full z-50 pt-3 opacity-0 translate-y-2 transition-all duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
          <div class="w-60 rounded-2xl border border-slate-100 bg-white p-2 shadow-lift">
            <a href="<?= url('berita.php') ?>" class="flex items-start gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-50">
              <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 12h10"/></svg>
              </span>
              <span>
                <span class="block text-sm font-bold text-slate-800">Berita Kampus</span>
                <span class="block text-xs text-slate-500">Liputan kegiatan &amp; pengumuman</span>
              </span>
            </a>
            <a href="<?= url('artikel.php') ?>" class="flex items-start gap-3 rounded-xl px-3 py-2.5 transition hover:bg-brand-50">
              <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gold-100 text-gold-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
              </span>
              <span>
                <span class="block text-sm font-bold text-slate-800">Artikel &amp; Opini</span>
                <span class="block text-xs text-slate-500">Gagasan dan panduan mahasiswa</span>
              </span>
            </a>
          </div>
        </div>
      </div>

      <a href="<?= url('agenda.php') ?>" class="nav-link<?= $isActive('agenda') ?>">Agenda</a>

      <div class="group relative">
        <button type="button" class="nav-link flex items-center gap-1<?= $isActive('galeri') ?>" aria-haspopup="true">
          Galeri
          <svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:rotate-180" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
        </button>
        <div class="invisible absolute left-0 top-full z-50 pt-3 opacity-0 translate-y-2 transition-all duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
          <div class="w-56 rounded-2xl border border-slate-100 bg-white p-2 shadow-lift">
            <a href="<?= url('galeri.php') ?>" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-800 transition hover:bg-brand-50 hover:text-brand-700">Arsip Album Foto</a>
            <a href="<?= url('video.php') ?>" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-800 transition hover:bg-brand-50 hover:text-brand-700">Video Kampus</a>
          </div>
        </div>
      </div>

      <div class="group relative">
        <button type="button" class="nav-link flex items-center gap-1<?= $isActive('struktur') ?>" aria-haspopup="true">
          Struktur
          <svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:rotate-180" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
        </button>
        <div class="invisible absolute left-0 top-full z-50 pt-3 opacity-0 translate-y-2 transition-all duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
          <div class="w-64 rounded-2xl border border-slate-100 bg-white p-2 shadow-lift">
            <a href="<?= url('struktur.php') ?>" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-800 transition hover:bg-brand-50 hover:text-brand-700">BEM &amp; Himpunan Mahasiswa</a>
            <a href="<?= url('struktur.php') ?>#himpunan" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-800 transition hover:bg-brand-50 hover:text-brand-700">Himpunan per Program Studi</a>
            <a href="<?= url('ukm.php') ?>" class="block rounded-xl px-3 py-2.5 text-sm font-bold text-slate-800 transition hover:bg-brand-50 hover:text-brand-700">Unit Kegiatan Mahasiswa</a>
          </div>
        </div>
      </div>

      <a href="<?= url('tentang.php') ?>" class="nav-link<?= $isActive('tentang') ?>">Tentang</a>
    </nav>

    <!-- Aksi -->
    <div class="flex items-center gap-2">
      <button type="button" data-modal-open="searchModal"
              class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:border-brand-300 hover:text-brand-700 hover:shadow-md"
              aria-label="Cari">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
      </button>

      <a href="<?= e(get_setting('whatsapp', '#')) ?>" target="_blank" rel="noopener"
         class="btn btn-primary hidden !px-5 !py-2.5 sm:inline-flex">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2Zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1a17 17 0 0 1-6.8-6c-.5-.9-.8-1.8-.8-2.7 0-.9.5-1.7 1-2 .4-.3.9-.4 1.2-.4h.9c.3 0 .7 0 1 .8l.8 2c.1.2 0 .5-.1.7l-.5.6c-.2.2-.3.4-.1.7a10.6 10.6 0 0 0 4.6 4c.3.1.5.1.7-.1l.8-1c.2-.3.5-.3.8-.2l1.9.9c.3.2.5.3.5.5Z"/></svg>
        Hubungi Kami
      </a>

      <button type="button" id="mobileToggle"
              class="flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:border-brand-300 hover:text-brand-700 lg:hidden"
              aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
          <path id="iconMenu" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
          <path id="iconClose" class="hidden" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
        </svg>
      </button>
    </div>
  </div>

  <!-- ============ MENU MOBILE ============ -->
  <div id="mobileMenu" class="hidden border-t border-slate-100 bg-white lg:hidden">
    <nav class="container-x flex flex-col gap-1 py-4" aria-label="Menu mobile">
      <a href="<?= url('index.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $isActive('beranda') ?>">Beranda</a>
      <a href="<?= url('berita.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $isActive('berita') ?>">Berita Kampus</a>
      <a href="<?= url('artikel.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $active === 'artikel' ? ' is-active text-brand-700' : '' ?>">Artikel &amp; Opini</a>
      <a href="<?= url('agenda.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $isActive('agenda') ?>">Agenda Kegiatan</a>
      <a href="<?= url('galeri.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $isActive('galeri') ?>">Arsip Album Foto</a>
      <a href="<?= url('video.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $active === 'video' ? ' is-active text-brand-700' : '' ?>">Video Kampus</a>
      <a href="<?= url('struktur.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $isActive('struktur') ?>">Struktur BEM &amp; Himpunan</a>
      <a href="<?= url('ukm.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $active === 'ukm' ? ' is-active text-brand-700' : '' ?>">Unit Kegiatan Mahasiswa</a>
      <a href="<?= url('tentang.php') ?>" class="rounded-xl px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-brand-50 hover:text-brand-700<?= $isActive('tentang') ?>">Tentang</a>
      <a href="<?= e(get_setting('whatsapp', '#')) ?>" target="_blank" rel="noopener" class="btn btn-primary mt-2 w-full">Hubungi Kami</a>
    </nav>
  </div>
</header>

<!-- ============ KONTEN ============ -->
<main id="konten">
