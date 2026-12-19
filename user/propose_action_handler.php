<?php
// user/propose_action_handler.php
session_start();
header('Content-Type: application/json');

if (file_exists('../config/db.php')) {
    include '../config/db.php';
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database file missing!']);
    exit;
}

$my_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $my_id > 0) {
    
    // 🔥 Action ၁။ Propose ခလုတ်များ (လက်ခံ/မူ/ငြင်း) တုံ့ပြန်မှုစနစ်
    if (isset($_POST['chat_id']) && isset($_POST['status'])) {
        $chat_id = intval($_POST['chat_id']);
        $status = trim($_POST['status']); // 'ACCEPTED', 'REJECTED', 'MOO'

        if (in_array($status, ['ACCEPTED', 'REJECTED', 'MOO'])) {
            try {
                // 1. အရင်ဦးဆုံး ဒီ chat_id နဲ့ သက်ဆိုင်တဲ့ ဒေတာ ရှိ၊ မရှိနဲ့ ကောင်လေး (sender_id) ကို အသေအချာ ထုတ်ယူမယ်
                $find_stmt = $conn->prepare("SELECT sender_id, receiver_id FROM date_chats WHERE chat_id = ? LIMIT 1");
                $find_stmt->bind_param("i", $chat_id);
                $find_stmt->execute();
                $chat_res = $find_stmt->get_result()->fetch_assoc();
                $find_stmt->close();

                if (!$chat_res) {
                    echo json_encode(['status' => 'error', 'message' => 'Propose message ကို ရှာမတွေ့ပါ bro။']);
                    exit;
                }

                $proposer_id = intval($chat_res['sender_id']);
                $receiver_id = intval($chat_res['receiver_id']);

                // Security Check: လက်ရှိ Login ဝင်ထားသူက တကယ့် လက်ခံရမယ့်သူ (Receiver) ဟုတ်ရမယ်
                if ($receiver_id !== $my_id) {
                    echo json_encode(['status' => 'error', 'message' => 'မင်းမှာ ဒီ Propose ကို အဖြေပေးပိုင်ခွင့်မရှိပါ bro။']);
                    exit;
                }

                // 2. ဒေတာဘေ့စ်ထဲမှာ Propose Status ကို အရင် UPDATE လုပ်မယ်
                $stmt = $conn->prepare("UPDATE date_chats SET propose_status = ? WHERE chat_id = ?");
                $stmt->bind_param("si", $status, $chat_id);
                
                if ($stmt->execute()) {
                    
                    // 🌟 ၃။ အကယ်၍ ကောင်မလေးက 'ACCEPTED' လုပ်လိုက်တာ သေချာရင် 'couples_status' ထဲကို ထည့်မယ်
                    if ($status === 'ACCEPTED') {

                        $update_req_stmt = $conn->prepare("
            UPDATE date_requests 
            SET status = 'COUPLE' 
            WHERE (sender_id = ? AND receiver_id = ?) 
               OR (sender_id = ? AND receiver_id = ?)
        ");
        $update_req_stmt->bind_param("iiii", $proposer_id, $receiver_id, $receiver_id, $proposer_id);
        $update_req_stmt->execute();
        $update_req_stmt->close();

                        // Duplicate မဖြစ်အောင် ကောင်လေးနဲ့ ကောင်မလေး `couples_status` မှာ ရှိပြီးသားလား အရင်စစ်မယ်
                        $check_couple = $conn->prepare("SELECT couple_id FROM couples_status WHERE (user_one_id = ? AND user_two_id = ?) OR (user_one_id = ? AND user_two_id = ?)");
                        $check_couple->bind_param("iiii", $proposer_id, $receiver_id, $receiver_id, $proposer_id);
                        $check_couple->execute();
                        $couple_exists = $check_couple->get_result()->num_rows > 0;
                        $check_couple->close();

                        // မရှိသေးရင် ကွက်တိ INSERT လုပ်မယ် bro
                        if (!$couple_exists) {
                            $insert_couple_stmt = $conn->prepare("
                                INSERT INTO couples_status (
                                    user_one_id, 
                                    user_two_id, 
                                    relationship_start_date, 
                                    current_streak, 
                                    breakup_status, 
                                    breakup_requested_by, 
                                    breakup_expires_at, 
                                    created_at
                                ) VALUES (?, ?, CURDATE(), 0, 'NONE', NULL, NULL, NOW())
                            ");
                            $insert_couple_stmt->bind_param("ii", $proposer_id, $receiver_id);
                            $insert_couple_stmt->execute();
                            $insert_couple_stmt->close();
                        }
                    }

                    echo json_encode(['status' => 'success']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Database update failed']);
                }
                $stmt->close();
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid status value']);
        }
        exit;
    }

    // 🎨 Action ၂။ ရွေးချယ်လိုက်တဲ့ Theme ကို နှစ်ဖက်လုံးတူညီအောင် Sync လုပ်ပြီး သိမ်းဆည်းခြင်း
    if (isset($_POST['date_request_id']) && isset($_POST['theme'])) {
        $date_request_id = intval($_POST['date_request_id']);
        $theme = trim($_POST['theme']); // 'default', 'cafe', 'cinema', 'sunset', 'star'

        try {
            $stmt = $conn->prepare("UPDATE date_requests SET current_theme = ? WHERE date_request_id = ? AND (sender_id = ? OR receiver_id = ?)");
            $stmt->bind_param("siii", $theme, $date_request_id, $my_id, $my_id);
            
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Theme update failed']);
            }
            $stmt->close();
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit;
    }
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request or user session expired']);
?>