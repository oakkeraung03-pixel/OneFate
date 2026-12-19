<?php
// user/send_date_request.php
header('Content-Type: application/json');
session_start();

require_once '../config/db.php';

// Login ဝင်ထားခြင်း ရှိမရှိ စစ်ဆေးခြင်း
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Login ဝင်ရန် လိုအပ်ပါသည်']);
    exit;
}

$sender_id = intval($_SESSION['user_id']);

// POST ကနေလာမယ့် Data တွေကို ဖတ်မယ်
$data = json_decode(file_get_contents("php://input"), true);
$receiver_id = isset($data['receiver_id']) ? intval($data['receiver_id']) : 0;
$message = isset($data['message']) ? trim($data['message']) : '';
$date_type = isset($data['date_type']) ? trim($data['date_type']) : 'CUSTOM'; // COFFEE, DINNER, MOVIE စသည်ဖြင့်...

if ($receiver_id === 0) {
    echo json_encode(['success' => false, 'message' => 'ဖိတ်ခေါ်မည့်သူ ရှာမတွေ့ပါ']);
    exit;
}

// ကိုယ့်ကိုယ်တိုင် ပြန် Date လို့ မရအောင် တားဆီးခြင်း
if ($sender_id === $receiver_id) {
    echo json_encode(['success' => false, 'message' => 'မိမိကိုယ်ကိုယ် Date Request ပို့၍မရပါ bro!']);
    exit;
}

try {
    // 🔒 [FIXED CRITICAL VALIDATION] - ပြဿနာ ၂ ခုလုံးကို ရှင်းဖို့ Logic အသစ် ပြောင်းလဲစစ်ဆေးခြင်း
    // ပို့မယ့်သူ (MyoKyaw) နဲ့ လက်ခံမယ့်သူ (Htun) တို့ကို သီးသန့်စီ ခွဲပြီး Active Request ရှိမရှိ အပိုင်စစ်ပါတယ်
    // UPPER() သုံးပြီး database ထဲက စာလုံးကြီး/သေး အခြေအနေအားလုံးကို စိတ်ချရအောင် လွှမ်းခြုံစစ်ဆေးထားပါတယ် bro
    $check_stmt = $conn->prepare("
        SELECT 
            SUM(CASE WHEN sender_id = ? OR receiver_id = ? THEN 1 ELSE 0 END) AS sender_active,
            SUM(CASE WHEN sender_id = ? OR receiver_id = ? THEN 1 ELSE 0 END) AS receiver_active
        FROM date_requests 
        WHERE UPPER(status) IN ('PENDING', 'ACCEPTED', 'PROPOSED', 'ON_HOLD')
    ");
    $check_stmt->bind_param("iiii", $sender_id, $sender_id, $receiver_id, $receiver_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();

    $sender_busy = isset($check_result['sender_active']) ? intval($check_result['sender_active']) : 0;
    $receiver_busy = isset($check_result['receiver_active']) ? intval($check_result['receiver_active']) : 0;

    // လိုအပ်ချက် ၁ အတွက် တားဆီးချက် (MyoKyaw မှာ Hsu နဲ့ ပတ်သက်ပြီး pending ရှိနေရင် ထပ်ပို့ခွင့်မပေးတော့ပါ)
    if ($sender_busy > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'သင်သည် လက်ရှိ အခြားသူတစ်ဦးနှင့် ချိန်းဆိုမှု (သို့မဟုတ်) စောင့်ဆိုင်းဆဲ Request ရှိနေသဖြင့် ထပ်မံပေးပို့၍မရပါ bro!'
        ]);
        exit;
    }

    // တစ်ဖက်လူ (Receiver) မှာလည်း Active ဖြစ်နေတာရှိရင် ကြိုတင်တားဆီးခြင်း
    if ($receiver_busy > 0) {
        echo json_encode([
            'success' => false, 
            'message' => '၎င်းတစ်ဖက်လူတွင် လက်ရှိ အခြားသူတစ်ဦးနှင့် ချိန်းဆိုမှု (သို့မဟုတ်) စောင့်ဆိုင်းဆဲ Request ရှိနေပါသည် bro!'
        ]);
        exit;
    }

    // SQL Transaction စတင်အသုံးပြုခြင်း (Request သွင်းတာရော၊ Noti သွင်းတာပါ တစ်ပြိုင်နက် အောင်မြင်ရမယ်)
    $conn->begin_transaction();

    // က။ `date_requests` table ထဲကို Request သွင်းခြင်း
    $req_stmt = $conn->prepare("INSERT INTO date_requests (sender_id, receiver_id, message, date_type, status, created_at) VALUES (?, ?, ?, ?, 'PENDING', NOW())");
    $req_stmt->bind_param("iiss", $sender_id, $receiver_id, $message, $date_type);
    $req_stmt->execute();
    $req_stmt->close();

    // ခ။ ပို့လိုက်တဲ့သူရဲ့ นာမည်ကို ဆွဲထုတ်ပြီး Noti စာသား ပြင်ဆင်ခြင်း
    $user_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $user_stmt->bind_param("i", $sender_id);
    $user_stmt->execute();
    $sender_name = $user_stmt->get_result()->fetch_assoc()['username'];
    $user_stmt->close();

    // ဂ။ `notifications` table ထဲကို သွားသွင်းခြင်း
    $noti_message = $sender_name . " က သင့်ကို " . $date_type . " Date တစ်ခုအတွက် ဖိတ်ခေါ်ထားပါတယ်ခင်ဗျာ။ ❤️";
    $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
    $noti_stmt->bind_param("is", $receiver_id, $noti_message);
    $noti_stmt->execute();
    $noti_stmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Date Request ပို့ပြီးပါပြီ။ Noti လည်း လှမ်းတက်လိုက်ပြီ bro! 🚀']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
exit;