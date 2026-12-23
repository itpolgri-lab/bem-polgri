<?php
/**
 * LOGOUT ADMIN
 */
require_once __DIR__ . '/../config/config.php';

unset($_SESSION['user_id']);
session_regenerate_id(true);
flash('info', 'Anda telah keluar dari panel admin.');
redirect('admin/login.php');
