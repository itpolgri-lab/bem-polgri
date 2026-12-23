<?php
/**
 * =============================================================
 *  FOOTER ADMIN (menutup <main>, modal konfirmasi, toast, skrip)
 * =============================================================
 */
?>
    </main>
  </div>
</div>

<!-- ============ MODAL KONFIRMASI ============ -->
<div class="modal" id="confirmModal" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle">
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-panel max-w-md p-7 text-center">
    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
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

<!-- ============ TOAST ============ -->
<div id="toastContainer" class="pointer-events-none fixed bottom-5 right-5 z-[120] flex w-[calc(100vw-2.5rem)] max-w-sm flex-col gap-3"></div>

<script>
window.__FLASH__ = <?= json_encode(get_flashes(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.__BASE__  = <?= json_encode(BASE_URL) ?>;
</script>
<script src="<?= url('assets/js/app.js') ?>?v=<?= APP_VERSION ?>" defer></script>
<script src="<?= url('assets/js/admin.js') ?>?v=<?= APP_VERSION ?>" defer></script>
</body>
</html>
