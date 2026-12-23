<?php
/**
 * =============================================================
 *  FUNGSI BANTUAN UMUM (HELPER)
 *  Website BEM & Himpunan Mahasiswa - Politeknik PGRI Banten
 * =============================================================
 */

/* ============================================================
 *  DATABASE (PDO)
 * ============================================================ */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('<div style="font-family:system-ui;max-width:640px;margin:60px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:16px">
        <h1 style="color:#b91c1c;font-size:20px;margin:0 0 8px">Koneksi database gagal</h1>
        <p style="color:#7f1d1d;font-size:14px">Pastikan file <b>config/config.php</b> sudah diisi dengan benar, lalu import <b>database/bem_polgri.sql</b>.</p>
        <p style="color:#991b1b;font-size:13px;margin-top:12px">Detail: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES) . '</p></div>');
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetchAll(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function fetchOne(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function fetchVal(string $sql, array $params = []): mixed
{
    $val = q($sql, $params)->fetchColumn();
    return $val === false ? null : $val;
}

/* ============================================================
 *  DASAR
 * ============================================================ */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    if ($path === '') {
        return BASE_URL === '' ? '/' : BASE_URL;
    }
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'mailto:') || str_starts_with($path, 'tel:')) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $to): never
{
    if (!preg_match('#^(https?:)?//#i', $to) && !str_starts_with($to, '/') && !str_starts_with($to, 'mailto:')) {
        $to = url($to);
    }
    header('Location: ' . $to);
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace(['&', '’', "'", '"'], [' dan ', '', '', ''], $text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text === '' ? 'untitled-' . time() : $text;
}

function slug_exists(string $table, string $slug, ?int $ignoreId = null): bool
{
    $sql    = "SELECT COUNT(*) FROM `{$table}` WHERE slug = ?";
    $params = [$slug];
    if ($ignoreId !== null) {
        $sql    .= ' AND id != ?';
        $params[] = $ignoreId;
    }
    return (int) fetchVal($sql, $params) > 0;
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    $base = $slug;
    $i    = 2;
    while (slug_exists($table, $slug, $ignoreId)) {
        $slug = $base . '-' . $i;
        $i++;
    }
    return $slug;
}

/* ============================================================
 *  TEKS & TANGGAL
 * ============================================================ */

function excerpt(?string $html, int $length = 160): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    $cut = mb_substr($text, 0, $length);
    $sp  = mb_strrpos($cut, ' ');
    if ($sp !== false && $sp > $length * 0.6) {
        $cut = mb_substr($cut, 0, $sp);
    }
    return trim($cut) . '…';
}

const BULAN_INDONESIA = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

const HARI_INDONESIA = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
];

function format_date(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '-';
    }
    try {
        $dt = new DateTime($date);
    } catch (Exception $ex) {
        return '-';
    }
    if ($format === 'long') {
        return $dt->format('j') . ' ' . BULAN_INDONESIA[(int) $dt->format('n')] . ' ' . $dt->format('Y');
    }
    if ($format === 'full') {
        return HARI_INDONESIA[$dt->format('l')] . ', ' . $dt->format('j') . ' '
            . BULAN_INDONESIA[(int) $dt->format('n')] . ' ' . $dt->format('Y');
    }
    if ($format === 'month') {
        return substr(BULAN_INDONESIA[(int) $dt->format('n')], 0, 3) . ' ' . $dt->format('Y');
    }
    if ($format === 'day') {
        return $dt->format('d');
    }
    if ($format === 'mon') {
        return substr(BULAN_INDONESIA[(int) $dt->format('n')], 0, 3);
    }
    return $dt->format($format);
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 60) {
        return 'baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    if ($diff < 2592000) {
        return floor($diff / 604800) . ' minggu lalu';
    }
    if ($diff < 31536000) {
        return floor($diff / 2592000) . ' bulan lalu';
    }
    return floor($diff / 31536000) . ' tahun lalu';
}

function short_number(int $n): string
{
    if ($n >= 1000000) {
        return round($n / 1000000, 1) . 'jt';
    }
    if ($n >= 1000) {
        return round($n / 1000, 1) . 'rb';
    }
    return (string) $n;
}

/* ============================================================
 *  GAMBAR
 * ============================================================ */

/**
 * Membuat URL gambar placeholder (SVG gradien) secara dinamis.
 * Dipakai untuk data contoh / saat admin belum mengunggah gambar.
 */
function placeholder(int $w = 800, int $h = 450, string $text = '', ?int $color = null): string
{
    $color = $color ? (($color - 1) % 6) + 1 : random_int(1, 6);
    return 'placeholder.php?w=' . $w . '&h=' . $h
        . '&t=' . str_replace('%20', '+', rawurlencode($text))
        . '&c=' . $color;
}

/**
 * Mengubah nilai kolom gambar di database menjadi URL siap pakai.
 * - string kosong        -> placeholder otomatis
 * - berawalan http(s)    -> dipakai apa adanya
 * - berawalan uploads/ atau assets/ atau placeholder.php -> dari root situs
 * - nama file saja       -> dianggap berada di folder uploads/
 */
function image_url(?string $path, int $w = 800, int $h = 450, string $text = ''): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return url(placeholder($w, $h, $text));
    }
    if (preg_match('#^(https?:)?//#i', $path)) {
        return $path;
    }
    if (str_starts_with($path, 'placeholder.php')) {
        return url($path);
    }
    if (str_contains($path, '/')) {
        return url($path);
    }
    return url('uploads/' . $path);
}

/** Inisial nama untuk avatar pengurus yang belum memiliki foto. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1, 'UTF-8');
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1, 'UTF-8') : '';
    return mb_strtoupper($first . $last, 'UTF-8');
}

/** Warna gradien deterministik dari nama (untuk avatar inisial). */
function avatar_color(string $name): int
{
    return (abs(crc32($name)) % 6) + 1;
}

function avatar_html(string $name, string $photo = '', int $w = 300, int $h = 300, string $classes = 'w-full h-full'): string
{
    if ($photo) {
        return '<img src="' . e(image_url($photo, $w, $h, $name)) . '" alt="' . e($name) . '" class="' . e($classes) . ' object-cover" loading="lazy">';
    }
    $c = avatar_color($name);
    return '<span class="' . e($classes) . ' flex items-center justify-center font-bold text-white bg-gradient-to-br from-brand-500 via-brand-600 to-indigo-700 avatar-tone-' . $c . '" aria-hidden="true">'
        . e(initials($name)) . '</span>';
}

/* ============================================================
 *  PENGATURAN SITUS (SETTINGS)
 * ============================================================ */

function settings_all(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $rows = fetchAll('SELECT setting_key, setting_value FROM settings');
        $cache = [];
        foreach ($rows as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $ex) {
        $cache = [];
    }
    return $cache;
}

function get_setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return isset($all[$key]) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
}

function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
}

/* ============================================================
 *  FLASH MESSAGE (toast)
 * ============================================================ */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ============================================================
 *  CSRF
 * ============================================================ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('<div style="font-family:system-ui;max-width:520px;margin:80px auto;text-align:center">
              <h1 style="font-size:22px">Sesi berakhir</h1>
              <p style="color:#64748b">Silakan muat ulang halaman lalu coba lagi.</p>
              <p><a href="javascript:history.back()" style="color:#2563eb">Kembali</a></p></div>');
    }
}

/* ============================================================
 *  AUTH ADMIN
 * ============================================================ */

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user !== null) {
        return $user;
    }
    $user = fetchOne('SELECT id, username, name, email, role, avatar FROM users WHERE id = ?', [$_SESSION['user_id']]);
    if ($user === null) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? url('admin/index.php');
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('admin/login.php');
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        flash('error', 'Hanya admin yang dapat mengakses halaman tersebut.');
        redirect('admin/index.php');
    }
    return $user;
}

/* ============================================================
 *  UNGGAH GAMBAR
 * ============================================================ */

function upload_image(array $file, string $prefix = 'img'): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Terjadi kesalahan pada unggahan gambar.'];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'name' => '', 'skipped' => true];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Unggahan gagal (kode ' . $file['error'] . ').'];
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ukuran gambar maksimal 4 MB.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        'image/svg+xml' => 'svg',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format gambar harus JPG, PNG, WEBP, GIF, atau SVG.'];
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $name = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Gagal memindahkan file ke folder uploads.'];
    }
    @chmod($dest, 0644);
    return ['ok' => true, 'name' => $name];
}

function delete_upload(?string $path): void
{
    $path = trim((string) $path);
    if ($path === '' || str_contains($path, '://') || str_starts_with($path, 'placeholder.php')) {
        return;
    }
    $file = str_starts_with($path, 'uploads/') ? APP_ROOT . DIRECTORY_SEPARATOR . $path : UPLOAD_DIR . DIRECTORY_SEPARATOR . $path;
    if (is_file($file)) {
        @unlink($file);
    }
}

/* ============================================================
 *  VIDEO (YouTube / Facebook / Vimeo)
 * ============================================================ */

function youtube_id(string $url): ?string
{
    $patterns = [
        '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/)([A-Za-z0-9_-]{11})#',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $url, $m)) {
            return $m[1];
        }
    }
    return null;
}

/** Mengubah URL video menjadi URL embed siap pakai. */
function video_embed(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    $yt = youtube_id($url);
    if ($yt) {
        return 'https://www.youtube-nocookie.com/embed/' . $yt . '?rel=0&modestbranding=1';
    }
    if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    if (preg_match('#facebook\.com/.*/videos/#i', $url) || preg_match('#facebook\.com/video\.php#i', $url)) {
        return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url) . '&show_text=false&width=800';
    }
    if (preg_match('#^(https?:)?//#i', $url)) {
        return $url;
    }
    return null;
}

function video_thumbnail(array $video): string
{
    $yt = youtube_id((string) ($video['url'] ?? ''));
    if ($yt && empty($video['thumbnail'])) {
        return 'https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg';
    }
    return image_url($video['thumbnail'] ?? '', 800, 450, $video['title'] ?? 'Video');
}

/* ============================================================
 *  AGENDA
 * ============================================================ */

function agenda_status(array $row): string
{
    $today  = date('Y-m-d');
    $start  = $row['start_date'] ?? null;
    $end    = $row['end_date'] ?? $start;
    if (!$start) {
        return 'selesai';
    }
    if ($end && $end < $today) {
        return 'selesai';
    }
    if ($start > $today) {
        return 'akan-datang';
    }
    return 'berlangsung';
}

function agenda_status_label(string $status): string
{
    return match ($status) {
        'berlangsung'  => 'Sedang Berlangsung',
        'akan-datang'  => 'Akan Datang',
        default        => 'Selesai',
    };
}

/* ============================================================
 *  PAGINASI
 * ============================================================ */

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return [
        'total'  => $total,
        'per'    => $perPage,
        'page'   => $page,
        'pages'  => $pages,
        'offset' => ($page - 1) * $perPage,
    ];
}

function page_links(array $pg, array $extra = []): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $make = function (int $p, string $label, string $class = '', bool $disabled = false, bool $active = false) use ($pg, $extra) {
        if ($disabled) {
            return '<span class="page-btn ' . e($class) . ' opacity-40 pointer-events-none">' . $label . '</span>';
        }
        $query = array_merge($_GET, $extra, ['page' => $p]);
        $href  = strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '?' . http_build_query($query);
        return '<a href="' . e($href) . '" class="page-btn ' . e($class) . ($active ? ' is-active' : '') . '">' . $label . '</a>';
    };

    $html = '<nav class="flex flex-wrap items-center justify-center gap-2" aria-label="Navigasi halaman">';
    $html .= $make(max(1, $pg['page'] - 1), '&laquo; Sebelumnya', 'page-nav');

    $start = max(1, $pg['page'] - 2);
    $end   = min($pg['pages'], $pg['page'] + 2);
    if ($start > 1) {
        $html .= $make(1, '1');
        if ($start > 2) {
            $html .= '<span class="page-btn is-dots">…</span>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= $make($i, (string) $i, '', false, $i === $pg['page']);
    }
    if ($end < $pg['pages']) {
        if ($end < $pg['pages'] - 1) {
            $html .= '<span class="page-btn is-dots">…</span>';
        }
        $html .= $make($pg['pages'], (string) $pg['pages']);
    }
    $html .= $make(min($pg['pages'], $pg['page'] + 1), 'Berikutnya &raquo;', 'page-nav');
    $html .= '</nav>';
    return $html;
}

/* ============================================================
 *  UTILITAS LAIN
 * ============================================================ */

function view_count_up(int $id): void
{
    try {
        q('UPDATE posts SET views = views + 1 WHERE id = ?', [$id]);
    } catch (Throwable $ex) {
        // abaikan
    }
}

function clean_html(string $html): string
{
    $allowed = '<p><br><h2><h3><h4><ul><ol><li><blockquote><strong><em><u><a><img><code><pre><table><thead><tbody><tr><th><td><span><hr>';
    return strip_tags($html, $allowed);
}

function social_icon(string $network): string
{
    $icons = [
        'instagram' => '<path d="M12 2.2c3.2 0 3.6 0 4.9.1 1.2.1 1.8.2 2.2.4.6.2 1 .5 1.4.9.4.4.7.8.9 1.4.2.4.4 1 .4 2.2.1 1.3.1 1.7.1 4.9s0 3.6-.1 4.9c-.1 1.2-.2 1.8-.4 2.2-.2.6-.5 1-.9 1.4-.4.4-.8.7-1.4.9-.4.2-1 .4-2.2.4-1.3.1-1.7.1-4.9.1s-3.6 0-4.9-.1c-1.2-.1-1.8-.2-2.2-.4-.6-.2-1-.5-1.4-.9-.4-.4-.7-.8-.9-1.4-.2-.4-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.9c.1-1.2.2-1.8.4-2.2.2-.6.5-1 .9-1.4.4-.4.8-.7 1.4-.9.4-.2 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 3.1A6.7 6.7 0 1 0 18.7 12 6.7 6.7 0 0 0 12 5.3Zm0 11A4.3 4.3 0 1 1 16.3 12 4.3 4.3 0 0 1 12 16.3Zm6.9-11.3a1.6 1.6 0 1 1-1.6-1.6 1.6 1.6 0 0 1 1.6 1.6Z"/>',
        'youtube'   => '<path d="M23 7.2a2.9 2.9 0 0 0-2-2C19.2 4.6 12 4.6 12 4.6s-7.2 0-9 .6a2.9 2.9 0 0 0-2 2A30 30 0 0 0 .6 12 30 30 0 0 0 1 16.8a2.9 2.9 0 0 0 2 2c1.8.6 9 .6 9 .6s7.2 0 9-.6a2.9 2.9 0 0 0 2-2 30 30 0 0 0 .4-4.8A30 30 0 0 0 23 7.2ZM9.8 15.3V8.7L15.8 12Z"/>',
        'tiktok'    => '<path d="M16.6 5.8a5 5 0 0 1-1.2-3.3h-3.1v12.6a2.6 2.6 0 1 1-2.6-2.6c.3 0 .5 0 .8.1V9.4a5.8 5.8 0 1 0 5 5.7V9.3a8.2 8.2 0 0 0 4.5 1.4V7.6a5 5 0 0 1-3.4-1.8Z"/>',
        'twitter'   => '<path d="M18.9 2H22l-7.3 8.3L23.4 22h-6.7l-5.3-6.9L5.4 22H2.3l7.8-8.9L1.6 2h6.9l4.8 6.4Zm-1.1 18h1.7L7.3 3.8H5.5Z"/>',
        'facebook'  => '<path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.7-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.2c-1.2 0-1.6.8-1.6 1.6V12h2.7l-.4 2.9h-2.3v7A10 10 0 0 0 22 12Z"/>',
        'whatsapp'  => '<path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2Zm5.8 14.2c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1a17 17 0 0 1-6.8-6c-.5-.9-.8-1.8-.8-2.7 0-.9.5-1.7 1-2 .4-.3.9-.4 1.2-.4h.9c.3 0 .7 0 1 .8l.8 2c.1.2 0 .5-.1.7l-.5.6c-.2.2-.3.4-.1.7a10.6 10.6 0 0 0 4.6 4c.3.1.5.1.7-.1l.8-1c.2-.3.5-.3.8-.2l1.9.9c.3.2.5.3.5.5Z"/>',
    ];
    return $icons[$network] ?? '';
}
