<?php
// admin_user_ban_action.php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ၁။ Admin ဟုတ်မဟုတ် စစ်ဆေးခြင်း (လိုအပ်ရင် မင်းရဲ့ Admin session key နဲ့ လဲပေးပါ)
// if (!isset($_SESSION['admin_logged_in'])) {
//     echo json_encode(['status' => 'error', 'message' => 'ခွင့်ပြုချက်မရှိပါ bro။']);
//     exit;
// }

// ၂။ DB Connect
if (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} elseif (file_exists('config/db.php')) {
    require_once 'config/db.php';
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database configuration file ကို ရှာမတွေ့ပါ bro။']);
    exit;
}

// ၃။ Data လက်ခံခြင်း
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

if ($id <= 0 || !in_array($action, ['ban', 'unban'])) {
    echo json_encode(['status' => 'error', 'message' => 'မှားယွင်းသော Data ဖြစ်နေပါတယ် bro။']);
    exit;
}

try {
    if ($action === 'ban') {
        // User ကို Ban ခြင်း
        $stmt = $conn->prepare("UPDATE users SET is_banned = 1, ban_reason = ? WHERE id = ?");
        $stmt->bind_param("si", $reason, $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'User အား အောင်မြင်စွာ Ban လိုက်ပါပြီ bro။']);
    } else {
        // User ကို Unban ခြင်း (ပြန်ဖွင့်ပေးခြင်း)
        $stmt = $conn->prepare("UPDATE users SET is_banned = 0, ban_reason = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['status' => 'success', 'message' => 'User အား ပြန်လည်ဖွင့်ပေး (Unban) လိုက်ပါပြီ bro။']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'စနစ်ချို့ယွင်းမှု ဖြစ်သွားပါတယ်: ' . $e->getMessage()]);
}
exit;
