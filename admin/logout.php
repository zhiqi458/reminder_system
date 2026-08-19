<?php
session_start();

// 清空所有 Session 变量
$_SESSION = array();

// 如果使用的是基于 Cookie 的 Session，清除 Session Cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// 销毁 Session
session_destroy();

// 重定向回到登录页
header("Location: login.php");
exit;