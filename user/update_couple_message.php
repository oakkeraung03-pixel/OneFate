<?php
// user/update_couple_message.php
header('Content-Type: application/json');
session_start();

if (file_exists('../config.php')) {
    require_once '../config.php';
} elseif (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} else {
    echo json_encode(['success' => false, 'message' => 'DB file missing.']);
    exit;
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$message_id = isset($_POST['message_id']) ? intval($_POST['message_id']) : 0;

if ($message_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Message ID.']);
    exit;
}

// ---------------------------------------------------------
// 📝 ၁။ စာသားပြင်ဆင်ခြင်း (EDIT MESSAGE)
// ---------------------------------------------------------
if ($action === 'edit_msg') {
    $message_text = isset($_POST['message_text']) ? trim($_POST['message_text']) : '';
    if ($message_text === '') {
        echo json_encode(['success' => false, 'message' => 'Cannot be empty.']);
        exit;
    }

    // ပြင်လိုက်ရင် is_edited = 1 လို့ပါ တပါတည်း သတ်မှတ်မယ်
    $stmt = $conn->prepare("UPDATE couple_messages SET message_text = ?, is_edited = 1 WHERE message_id = ? AND sender_id = ? AND is_unsent = 0");
    $stmt->bind_param("sii", $message_text, $message_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }
    $stmt->close();
    exit;
}

// ---------------------------------------------------------
// 🚫 ၂။ UNSENT FOR EVERYONE (နှစ်ဦးလုံးအတွက် ဖျက်ခြင်း)
// ---------------------------------------------------------
if ($action === 'unsent_everyone') {
    $stmt = $conn->prepare("UPDATE couple_messages SET is_unsent = 1 WHERE message_id = ? AND sender_id = ?");
    $stmt->bind_param("ii", $message_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }
    $stmt->close();
    exit;
}

// ---------------------------------------------------------
// 🗑️ ၃။ DELETE FOR ME (ကိုယ့်ဆီကပဲ ဖျက်ခြင်း)
// ---------------------------------------------------------
if ($action === 'delete_for_me') {
    // deleted_by_users ထဲကို ကိုယ်ဖျက်လိုက်တဲ့ ID တွေကို ကော်မာခံပြီး စုသိမ်းသွားမယ်
    $stmt = $conn->prepare("
        UPDATE couple_messages 
        SET deleted_by_users = CASE 
            WHEN deleted_by_users IS NULL OR deleted_by_users = '' THEN ? 
            ELSE CONCAT(deleted_by_users, ',', ?) 
        END 
        WHERE message_id = ?
    ");
    $stmt->bind_param("ssi", $user_id, $user_id, $message_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete for me']);
    }
    $stmt->close();
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
exit;