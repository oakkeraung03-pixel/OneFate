<?php
// 💡 အဆင့် (၂) - Like Process အလုပ်လုပ်သည့်နေရာ
$sender_id = $_SESSION['user_id'];       // Like ပေးသူ (လက်ရှိ Login ဝင်ထားသူ)
$sender_name = $_SESSION['username'];   // Like ပေးသူ၏ နာမည်
$receiver_id = intval($_POST['receiver_id']); // Like ပေးခံရသူ (တစ်ဖက်လူ ID)

// ၁။ 'swipes_and_likes' ထဲသို့ အရင်သိမ်းမည်
$status = 'like';
$swipe_stmt = $conn->prepare("INSERT INTO swipes_and_likes (sender_id, receiver_id, status) VALUES (?, ?, ?)");
$swipe_stmt->bind_param("iis", $sender_id, $receiver_id, $status);

if ($swipe_stmt->execute()) {
    
    // 🌟 ၂။ အောင်မြင်တာနဲ့ Like ခံရသူ ($receiver_id) ဆီသို့ Noti လှမ်းထည့်မည်
    $noti_type = 'match'; // ER table ရဲ့ ENUM သတ်မှတ်ချက်အရ
    $noti_title = 'Profile Liked!';
    $noti_message = '<b>' . htmlspecialchars($sender_name) . '</b> က မင်းရဲ့ Profile ကို သဘောကျလို့ Like ပေးခဲ့ပါတယ်!';
    
    $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
    $notif_stmt->bind_param("isss", $receiver_id, $noti_type, $noti_title, $noti_message);
    $notif_stmt->execute();
    $notif_stmt->close();
    
    echo json_encode(['success' => true, 'message' => 'Liked and Notified!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error']);
}
$swipe_stmt->close();
?>