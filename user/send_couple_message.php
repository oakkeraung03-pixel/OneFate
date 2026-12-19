<?php
// user/send_couple_message.php
ini_set('display_errors', 0); 
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth Check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_with_status(false, 'Unauthorized access.');
    exit;
}

// DB Connect
if (file_exists('../config.php')) {
    require_once '../config.php';
} elseif (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} else {
    echo json_with_status(false, 'Database configuration not found.');
    exit;
}

$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id > 0) {
    $date_request_id = isset($_POST['date_request_id']) ? intval($_POST['date_request_id']) : 0;
    $message_text = isset($_POST['message_text']) ? trim($_POST['message_text']) : '';
    $message_type = isset($_POST['message_type']) ? trim($_POST['message_type']) : 'TEXT';

    if ($date_request_id === 0) {
        echo json_with_status(false, 'Missing date request id.');
        exit;
    }

    // 📸 1. IMAGE FILE UPLOAD HANDLING
    if (isset($_FILES['chat_image']) && $_FILES['chat_image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['chat_image']['tmp_name'];
        $file_ext = pathinfo($_FILES['chat_image']['name'], PATHINFO_EXTENSION);
        if(empty($file_ext)) $file_ext = 'png';
        $file_name = time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
        $upload_dir = '../uploads/chat_images/';

        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
        
        if (move_uploaded_file($file_tmp, $upload_dir . $file_name)) {
            $message_text = 'uploads/chat_images/' . $file_name;
            $message_type = 'IMAGE';
        }
    }

    // 🎙️ 2. VOICE MESSAGE (AUDIO) UPLOAD HANDLING
    // 🎙️ 2. VOICE MESSAGE (AUDIO) UPLOAD HANDLING
if (isset($_FILES['chat_audio']) && $_FILES['chat_audio']['error'] === UPLOAD_ERR_OK) {
    $file_tmp = $_FILES['chat_audio']['tmp_name'];
    
    // JS က 'record.webm' လို့ နာမည်ပေးထားရင် webm extension ကို သုံးပါ
    $file_ext = 'webm'; 
    $file_name = time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
    $upload_dir = '../uploads/chat_audio/';

    if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

    // File အရွယ်အစား စစ်ဆေးခြင်း (ဥပမာ 5MB ထက်ကျော်ရင် မရစေရ)
    if ($_FILES['chat_audio']['size'] > 5 * 1024 * 1024) {
        echo json_with_status(false, 'File အရွယ်အစား ကြီးလွန်းနေသည်');
        exit;
    }

    if (move_uploaded_file($file_tmp, $upload_dir . $file_name)) {
        $message_text = 'uploads/chat_audio/' . $file_name;
        $message_type = 'AUDIO';
    } else {
        echo json_with_status(false, 'File သိမ်းဆည်းရာတွင် အမှားဖြစ်ပေါ်သည်');
        exit;
    }
}

    // Text လည်းမဟုတ်၊ ဖိုင်လည်းမတက်လာရင် error ပြမယ်
    if ($message_text === '' && $message_type === 'TEXT') {
        echo json_with_status(false, 'Missing required data.');
        exit;
    }

    try {
        $stmt = $conn->prepare("
            INSERT INTO couple_messages (date_request_id, sender_id, message_text, message_type, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiss", $date_request_id, $user_id, $message_text, $message_type);
        
        if ($stmt->execute()) {
            echo json_with_status(true, 'Message sent successfully.');
        } else {
            echo json_with_status(false, 'Failed to insert into database.');
        }
        $stmt->close();
    } catch (Exception $e) {
        echo json_with_status(false, 'Database Error: ' . $e->getMessage());
    }
} else {
    echo json_with_status(false, 'Invalid request method.');
}

function json_with_status($success, $message) {
    return json_encode(['success' => $success, 'message' => $message]);
}
?>