<?php
/**
 * =============================================================
 *  FOOTER PUBLIK  (menutup <main> yang dibuka header.php)
 *  Berisi: CTA, footer, modal, toast, tombol kembali ke atas
 * =============================================================
 */
?>
</main>

<!-- ============ CTA ============ -->
<section class="relative overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-night py-16 sm:py-20">
  <div class="hero-grid absolute inset-0"></div>
  <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-gold-400/20 blur-3xl"></div>
  <div class="absolute -bottom-20 left-1/4 h-72 w-72 rounded-full bg-brand-400/25 blur-3xl"></div>

  <div class="container-x relative">
    <div class="mx-auto max-w-3xl text-center" data-reveal>
      <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[.2em] text-gold-300">
        Periode <?= e(get_setting('period', '2026/2027')) ?>
      </span>
      <h2 class="mt-5 text-3xl font-extrabold leading-tight text-white sm:text-4xl lg:text-5xl text-balance">
        Punya ide kegiatan atau karya untuk dibagikan?
      </h2>
      <p class="mx-auto mt-4 max-w-2xl text-base text-white/70 sm:text-lg">
        Kirim proposal, dokumentasi, atau aspirasi kamu. BEM &amp; Himpunan Mahasiswa Politeknik PGRI Banten siap menampung dan menyalurkannya.
      </p>
      <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        <a href="<?= e(get_setting('whatsapp', '#')) ?>" target="_blank" rel="noopener" class="btn-gold">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2Zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1a17 17 0 0 1-6.8-6c-.5-.9-.8-1.8-.8-2.7 0-.9.5-1.7 1-2 .4-.3.9-.4 1.2-.4h.9c.3 0 .7 0 1 .8l.8 2c.1.2 0 .5-.1.7l-.5.6c-.2.2-.3.4-.1.7a10.6 10.6 0 0 0 4.6 4c.3.1.5.1.7-.1l.8-1c.2-.3.5-.3.8-.2l1.9.9c.3.2.5.3.5.5Z"/></svg>
          Kirim Pesan
        </a>
        <a href="<?= url('tentang.php') ?>" class="btn-ghost">Kenali Organisasi Kami</a>
      </div>
    </div>
  </div>
</section>

<!-- ============ FOOTER ============ -->
<footer class="bg-night text-white/70">
  <div class="container-x grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-12">

    <!-- Brand -->
    <div class="lg:col-span-4">
      <div class="flex items-center gap-3">
        <img src="<?= url('assets/img/logo-white.svg') ?>" alt="Logo BEM POLGRI" class="h-12 w-12">
        <div class="leading-tight">
          <p class="font-display text-base font-extrabold text-white"><?= e(get_setting('site_short', 'BEM POLGRI')) ?></p>
          <p class="text-[11px] font-bold uppercase tracking-[.18em] text-gold-400">Politeknik PGRI Banten</p>
        </div>
      </div>
      <p class="mt-5 text-sm leading-relaxed text-white/60">
        <?= e(get_setting('site_description')) ?>
      </p>
      <div class="mt-6 flex flex-wrap gap-2.5">
        <?php
        $socials = [
            ['instagram', 'Instagram'],
            ['youtube',   'YouTube'],
            ['tiktok',    'TikTok'],
            ['twitter',   'X / Twitter'],
            ['facebook',  'Facebook'],
            ['whatsapp',  'WhatsApp'],
        ];
        foreach ($socials as [$key, $label]):
            $link = get_setting($key);
            if ($link === '') { continue; }
            ?>
            <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"
               class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/12 bg-white/5 text-white/70 transition hover:-translate-y-1 hover:border-gold-400/60 hover:bg-gold-400 hover:text-night">
              <svg class="h-4.5 w-4.5 h-[18px] w-[18px]" fill="currentColor" viewBox="0 0 24 24"><?= social_icon($key) ?></svg>
            </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Link cepat -->
    <div class="lg:col-span-2">
      <h3 class="font-display text-sm font-extrabold uppercase tracking-[.16em] text-white">Link Cepat</h3>
      <ul class="mt-5 space-y-3 text-sm">
        <li><a class="transition hover:text-gold-400" href="<?= url('index.php') ?>">Beranda</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('berita.php') ?>">Berita Kampus</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('artikel.php') ?>">Artikel &amp; Opini</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('agenda.php') ?>">Agenda Kegiatan</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('tentang.php') ?>">Tentang</a></li>
      </ul>
    </div>

    <!-- Media -->
    <div class="lg:col-span-2">
      <h3 class="font-display text-sm font-extrabold uppercase tracking-[.16em] text-white">Media</h3>
      <ul class="mt-5 space-y-3 text-sm">
        <li><a class="transition hover:text-gold-400" href="<?= url('galeri.php') ?>">Arsip Album</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('video.php') ?>">Video Kampus</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('struktur.php') ?>">Struktur BEM &amp; HM</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= url('ukm.php') ?>">Unit Kegiatan Mahasiswa</a></li>
        <li><a class="transition hover:text-gold-400" href="<?= e(get_setting('campus_url', 'https://polgri.ac.id')) ?>" target="_blank" rel="noopener">Situs Kampus POLGRI</a></li>
      </ul>
    </div>

    <!-- Kontak -->
    <div class="lg:col-span-4">
      <h3 class="font-display text-sm font-extrabold uppercase tracking-[.16em] text-white">Kontak Kami</h3>
      <ul class="mt-5 space-y-4 text-sm">
        <li class="flex gap-3">
          <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/8 text-gold-400">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
          </span>
          <a class="flex-1 transition hover:text-gold-400" href="<?= e(get_setting('maps_url', '#')) ?>" target="_blank" rel="noopener">
            <?= e(get_setting('address')) ?>
          </a>
        </li>
        <li class="flex gap-3">
          <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/8 text-gold-400">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.6a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.15l-1.7.85a12 12 0 005.6 5.6l.85-1.7a1 1 0 011.15-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2A16 16 0 013 5z"/></svg>
          </span>
          <div>
            <a class="block transition hover:text-gold-400" href="tel:<?= preg_replace('/[^0-9+]/', '', get_setting('campus_phone')) ?>"><?= e(get_setting('campus_phone')) ?></a>
            <a class="block text-white/50 transition hover:text-gold-400" href="mailto:<?= e(get_setting('contact_email')) ?>"><?= e(get_setting('contact_email')) ?></a>
          </div>
        </li>
        <li class="flex gap-3">
          <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/8 text-gold-400">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </span>
          <span>Sekretariat BEM:<br><span class="text-white/50">Gedung Serbaguna Lantai 2, kampus POLGRI</span></span>
        </li>
      </ul>
    </div>
  </div>

  <div class="border-t border-white/10">
    <div class="container-x flex flex-col items-center justify-between gap-3 py-6 text-xs sm:flex-row">
      <p class="text-white/50">
        &copy; <?= date('Y') ?> <?= e(get_setting('site_name')) ?>. Hak cipta dilindungi.
      </p>
      <p class="text-white/40">
        <?= e(get_setting('footer_text')) ?>
      </p>
    </div>
  </div>
</footer>

<!-- ============ MODAL PENCARIAN ============ -->
<div class="modal" id="searchModal" role="dialog" aria-modal="true" aria-label="Pencarian">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-panel max-w-xl overflow-hidden">
    <div class="bg-gradient-to-r from-brand-700 to-indigo-800 px-6 py-5">
      <div class="flex items-center justify-between">
        <h3 class="font-display text-lg font-extrabold text-white">Cari di Situs Ini</h3>
        <button type="button" class="modal-close" data-modal-close aria-label="Tutup">&times;</button>
      </div>
      <p class="mt-1 text-sm text-white/70">Temukan berita, artikel, agenda, album, dan video.</p>
    </div>
    <form action="<?= url('cari.php') ?>" method="get" class="p-6">
      <label class="field-label" for="searchInput">Kata kunci</label>
      <div class="flex gap-2">
        <input type="search" name="q" id="searchInput" class="field" placeholder="Contoh: pelantikan, workshop, UKM..." autocomplete="off" required>
        <button type="submit" class="btn-primary shrink-0">Cari</button>
      </div>
      <div class="mt-4 flex flex-wrap gap-2">
        <span class="text-xs font-semibold text-slate-500">Pencarian populer:</span>
        <?php foreach (['PKKMB', 'pelantikan', 'kunjungan industri', 'bakti sosial', 'UKM'] as $kw): ?>
          <button type="button" data-search-term="<?= e($kw) ?>" class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">
            <?= e($kw) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </form>
  </div>
</div>

<!-- ============ MODAL KONFIRMASI (alert hapus) ============ -->
<div class="modal" id="confirmModal" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-panel max-w-md p-7 text-center">
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600" id="confirmIcon">
      <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
    </div>
    <h3 class="mt-5 font-display text-xl font-extrabold text-slate-900" id="confirmTitle">Konfirmasi Tindakan</h3>
    <p class="mt-2 text-sm leading-relaxed text-slate-500" id="confirmMessage">Apakah kamu yakin melanjutkan tindakan ini?</p>
    <div class="mt-6 flex flex-col gap-2 sm:flex-row">
      <button type="button" class="btn-light flex-1" data-modal-close>Batal</button>
      <button type="button" class="btn flex-1 bg-rose-600 text-white shadow-lg shadow-rose-600/25 hover:bg-rose-700" id="confirmAccept">Ya, Lanjutkan</button>
    </div>
  </div>
</div>

<!-- ============ MODAL VIDEO ============ -->
<div class="modal" id="videoModal" role="dialog" aria-modal="true" aria-label="Putar video">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-panel max-w-4xl overflow-hidden !bg-night p-0">
    <div class="flex items-center justify-between px-5 py-3">
      <p class="truncate pr-4 text-sm font-bold text-white" id="videoModalTitle">Video</p>
      <button type="button" class="modal-close" data-modal-close aria-label="Tutup video">&times;</button>
    </div>
    <div class="relative aspect-video w-full bg-black">
      <iframe id="videoFrame" class="absolute inset-0 h-full w-full" src="about:blank" title="Video"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
    </div>
  </div>
</div>

<!-- ============ LIGHTBOX GALERI ============ -->
<div class="modal" id="lightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-panel relative max-w-5xl overflow-hidden !bg-transparent p-0 shadow-none">
    <button type="button" class="modal-close absolute right-3 top-3 z-10" data-modal-close aria-label="Tutup">&times;</button>
    <img id="lightboxImage" src="" alt="" class="max-h-[75vh] w-full rounded-2xl object-contain">
    <div class="mt-3 flex items-center justify-between gap-4 rounded-2xl bg-white/95 px-4 py-3 backdrop-blur">
      <button type="button" id="lightboxPrev" class="page-btn" aria-label="Sebelumnya">&larr; Prev</button>
      <p class="flex-1 text-center text-sm font-semibold text-slate-700" id="lightboxCaption"></p>
      <button type="button" id="lightboxNext" class="page-btn" aria-label="Berikutnya">Next &rarr;</button>
    </div>
  </div>
</div>

<!-- ============ TOAST / ALERT ============ -->
<div id="toastContainer" class="pointer-events-none fixed bottom-5 right-5 z-[120] flex w-[calc(100vw-2.5rem)] max-w-sm flex-col gap-3"></div>

<!-- ============ KEMBALI KE ATAS ============ -->
<button id="backToTop" type="button" aria-label="Kembali ke atas"
        class="fixed bottom-6 left-6 z-40 hidden h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-600 to-indigo-700 text-white shadow-lift transition-all duration-300 hover:-translate-y-1">
  <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
</button>

<script>
window.__FLASH__ = <?= json_encode(get_flashes(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.__BASE__  = <?= json_encode(BASE_URL) ?>;
</script>
<script src="<?= url('assets/js/app.js') ?>?v=<?= APP_VERSION ?>" defer></script>
</body>
</html>
