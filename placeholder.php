<?php
/**
 * =============================================================
 *  PLACEHOLDER GAMBAR (SVG DINAMIS)
 *  Menghasilkan gambar gradien untuk data contoh / gambar kosong.
 *  Contoh: placeholder.php?w=1200&h=675&t=Pelantikan&c=1
 * =============================================================
 */

$w = (int) ($_GET['w'] ?? 800);
$h = (int) ($_GET['h'] ?? 450);
$c = (int) ($_GET['c'] ?? 1);
$t = trim((string) ($_GET['t'] ?? ''));

$w = min(max($w, 40), 2400);
$h = min(max($h, 40), 2400);
$c = (($c - 1) % 6 + 6) % 6 + 1;
$t = mb_substr($t, 0, 48, 'UTF-8');

$palettes = [
    1 => ['#254eeb', '#141c52'],
    2 => ['#7c3aed', '#1d3cd8'],
    3 => ['#0d9488', '#141c52'],
    4 => ['#ea580c', '#7c2d12'],
    5 => ['#db2777', '#4c1d95'],
    6 => ['#0284c7', '#1e3a8a'],
];
[$from, $to] = $palettes[$c];

// Ukuran teks menyesuaikan lebar gambar
$fontSize = max(14, min(46, (int) ($w / 16)));
if (mb_strlen($t) > 24) {
    $fontSize = (int) ($fontSize * 0.75);
}
$labelSize = max(9, (int) ($fontSize * 0.42));

function svg_esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=604800');

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 <?php echo $w; ?> <?php echo $h; ?>" width="<?php echo $w; ?>" height="<?php echo $h; ?>" role="img" aria-label="<?php echo svg_esc($t !== '' ? $t : 'Dokumentasi BEM POLGRI'); ?>">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="<?php echo $from; ?>"/>
      <stop offset="100%" stop-color="<?php echo $to; ?>"/>
    </linearGradient>
    <radialGradient id="glow" cx="78%" cy="18%" r="70%">
      <stop offset="0%" stop-color="#ffffff" stop-opacity=".35"/>
      <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
    </radialGradient>
    <pattern id="grid" width="<?php echo max(24, (int) ($w / 24)); ?>" height="<?php echo max(24, (int) ($w / 24)); ?>" patternUnits="userSpaceOnUse">
      <path d="M <?php echo max(24, (int) ($w / 24)); ?> 0 L 0 0 0 <?php echo max(24, (int) ($w / 24)); ?>" fill="none" stroke="#ffffff" stroke-opacity=".08" stroke-width="1"/>
    </pattern>
  </defs>

  <rect width="<?php echo $w; ?>" height="<?php echo $h; ?>" fill="url(#bg)"/>
  <rect width="<?php echo $w; ?>" height="<?php echo $h; ?>" fill="url(#grid)"/>
  <rect width="<?php echo $w; ?>" height="<?php echo $h; ?>" fill="url(#glow)"/>

  <circle cx="<?php echo (int) ($w * 0.88); ?>" cy="<?php echo (int) ($h * 0.78); ?>" r="<?php echo (int) (min($w, $h) * 0.30); ?>" fill="#ffffff" fill-opacity=".07"/>
  <circle cx="<?php echo (int) ($w * 0.12); ?>" cy="<?php echo (int) ($h * 0.2); ?>" r="<?php echo (int) (min($w, $h) * 0.22); ?>" fill="#fbbf24" fill-opacity=".16"/>
  <circle cx="<?php echo (int) ($w * 0.5); ?>" cy="<?php echo (int) ($h * 0.5); ?>" r="<?php echo (int) (min($w, $h) * 0.42); ?>" fill="none" stroke="#ffffff" stroke-opacity=".12" stroke-width="2"/>

  <?php if ($t !== ''): ?>
    <text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle"
          font-family="'Plus Jakarta Sans','Segoe UI',Arial,sans-serif"
          font-size="<?php echo $fontSize; ?>" font-weight="800" fill="#ffffff" fill-opacity=".95"
          letter-spacing="1"><?php echo svg_esc($t); ?></text>
    <text x="50%" y="<?php echo (int) ($h * 0.5 + $fontSize * 0.95); ?>" text-anchor="middle"
          font-family="'Plus Jakarta Sans','Segoe UI',Arial,sans-serif"
          font-size="<?php echo $labelSize; ?>" font-weight="700" fill="#fbbf24"
          letter-spacing="5" fill-opacity=".95">BEM POLGRI</text>
  <?php else: ?>
    <g transform="translate(<?php echo (int) ($w / 2 - 26); ?>, <?php echo (int) ($h / 2 - 26); ?>)">
      <rect x="0" y="0" width="52" height="52" rx="16" fill="#ffffff" fill-opacity=".16"/>
      <circle cx="26" cy="19" r="7" fill="#ffffff" fill-opacity=".9"/>
      <path d="M13 39c0-7 5.8-11 13-11s13 4 13 11" fill="#ffffff" fill-opacity=".9"/>
      <rect x="15" y="43" width="22" height="3.5" rx="1.75" fill="#fbbf24"/>
    </g>
  <?php endif; ?>
</svg>
