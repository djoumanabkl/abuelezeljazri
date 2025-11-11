<?php
$pageTitle = "لوحة التحكم الرئيسية";
require_once 'config.php';

// إذا كان المستخدم مديراً، قم بتوجيهه إلى dashboard
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    header('Location: dashboard.php');
    exit();
} else {
    header('Location: ../login.php');
    exit();
}
?>