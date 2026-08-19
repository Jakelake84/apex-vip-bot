<?php
/**
 * INDEX - Health check & Webhook setup
 */

require_once __DIR__ . '/config.php';

// ── SET WEBHOOK ──
if (isset($_GET['setwebhook'])) {
    $webhook_url = 'https://apex-vip-bot.onrender.com/bot.php';
    
    $url = TELEGRAM_API . '/setWebhook';
    $data = ['url' => $webhook_url];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    
    echo "<pre>";
    echo "Setting webhook to: " . $webhook_url . "\n\n";
    print_r(json_decode($response, true));
    echo "</pre>";
    exit;
}

// ── GET WEBHOOK INFO ──
if (isset($_GET['info'])) {
    $url = TELEGRAM_API . '/getWebhookInfo';
    $response = file_get_contents($url);
    echo "<pre>";
    print_r(json_decode($response, true));
    echo "</pre>";
    exit;
}

// ── DEFAULT ──
?>
<!DOCTYPE html>
<html>
<head>
    <title>Apex VIP Bot</title>
    <style>
        body { font-family: Arial; background: #0a0e1a; color: #fff; padding: 40px; text-align: center; }
        .container { max-width: 600px; margin: 0 auto; }
        .status { background: rgba(0,255,136,0.1); border: 1px solid #00ff88; padding: 20px; border-radius: 12px; }
        .btn { display: inline-block; padding: 12px 24px; background: #7850ff; color: #fff; text-decoration: none; border-radius: 8px; margin: 10px; }
        .btn:hover { background: #5a3ad0; }
        .info { color: #888; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Apex VIP Bot</h1>
        <div class="status">
            <h2>✅ Bot is Running!</h2>
            <p>Bot: @apexvipanel_bot</p>
            <p>Admin: @ezz821</p>
            <p>Panel: https://apex-vip-panell.x10.mx</p>
        </div>
        <div>
            <a href="?setwebhook" class="btn">🔗 Set Webhook</a>
            <a href="?info" class="btn">📊 Webhook Info</a>
        </div>
        <div class="info">
            <p>Bot Token: 8892417090:AAH_c4j6AApFctXieoBzA0PT2mKprNbb9Us</p>
            <p>Admin ID: 8595999663</p>
        </div>
    </div>
</body>
</html>