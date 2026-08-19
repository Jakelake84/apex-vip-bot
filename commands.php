<?php
/**
 * BOT COMMANDS
 */

require_once __DIR__ . '/functions.php';

// ── /START ──
function cmdStart($chat_id, $telegram_id, $telegram_username, $full_name) {
    sendTyping($chat_id);
    
    $user = getUserByTelegramId($telegram_id);
    
    if ($user) {
        // Already linked
        $text = "🔥 <b>Welcome back, " . htmlspecialchars($user['username']) . "!</b>\n\n";
        $text .= "💰 Balance: ₹" . number_format($user['balance'], 2) . "\n";
        $text .= "👤 Role: " . ucfirst($user['role'] ?? 'reseller') . "\n\n";
        $text .= "📋 <b>Available Commands:</b>\n";
        $text .= "/balance - Check balance\n";
        $text .= "/generate [game] [days] - Generate key\n";
        $text .= "/keys - List all keys\n";
        $text .= "/help - Full command list";
        sendMessage($chat_id, $text);
        return;
    }
    
    // Try to auto-link by username
    if (!empty($telegram_username)) {
        $panel_user = getUserByUsername($telegram_username);
        
        if ($panel_user) {
            $result = linkTelegramAccount($telegram_id, $telegram_username, $chat_id, $telegram_username);
            if ($result['success']) {
                $text = "✅ <b>Auto-linked!</b>\n\n";
                $text .= "👤 Username: @" . htmlspecialchars($telegram_username) . "\n";
                $text .= "💰 Balance: ₹" . number_format($panel_user['balance'], 2) . "\n\n";
                $text .= "📋 <b>Commands:</b>\n";
                $text .= "/balance - Check balance\n";
                $text .= "/generate - Generate key\n";
                $text .= "/keys - List keys";
                sendMessage($chat_id, $text);
                return;
            }
        }
        
        // Auto-register new user
        $result = autoRegister($telegram_id, $telegram_username, $chat_id);
        if ($result['success']) {
            $text = $result['message'] . "\n\n";
            $text .= "📋 <b>Commands:</b>\n";
            $text .= "/balance - Check balance\n";
            $text .= "/generate - Generate key\n";
            $text .= "/keys - List keys";
            sendMessage($chat_id, $text);
            return;
        }
    }
    
    // No username set
    $text = "⚠️ <b>Please set a Telegram username first!</b>\n\n";
    $text .= "1. Go to Telegram Settings\n";
    $text .= "2. Set a username\n";
    $text .= "3. Send /start again\n\n";
    $text .= "Or if you have an existing account:\n";
    $text .= "/link [username] [password] - Link manually";
    sendMessage($chat_id, $text);
}

// ── /HELP ──
function cmdHelp($chat_id, $telegram_id) {
    sendTyping($chat_id);
    $is_admin = isAdmin($chat_id);
    
    $text = "📋 <b>Apex VIP Panel Bot</b>\n\n";
    $text .= "🔹 <b>User Commands:</b>\n";
    $text .= "/start - Welcome & link account\n";
    $text .= "/balance - Check balance\n";
    $text .= "/generate [game] [days] - Generate key\n";
    $text .= "/keys - List all keys\n";
    $text .= "/games - Supported games\n";
    $text .= "/prices - Price list\n";
    $text .= "/support - Contact support\n";
    
    if ($is_admin) {
        $text .= "\n🔸 <b>Admin Commands:</b>\n";
        $text .= "/users - User statistics\n";
        $text .= "/addcredits [user] [amount] - Add credits\n";
        $text .= "/broadcast [message] - Send to all\n";
        $text .= "/stats - System statistics\n";
        $text .= "/genkey [user] [game] [days] - Generate for user\n";
    }
    
    sendMessage($chat_id, $text);
}

// ── /BALANCE ──
function cmdBalance($chat_id, $telegram_id) {
    sendTyping($chat_id);
    $user = getUserByTelegramId($telegram_id);
    
    if (!$user) {
        sendMessage($chat_id, "❌ Please use /start first to link your account.");
        return;
    }
    
    $keys = getUserKeys($user['username']);
    $total = count($keys);
    $active = 0;
    
    foreach ($keys as $k) {
        if ($k['status'] === 'active' && empty($k['device_id'])) {
            $active++;
        }
    }
    
    $text = "💰 <b>Balance: ₹" . number_format($user['balance'], 2) . "</b>\n\n";
    $text .= "📊 <b>Key Statistics:</b>\n";
    $text .= "Total Keys: {$total}\n";
    $text .= "Active Keys: {$active}\n";
    $text .= "Used Keys: " . ($total - $active);
    sendMessage($chat_id, $text);
}

// ── /GENERATE ──
function cmdGenerate($chat_id, $telegram_id, $args) {
    sendTyping($chat_id);
    $user = getUserByTelegramId($telegram_id);
    
    if (!$user) {
        sendMessage($chat_id, "❌ Please use /start first.");
        return;
    }
    
    if (count($args) < 2) {
        $text = "❌ <b>Usage: /generate [GAME] [DAYS]</b>\n\n";
        $text .= "🎮 Games: PUBG, BS, FF, CODM, 8BP, ML\n";
        $text .= "📅 Days: 1, 3, 7, 14, 30\n";
        $text .= "💡 Example: /generate PUBG 30\n\n";
        $text .= "Use /games to see all options";
        sendMessage($chat_id, $text);
        return;
    }
    
    $game = strtoupper($args[0]);
    $days = intval($args[1]);
    
    $allowed_games = ['PUBG', 'BS', 'FF', 'CODM', '8BP', 'ML'];
    if (!in_array($game, $allowed_games)) {
        sendMessage($chat_id, "❌ Invalid game.\n\nAvailable: PUBG, BS, FF, CODM, 8BP, ML");
        return;
    }
    
    $allowed_days = [1, 3, 7, 14, 30];
    if (!in_array($days, $allowed_days)) {
        sendMessage($chat_id, "❌ Invalid days.\n\nAvailable: 1, 3, 7, 14, 30");
        return;
    }
    
    $result = generateKey($user['username'], $game, $days * 24);
    
    if ($result['success']) {
        $text = "✅ <b>Key Generated Successfully!</b>\n\n";
        $text .= "🔑 <code>" . htmlspecialchars($result['key']) . "</code>\n";
        $text .= "🎮 Game: " . htmlspecialchars($result['game']) . "\n";
        $text .= "📅 Expires: " . $result['expires'] . "\n";
        $text .= "💰 Cost: ₹" . $result['cost'] . "\n";
        $text .= "💳 New Balance: ₹" . number_format($result['new_balance'], 2);
        sendMessage($chat_id, $text);
    } else {
        sendMessage($chat_id, $result['message']);
    }
}

// ── /KEYS ──
function cmdKeys($chat_id, $telegram_id) {
    sendTyping($chat_id);
    $user = getUserByTelegramId($telegram_id);
    
    if (!$user) {
        sendMessage($chat_id, "❌ Please use /start first.");
        return;
    }
    
    $keys = getUserKeys($user['username']);
    
    if (empty($keys)) {
        sendMessage($chat_id, "📋 No keys found.\n\nUse /generate to create one.");
        return;
    }
    
    $text = "📋 <b>Your Keys (" . count($keys) . ")</b>\n\n";
    $count = 0;
    
    foreach ($keys as $k) {
        $count++;
        $status = ($k['status'] === 'active' && empty($k['device_id'])) 
            ? '✅ Active' 
            : '📱 Used';
        $expires = !empty($k['expires_at']) 
            ? date('Y-m-d', strtotime($k['expires_at'])) 
            : 'Never';
        $text .= "{$count}. <code>" . htmlspecialchars($k['key_code']) . "</code>\n";
        $text .= "   🎮 " . htmlspecialchars($k['game']) . " | {$status} | Exp: {$expires}\n\n";
        
        if ($count >= 15) {
            $text .= "Showing 15 of " . count($keys) . " keys.";
            break;
        }
    }
    
    sendMessage($chat_id, $text);
}

// ── /GAMES ──
function cmdGames($chat_id) {
    sendTyping($chat_id);
    $text = "🎮 <b>Supported Games:</b>\n\n";
    $text .= "🎯 PUBG - PUBG Mobile\n";
    $text .= "🔫 BS - Blood Strike\n";
    $text .= "🔥 FF - Free Fire\n";
    $text .= "⚔️ CODM - Call of Duty Mobile\n";
    $text .= "🎱 8BP - 8 Ball Pool\n";
    $text .= "🏆 ML - Mobile Legends\n\n";
    $text .= "Usage: /generate [GAME] [DAYS]\n";
    $text .= "Example: /generate PUBG 30";
    sendMessage($chat_id, $text);
}

// ── /PRICES ──
function cmdPrices($chat_id) {
    sendTyping($chat_id);
    $text = "💰 <b>Price List:</b>\n\n";
    $text .= "⏱ 2 Hours → ₹10\n";
    $text .= "⏱ 5 Hours → ₹20\n";
    $text .= "📅 1 Day → ₹80\n";
    $text .= "📅 3 Days → ₹150\n";
    $text .= "📅 7 Days → ₹250\n";
    $text .= "📅 14 Days → ₹350\n";
    $text .= "📅 30 Days → ₹500\n\n";
    $text .= "💡 Use /generate [game] [days]";
    sendMessage($chat_id, $text);
}

// ── /SUPPORT ──
function cmdSupport($chat_id) {
    sendTyping($chat_id);
    $text = "📞 <b>Support</b>\n\n";
    $text .= "👤 Admin: @" . ADMIN_USERNAME . "\n";
    $text .= "🌐 Panel: " . PANEL_URL . "\n\n";
    $text .= "💬 For issues, contact admin directly.";
    sendMessage($chat_id, $text);
}

// ── /LINK ──
function cmdLink($chat_id, $telegram_id, $args) {
    if (count($args) < 2) {
        sendMessage($chat_id, "❌ Usage: /link [username] [password]");
        return;
    }
    
    $username = $args[0];
    $password = $args[1];
    
    // Verify credentials
    $user = getUserByUsername($username);
    if (!$user) {
        sendMessage($chat_id, "❌ User not found.");
        return;
    }
    
    if (!password_verify($password, $user['password'])) {
        sendMessage($chat_id, "❌ Invalid password.");
        return;
    }
    
    $result = linkTelegramAccount($telegram_id, $user['username'], $chat_id, $username);
    sendMessage($chat_id, $result['message']);
}

// ── ADMIN COMMANDS ──

// ── /USERS ──
function cmdUsers($chat_id, $telegram_id) {
    if (!isAdmin($chat_id)) {
        sendMessage($chat_id, "⛔ Admin only command.");
        return;
    }
    
    sendTyping($chat_id);
    $db = getMySQL();
    if (!$db) {
        sendMessage($chat_id, "❌ Database error");
        return;
    }
    
    $total = $db->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
    $linked = $db->query("SELECT COUNT(*) FROM telegram_users")->fetch_row()[0];
    $sqlite = getSQLite();
    $keys = $sqlite ? $sqlite->query("SELECT COUNT(*) FROM licenses")->fetchColumn() : 0;
    
    $text = "📊 <b>Panel Statistics</b>\n\n";
    $text .= "👥 Total Users: {$total}\n";
    $text .= "🤖 Telegram Linked: {$linked}\n";
    $text .= "🔑 Total Keys: {$keys}";
    sendMessage($chat_id, $text);
}

// ── /ADDCREDITS ──
function cmdAddCredits($chat_id, $telegram_id, $args) {
    if (!isAdmin($chat_id)) {
        sendMessage($chat_id, "⛔ Admin only command.");
        return;
    }
    
    if (count($args) < 2) {
        sendMessage($chat_id, "❌ Usage: /addcredits [username] [amount]");
        return;
    }
    
    $username = $args[0];
    $amount = intval($args[1]);
    
    if ($amount <= 0) {
        sendMessage($chat_id, "❌ Amount must be positive.");
        return;
    }
    
    $user = getUserByUsername($username);
    if (!$user) {
        sendMessage($chat_id, "❌ User '{$username}' not found.");
        return;
    }
    
    if (updateUserCredits($username, $amount)) {
        $new_balance = $user['balance'] + $amount;
        sendMessage($chat_id, "✅ Added ₹{$amount} to <b>{$username}</b>\nNew Balance: ₹" . number_format($new_balance, 2));
    } else {
        sendMessage($chat_id, "❌ Failed to add credits.");
    }
}

// ── /BROADCAST ──
function cmdBroadcast($chat_id, $telegram_id, $message) {
    if (!isAdmin($chat_id)) {
        sendMessage($chat_id, "⛔ Admin only command.");
        return;
    }
    
    if (empty($message)) {
        sendMessage($chat_id, "❌ Usage: /broadcast [message]");
        return;
    }
    
    sendTyping($chat_id);
    $users = getAllTelegramUsers();
    $count = 0;
    
    foreach ($users as $user_chat_id) {
        $result = sendMessage($user_chat_id, "📢 <b>Announcement</b>\n\n" . $message);
        if ($result) $count++;
        usleep(100000);
    }
    
    sendMessage($chat_id, "✅ Sent to {$count} users.");
}

// ── /STATS ──
function cmdStats($chat_id, $telegram_id) {
    if (!isAdmin($chat_id)) {
        sendMessage($chat_id, "⛔ Admin only command.");
        return;
    }
    
    sendTyping($chat_id);
    
    $text = "📊 <b>System Statistics</b>\n\n";
    $text .= "🤖 Bot Status: ✅ Online\n";
    $text .= "🕐 Time: " . date('Y-m-d H:i:s') . "\n";
    $text .= "📅 Date: " . date('Y-m-d') . "\n\n";
    $text .= "🌐 Panel: " . PANEL_URL;
    
    sendMessage($chat_id, $text);
}

// ── /GENKEY ──
function cmdGenKey($chat_id, $telegram_id, $args) {
    if (!isAdmin($chat_id)) {
        sendMessage($chat_id, "⛔ Admin only command.");
        return;
    }
    
    if (count($args) < 3) {
        sendMessage($chat_id, "❌ Usage: /genkey [username] [game] [days]\nExample: /genkey ezz821 PUBG 30");
        return;
    }
    
    $username = $args[0];
    $game = strtoupper($args[1]);
    $days = intval($args[2]);
    
    $user = getUserByUsername($username);
    if (!$user) {
        sendMessage($chat_id, "❌ User not found.");
        return;
    }
    
    $allowed_games = ['PUBG', 'BS', 'FF', 'CODM', '8BP', 'ML'];
    if (!in_array($game, $allowed_games)) {
        sendMessage($chat_id, "❌ Invalid game.\n\nAvailable: PUBG, BS, FF, CODM, 8BP, ML");
        return;
    }
    
    $allowed_days = [1, 3, 7, 14, 30];
    if (!in_array($days, $allowed_days)) {
        sendMessage($chat_id, "❌ Invalid days.\n\nAvailable: 1, 3, 7, 14, 30");
        return;
    }
    
    $result = generateKey($username, $game, $days * 24);
    
    if ($result['success']) {
        $text = "✅ <b>Key Generated for {$username}</b>\n\n";
        $text .= "🔑 <code>" . htmlspecialchars($result['key']) . "</code>\n";
        $text .= "🎮 Game: " . htmlspecialchars($result['game']) . "\n";
        $text .= "📅 Expires: " . $result['expires'];
        sendMessage($chat_id, $text);
    } else {
        sendMessage($chat_id, $result['message']);
    }
}

// ── HANDLE CALLBACKS ──
function handleCallback($chat_id, $telegram_id, $data) {
    $parts = explode('|', $data);
    $action = $parts[0] ?? '';
    
    switch ($action) {
        case 'generate':
            $game = $parts[1] ?? 'PUBG';
            $days = $parts[2] ?? 30;
            $args = [$game, $days];
            cmdGenerate($chat_id, $telegram_id, $args);
            break;
        default:
            sendMessage($chat_id, "Unknown action.");
            break;
    }
}
?>