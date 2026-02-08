
<?php
// DB
define('DB_HOST', 'localhost');
define('DB_NAME', 'u549603364_dance_scores');
define('DB_USER', 'u549603364_dance_user');
define('DB_PASS', 'Scobydoo17!');

// === App ===
define('BASE_PATH','/dance-judging');
define('PUBLIC_MONITOR_ENABLED', true);
define('AUTO_LOCK_WHEN_ALL_CONFIRMED', true);

// Optional: public register token (empty => open)
define('PUBLIC_REGISTER_TOKEN', '');

// Session security
$isHttps = (
 (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
 (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
 (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
 (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') ||
 (!empty($_SERVER['HTTP_CF_VISITOR']) && stripos($_SERVER['HTTP_CF_VISITOR'], '"https"') !== false)
);
ini_set('session.cookie_httponly',1);
ini_set('session.use_strict_mode',1);
session_name('dance_sess');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
session_start();

