<?php
// user/get_couple_messages.php
ini_set('display_errors', 0);
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('../config.php')) {
    require_once '../config.php';
} elseif (file_exists('../config/db.php')) {
    require_once '../config/db.php';
}

$date_request_id = isset($_GET['date_request_id']) ? intval($_GET['date_request_id']) : 0;
$last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

// Session ထဲက လက်ရှိ User ID ကို ယူပါတယ်
$current_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// 💡 response မှာ streak_count ရော unsent အတွက်ပါ အကုန်ထည့်သွင်းပေးထားပါတယ်
$response = ['success' => false, 'messages' => [], 'partner_last_read' => '', 'streak_count' => 0];

if ($date_request_id > 0 && $current_user_id > 0) {
    try {
        // ၁။ ဒီ Chat Room ရဲ့ couple_id နဲ့ Partner ID ကို ဆွဲထုတ်ခြင်း (Original)
        $couple_id = 0;
        $partner_id = 0;
        $couple_stmt = $conn->prepare("
            SELECT couple_id, user_one_id, user_two_id 
            FROM couples_status 
            WHERE user_one_id = ? OR user_two_id = ? 
            LIMIT 1
        ");
        $couple_stmt->bind_param("ii", $current_user_id, $current_user_id);
        $couple_stmt->execute();
        $c_res = $couple_stmt->get_result()->fetch_assoc();
        
        if ($c_res) {
            $couple_id = intval($c_res['couple_id']);
            $partner_id = (intval($c_res['user_one_id']) === $current_user_id) ? intval($c_res['user_two_id']) : intval($c_res['user_one_id']);
        }
        $couple_stmt->close();

        if ($couple_id > 0) {
            // 🔄 ၂။ လက်ရှိ User က Chat Screen ကို ဖွင့်ထားဆဲမို့ "လက်ရှိအချိန် NOW()" ကို အမြဲ Update လုပ်ပေးမယ် (Original)
            $track_stmt = $conn->prepare("
                INSERT INTO couple_chat_tracks (couple_id, user_id, last_read_time) 
                VALUES (?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE last_read_time = NOW()
            ");
            $track_stmt->bind_param("ii", $couple_id, $current_user_id);
            $track_stmt->execute();
            $track_stmt->close();

            // 🕒 ၃။ တစ်ဖက်လူ (Partner) နောက်ဆုံး စာမျက်နှာကို ကြည့်ခဲ့တဲ့ အချိန်ကို လှမ်းယူမယ် (Original)
            $partner_stmt = $conn->prepare("
                SELECT last_read_time FROM couple_chat_tracks WHERE couple_id = ? AND user_id = ? LIMIT 1
            ");
            $partner_stmt->bind_param("ii", $couple_id, $partner_id);
            $partner_stmt->execute();
            $p_res = $partner_stmt->get_result()->fetch_assoc();
            if ($p_res) {
                $response['partner_last_read'] = $p_res['last_read_time']; 
            }
            $partner_stmt->close();

            // =========================================================
            // 🔥 REAL-TIME DYNAMIC LOVE STREAK LOGIC (Original)
            // =========================================================
            $streak_stmt = $conn->prepare("
                SELECT DATE(created_at) as msg_date 
                FROM couple_messages 
                WHERE date_request_id = ? AND is_unsent = 0
                GROUP BY DATE(created_at) 
                ORDER BY msg_date DESC
            ");
            $streak_stmt->bind_param("i", $date_request_id);
            $streak_stmt->execute();
            $streak_res = $streak_stmt->get_result();
            
            $dates = [];
            while ($d_row = $streak_res->fetch_assoc()) {
                $dates[] = $d_row['msg_date'];
            }
            $streak_stmt->close();

            $streak_count = 0;
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            if (!empty($dates) && ($dates[0] == $today || $dates[0] == $yesterday)) {
                $streak_count = 1;
                for ($i = 0; $i < count($dates) - 1; $i++) {
                    $current_d = strtotime($dates[$i]);
                    $next_d = strtotime($dates[$i+1]);
                    
                    if (($current_d - $next_d) / (60 * 60 * 24) == 1) {
                        $streak_count++;
                    } else {
                        break;
                    }
                }
            }
            $response['streak_count'] = $streak_count;
        }

        // 📥 ၄။ ပြင်ဆင်ချက် - message_id က last_id ထက်ကြီးတဲ့ စာအသစ်တွေကို ဆွဲထုတ်မယ် (Movie Status ပါ Join ထည့်လိုက်သည်)
        $stmt = $conn->prepare("
            SELECT cm.message_id, cm.sender_id, cm.message_text, cm.message_type, cm.is_unsent, cm.is_edited, cm.deleted_by_users, cm.created_at, md.room_status
            FROM couple_messages cm
            LEFT JOIN movie_dates md ON (cm.message_text LIKE CONCAT('%room:', md.id, '|%'))
            WHERE cm.date_request_id = ? AND cm.message_id > ? 
            ORDER BY cm.message_id ASC
        ");
        $stmt->bind_param("ii", $date_request_id, $last_id);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($row = $res->fetch_assoc()) {
            // "Delete For Me" လုပ်ထားတဲ့ User ဆိုရင် Client ဘက်ကို မပို့ဘဲ ဖယ်ထုတ်ခဲ့မယ်
            $del_users = explode(',', $row['deleted_by_users'] ?? '');
            if (in_array((string)$current_user_id, $del_users)) {
                continue; 
            }

            $row['is_read'] = 0; 
            $row['message_id'] = intval($row['message_id']);
            $row['sender_id'] = intval($row['sender_id']);
            $row['is_unsent'] = intval($row['is_unsent'] ?? 0); 
            $row['is_edited'] = intval($row['is_edited'] ?? 0); 
            // Movie Date status ကို frontend ထံ ပို့ပေးလိုက်ခြင်း
            $row['room_status'] = $row['room_status'] ?? ''; 

            $response['messages'][] = $row;
        }
        $stmt->close();
        $response['success'] = true;

    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
}

echo json_encode($response);
?>