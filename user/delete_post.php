<?php
// user/delete_post.php
ob_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DB Config ချိတ်ဆက်မှု လမ်းကြောင်းအား သေချာအောင် စစ်ဆေးခြင်း
if (file_exists('../config.php')) {
    require_once '../config.php';
} elseif (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} else {
    die("Database connection failed in delete_post.php");
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_delete_post'])) {
    $p_id = intval($_POST['post_id']);
    
    $del_stmt = $conn->prepare("DELETE FROM posts WHERE post_id = ? AND user_id = ?");
    $del_stmt->bind_param("ii", $p_id, $user_id);
    
    if ($del_stmt->execute()) {
        $del_stmt->close();
        header("Location: single_dashboard.php?page=home");
        exit;
    } else {
        $del_stmt->close();
        header("Location: single_dashboard.php?page=home&error=failed_to_delete");
        exit;
    }
} else {
    header("Location: single_dashboard.php?page=home");
    exit;
}
ob_end_flush();
?>