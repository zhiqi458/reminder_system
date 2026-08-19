<?php
// if (php_sapi_name() !== 'cli') {
//     $key = $_GET['key'] ?? '';
//     if ($key !== CRON_SECURITY_KEY) {
//         http_response_code(403);
//         die("未授权的 Cron 访问。");
//     }
// }

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../api/telegram.php';
date_default_timezone_set("Asia/Kuala_Lumpur");


$pdo = getDBConnection();

$now = date('Y-m-d H:i:s');
$stmt = $pdo->prepare("SELECT * FROM reminders WHERE status = 'pending' AND scheduled_time <= :now");
$stmt->execute([':now' => $now]);
$dueReminders = $stmt->fetchAll();

foreach ($dueReminders as $reminder) {
    $reminderId = $reminder['id'];

    $msgStmt = $pdo->prepare("SELECT message_text FROM reminder_messages WHERE reminder_id = :id ORDER BY sort_order ASC");
    $msgStmt->execute([':id' => $reminderId]);
    $messages = $msgStmt->fetchAll(PDO::FETCH_COLUMN);

    $recStmt = $pdo->prepare("SELECT chat_id FROM reminder_recipients WHERE reminder_id = :id");
    $recStmt->execute([':id' => $reminderId]);
    $recipients = $recStmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($messages) || empty($recipients)) {
        $updateStmt = $pdo->prepare("UPDATE reminders SET status = 'failed' WHERE id = :id");
        $updateStmt->execute([':id' => $reminderId]);
        continue;
    }

    $totalAttempts = 0;
    $successfulSends = 0;

    foreach ($recipients as $chatId) {
        foreach ($messages as $messageText) {
            $totalAttempts++;

            $result = sendTelegramMessage($chatId, $messageText);

            $status = $result['success'] ? 'sent' : 'failed';
            if ($result['success']) {
                $successfulSends++;
            }

            $logStmt = $pdo->prepare("INSERT INTO message_logs (reminder_id, chat_id, message_text, status) VALUES (:r_id, :c_id, :m_text, :status)");
            $logStmt->execute([
                ':r_id' => $reminderId,
                ':c_id' => $chatId,
                ':m_text' => $messageText,
                ':status' => $status
            ]);

            usleep(1000000); 
        }
    }

    if ($successfulSends === $totalAttempts) {
        $finalStatus = 'sent';
    } elseif ($successfulSends === 0) {
        $finalStatus = 'failed';
    } else {
        $finalStatus = 'partially_sent';
    }

    $updateStmt = $pdo->prepare("UPDATE reminders SET status = :status WHERE id = :id");
    $updateStmt->execute([':status' => $finalStatus, ':id' => $reminderId]);
    
}

echo "Cron 执行完毕: " . date('Y-m-d H:i:s');