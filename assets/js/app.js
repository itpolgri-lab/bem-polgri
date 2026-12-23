/* =============================================================
 *  APP.JS - Website BEM & Himpunan Mahasiswa POLGRI
 *  Animasi scroll, modal, alert toast, lightbox, dan lainnya.
 *  Vanilla JavaScript - tanpa dependensi eksternal.
 * ============================================================= */
(function () {
  'use strict';

  const $  = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* -------------------------------------------------------
   *  1. LOADER HALAMAN
   * ------------------------------------------------------- */
  function hideLoader() {
    const loader = $('#pageLoader');
    if (!loader) return;
    loader.style.opacity = '0';
    setTimeout(() => loader.remove(), 550);
  }
  window.addEventListener('load', () => setTimeout(hideLoader, 250));
  setTimeout(hideLoader, 3500); // jaring pengaman

  /* -------------------------------------------------------
   *  2. NAVBAR & MENU MOBILE
   * ------------------------------------------------------- */
  const navbar = $('#navbar');
  const onScrollNav = () => {
    if (!navbar) return;
    navbar.classList.toggle('shadow-soft', window.scrollY > 12);
    navbar.classList.toggle('bg-white/95', window.scrollY > 12);
  };
  onScrollNav();
  window.addEventListener('scroll', onScrollNav, { passive: true });

  const mobileToggle = $('#mobileToggle');
  const mobileMenu   = $('#mobileMenu');
  if (mobileToggle && mobileMenu) {
    mobileToggle.addEventListener('click', () => {
      const open = mobileMenu.classList.toggle('hidden') === false;
      mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      const menuIcon  = $('#iconMenu');
      const closeIcon = $('#iconClose');
      if (menuIcon && closeIcon) {
        menuIcon.classList.toggle('hidden', open);
        closeIcon.classList.toggle('hidden', !open);
      }
    });
    $$('#mobileMenu a').forEach((a) => a.addEventListener('click', () => {
      mobileMenu.classList.add('hidden');
      mobileToggle.setAttribute('aria-expanded', 'false');
      const menuIcon  = $('#iconMenu');
      const closeIcon = $('#iconClose');
      if (menuIcon && closeIcon) { menuIcon.classList.remove('hidden'); closeIcon.classList.add('hidden'); }
    }));
  }

  /* -------------------------------------------------------
   *  3. SCROLL REVEAL + COUNTER
   * ------------------------------------------------------- */
  const revealEls = $$('[data-reveal]');
  if ('IntersectionObserver' in window && revealEls.length) {
    revealEls.forEach((el) => {
      const delay = el.getAttribute('data-delay');
      if (delay) el.style.setProperty('--reveal-delay', delay + 'ms');
      // stagger otomatis untuk anak-anak di dalam container
      const stagger = el.getAttribute('data-stagger');
      if (stagger) {
        Array.from(el.children).forEach((child, i) => {
          child.setAttribute('data-reveal', '');
          child.style.setProperty('--reveal-delay', (i * parseInt(stagger, 10)) + 'ms');
        });
      }
    });
    const io = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

    $$('[data-reveal]').forEach((el) => io.observe(el));
  } else {
    $$('[data-reveal]').forEach((el) => el.classList.add('is-visible'));
  }

  // Angka berjalan (counter)
  const counters = $$('[data-count]');
  if (counters.length && 'IntersectionObserver' in window) {
    const easeOut = (t) => 1 - Math.pow(1 - t, 4);
    const runCounter = (el) => {
      const target  = parseFloat(el.getAttribute('data-count')) || 0;
      const suffix  = el.getAttribute('data-suffix') || '';
      const prefix  = el.getAttribute('data-prefix') || '';
      const dur     = parseInt(el.getAttribute('data-duration') || '1600', 10);
      const start   = performance.now();
      const tick = (now) => {
        const p = Math.min(1, (now - start) / dur);
        const val = Math.round(target * easeOut(p));
        el.textContent = prefix + val.toLocaleString('id-ID') + suffix;
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    };
    const cio = new IntersectionObserver((entries, obs) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) { runCounter(entry.target); obs.unobserve(entry.target); }
      });
    }, { threshold: 0.5 });
    counters.forEach((el) => cio.observe(el));
  }

  /* -------------------------------------------------------
   *  4. MODAL DASAR
   * ------------------------------------------------------- */
  let lastFocused = null;

  function openModal(id) {
    const modal = typeof id === 'string' ? document.getElementById(id) : id;
    if (!modal) return;
    lastFocused = document.activeElement;
    modal.classList.add('is-open');
    document.documentElement.style.overflow = 'hidden';
    const focusable = modal.querySelector('input, button, a, select, textarea');
    if (focusable) setTimeout(() => focusable.focus(), 120);
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.classList.remove('is-open');
    if (!document.querySelector('.modal.is-open')) {
      document.documentElement.style.overflow = '';
    }
    // bersihkan konten dinamis
    const frame = modal.querySelector('iframe');
    if (frame) frame.src = 'about:blank';
    if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
  }

  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
      e.preventDefault();
      openModal(opener.getAttribute('data-modal-open'));
      return;
    }
    const closer = e.target.closest('[data-modal-close]');
    if (closer) {
      e.preventDefault();
      closeModal(closer.closest('.modal'));
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const open = document.querySelector('.modal.is-open');
      if (open) closeModal(open);
    }
  });

  // klik di area gelap untuk menutup
  $$('.modal').forEach((modal) => {
    modal.addEventListener('mousedown', (e) => {
      if (e.target === modal || e.target.classList.contains('modal-backdrop')) closeModal(modal);
    });
  });

  /* -------------------------------------------------------
   *  5. TOAST / ALERT
   * ------------------------------------------------------- */
  const ICONS = {
    success: '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>',
    error:   '<path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>',
    warning: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>',
    info:    '<path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
  };
  const TITLES = { success: 'Berhasil', error: 'Gagal', warning: 'Perhatian', info: 'Informasi' };

  function toast(type, message, duration = 4600) {
    const box = $('#toastContainer');
    if (!box) return;
    type = ICONS[type] ? type : 'info';
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.setAttribute('role', 'status');
    el.innerHTML =
      '<span class="toast-icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">' + (ICONS[type]) + '</svg></span>' +
      '<span class="flex-1">' +
        '<span class="block text-sm font-bold text-slate-800">' + (TITLES[type]) + '</span>' +
        '<span class="mt-0.5 block text-sm leading-snug text-slate-500"></span>' +
      '</span>' +
      '<button type="button" class="ml-1 text-slate-400 transition hover:text-slate-700" aria-label="Tutup">' +
        '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>' +
      '</button>' +
      '<span class="toast-bar"></span>';
    el.querySelector('span:nth-child(2) span:last-child').textContent = message;
    el.querySelector('button').addEventListener('click', () => dismiss(el));
    box.appendChild(el);

    const timer = setTimeout(() => dismiss(el), duration);
    function dismiss(node) {
      clearTimeout(timer);
      if (!node.parentNode) return;
      node.classList.add('is-leaving');
      setTimeout(() => node.remove(), 340);
    }
  }
  window.toast = toast;

  document.addEventListener('DOMContentLoaded', () => {
    (window.__FLASH__ || []).forEach((f, i) => {
      setTimeout(() => toast(f.type || 'info', f.message || ''), i * 220);
    });
  });

  /* -------------------------------------------------------
   *  6. KONFIRMASI SEBELUM HAPUS / AKSI PENTING
   * ------------------------------------------------------- */
  let confirmCallback = null;

  function askConfirm(message, title, onYes) {
    const modal = $('#confirmModal');
    if (!modal) { if (window.confirm(message)) onYes(); return; }
    $('#confirmTitle').textContent   = title || 'Konfirmasi Tindakan';
    $('#confirmMessage').textContent = message || 'Apakah kamu yakin melanjutkan tindakan ini?';
    confirmCallback = onYes;
    openModal(modal);
  }
  window.askConfirm = askConfirm;

  const acceptBtn = $('#confirmAccept');
  if (acceptBtn) {
    acceptBtn.addEventListener('click', () => {
      const cb = confirmCallback;
      confirmCallback = null;
      closeModal($('#confirmModal'));
      if (typeof cb === 'function') setTimeout(cb, 180);
    });
  }

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[data-confirm]');
    if (link) {
      e.preventDefault();
      askConfirm(link.dataset.confirm, link.dataset.confirmTitle, () => { window.location.href = link.href; });
      return;
    }
    const submitBtn = e.target.closest('button[data-confirm-submit], input[data-confirm-submit]');
    if (submitBtn) {
      const form = submitBtn.closest('form');
      if (form && !form._confirmed) {
        e.preventDefault();
        askConfirm(submitBtn.dataset.confirm, submitBtn.dataset.confirmTitle, () => {
          form._confirmed = '1';
          form.submit();
        });
      }
    }
  }, true);

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.hasAttribute('data-confirm') && !form._confirmed) {
      e.preventDefault();
      askConfirm(form.dataset.confirm, form.dataset.confirmTitle, () => {
        form._confirmed = '1';
        form.submit();
      });
    }
  }, true);

  /* -------------------------------------------------------
   *  7. MODAL VIDEO
   * ------------------------------------------------------- */
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-video]');
    if (!trigger) return;
    e.preventDefault();
    const modal = $('#videoModal');
    const frame = $('#videoFrame');
    if (!modal || !frame) return;
    const src = trigger.getAttribute('data-video');
    if (!src) { toast('warning', 'Tautan video belum tersedia.'); return; }
    $('#videoModalTitle').textContent = trigger.getAttribute('data-video-title') || 'Video Kampus';
    frame.src = src;
    openModal(modal);
  });

  /* -------------------------------------------------------
   *  8. LIGHTBOX GALERI
   * ------------------------------------------------------- */
  let lightboxItems = [];
  let lightboxIndex = 0;

  function renderLightbox() {
    const item = lightboxItems[lightboxIndex];
    if (!item) return;
    $('#lightboxImage').src = item.src;
    $('#lightboxImage').alt = item.caption || 'Foto galeri';
    $('#lightboxCaption').textContent = item.caption || ('Foto ' + (lightboxIndex + 1) + ' dari ' + lightboxItems.length);
  }

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-lightbox]');
    if (!trigger) return;
    e.preventDefault();
    const group = trigger.getAttribute('data-group') || 'default';
    lightboxItems = $$('[data-lightbox][data-group="' + group + '"]').map((el) => ({
      src: el.getAttribute('data-lightbox'),
      caption: el.getAttribute('data-caption') || '',
    }));
    const src = trigger.getAttribute('data-lightbox');
    lightboxIndex = Math.max(0, lightboxItems.findIndex((i) => i.src === src));
    renderLightbox();
    openModal($('#lightbox'));
  });

  const prevBtn = $('#lightboxPrev');
  const nextBtn = $('#lightboxNext');
  if (prevBtn) prevBtn.addEventListener('click', () => {
    lightboxIndex = (lightboxIndex - 1 + lightboxItems.length) % lightboxItems.length;
    renderLightbox();
  });
  if (nextBtn) nextBtn.addEventListener('click', () => {
    lightboxIndex = (lightboxIndex + 1) % lightboxItems.length;
    renderLightbox();
  });
  document.addEventListener('keydown', (e) => {
    const lb = $('#lightbox');
    if (!lb || !lb.classList.contains('is-open')) return;
    if (e.key === 'ArrowLeft'  && prevBtn) prevBtn.click();
    if (e.key === 'ArrowRight' && nextBtn) nextBtn.click();
  });

  /* -------------------------------------------------------
   *  9. PENCARIAN CEPAT
   * ------------------------------------------------------- */
  const searchInput = $('#searchInput');
  $$('[data-search-term]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!searchInput) return;
      searchInput.value = btn.getAttribute('data-search-term');
      searchInput.focus();
    });
  });

  /* -------------------------------------------------------
   *  10. TOMBOL KEMBALI KE ATAS
   * ------------------------------------------------------- */
  const backToTop = $('#backToTop');
  if (backToTop) {
    const onScrollTop = () => backToTop.classList.toggle('hidden', window.scrollY < 550);
    onScrollTop();
    window.addEventListener('scroll', onScrollTop, { passive: true });
    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  }

  /* -------------------------------------------------------
   *  11. TAB (BEM / HIMPUNAN / UKM)
   * ------------------------------------------------------- */
  $$('[data-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
      const target = tab.getAttribute('data-tab');
      const scope  = tab.closest('[data-tabs]') || document;
      $$('[data-tab]', scope).forEach((t) => {
        const on = t === tab;
        t.classList.toggle('is-active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      $$('[data-tab-panel]', scope).forEach((panel) => {
        panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== target);
      });
    });
  });

  /* -------------------------------------------------------
   *  12. EFEK PARALLAX MOUSEPAD (HERO)
   * ------------------------------------------------------- */
  $$('[data-parallax]').forEach((wrap) => {
    const layers = $$('[data-depth]', wrap);
    if (!layers.length) return;
    wrap.addEventListener('mousemove', (e) => {
      const rect = wrap.getBoundingClientRect();
      const x = (e.clientX - rect.left) / rect.width - 0.5;
      const y = (e.clientY - rect.top) / rect.height - 0.5;
      layers.forEach((layer) => {
        const d = parseFloat(layer.getAttribute('data-depth')) || 10;
        layer.style.transform = 'translate3d(' + (x * d) + 'px,' + (y * d) + 'px,0)';
      });
    });
    wrap.addEventListener('mouseleave', () => {
      layers.forEach((layer) => { layer.style.transform = 'translate3d(0,0,0)'; });
    });
  });

  /* -------------------------------------------------------
   *  13. SMOOTH SCROLL UNTUK ANCHOR
   * ------------------------------------------------------- */
  document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a) return;
    const id = a.getAttribute('href');
    if (!id || id === '#') return;
    const target = document.querySelector(id);
    if (!target) return;
    e.preventDefault();
    const top = target.getBoundingClientRect().top + window.scrollY - 90;
    window.scrollTo({ top, behavior: 'smooth' });
    history.replaceState(null, '', id);
  });

  /* -------------------------------------------------------
   *  14. AUTO-LENGKAPI TANGGAL HARI INI (form admin)
   * ------------------------------------------------------- */
  $$('input[data-today]').forEach((input) => {
    if (!input.value) input.value = new Date().toISOString().slice(0, 10);
  });

})();
