<?php
/**
 * =============================================================
 *  SITEMAP OTOMATIS (XML)
 *  Akses: /sitemap.php
 * =============================================================
 */
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/xml; charset=utf-8');

$base = BASE_URL . '/';

$pages = [
    ['loc' => $base,                      'freq' => 'daily',   'pri' => '1.0'],
    ['loc' => $base . 'berita.php',       'freq' => 'daily',   'pri' => '0.9'],
    ['loc' => $base . 'artikel.php',      'freq' => 'weekly',  'pri' => '0.8'],
    ['loc' => $base . 'agenda.php',       'freq' => 'weekly',  'pri' => '0.8'],
    ['loc' => $base . 'galeri.php',       'freq' => 'weekly',  'pri' => '0.7'],
    ['loc' => $base . 'video.php',        'freq' => 'weekly',  'pri' => '0.7'],
    ['loc' => $base . 'struktur.php',     'freq' => 'monthly', 'pri' => '0.7'],
    ['loc' => $base . 'ukm.php',          'freq' => 'monthly', 'pri' => '0.6'],
    ['loc' => $base . 'tentang.php',      'freq' => 'monthly', 'pri' => '0.6'],
];

$items = [];

try {
    foreach (fetchAll("SELECT slug, type, updated_at FROM posts WHERE status = 'published'") as $row) {
        $type = $row['type'] === 'artikel' ? 'artikel.php' : 'berita.php';
        $items[] = [
            'loc'   => $base . $type . '?slug=' . rawurlencode($row['slug']),
            'last'  => $row['updated_at'] ?: null,
            'freq'  => 'monthly',
            'pri'   => '0.6',
        ];
    }
    foreach (fetchAll("SELECT slug, created_at FROM albums WHERE status = 'published'") as $row) {
        $items[] = [
            'loc'  => $base . 'album.php?slug=' . rawurlencode($row['slug']),
            'last' => $row['created_at'],
            'freq' => 'yearly',
            'pri'  => '0.5',
        ];
    }
    foreach (fetchAll("SELECT slug, created_at FROM agenda WHERE status = 'published'") as $row) {
        $items[] = [
            'loc'  => $base . 'agenda.php#agenda-' . rawurlencode($row['slug']),
            'last' => $row['created_at'],
            'freq' => 'yearly',
            'pri'  => '0.5',
        ];
    }
} catch (Throwable $ex) {
    // abaikan agar sitemap tetap terbit
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($pages as $p): ?>
  <url>
    <loc><?= htmlspecialchars($p['loc'], ENT_XML1) ?></loc>
    <changefreq><?= e($p['freq']) ?></changefreq>
    <priority><?= e($p['pri']) ?></priority>
  </url>
<?php endforeach; ?>
<?php foreach ($items as $it): ?>
  <url>
    <loc><?= htmlspecialchars($it['loc'], ENT_XML1) ?></loc>
    <?php if (!empty($it['last'])): ?>
    <lastmod><?= date('Y-m-d', strtotime($it['last'])) ?></lastmod>
    <?php endif; ?>
    <changefreq><?= e($it['freq']) ?></changefreq>
    <priority><?= e($it['pri']) ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
