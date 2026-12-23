<?php
/**
 * =============================================================
 *  ADMIN - PENGATURAN SITUS
 * =============================================================
 */
require_once __DIR__ . '/../config/config.php';

$user      = require_login();
$pageTitle = 'Pengaturan';
$active    = 'settings';

if (!is_admin()) {
    flash('error', 'Halaman pengaturan hanya dapat diakses oleh admin.');
    redirect('admin/index.php');
}

/* Kunci pengaturan yang boleh diubah, dikelompokkan per bagian */
$groups = [
    'Identitas Situs' => [
        'site_name'        => ['label' => 'Nama Situs', 'type' => 'text', 'hint' => 'Ditampilkan di judul halaman dan header.'],
        'site_short'       => ['label' => 'Nama Singkat', 'type' => 'text', 'hint' => 'Contoh: BEM POLGRI'],
        'site_tagline'     => ['label' => 'Tagline', 'type' => 'text', 'hint' => 'Satu kalimat pendek di bawah logo.'],
        'site_description' => ['label' => 'Deskripsi Situs', 'type' => 'textarea', 'hint' => 'Untuk meta deskripsi & pencarian.'],
        'logo'             => ['label' => 'Logo (path file)', 'type' => 'text', 'hint' => 'Mis. assets/img/logo.svg'],
        'period'           => ['label' => 'Periode Kepengurusan', 'type' => 'text', 'hint' => 'Contoh: 2026/2027'],
        'footer_text'      => ['label' => 'Teks Footer', 'type' => 'textarea', 'hint' => 'Kredit di bagian bawah halaman.'],
    ],
    'Kontak & Alamat' => [
        'contact_email' => ['label' => 'Email BEM', 'type' => 'email'],
        'contact_phone' => ['label' => 'Telepon BEM', 'type' => 'text'],
        'campus_phone'  => ['label' => 'Telepon Kampus', 'type' => 'text'],
        'address'       => ['label' => 'Alamat Sekretariat', 'type' => 'textarea'],
        'maps_url'      => ['label' => 'Tautan Google Maps', 'type' => 'url'],
    ],
    'Media Sosial' => [
        'instagram' => ['label' => 'Instagram', 'type' => 'url'],
        'youtube'   => ['label' => 'YouTube', 'type' => 'url'],
        'tiktok'    => ['label' => 'TikTok', 'type' => 'url'],
        'twitter'   => ['label' => 'X / Twitter', 'type' => 'url'],
        'facebook'  => ['label' => 'Facebook', 'type' => 'url'],
        'whatsapp'  => ['label' => 'WhatsApp', 'type' => 'url'],
    ],
    'Tautan Lain' => [
        'campus_url'       => ['label' => 'Situs Kampus (polgri.ac.id)', 'type' => 'url'],
        'registration_url' => ['label' => 'Tautan Pendaftaran', 'type' => 'url', 'hint' => 'Dipakai tombol "Informasi Pendaftaran" di halaman Tentang.'],
    ],
];

$allowedKeys = [];
foreach ($groups as $items) {
    foreach ($items as $key => $meta) {
        $allowedKeys[] = $key;
    }
}

/* ============================================================
 *  SIMPAN
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $do = (string) ($_POST['do'] ?? '');

    if ($do === 'save') {
        foreach ($allowedKeys as $key) {
            if (!array_key_exists($key, $_POST)) {
                continue;
            }
            $value = trim((string) $_POST[$key]);

            if ($key === 'site_name' && $value === '') {
                flash('error', 'Nama situs tidak boleh kosong.');
                redirect('admin/settings.php');
            }
            if (in_array($key, ['contact_email'], true) && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Format email tidak valid.');
                redirect('admin/settings.php');
            }
            if (str_ends_with($key, '_url') && $value !== '' && !preg_match('#^https?://#i', $value)) {
                flash('error', 'Tautan "' . $key . '" harus diawali http:// atau https://');
                redirect('admin/settings.php');
            }
            set_setting($key, $value);
        }
        flash('success', 'Pengaturan berhasil disimpan.');
        redirect('admin/settings.php');
    }

    if ($do === 'reset') {
        foreach ($allowedKeys as $key) {
            set_setting($key, '');
        }
        flash('warning', 'Seluruh pengaturan dikosongkan. Impor ulang database/bem_polgri.sql untuk mengembalikan bawaan.');
        redirect('admin/settings.php');
    }

    redirect('admin/settings.php');
}

$current = settings_all();

include __DIR__ . '/includes/header.php';
?>

<form method="post" data-validate>
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="save">

    <div class="grid gap-6 xl:grid-cols-2">
        <?php foreach ($groups as $judul => $items): ?>
            <section class="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-soft" data-reveal>
                <div class="border-b border-slate-100 px-6 py-4">
                    <h2 class="font-display text-sm font-extrabold uppercase tracking-wider text-slate-400"><?= e($judul) ?></h2>
                </div>

                <div class="space-y-5 p-6">
                    <?php foreach ($items as $key => $meta): ?>
                        <?php $val = (string) ($current[$key] ?? ''); ?>
                        <div>
                            <label class="field-label" for="s_<?= e($key) ?>"><?= e($meta['label']) ?></label>

                            <?php if (($meta['type'] ?? 'text') === 'textarea'): ?>
                                <textarea id="s_<?= e($key) ?>" name="<?= e($key) ?>" rows="3" class="field"
                                          placeholder="<?= e($meta['hint'] ?? '') ?>"><?= e($val) ?></textarea>
                            <?php else: ?>
                                <input type="<?= e($meta['type'] ?? 'text') ?>" id="s_<?= e($key) ?>" name="<?= e($key) ?>"
                                       class="field" value="<?= e($val) ?>"
                                       placeholder="<?= e($meta['hint'] ?? '') ?>">
                            <?php endif; ?>

                            <?php if (!empty($meta['hint']) && ($meta['type'] ?? 'text') !== 'textarea'): ?>
                                <p class="mt-1.5 text-xs text-slate-400"><?= e($meta['hint']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <!-- Bilah simpan -->
    <div class="sticky bottom-4 z-20 mt-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-slate-900 px-6 py-4 text-white shadow-lift">
        <p class="text-xs font-semibold text-white/60">
            Perubahan langsung diterapkan ke seluruh halaman situs setelah disimpan.
        </p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn-gold">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Simpan Pengaturan
            </button>
            <a href="<?= url('index.php') ?>" target="_blank" rel="noopener" class="btn-ghost">Lihat Situs</a>
        </div>
    </div>
</form>

<form method="post" class="mt-4" data-confirm="Kosongkan SELURUH pengaturan situs? Tindakan ini menghapus identitas, kontak, dan tautan media sosial." data-confirm-title="Kosongkan Pengaturan">
    <?= csrf_field() ?>
    <input type="hidden" name="do" value="reset">
    <button type="submit" class="text-xs font-bold text-rose-500 transition hover:text-rose-700">
        Kosongkan semua pengaturan (reset)
    </button>
</form>

<?php include __DIR__ . '/includes/footer.php'; ?>
