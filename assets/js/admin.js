/* =============================================================
 *  ADMIN.JS - interaksi panel admin
 *  Sidebar, pratinjau gambar, auto slug, editor teks sederhana.
 * ============================================================= */
(function () {
  'use strict';

  const $  = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* -------------------------------------------------------
   *  SIDEBAR (mobile)
   * ------------------------------------------------------- */
  const sidebar = $('#adminSidebar');
  const overlay = $('#sidebarOverlay');

  function openSidebar() {
    if (!sidebar) return;
    sidebar.classList.remove('-translate-x-full');
    if (overlay) overlay.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    if (!sidebar) return;
    sidebar.classList.add('-translate-x-full');
    if (overlay) overlay.classList.add('hidden');
    document.body.style.overflow = '';
  }

  $$('[data-sidebar-open]').forEach((btn) => btn.addEventListener('click', openSidebar));
  $$('[data-sidebar-close]').forEach((btn) => btn.addEventListener('click', closeSidebar));
  if (overlay) overlay.addEventListener('click', closeSidebar);
  window.addEventListener('resize', () => {
    if (window.innerWidth >= 1024) closeSidebar();
  });

  /* -------------------------------------------------------
   *  PRATINJAU GAMBAR UNGGAH
   * ------------------------------------------------------- */
  $$('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', () => {
      const target = document.querySelector(input.getAttribute('data-preview'));
      if (!target || !input.files || !input.files[0]) return;
      const reader = new FileReader();
      reader.onload = (e) => {
        target.src = e.target.result;
        target.classList.remove('hidden');
        const hint = target.parentElement.querySelector('[data-preview-hint]');
        if (hint) hint.classList.add('hidden');
      };
      reader.readAsDataURL(input.files[0]);
    });
  });

  /* -------------------------------------------------------
   *  AUTO SLUG (judul -> slug)
   * ------------------------------------------------------- */
  $$('[data-slug-source]').forEach((source) => {
    const target = document.querySelector(source.getAttribute('data-slug-source'));
    if (!target) return;
    let touched = target.value.trim() !== '';
    target.addEventListener('input', () => { touched = true; });
    source.addEventListener('input', () => {
      if (touched) return;
      target.value = slugify(source.value);
    });
  });

  function slugify(text) {
    return text
      .toString()
      .toLowerCase()
      .trim()
      .replace(/[^\w\s-]/g, '')
      .replace(/[\s_-]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  /* -------------------------------------------------------
   *  EDITOR TEKS (rich text sederhana tanpa pustaka)
   * ------------------------------------------------------- */
  $$('[data-editor]').forEach((editor) => {
    const toolbar = document.querySelector(editor.getAttribute('data-editor-toolbar'))
      || editor.previousElementSibling;

    if (toolbar) {
      $$('[data-cmd]', toolbar).forEach((btn) => {
        btn.addEventListener('mousedown', (e) => e.preventDefault()); // pertahankan seleksi
        btn.addEventListener('click', () => {
          const cmd  = btn.getAttribute('data-cmd');
          const val  = btn.getAttribute('data-val') || null;
          editor.focus();
          try {
            if (cmd === 'createLink') {
              const url = prompt('Masukkan tautan (https://...):', 'https://');
              if (url) document.execCommand('createLink', false, url);
            } else if (cmd === 'formatBlock') {
              document.execCommand('formatBlock', false, val || '<p>');
            } else if (cmd === 'removeFormat') {
              document.execCommand('removeFormat', false, null);
            } else {
              document.execCommand(cmd, false, val);
            }
          } catch (err) { /* abaikan */ }
          syncEditor(editor);
        });
      });
    }

    editor.addEventListener('input', () => syncEditor(editor));
    editor.addEventListener('blur', () => syncEditor(editor));
    syncEditor(editor);
  });

  function syncEditor(editor) {
    const hiddenName = editor.getAttribute('data-editor');
    const form = editor.closest('form');
    if (!form || !hiddenName) return;
    let hidden = form.querySelector('input[name="' + hiddenName + '"][data-editor-hidden]');
    if (!hidden) {
      hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = hiddenName;
      hidden.setAttribute('data-editor-hidden', '1');
      form.appendChild(hidden);
    }
    hidden.value = editor.innerHTML.trim();
  }

  // sinkronkan semua editor sebelum form dikirim
  document.addEventListener('submit', (e) => {
    $$('[data-editor]', e.target).forEach(syncEditor);
  }, true);

  /* -------------------------------------------------------
   *  PILIH SEMUA CHECKBOX
   * ------------------------------------------------------- */
  $$('[data-check-all]').forEach((master) => {
    master.addEventListener('change', () => {
      const scope = document.querySelector(master.getAttribute('data-check-all')) || document;
      $$('input[type="checkbox"][data-check-item]', scope).forEach((cb) => {
        cb.checked = master.checked;
      });
      updateBulkBar(scope);
    });
    document.addEventListener('change', (e) => {
      if (e.target.matches('input[type="checkbox"][data-check-item]')) {
        updateBulkBar(master.getAttribute('data-check-all') ? document.querySelector(master.getAttribute('data-check-all')) : document);
      }
    });
  });

  function updateBulkBar(scope) {
    const bar = document.querySelector('[data-bulk-bar]');
    if (!bar) return;
    const boxes = $$('input[type="checkbox"][data-check-item]', scope || document);
    const n = boxes.filter((cb) => cb.checked).length;
    bar.classList.toggle('hidden', n === 0);
    const label = bar.querySelector('[data-bulk-count]');
    if (label) label.textContent = n + ' data dipilih';
    const input = bar.querySelector('input[name="ids[]"]');
    if (input) {
      const form = bar.closest('form');
      if (form) {
        $$('input[name="ids[]"]', form).forEach((el) => el.remove());
        boxes.filter((cb) => cb.checked).forEach((cb) => {
          const hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = 'ids[]';
          hidden.value = cb.value;
          form.appendChild(hidden);
        });
      }
    }
  }

  /* -------------------------------------------------------
   *  HITUNGAN KARAKTER (excerpt / deskripsi)
   * ------------------------------------------------------- */
  $$('[data-maxcount]').forEach((input) => {
    const counter = document.querySelector(input.getAttribute('data-maxcount'));
    if (!counter) return;
    const max = parseInt(input.getAttribute('maxlength') || '0', 10);
    const update = () => {
      const len = input.value.length;
      counter.textContent = len + ' / ' + max;
      counter.classList.toggle('text-rose-600', max > 0 && len > max * 0.95);
      counter.classList.toggle('text-slate-400', !(max > 0 && len > max * 0.95));
    };
    input.addEventListener('input', update);
    update();
  });

  /* -------------------------------------------------------
   *  VALIDASI FORM DASAR
   * ------------------------------------------------------- */
  $$('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      let valid = true;
      $$('[required]', form).forEach((field) => {
        const group = field.closest('.form-group') || field.parentElement;
        field.classList.remove('border-rose-400', 'ring-4', 'ring-rose-500/15');
        if (group) {
          const err = group.querySelector('.js-error');
          if (err) err.remove();
        }
        if (!field.value.trim()) {
          valid = false;
          field.classList.add('border-rose-400', 'ring-4', 'ring-rose-500/15');
          if (group && !group.querySelector('.js-error')) {
            const msg = document.createElement('p');
            msg.className = 'js-error field-error';
            msg.textContent = 'Kolom ini wajib diisi.';
            group.appendChild(msg);
          }
        }
      });
      if (!valid) {
        e.preventDefault();
        const first = $('[required].border-rose-400', form);
        if (first) {
          first.focus();
          first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        if (window.toast) window.toast('warning', 'Lengkapi kolom yang wajib diisi terlebih dahulu.');
      }
    });
  });

  /* -------------------------------------------------------
   *  TOGGLE STATUS (sakelar draft/terbit pada tabel)
   * ------------------------------------------------------- */
  $$('form[data-inline-toggle]').forEach((form) => {
    form.addEventListener('change', () => form.submit());
  });

  /* -------------------------------------------------------
   *  TAB PILIH WARNA / TAMPILAN
   * ------------------------------------------------------- */
  $$('[data-toggle-target]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const el = document.querySelector(btn.getAttribute('data-toggle-target'));
      if (el) el.classList.toggle('hidden');
    });
  });

})();
