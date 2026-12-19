<?php
// user/date_chat_load.php
session_start();
header('Content-Type: application/json');

if (file_exists('../config/db.php')) {
    include '../config/db.php';
} else {
    echo json_encode(['messages' => [], 'current_theme' => 'default']);
    exit;
}

$my_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$date_request_id = isset($_GET['date_request_id']) ? intval($_GET['date_request_id']) : 0;

if ($my_id > 0 && $date_request_id > 0) {
    try {
        // 🔥 ၁။ [ပြောင်းလဲချက်] တစ်ဖက်လူဆီက ဝင်လာတဲ့စာများကို ကိုယ်က Chat ဖွင့်ထားတုန်း (သို့) Real-time ဆွဲတိုင်း ဖတ်ပြီးသား (is_read = 1) အဖြစ် အရင်ဆုံး Update လုပ်လိုက်မယ် bro
        // ဒါမှ တစ်ဖက်လူဘက်မှာ 'Seen' ဆိုတာ ချက်ချင်း Real-time ပြောင်းသွားမှာပါ
        $update_stmt = $conn->prepare("UPDATE date_chats SET is_read = 1 WHERE date_request_id = ? AND receiver_id = ? AND is_read = 0");
        $update_stmt->bind_param("ii", $date_request_id, $my_id);
        $update_stmt->execute();
        $update_stmt->close();

        // ✉️ ၂။ ပြီးမှ Chat Message များကို နောက်ဆုံး Update ဖြစ်သွားတဲ့ အခြေအနေအတိုင်း (is_read ပါဝင်လျက်) ဆွဲထုတ်ခြင်း
        $stmt = $conn->prepare("SELECT chat_id, date_request_id, sender_id, receiver_id, message, is_read, msg_type, propose_status, created_at FROM date_chats WHERE date_request_id = ? ORDER BY chat_id ASC");
        $stmt->bind_param("i", $date_request_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $messages = [];
        while ($row = $result->fetch_assoc()) {
            // ပို့တဲ့သူနဲ့ လက်ခံတဲ့သူပေါ်မူတည်ပြီး css class ခွဲခြားခြင်း
            $row['msg_class'] = (intval($row['sender_id']) === $my_id) ? 'outgoing' : 'incoming';
            // အချိန်ကို 12-hour format (ဥပမာ - 02:00 PM) ပြောင်းလဲခြင်း
            $row['formatted_time'] = date('h:i A', strtotime($row['created_at']));
            $messages[] = $row;
        }
        $stmt->close();

        // 🎨 ၃။ တစ်ဖက်လူ ရွေးချယ်ထားတဲ့ Theme ကို ပါတွဲထုတ်ပေးခြင်း Logic
        $theme_stmt = $conn->prepare("SELECT current_theme FROM date_requests WHERE date_request_id = ?");
        $theme_stmt->bind_param("i", $date_request_id);
        $theme_stmt->execute();
        $theme_res = $theme_stmt->get_result()->fetch_assoc();
        $current_theme = ($theme_res && !empty($theme_res['current_theme'])) ? $theme_res['current_theme'] : 'default';
        $theme_stmt->close();

        // ✉️ စာတွေရော လက်ရှိ Theme ကိုပါ JSON Format ဖြင့် အချောသတ် ထုတ်ပေးခြင်း
        echo json_encode([
            'messages' => $messages,
            'current_theme' => $current_theme
        ]);

    } catch (Exception $e) {
        echo json_encode(['messages' => [], 'current_theme' => 'default']);
    }
} else {
    echo json_encode(['messages' => [], 'current_theme' => 'default']);
}
?>