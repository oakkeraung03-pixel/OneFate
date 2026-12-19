<?php
require_once '../config/db.php';
session_start();

if (isset($_GET['q']) && !empty($_GET['q'])) {
    $search = "%" . trim($_GET['q']) . "%";

    // UNION ကိုသုံးပြီး User နဲ့ Post ကို တစ်ခါတည်း ရှာခြင်း
    // posts table မှာ id အစား post_id ကိုသုံးထားသည်
    $query = "
        SELECT 'user' as type, id, username as title, profile_photo as extra FROM users WHERE username LIKE ?
        UNION
        SELECT 'post' as type, post_id as id, content as title, NULL as extra FROM posts WHERE content LIKE ?
        LIMIT 6
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if ($row['type'] == 'user') {
                // User ရလဒ်
                echo "<a href='single_dashboard.php?page=view_profile&id=".$row['id']."' style='display:flex; align-items:center; padding:10px; text-decoration:none; color:var(--text-dark); border-bottom:1px solid #eee;'>
                        <span style='margin-right:8px;'>👤</span> " . htmlspecialchars($row['title']) . "
                      </a>";
            } else {
                // Post ရလဒ် - နှိပ်လိုက်ရင် page=home ကိုသွားပြီး သက်ဆိုင်ရာ post_id ဆီကို scroll လုပ်ပေးမယ်
                echo "<a href='single_dashboard.php?page=home#post_".$row['id']."' style='display:block; padding:10px; text-decoration:none; color:#666; border-bottom:1px solid #eee; font-size:13px;'>
                        <span style='margin-right:8px;'>📝</span> " . htmlspecialchars(mb_substr($row['title'], 0, 40)) . (mb_strlen($row['title']) > 40 ? '...' : '') . "
                      </a>";
            }
        }
    } else {
        echo "<div style='padding:10px; color:#999; font-size:13px;'>No results found</div>";
    }
    $stmt->close();
}
?>