<?php
// user/check_date_noti.php
session_start();
header('Content-Type: application/json');
include '../config/db.php';

$my_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

if ($my_id > 0) {
    // 💡 ကိုယ်က Receiver ဖြစ်ပြီး မဖတ်ရသေးတဲ့ (is_read = 0) စာစောင်အရေအတွက်ကို စစ်တာပါ bro
    $stmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM date_chats WHERE receiver_id = ? AND is_read = 0");
    $stmt->bind_param("i", $my_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo json_encode([
        'status' => 'success',
        'unread' => intval($res['unread_count']) > 0 ? true : false
    ]);
} else {
    echo json_encode(['status' => 'error', 'unread' => false]);
}
?>