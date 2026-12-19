<?php
// user/ajax/start_movie_date.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (file_exists('../../config/db.php')) { require_once '../../config/db.php'; }
elseif (file_exists('../../config.php')) { require_once '../../config.php'; }
else { echo json_encode(['success' => false, 'message' => 'DB missing']); exit; }

$user_id = intval($_SESSION['user_id']);
$movie_id = isset($_POST['movie_id']) ? intval($_POST['movie_id']) : 0;
$date_request_id = isset($_POST['date_request_id']) ? intval($_POST['date_request_id']) : 0;

if ($movie_id <= 0 || $date_request_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Request Data']);
    exit;
}

try {
    // ၁။ couples_status ထဲက couple_id ကို ရှာယူခြင်း
    $stmt = $conn->prepare("SELECT couple_id FROM couples_status WHERE user_one_id = ? OR user_two_id = ? LIMIT 1");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $couple = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$couple) {
        echo json_encode(['success' => false, 'message' => 'Couple Space ID ကို ရှာမတွေ့ပါ bro။']);
        exit;
    }

    $couple_id = intval($couple['couple_id']);

    // ၂။ လက်ရှိ Active ဖြစ်နေသော Room ဟောင်းများကို ပိတ်သိမ်းခြင်း
    $conn->query("UPDATE movie_dates SET room_status = 'ENDED' WHERE couple_id = $couple_id AND room_status IN ('PENDING', 'ACCEPTED')");

    // ၃။ `created_at` နှင့် `updated_at` အတွက် SQL ထဲတွင် NOW() ထည့်သွင်းခြင်း
    $room_stmt = $conn->prepare("INSERT INTO movie_dates (couple_id, movie_id, room_status, created_at, updated_at) VALUES (?, ?, 'PENDING', NOW(), NOW())");
    $room_stmt->bind_param("ii", $couple_id, $movie_id);
    $room_stmt->execute();
    $room_id = $room_stmt->insert_id;
    $room_stmt->close();

    // ၄။ ရုပ်ရှင်အမည်ကို ဆွဲထုတ်ခြင်း
    $m_stmt = $conn->prepare("SELECT title FROM movies WHERE movie_id = ? LIMIT 1");
    $m_stmt->bind_param("i", $movie_id);
    $m_stmt->execute();
    $m_res = $m_stmt->get_result()->fetch_assoc();
    $movie_title = $m_res['title'] ?? 'ဇာတ်ကားတိုလေး';
    $m_stmt->close();

    // Chat Box ထဲတွင် ကတ်ပြားအဖြစ် ပြသရန် စာသားသတ်မှတ်ခြင်း
    $special_msg = "[MOVIE_INVITE|room:" . $room_id . "|title:" . $movie_title . "]";

    // ၅။ `couple_messages` table ထဲသို့ Insert လုပ်ခြင်း
    $chat_stmt = $conn->prepare("INSERT INTO couple_messages (date_request_id, sender_id, message_text, message_type, is_read, created_at) VALUES (?, ?, ?, 'TEXT', 0, NOW())");
    $chat_stmt->bind_param("iis", $date_request_id, $user_id, $special_msg);
    $chat_stmt->execute();
    $chat_stmt->close();

    echo json_encode(['success' => true, 'message' => 'Invitation sent to Chat!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
}