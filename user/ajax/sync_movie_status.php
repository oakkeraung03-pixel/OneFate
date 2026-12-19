<?php
// user/ajax/sync_movie_status.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 🛠️ Path Fix: မင်း config ဖိုင်ရှိတဲ့နေရာကို အတိအကျညွှန်းပေးပါ
// မင်း folder structure အရ ../../config/db.php မဟုတ်ဘဲ ../config/db.php ဖြစ်နေနိုင်တယ်
$config_path = '../config/db.php'; 

if (file_exists($config_path)) {
    require_once $config_path;
} else {
    // တကယ်လို့ ../config/db.php လည်းမဟုတ်ရင် project root က config ကို ရှာမယ်
    require_once '../../config/db.php'; 
}

// Database Connection ရှိမရှိ စစ်ဆေးခြင်း
if (!isset($conn)) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... မင်းရဲ့ original POST logic ...
    $room_id = intval($_POST['room_id']);
    $is_playing = intval($_POST['is_playing']);
    $current_time = floatval($_POST['current_time']);
    $user_id = intval($_SESSION['user_id']);

    $stmt = $conn->prepare("UPDATE movie_dates SET is_playing = ?, current_time_seconds = ?, last_action_by = ? WHERE id = ?");
    $stmt->bind_param("idii", $is_playing, $current_time, $user_id, $room_id);
    $stmt->execute();
    echo json_encode(['success' => true]);
} else {
    // ... မင်းရဲ့ original GET logic ...
    $room_id = intval($_GET['room_id']);
    $stmt = $conn->prepare("SELECT * FROM movie_dates WHERE id = ?");
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    echo json_encode(['success' => true] + ($data ? $data : []));
}
?>