<?php
require_once __DIR__ . '/../config/db.php';

/**
 * 使用 HTTP POST 调用 Telegram API 发送消息[cite: 1]
 */
function sendTelegramMessage($chat_id, $message) {
    // 从数据库获取设置的 Token[cite: 1]
    $token = getSetting('telegram_bot_token');

    if (empty($token)) {
        return ['success' => false, 'error' => '系统未配置 Telegram Bot Token'];
    }

    $url = "https://api.telegram.org/bot{$token}/sendMessage";

    $payload = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['success' => false, 'error' => $curl_error];
    }

    $responseData = json_decode($response, true);
    if (isset($responseData['ok']) && $responseData['ok'] === true) {
        return ['success' => true, 'response' => $responseData];
    }

    return [
        'success' => false, 
        'error' => $responseData['description'] ?? 'Telegram API 发生未知错误'
    ];
}
// echo json_encode(sendTelegramMessage('1852025558', '测试消息：如果你收到这条消息，说明 Telegram Bot 已配置成功！'));