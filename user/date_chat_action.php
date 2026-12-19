<?php
// user/date_chat_action.php
session_start();

// Debug လုပ်ရလွယ်အောင် Error display ခေတ္တပိတ်ပြီး JSON သီးသန့်ထုတ်မယ်
ini_set('display_errors', 0); 
error_reporting(E_ALL);

header('Content-Type: application/json');

// 💡 Folder Structure အရ config/db.php ကို လှမ်းချိတ်တာ သေချာစေရမယ် bro
if (file_exists('../config/db.php')) {
    include '../config/db.php';
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database configuration file missing!']);
    exit;
}

$my_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $my_id > 0) {
    $date_request_id = isset($_POST['date_request_id']) ? intval($_POST['date_request_id']) : 0;
    $receiver_id = isset($_POST['receiver_id']) ? intval($_POST['receiver_id']) : 0;
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    // ❤️ Propose စနစ်အတွက် ပို့လိုက်တဲ့ အမျိုးအစားကို လက်ခံခြင်း ('text' သို့မဟုတ် 'propose')
    $msg_type = isset($_POST['msg_type']) ? trim($_POST['msg_type']) : 'text';
    // အမျိုးအစားက propose ဖြစ်ရင် initial status ကို PENDING လို့ ထားပြီး ရိုးရိုးစာဆိုရင် NULL ထားမယ် bro
    $initial_status = ($msg_type === 'propose') ? 'PENDING' : null;

    if ($date_request_id > 0 && $receiver_id > 0 && $message !== '') {
        try {
            // `$conn` ထဲကို msg_type ရော propose_status ပါ တစ်ခါတည်း INSERT လုပ်မှာဖြစ်လို့ မင်းရဲ့ date_chats table နဲ့ ကွက်တိပဲဗျာ
            $stmt = $conn->prepare("INSERT INTO date_chats (date_request_id, sender_id, receiver_id, message, msg_type, propose_status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiisss", $date_request_id, $my_id, $receiver_id, $message, $msg_type, $initial_status);
            
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'SQL Error: ' . $stmt->error]);
            }
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Server Exception: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data missing or empty message']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized or invalid request']);
}
?>