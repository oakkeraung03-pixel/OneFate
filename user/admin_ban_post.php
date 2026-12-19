<?php
// user/admin_ban_post.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// $conn (Database Connection) စစ်ဆေးပြီး အော်တိုချိတ်ဆက်ခြင်း
if (!isset($conn)) {
    if (file_exists('../config/db.php')) {
        require_once '../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database ဖိုင် db.php ကို ရှာမတွေ့ပါ bro။']);
        exit;
    }
}

$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$action  = isset($_POST['action']) ? trim($_POST['action']) : ''; // 'ban' သို့မဟုတ် 'unban'
$reason  = isset($_POST['reason']) ? trim($_POST['reason']) : 'မသင့်တော်သော အကြောင်းအရာ';

if ($post_id === 0 || !in_array($action, ['ban', 'unban'])) {
    echo json_encode(['status' => 'error', 'message' => 'မှားယွင်းသော Request ဖြစ်နေပါသည် bro။']);
    exit;
}

try {
    $status = ($action === 'ban') ? 1 : 0;
    $ban_reason = ($action === 'ban') ? $reason : null;

    // Database ထဲမှာ သွားရောက် Update လုပ်ခြင်း
    $stmt = $conn->prepare("UPDATE posts SET is_banned = ?, ban_reason = ? WHERE post_id = ?");
    $stmt->bind_param("isi", $status, $ban_reason, $post_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success', 
            'message' => ($action === 'ban') ? 'Post ကို Ban လိုက်ပါပြီ bro။' : 'Post ကို ပြန်ဖွင့် (Unban) ပေးလိုက်ပါပြီ bro။'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database ထဲတွင် မအောင်မြင်ပါ။']);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
?>
