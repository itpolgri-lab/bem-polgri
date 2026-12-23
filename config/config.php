<?php
/**
 * =============================================================
 *  KONFIGURASI APLIKASI
 *  Website BEM & Himpunan Mahasiswa - Politeknik PGRI Banten
 * =============================================================
 *  Cara pakai di halaman manapun:
 *      require_once __DIR__ . '/config/config.php';   // dari root
 *      require_once __DIR__ . '/../config/config.php'; // dari /admin
 * =============================================================
 */

// ---------- KONEKSI DATABASE (SESUAIKAN DENGAN HOSTING ANDA) ----------
define('DB_HOST', 'localhost');
define('DB_NAME', 'bem_polgri');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ---------- INFO APLIKASI ----------
define('APP_NAME', 'BEM & Himpunan Mahasiswa POLGRI');
define('APP_VERSION', '1.0.0');

// ---------- PATH FOLDER ----------
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads');

// ---------- BASE URL (otomatis mendeteksi sub-folder hosting) ----------
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $baseDir    = str_replace('\\', '/', dirname($scriptName));
    // halaman berada di dalam folder /admin -> pangkas agar tetap ke root
    $baseDir    = preg_replace('#/admin$#', '', $baseDir);
    if ($baseDir === '/' || $baseDir === '.' || $baseDir === '') {
        $baseDir = '';
    }
    define('BASE_URL', rtrim($baseDir, '/'));
}

// ---------- SESI ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------- TIMEZONE & ERROR ----------
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
error_reporting(E_ALL);

// ---------- FUNSI BANTUAN ----------
require_once APP_ROOT . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'functions.php';
