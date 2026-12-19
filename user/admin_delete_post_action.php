<?php
// user/admin_delete_post_action.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (!isset($conn)) {
    if (file_exists('../config/db.php')) { require_once '../config/db.php'; }
    elseif (file_exists('config/db.php')) { require_once 'config/db.php'; }
    else { echo json_encode(['status' => 'error', 'message' => 'db.php ရှာမတွေ့ပါ bro']); exit; }
}

$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

if ($post_id === 0) {
    echo json_encode(['status' => 'error', 'message' => 'မှားယွင်းသော Post ID ဖြစ်သည်။']);
    exit;
}

try {
    // 💡 Option: ပုံတွေပါ Server ထဲကနေ ဖျက်ပစ်ချင်ရင် ဒီမှာ image_url ကို အရင် SELECT ဆွဲထုတ်ပြီး unlink() သုံးပြီး ဖျက်လို့ရပါတယ်။
    
    $stmt = $conn->prepare("DELETE FROM posts WHERE post_id = ?");
    $stmt->bind_param("i", $post_id);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Post ကို စနစ်ထဲကနေ အပြီးတိုင် ဖျက်ဆီးလိုက်ပါပြီ bro။']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database မှ ဖျက်၍မရပါ။']);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
