<?php
// user/break_up_action.php
header('Content-Type: application/json');
session_start();

if (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} elseif (file_exists('../config.php')) {
    require_once '../config.php';
} else {
    echo json_encode(['success' => false, 'message' => 'Database configuration missing.']);
    exit;
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$couple_id = isset($_POST['couple_id']) ? intval($_POST['couple_id']) : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : ''; // 'request', 'cancel', 'reject', 'accept_now'

if ($couple_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Couple ID.']);
    exit;
}

$conn->begin_transaction();

try {
    // couples_status ထဲက data ကို အရင်ဆွဲထုတ်မယ်
    $find_stmt = $conn->prepare("SELECT user_one_id, user_two_id, breakup_status, breakup_requested_by FROM couples_status WHERE couple_id = ?");
    $find_stmt->bind_param("i", $couple_id);
    $find_stmt->execute();
    $res = $find_stmt->get_result()->fetch_assoc();
    $find_stmt->close();

    if (!$res) {
        throw new Exception("Couple record not found.");
    }

    $u1 = intval($res['user_one_id']);
    $u2 = intval($res['user_two_id']);
    $b_status = $res['breakup_status'];
    $b_requested_by = intval($res['breakup_requested_by']);

    // =========================================================
    // 🛠️ ACTION SWITCH LOGIC (လမ်းခွဲမှု လုပ်ငန်းစဉ် ပေါင်းစုံ)
    // =========================================================
    
    if ($action === 'request') {
        // 1. လမ်းခွဲခွင့် စတင်တောင်းဆိုခြင်း (၃ ရက် စောင့်ဆိုင်းချိန်စတင်)
        $expires_at = date('Y-m-d H:i:s', strtotime('+3 days'));
        $stmt = $conn->prepare("UPDATE couples_status SET breakup_status = 'PENDING', breakup_requested_by = ?, breakup_expires_at = ? WHERE couple_id = ?");
        $stmt->bind_param("isi", $user_id, $expires_at, $couple_id);
        $stmt->execute();
        $stmt->close();
        
        $msg = "လမ်းခွဲခွင့် တောင်းဆိုမှု ပေးပို့ပြီးပါပြီ။ တစ်ဖက်လူက ၃ ရက်အတွင်း မတုန့်ပြန်ပါက Auto ပြတ်ပါမည်။";

    } elseif ($action === 'cancel') {
        // 2. ✨ [ bro မေးထားတဲ့ Function ] မိမိတောင်းဆိုထားမှုကို ပြန်လည် ပယ်ဖျက်ခြင်း (Cancel)
        if ($b_requested_by !== $user_id) {
            throw new Exception("သင်ကိုယ်တိုင် တောင်းဆိုခဲ့သော Request မဟုတ်သဖြင့် Cancel လုပ်ပိုင်ခွင့်မရှိပါ။");
        }
        
        // အခြေအနေအားလုံးကို ပုံမှန် (NONE) ပြန်ပြောင်းပေးလိုက်တယ်
        $stmt = $conn->prepare("UPDATE couples_status SET breakup_status = 'NONE', breakup_requested_by = NULL, breakup_expires_at = NULL WHERE couple_id = ?");
        $stmt->bind_param("i", $couple_id);
        $stmt->execute();
        $stmt->close();
        
        $msg = "လမ်းခွဲခွင့် တောင်းဆိုမှုကို ပြန်လည် ရုတ်သိမ်း (Cancel) လိုက်ပါပြီ။ 🥰";

    } elseif ($action === 'reject') {
        // 3. တစ်ဖက်လူက မခွဲချင်သေးလို့ ငြင်းပယ်ပြီး ၇ ရက် စဉ်းစားချိန် ယူခြင်း
        $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));
        $stmt = $conn->prepare("UPDATE couples_status SET breakup_status = 'REJECTED_WAITING', breakup_expires_at = ? WHERE couple_id = ?");
        $stmt->bind_param("si", $expires_at, $couple_id);
        $stmt->execute();
        $stmt->close();
        
        $msg = "လမ်းခွဲမှုကို ငြင်းဆိုထားပြီး ၇ ရက် စဉ်းစားချိန် စတင်ပါပြီ။";

    } elseif ($action === 'accept_now') {
        // 4. ချက်ချင်း လက်ခံပြီး အပြီးတိုင် လမ်းခွဲခြင်း
        // date_requests ထဲက row ကိုပါ အပြီးဖျက်မယ်
        $stmt1 = $conn->prepare("DELETE FROM date_requests WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)");
        $stmt1->bind_param("iiii", $u1, $u2, $u2, $u1);
        $stmt1->execute();
        $stmt1->close();

        // couples_status ထဲက row ကိုပါ အပြီးဖျက်မယ်
        $stmt2 = $conn->prepare("DELETE FROM couples_status WHERE couple_id = ?");
        $stmt2->bind_param("i", $couple_id);
        $stmt2->execute();
        $stmt2->close();
        
        $msg = "သင်တို့နှစ်ယောက်ရဲ့ စကြဝဠာလေးကို အပြီးတိုင် ဖျက်ဆီးလိုက်ပါပြီ။ 💔";
    } else {
        throw new Exception("Invalid Action Type.");
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => $msg]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Database process failed: ' . $e->getMessage()]);
}

exit;