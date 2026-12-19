<?php
// delete_comment.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized!']);
    exit;
}

require_once '../config/db.php';

$user_id = intval($_SESSION['user_id']);
$comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;

if ($comment_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid comment ID!']);
    exit;
}

// ဒီ comment ဟа ကိုယ့်ဟာသလား သို့မဟုတ် ကိုယ့် Post ပေါ်ကဟာလား စစ်ပြီး ဖျက်ခွင့်ပေးမယ်
$check = $conn->prepare("
    SELECT comments.user_id as comment_user_id, posts.user_id as post_user_id 
    FROM comments 
    JOIN posts ON comments.post_id = posts.post_id 
    WHERE comments.comment_id = ?
");
$check->bind_param("i", $comment_id);
$check->execute();
$res = $check->get_result()->fetch_assoc();
$check->close();

if (!$res) {
    echo json_encode(['status' => 'error', 'message' => 'Comment not found!']);
    exit;
}

if ($res['comment_user_id'] == $user_id || $res['post_user_id'] == $user_id) {
    // Reply တွေပါ ရှိရင် အရင်ဖျက်မယ် (သို့) cascade လုပ်ထားရင် ပြီးပါပြီ
    $del = $conn->prepare("DELETE FROM comments WHERE comment_id = ? OR parent_comment_id = ?");
    $del->bind_param("ii", $comment_id, $comment_id);
    if ($del->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to delete!']);
    }
    $del->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Permission denied!']);
}
?>