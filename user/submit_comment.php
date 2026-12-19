<?php
// submit_comment.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Please login first!']);
    exit;
}

require_once '../config/db.php';

$user_id = intval($_SESSION['user_id']);
$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
// parent_comment_id ရှိရင် int, မရှိရင် NULL သေချာသတ်မှတ်မယ်
$parent_comment_id = (isset($_POST['parent_comment_id']) && !empty($_POST['parent_comment_id'])) ? intval($_POST['parent_comment_id']) : null;
$comment_text = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';

if ($post_id <= 0 || empty($comment_text)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data provided!']);
    exit;
}

// 1. Comment သို့မဟုတ် Reply ကို Database ထဲ ထည့်မယ်
$stmt = $conn->prepare("INSERT INTO comments (post_id, parent_comment_id, user_id, comment_text, created_at) VALUES (?, ?, ?, ?, NOW())");

// ⚠️ NULL တန်ဖိုးပါဝင်နိုင်လို့ bind_param ကို dynamic လုပ်ပေးခြင်း (သို့မဟုတ်) variables တွေနဲ့ သီးသန့် bind ခြင်း
if ($parent_comment_id === null) {
    // parent_comment_id က NULL ဖြစ်ရင် (ပုံမှန် comment)
    $null_val = null;
    $stmt->bind_param("iiis", $post_id, $null_val, $user_id, $comment_text);
} else {
    // parent_comment_id ရှိရင် (reply comment)
    $stmt->bind_param("iiis", $post_id, $parent_comment_id, $user_id, $comment_text);
}

if ($stmt->execute()) {
    $new_comment_id = $conn->insert_id;
    $stmt->close();

    // 2. Comment ရေးတဲ့သူရဲ့ Profile အချက်အလက်ယူမယ်
    $user_q = $conn->prepare("SELECT username, profile_photo FROM users WHERE id = ?");
    $user_q->bind_param("i", $user_id);
    $user_q->execute();
    $user_res = $user_q->get_result()->fetch_assoc();
    $user_q->close();

    // 3. Notification ပို့ရန် (Post ပိုင်ရှင် သို့မဟုတ် Reply ခံရတဲ့ Comment ပိုင်ရှင်ဆီသို့)
    if ($parent_comment_id) {
        // Reply ပေးခြင်းဖြစ်ရင် မူရင်း Comment ပိုင်ရှင်ကို Notification ပို့မယ်
        $parent_q = $conn->prepare("SELECT user_id FROM comments WHERE comment_id = ?");
        $parent_q->bind_param("i", $parent_comment_id);
        $parent_q->execute();
        $parent_res = $parent_q->get_result()->fetch_assoc();
        $parent_q->close();

        if ($parent_res && intval($parent_res['user_id']) !== $user_id) {
            $owner_id = intval($parent_res['user_id']);
            $noti_msg = " က မင်းရဲ့ comment ကို reply ပြန်သွားပါတယ်။";
            $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, type, title, message, is_read, created_at) VALUES (?, ?, 'COMMENT_REPLY', 'New Reply', ?, 0, NOW())");
            $noti_stmt->bind_param("iis", $owner_id, $user_id, $noti_msg);
            $noti_stmt->execute();
            $noti_stmt->close();
        }
    } else {
        // ပုံမှန် Post comment ဆိုရင် Post ပိုင်ရှင်ကို ပို့မယ်
        $post_q = $conn->prepare("SELECT user_id FROM posts WHERE post_id = ?");
        $post_q->bind_param("i", $post_id);
        $post_q->execute();
        $post_res = $post_q->get_result()->fetch_assoc();
        $post_q->close();

        if ($post_res && intval($post_res['user_id']) !== $user_id) {
            $post_owner_id = intval($post_res['user_id']);
            $noti_msg = " က မင်းရဲ့ Post မှာ Comment တစ်ခု ရေးသွားပါတယ်။";
            $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, type, title, message, is_read, created_at) VALUES (?, ?, 'COMMENT', 'New Comment', ?, 0, NOW())");
            $noti_stmt->bind_param("iis", $post_owner_id, $user_id, $noti_msg);
            $noti_stmt->execute();
            $noti_stmt->close();
        }
    }

    echo json_encode([
        'status' => 'success',
        'comment_id' => $new_comment_id,
        'parent_comment_id' => $parent_comment_id,
        'username' => $user_res['username'],
        'profile_photo' => $user_res['profile_photo'],
        'comment_text' => htmlspecialchars($comment_text),
        'user_id' => $user_id
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
}
?>