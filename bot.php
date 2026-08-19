<?php
/**
 * APEX VIP BOT - Main Handler
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/commands.php';

// ── GET INCOMING UPDATE ──
$input = file_get_contents('php://input');
$update = json_decode($input, true);

// ── LOG FOR DEBUGGING ──
logMessage("Received update: " . json_encode($update));

if (!$update) {
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
    exit;
}

// ── PROCESS MESSAGE ──
if (isset($update['message'])) {
    $message = $update['message'];
    $chat_id = $message['chat']['id'];
    $text = trim($message['text'] ?? '');
    $telegram_id = $message['from']['id'] ?? 0;
    $telegram_username = $message['from']['username'] ?? '';
    $first_name = $message['from']['first_name'] ?? '';
    $last_name = $message['from']['last_name'] ?? '';
    $full_name = trim($first_name . ' ' . $last_name);
    
    // ── IGNORE NON-COMMAND MESSAGES ──
    if (strpos($text, '/') !== 0) {
        sendMessage($chat_id, "👋 Hi! Use /start to begin.\nCommands: /help");
        http_response_code(200);
        exit;
    }
    
    // ── PARSE COMMAND ──
    $parts = explode(' ', $text);
    $command = strtolower($parts[0]);
    $args = array_slice($parts, 1);
    
    // ── ROUTE COMMAND ──
    switch ($command) {
        case '/start':
            cmdStart($chat_id, $telegram_id, $telegram_username, $full_name);
            break;
        case '/help':
            cmdHelp($chat_id, $telegram_id);
            break;
        case '/balance':
            cmdBalance($chat_id, $telegram_id);
            break;
        case '/generate':
            cmdGenerate($chat_id, $telegram_id, $args);
            break;
        case '/keys':
            cmdKeys($chat_id, $telegram_id);
            break;
        case '/games':
            cmdGames($chat_id);
            break;
        case '/prices':
            cmdPrices($chat_id);
            break;
        case '/support':
            cmdSupport($chat_id);
            break;
        case '/link':
            cmdLink($chat_id, $telegram_id, $args);
            break;
        case '/users':
            cmdUsers($chat_id, $telegram_id);
            break;
        case '/addcredits':
            cmdAddCredits($chat_id, $telegram_id, $args);
            break;
        case '/broadcast':
            $msg = implode(' ', $args);
            cmdBroadcast($chat_id, $telegram_id, $msg);
            break;
        case '/stats':
            cmdStats($chat_id, $telegram_id);
            break;
        case '/genkey':
            cmdGenKey($chat_id, $telegram_id, $args);
            break;
        default:
            sendMessage($chat_id, "❓ Unknown command.\nUse /help for available commands.");
            break;
    }
}

// ── HANDLE CALLBACK QUERIES ──
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $chat_id = $callback['message']['chat']['id'];
    $data = $callback['data'];
    $telegram_id = $callback['from']['id'] ?? 0;
    handleCallback($chat_id, $telegram_id, $data);
}

// ── ALWAYS RESPOND 200 ──
http_response_code(200);
echo json_encode(['status' => 'ok']);
?>