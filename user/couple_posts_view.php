<?php
// user/couple_posts_view.php

// ၁။ အရင်ဆုံး ဒီ User က ဘယ် Couple အဖွဲ့ဝင်လဲဆိုတာ စစ်မယ်
$stmt = $conn->prepare("SELECT date_request_id FROM couple_posts WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if ($res) {
    $my_couple_id = $res['date_request_id'];

    // ၂။ အဲ့ဒီ Couple ID နဲ့ သက်ဆိုင်တဲ့ Post အားလုံးကို ဆွဲထုတ်မယ်
    $posts_query = $conn->prepare("
        SELECT p.*, u.username 
        FROM couple_posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.date_request_id = ?
        ORDER BY p.created_at DESC
    ");
    $posts_query->bind_param("i", $my_couple_id);
    $posts_query->execute();
    $posts = $posts_query->get_result();

    while ($row = $posts->fetch_assoc()) {
        echo "<div class='post-card'>";
        echo "<strong>" . htmlspecialchars($row['username']) . "</strong>";
        echo "<p>" . htmlspecialchars($row['post_text']) . "</p>";
        if (!empty($row['post_image'])) {
            echo "<img src='../" . htmlspecialchars($row['post_image']) . "' style='width:100%;'>";
        }
        echo "</div>";
    }
} else {
    // Post မရှိသေးရင် ဘာမှမပြချင်ရင် ဒီနေရာကို ဖျက်လိုက်ပါ
    echo "<p>Couple Post များ မရှိသေးပါ။</p>";
}
?>