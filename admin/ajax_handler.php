<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => '未授权的访问。']);
    exit;
}

$pdo = getDBConnection();
$action = $_REQUEST['action'] ?? '';

header('Content-Type: application/json');

// 保存 Bot Token 设置（新增）[cite: 1]
if ($action === 'save_bot_token') {
    $token = sanitize($_POST['bot_token'] ?? '');
    if (!empty($token)) {
        $stmt = $pdo->prepare(
            "INSERT INTO settings (setting_key, setting_value)
             VALUES (:key, :insert_value)
             ON DUPLICATE KEY UPDATE setting_value = :update_value"
        );
        $stmt->execute([
            ':key' => 'telegram_bot_token',
            ':insert_value' => $token,
            ':update_value' => $token
        ]);
        echo json_encode(['success' => true, 'message' => 'Bot Token 保存成功！']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Token 不能为空。']);
    }
    exit;
}

// 用户管理 CRUD[cite: 1]
if ($action === 'add_user') {
    $name = sanitize($_POST['name'] ?? '');
    $chat_id = sanitize($_POST['chat_id'] ?? '');

    if (!empty($name) && !empty($chat_id)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, chat_id) VALUES (:name, :chat_id)");
            $stmt->execute([':name' => $name, ':chat_id' => $chat_id]);
            echo json_encode(['success' => true, 'message' => '用户添加成功。']);
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => '该用户或 Chat ID 已存在。']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '请填写完整信息。']);
    }
    exit;
}

if ($action === 'delete_user') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    echo json_encode(['success' => true, 'message' => '用户删除成功。']);
    exit;
}

// 提醒事项 CRUD[cite: 1]
if ($action === 'create_reminder') {
    $title = sanitize($_POST['title'] ?? '');
    $scheduled_time = sanitize($_POST['scheduled_time'] ?? '');
    $recipients = $_POST['recipients'] ?? [];
    $messages = $_POST['messages'] ?? [];

    if (empty($title) || empty($scheduled_time) || empty($recipients) || empty($messages)) {
        echo json_encode(['success' => false, 'message' => '请填写所有必要的选项。']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO reminders (title, scheduled_time) VALUES (:title, :st)");
        $stmt->execute([':title' => $title, ':st' => $scheduled_time]);
        $reminderId = $pdo->lastInsertId();

        $msgStmt = $pdo->prepare("INSERT INTO reminder_messages (reminder_id, message_text, sort_order) VALUES (:r_id, :text, :order)");
        foreach ($messages as $index => $msg) {
            if (!empty(trim($msg))) {
                $msgStmt->execute([
                    ':r_id' => $reminderId,
                    ':text' => trim($msg),
                    ':order' => $index + 1
                ]);
            }
        }

        $recStmt = $pdo->prepare("INSERT INTO reminder_recipients (reminder_id, chat_id) VALUES (:r_id, :chat_id)");
        foreach ($recipients as $chat_id) {
            $recStmt->execute([
                ':r_id' => $reminderId,
                ':chat_id' => sanitize($chat_id)
            ]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => '提醒任务创建成功。']);
    } catch (\Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => '创建失败: ' . $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_reminder') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM reminders WHERE id = :id");
    $stmt->execute([':id' => $id]);
    echo json_encode(['success' => true, 'message' => '提醒删除成功。']);
    exit;
}

echo json_encode(['success' => false, 'message' => '无效的操作。']);