<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
require_once __DIR__ . '/../config/db.php';
$pdo = getDBConnection();

// 读取当前配置的 Bot Token[cite: 1]
$current_bot_token = getSetting('telegram_bot_token');

// 搜索与筛选逻辑[cite: 1]
$search = sanitize($_GET['search'] ?? '');
$filter_status = sanitize($_GET['status'] ?? '');

$query = "SELECT r.*, 
            (SELECT GROUP_CONCAT(rm.message_text SEPARATOR ' | ') FROM reminder_messages rm WHERE rm.reminder_id = r.id) as message_sequence,
            (SELECT GROUP_CONCAT(rr.chat_id SEPARATOR ', ') FROM reminder_recipients rr WHERE rr.reminder_id = r.id) as recipients
          FROM reminders r WHERE 1=1";

$params = [];
if (!empty($search)) {
    $query .= " AND (r.title LIKE :search OR EXISTS(SELECT 1 FROM reminder_recipients rr WHERE rr.reminder_id = r.id AND rr.chat_id LIKE :search))";
    $params[':search'] = "%$search%";
}
if (!empty($filter_status)) {
    $query .= " AND r.status = :status";
    $params[':status'] = $filter_status;
}
$query .= " ORDER BY r.scheduled_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reminders = $stmt->fetchAll();

// 获取用户列表[cite: 1]
$users = $pdo->query("SELECT * FROM users ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>控制面板 - Telegram 提醒管理系统</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Telegram 提醒管理系统</a>
    <span class="navbar-text text-white">欢迎你，<?= $_SESSION['admin_username']; ?> | <a href="logout.php" class="btn btn-sm btn-outline-light ms-2">退出登录</a></span>
  </div>
</nav>

<div class="container my-4">
    <!-- Telegram Bot Token 设置卡片（新增） -->
    <div class="card shadow-sm mb-4 border-warning">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">🤖 Telegram Bot 设置</h5>
        </div>
        <div class="card-body">
            <form id="botTokenForm" class="row g-2 align-items-center">
                <div class="col-md-9">
                    <input type="text" name="bot_token" class="form-control" placeholder="输入你的 Telegram Bot Token (如: 123456789:ABC...)" value="<?= $current_bot_token; ?>" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-dark w-100">保存 / 更新 Token</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <!-- 新建提醒卡片 -->
        <div class="col-md-7">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">创建新提醒</h5>
                </div>
                <div class="card-body">
                    <form id="reminderForm">
                        <div class="mb-3">
                            <label class="form-label">提醒标题</label>
                            <input type="text" name="title" class="form-control" required placeholder="例如：开会通知">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">定时发送时间</label>
                            <input type="datetime-local" name="scheduled_time" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">选择目标用户</label>
                            <select name="recipients[]" class="form-select" multiple required>
                                <?php foreach($users as $user): ?>
                                    <option value="<?= $user['chat_id']; ?>"><?= $user['name']; ?> (<?= $user['chat_id']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">按住 Ctrl 或 Cmd 键可以多选用户[cite: 1]。</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">顺序消息内容</label>
                            <div id="messageSequenceContainer">
                                <div class="input-group mb-2">
                                    <input type="text" name="messages[]" class="form-control" placeholder="消息 1" required>
                                    <button type="button" class="btn btn-outline-danger removeMsgRow">X</button>
                                </div>
                            </div>
                            <button type="button" id="addMessageRowBtn" class="btn btn-sm btn-secondary">+ 添加下一条消息</button>
                        </div>
                        <button type="submit" class="btn btn-success w-100">保存并排期</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 添加用户卡片 -->
        <div class="col-md-5">
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">用户管理</h5>
                </div>
                <div class="card-body">
                    <form id="userForm">
                        <div class="mb-2">
                            <input type="text" name="name" class="form-control" placeholder="用户姓名" required>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="chat_id" class="form-control" placeholder="Telegram Chat ID" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 mb-3">添加用户</button>
                    </form>
                    <hr>
                    <h6>已注册用户列表</h6>
                    <ul class="list-group list-group-flush" style="max-height: 200px; overflow-y: auto;">
                        <?php foreach($users as $u): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center p-2">
                                <div>
                                    <strong><?= $u['name']; ?></strong><br>
                                    <small class="text-muted">ID: <?= $u['chat_id']; ?></small>
                                </div>
                                <button class="btn btn-sm btn-danger deleteUserBtn" data-id="<?= $u['id']; ?>">删除</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- 搜索与筛选 -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="按标题或 Chat ID 搜索..." value="<?= $search; ?>">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">所有状态</option>
                        <option value="pending" <?= $filter_status==='pending'?'selected':''; ?>>待发送 (Pending)</option>
                        <option value="sent" <?= $filter_status==='sent'?'selected':''; ?>>已发送 (Sent)</option>
                        <option value="failed" <?= $filter_status==='failed'?'selected':''; ?>>发送失败 (Failed)</option>
                        <option value="partially_sent" <?= $filter_status==='partially_sent'?'selected':''; ?>>部分成功 (Partially Sent)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">筛选记录</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 提醒事项追踪表格 -->
    <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">提醒计划与状态追踪</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>标题</th>
                            <th>预约时间</th>
                            <th>消息序列</th>
                            <th>接收者</th>
                            <th>状态</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reminders)): ?>
                            <tr><td colspan="6" class="text-center">暂无提醒记录。</td></tr>
                        <?php endif; ?>
                        <?php foreach($reminders as $r): ?>
                            <tr>
                                <td><strong><?= $r['title']; ?></strong></td>
                                <td><?= $r['scheduled_time']; ?></td>
                                <td><small><?= $r['message_sequence']; ?></small></td>
                                <td><small><?= $r['recipients']; ?></small></td>
                                <td>
                                    <?php 
                                    $badge = [
                                        'pending' => 'bg-warning text-dark',
                                        'sent' => 'bg-success',
                                        'failed' => 'bg-danger',
                                        'partially_sent' => 'bg-info'
                                    ][$r['status']] ?? 'bg-secondary';
                                    ?>
                                    <span class="badge <?= $badge; ?>"><?= strtoupper(str_replace('_', ' ', $r['status'])); ?></span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-danger deleteReminderBtn" data-id="<?= $r['id']; ?>">删除</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// AJAX 保存 Bot Token
$('#botTokenForm').submit(function(e) {
    e.preventDefault();
    $.post('ajax_handler.php?action=save_bot_token', $(this).serialize(), function(res) {
        alert(res.message);
    }, 'json');
});

// 动态增加/移除消息框
$('#addMessageRowBtn').click(function() {
    let count = $('#messageSequenceContainer .input-group').length + 1;
    let html = `<div class="input-group mb-2">
                    <input type="text" name="messages[]" class="form-control" placeholder="消息 ${count}" required>
                    <button type="button" class="btn btn-outline-danger removeMsgRow">X</button>
                </div>`;
    $('#messageSequenceContainer').append(html);
});

$(document).on('click', '.removeMsgRow', function() {
    if ($('#messageSequenceContainer .input-group').length > 1) {
        $(this).closest('.input-group').remove();
    }
});

// AJAX 表单提交
$('#reminderForm').submit(function(e) {
    e.preventDefault();
    $.post('ajax_handler.php?action=create_reminder', $(this).serialize(), function(res) {
        alert(res.message);
        if (res.success) location.reload();
    }, 'json');
});

$('#userForm').submit(function(e) {
    e.preventDefault();
    $.post('ajax_handler.php?action=add_user', $(this).serialize(), function(res) {
        alert(res.message);
        if (res.success) location.reload();
    }, 'json');
});

$('.deleteUserBtn').click(function() {
    if (confirm('确定要删除此用户吗？')) {
        $.post('ajax_handler.php?action=delete_user', {id: $(this).data('id')}, function(res) {
            location.reload();
        }, 'json');
    }
});

$('.deleteReminderBtn').click(function() {
    if (confirm('确定要删除此提醒吗？')) {
        $.post('ajax_handler.php?action=delete_reminder', {id: $(this).data('id')}, function(res) {
            location.reload();
        }, 'json');
    }
});
</script>
</body>
</html>