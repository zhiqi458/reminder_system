<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'synergy1_zhiqi_telegram_system');
define('DB_USER', 'synergy1_yenping');
define('DB_PASS', 'R.zb0ZwEuGZ}*fW2');
define('DB_PORT', '3306'); // 可选，默认为 3306

// 用于保护 Web 端调用的 Cron 安全密钥[cite: 1]
define('CRON_SECURITY_KEY', 'SecureCronKey123!'); 

function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (\PDOException $e) {
            die("数据库连接失败: " . $e->getMessage());
        }
    }
    return $pdo;
}

// 获取系统配置值（如 Bot Token）[cite: 1]
function getSetting($key) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1");
    $stmt->execute([':key' => $key]);
    $res = $stmt->fetch();
    return $res ? $res['setting_value'] : '';
}

// 保存系统配置值[cite: 1]
function setSetting($key, $value) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = :value");
    return $stmt->execute([':key' => $key, ':value' => $value]);
}

// XSS 防护转义函数[cite: 1]
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}