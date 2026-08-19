<?php
/**
 * BOT CONFIGURATION - REAL CREDENTIALS
 */

// ── BOT SETTINGS ──
define('BOT_TOKEN', '8892417090:AAH_c4j6AApFctXieoBzA0PT2mKprNbb9Us');
define('BOT_USERNAME', 'apexvipanel_bot');

// ── ADMIN ──
define('ADMIN_CHAT_ID', '8595999663');
define('ADMIN_USERNAME', 'ezz821');

// ── API URLS ──
define('TELEGRAM_API', 'https://api.telegram.org/bot' . BOT_TOKEN);
define('PANEL_URL', 'https://apex-vip-panell.x10.mx');

// ── DATABASE ──
define('DB_HOST', 'localhost');
define('DB_USER', 'fopwhczr_vip-panel');
define('DB_PASS', 'cUaa93t8kFyhXgqV3NYp');
define('DB_NAME', 'fopwhczr_vip-panel');

// ── SQLITE ──
define('SQLITE_DB', __DIR__ . '/../apex_vault.db');

// ── LOGGING ──
define('LOG_FILE', __DIR__ . '/bot.log');

// ── ERROR REPORTING ──
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// ── TIMEZONE ──
date_default_timezone_set('Asia/Jakarta');
?>