<?php
// follow_action.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DB ချိတ်မယ် (မင်းရဲ့ config လမ်းကြောင်းအတိုင်း ပြင်ပေးပါ bro)
if (file_exists('../config.php')) { require_once '../config.php'; } 
elseif (file_exists('../config/db.php')) { require_once '../config/db.php'; }

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['status' => 'unauthorized', 'message' => 'Please login first']);
    exit;
}

$my_id = intval($_SESSION['user_id']); // Follow လုပ်သူ (ဥပမာ-မောင်အုန်း)
$target_id = isset($_POST['target_id']) ? intval($_POST['target_id']) : 0; // Follow ခံရသူ (ဥပမာ-မမြ)

if ($target_id === 0 || $my_id === $target_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
    exit;
}

// ၁။ အရင် Follow လုပ်ထားပြီးသားလား စစ်မယ်
$check_stmt = $conn->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
$check_stmt->bind_param("ii", $my_id, $target_id);
$check_stmt->execute();
$is_following = $check_stmt->get_result()->num_rows > 0;
$check_stmt->close();

if ($is_following) {
    // ----------------------------------------
    // [UNFOLLOW LOGIC] - Follow ထားပြီးသားဆိုရင် ပြန်ဖြုတ်မယ်
    // ----------------------------------------
    $unfollow_stmt = $conn->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $unfollow_stmt->bind_param("ii", $my_id, $target_id);
    $unfollow_stmt->execute();
    $unfollow_stmt->close();
    
    // (Optional) Unfollow လုပ်သွားရင် notifications table ထဲက သက်ဆိုင်ရာ follow noti ကိုပါ ပြန်ဖျက်ပေးလို့ရပါတယ် bro
    try {
        $del_noti = $conn->prepare("DELETE FROM notifications WHERE user_id = ? AND sender_id = ? AND type = 'follow'");
        $del_noti->bind_param("ii", $target_id, $my_id);
        $del_noti->execute();
        $del_noti->close();
    } catch (Exception $e) { /* fail silently */ }
    
    echo json_encode(['status' => 'success', 'action' => 'unfollowed']);
} else {
    // ----------------------------------------
    // [FOLLOW LOGIC] - Follow မလုပ်ရသေးရင် အသစ်သွင်းမယ်
    // ----------------------------------------
    $follow_stmt = $conn->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
    $follow_stmt->bind_param("ii", $my_id, $target_id);
    $follow_stmt->execute();
    $follow_stmt->close();
    
    // 🌟 🔔 [NOTIFICATION LOGIC] - Follow ခံရသူဆီ Noti လှမ်းထည့်ခြင်း 🌟
    try {
        // Noti စာသား (ဥပမာ - "မောင်အုန်း started following you.")
        $noti_message = htmlspecialchars($_SESSION['user_name']) . " started following you.";
        
        // မင်းရဲ့ notifications table column နာမည်တွေနဲ့ ကိုက်အောင် စစ်ပေးပါဦးနော် bro
        // ဒီနေရာမှာ user_id = target_id (Noti လက်ခံမယ့်သူ) ၊ sender_id = my_id (နှိပ်လိုက်တဲ့သူ)
        $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, message, type, is_read) VALUES (?, ?, ?, 'follow', 0)");
        $noti_stmt->bind_param("iis", $target_id, $my_id, $noti_message);
        $noti_stmt->execute();
        $noti_stmt->close();
    } catch (Exception $e) {
        // Noti ထည့်တာ error တက်ရင်တောင် follow လုပ်တာ အောင်မြင်စေရမယ်
    }
    
    echo json_encode(['status' => 'success', 'action' => 'followed']);
}
exit;