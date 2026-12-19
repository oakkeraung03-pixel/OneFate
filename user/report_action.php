<?php
// user/report_action.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

if (!isset($conn)) {
    if (file_exists('../config/db.php')) { require_once '../config/db.php'; }
    elseif (file_exists('config/db.php')) { require_once 'config/db.php'; }
    else { echo json_encode(['status' => 'error', 'message' => 'Database connection ဖိုင် ရှာမတွေ့ပါ bro']); exit; }
}

$reporter_id      = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
$reported_user_id = isset($_POST['reported_user_id']) ? intval($_POST['reported_user_id']) : 0;
$reason           = isset($_POST['reason']) ? trim($_POST['reason']) : ''; // FAKE, HARASSMENT, SPAM, INAPPROPRIATE စသည်ဖြင့်...
$description      = isset($_POST['description']) ? trim($_POST['description']) : '';
$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : NULL;

if ($reporter_id === 0 || $reported_user_id === 0 || empty($reason)) {
    echo json_encode(['status' => 'error', 'message' => 'ဒေတာ မပြည့်စုံပါ bro။']);
    exit;
}

// ကိုယ့်ကိုယ်ကို ပြန် Report ထုတာမျိုး တားဆီးရန်
if ($reporter_id === $reported_user_id) {
    echo json_encode(['status' => 'error', 'message' => 'ကိုယ့်ကိုယ်ကို Report ထုလို့ မရပါဘူး bro!']);
    exit;
}

try {
    // တစ်ယောက်တည်းက တစ်ဦးတည်းကို ခဏခဏ Report ထုနေတာမျိုး စစ်ဆေးရန်
    $check = $conn->prepare("SELECT report_id FROM reports WHERE reporter_id = ? AND reported_user_id = ? AND status = 'PENDING'");
    // 💡 မှတ်ချက်။ ။ မင်းရဲ့ table နာမည်က 'reports' သို့မဟုတ် 'user_reports' ဖြစ်နိုင်လို့ မင်းဆောက်ထားတဲ့ နာမည်အတိုင်း ပြင်ပေးပါ bro
    $check->bind_param("ii", $reporter_id, $reported_user_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'မင်းဒီ User ကို Report တင်ထားပြီးသားမို့ Admin စစ်ဆေးတာကို စောင့်ပေးပါဦး bro။']);
        $check->close();
        exit;
    }
    $check->close();

    // မင်းရဲ့ Table Column တွေအတိုင်း Insert လုပ်ခြင်း (Default status က 'PENDING' ဖြစ်ပါလိမ့်မယ်)
    $stmt = $conn->prepare("INSERT INTO reports (reporter_id, reported_user_id, reason, description, post_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iissi", $reporter_id, $reported_user_id, $reason, $description, $post_id);
    
    if ($stmt->execute()) {
        
        // --- Post ကို Ban/Hide လုပ်မည့် Logic ---
        if ($post_id !== NULL) {
            // ၁။ အဲ့ဒီ Post ကို တိုင်ထားတဲ့ စုစုပေါင်း Report အရေအတွက်ကို စစ်မယ်
            $check_post_reports = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE post_id = ? AND status = 'PENDING'");
            $check_post_reports->bind_param("i", $post_id);
            $check_post_reports->execute();
            $total_post_reports = $check_post_reports->get_result()->fetch_assoc()['total'];

            // ၂။ Report ၅ ခုပြည့်ရင် Post ကို Ban (is_banned = 1) ပစ်မယ်
            if ($total_post_reports >= 5) {
                $ban_post_stmt = $conn->prepare("UPDATE posts SET is_banned = 1 WHERE post_id = ?");
                $ban_post_stmt->bind_param("i", $post_id);
                $ban_post_stmt->execute();
                $ban_post_stmt->close();
            }
            $check_post_reports->close();
        }

        $check_user_reports = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE reported_user_id = ? AND status = 'PENDING'");
        $check_user_reports->bind_param("i", $reported_user_id);
        $check_user_reports->execute();
        $total_user_reports = $check_user_reports->get_result()->fetch_assoc()['total'];

        // ဥပမာ - Report ၁၀ ခုကျော်လာရင် User အကောင့်ကိုပါ Ban မယ်
        if ($total_user_reports >= 10) {
            $conn->query("UPDATE users SET is_banned = 1 WHERE id = $reported_user_id");
        }
        $check_user_reports->close();
        // ----------------------------------------

        echo json_encode(['status' => 'success', 'message' => 'ဒီ User ကို Admin ဆီ Report လှမ်းတင်လိုက်ပါပြီ']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Report တင်ရခြင်း မအောင်မြင်ပါ။']);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
