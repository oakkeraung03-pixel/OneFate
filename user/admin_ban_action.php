<?php
// user/admin_ban_action.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (!isset($conn)) {
    if (file_exists('../config/db.php')) { require_once '../config/db.php'; }
    elseif (file_exists('config/db.php')) { require_once 'config/db.php'; }
    else { echo json_encode(['status' => 'error', 'message' => 'db.php ရှာမတွေ့ပါ bro']); exit; }
}

$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$action  = isset($_POST['action']) ? trim($_POST['action']) : '';
$reason  = isset($_POST['reason']) ? trim($_POST['reason']) : '';

if ($post_id === 0 || !in_array($action, ['ban', 'unban'])) {
    echo json_encode(['status' => 'error', 'message' => 'မှားယွင်းသော တောင်းဆိုချက် ဖြစ်သည်။']);
    exit;
}

try {
    $status = ($action === 'ban') ? 1 : 0;
    $ban_reason = ($action === 'ban') ? $reason : null;

    $stmt = $conn->prepare("UPDATE posts SET is_banned = ?, ban_reason = ? WHERE post_id = ?");
    $stmt->bind_param("isi", $status, $ban_reason, $post_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success', 
            'message' => ($action === 'ban') ? 'Post ကို Ban လိုက်ပါပြီ bro။' : 'Post ကို ပြန်ဖွင့်ပေးလိုက်ပါပြီ bro။'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database Update မအောင်မြင်ပါ။']);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
