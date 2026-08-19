<?php
/**
 * HELPER FUNCTIONS
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// ── SEND MESSAGE ──
function sendMessage($chat_id, $text, $parse_mode = 'HTML', $buttons = null) {
    $url = TELEGRAM_API . '/sendMessage';
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => $parse_mode,
        'disable_web_page_preview' => true
    ];
    
    if ($buttons) {
        $data['reply_markup'] = json_encode([
            'inline_keyboard' => $buttons
        ]);
    }
    
    return apiRequest($url, $data);
}

// ── SEND TYPING ──
function sendTyping($chat_id) {
    $url = TELEGRAM_API . '/sendChatAction';
    $data = [
        'chat_id' => $chat_id,
        'action' => 'typing'
    ];
    return apiRequest($url, $data);
}

// ── API REQUEST ──
function apiRequest($url, $data) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        logMessage("cURL error: " . $error);
        return null;
    }
    
    return json_decode($response, true);
}

// ── GET USER BY TELEGRAM ID ──
function getUserByTelegramId($telegram_id) {
    $db = getMySQL();
    if (!$db) return null;
    
    $stmt = $db->prepare("
        SELECT u.*, t.telegram_id, t.telegram_username, t.chat_id 
        FROM users u 
        JOIN telegram_users t ON u.id = t.user_id 
        WHERE t.telegram_id = ?
    ");
    $stmt->bind_param("i", $telegram_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ── GET USER BY USERNAME ──
function getUserByUsername($username) {
    $db = getMySQL();
    if (!$db) return null;
    
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ── LINK TELEGRAM ACCOUNT ──
function linkTelegramAccount($telegram_id, $username, $chat_id, $panel_username) {
    $db = getMySQL();
    if (!$db) return ['success' => false, 'message' => 'Database error'];
    
    // Get user ID
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $panel_username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    if (!$user) {
        return ['success' => false, 'message' => '❌ User not found in panel'];
    }
    
    // Check if already linked
    $stmt = $db->prepare("SELECT id FROM telegram_users WHERE telegram_id = ?");
    $stmt->bind_param("i", $telegram_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        // Update existing
        $stmt = $db->prepare("
            UPDATE telegram_users 
            SET user_id = ?, telegram_username = ?, chat_id = ? 
            WHERE telegram_id = ?
        ");
        $stmt->bind_param("issi", $user['id'], $username, $chat_id, $telegram_id);
    } else {
        // Insert new
        $stmt = $db->prepare("
            INSERT INTO telegram_users (user_id, telegram_id, telegram_username, chat_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iiss", $user['id'], $telegram_id, $username, $chat_id);
    }
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => '✅ Account linked successfully!'];
    }
    
    return ['success' => false, 'message' => '❌ Failed to link account'];
}

// ── AUTO REGISTER USER ──
function autoRegister($telegram_id, $username, $chat_id) {
    $db = getMySQL();
    if (!$db) return ['success' => false, 'message' => 'Database error'];
    
    // Check if username exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => '❌ Username taken. Please link manually.'];
    }
    
    // Create account
    $password = bin2hex(random_bytes(8));
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $email = $username . '@telegram.apex';
    $full_name = $username;
    
    $stmt = $db->prepare("
        INSERT INTO users (username, email, full_name, password, role, balance) 
        VALUES (?, ?, ?, ?, 'reseller', 0)
    ");
    $stmt->bind_param("ssss", $username, $email, $full_name, $hash);
    
    if ($stmt->execute()) {
        $user_id = $db->insert_id;
        
        // Link Telegram
        $stmt = $db->prepare("
            INSERT INTO telegram_users (user_id, telegram_id, telegram_username, chat_id) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("iiss", $user_id, $telegram_id, $username, $chat_id);
        $stmt->execute();
        
        return [
            'success' => true,
            'username' => $username,
            'password' => $password,
            'message' => "✅ Account created!\n\n👤 Username: {$username}\n🔑 Password: <code>{$password}</code>\n\nSave your password securely!"
        ];
    }
    
    return ['success' => false, 'message' => '❌ Failed to create account'];
}

// ── GENERATE KEY ──
function generateKey($username, $game, $hours) {
    $db = getMySQL();
    if (!$db) return ['success' => false, 'message' => 'Database error'];
    
    $user = getUserByUsername($username);
    if (!$user) {
        return ['success' => false, 'message' => '❌ User not found'];
    }
    
    // Price mapping
    $prices = [
        2 => 10,
        5 => 20,
        24 => 80,
        72 => 150,
        168 => 250,
        336 => 350,
        720 => 500
    ];
    
    $price = $prices[$hours] ?? 80;
    
    if ($user['balance'] < $price) {
        return [
            'success' => false, 
            'message' => "❌ Insufficient balance!\nNeed: ₹{$price}\nBalance: ₹" . number_format($user['balance'], 2)
        ];
    }
    
    // Generate key
    $key = $game . '-' . strtoupper(bin2hex(random_bytes(4)));
    $expires = date('Y-m-d H:i:s', strtotime("+{$hours} hours"));
    $days = ceil($hours / 24);
    
    $sqlite = getSQLite();
    if (!$sqlite) {
        return ['success' => false, 'message' => '❌ Database error'];
    }
    
    $stmt = $sqlite->prepare("
        INSERT INTO licenses (game, key_code, created_by, expires_at, device_limit, duration_days, duration_hours, status, price) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)
    ");
    $stmt->execute([$game, $key, $username, $expires, 1, $days, $hours, $price]);
    
    // Deduct balance
    $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
    $stmt->bind_param("di", $price, $user['id']);
    $stmt->execute();
    
    $new_balance = $user['balance'] - $price;
    
    return [
        'success' => true,
        'key' => $key,
        'game' => $game,
        'expires' => date('Y-m-d', strtotime($expires)),
        'cost' => $price,
        'new_balance' => $new_balance
    ];
}

// ── GET USER KEYS ──
function getUserKeys($username) {
    $sqlite = getSQLite();
    if (!$sqlite) return [];
    
    $stmt = $sqlite->prepare("SELECT * FROM licenses WHERE created_by = ? ORDER BY id DESC LIMIT 20");
    $stmt->execute([$username]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ── IS ADMIN ──
function isAdmin($chat_id) {
    return $chat_id == ADMIN_CHAT_ID;
}

// ── UPDATE USER CREDITS ──
function updateUserCredits($username, $amount) {
    $db = getMySQL();
    if (!$db) return false;
    
    $stmt = $db->prepare("UPDATE users SET balance = balance + ? WHERE username = ?");
    $stmt->bind_param("ds", $amount, $username);
    return $stmt->execute();
}

// ── GET ALL TELEGRAM USERS ──
function getAllTelegramUsers() {
    $db = getMySQL();
    if (!$db) return [];
    
    $result = $db->query("SELECT chat_id FROM telegram_users WHERE chat_id IS NOT NULL");
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $users[] = $row['chat_id'];
    }
    return $users;
}
?>