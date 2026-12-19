<?php
// react_comment.php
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

// Reaction ပေးထားပြီးသားလား စစ်မယ်
$chk = $conn->prepare("SELECT reaction_id FROM comment_reactions WHERE comment_id = ? AND user_id = ?");
$chk->bind_param("ii", $comment_id, $user_id);
$chk->execute();
$res = $chk->get_result();

if ($res->num_rows > 0) {
    // ပေးပြီးသားဆိုရင် Like ဖြုတ်မယ် (Unlike)
    $del = $conn->prepare("DELETE FROM comment_reactions WHERE comment_id = ? AND user_id = ?");
    $del->bind_param("ii", $comment_id, $user_id);
    $del->execute();
    $del->close();
    $action = 'unliked';
} else {
    // မပေးရသေးရင် Like ထည့်မယ်
    $ins = $conn->prepare("INSERT INTO comment_reactions (comment_id, user_id, reaction_type) VALUES (?, ?, 'like')");
    $ins->bind_param("ii", $comment_id, $user_id);
    $ins->execute();
    $ins->close();
    $action = 'liked';
}
$chk->close();

// Total likes အရေအတွက် ပြန်တွက်ပြမယ်
$cnt_q = $conn->prepare("SELECT COUNT(*) as total FROM comment_reactions WHERE comment_id = ?");
$cnt_q->bind_param("i", $comment_id);
$cnt_q->execute();
$total_likes = $cnt_q->get_result()->fetch_assoc()['total'];
$cnt_q->close();

echo json_encode(['status' => 'success', 'action' => $action, 'total_likes' => $total_likes]);
?>