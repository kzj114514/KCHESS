<?php
// 安全的 Session 配置
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', $_SERVER['HTTPS'] ?? 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');

session_start();

// 数据库配置
define('DB_HOST', 'localhost');
define('DB_NAME', 'chess_cubestudio');
define('DB_USER', 'chess_cubestudio');
define('DB_PASS', '8Jm4ZnzmeMNcTJcD');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST']);
?>