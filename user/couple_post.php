<?php
// couple_post.php - Full Integrated Code
// သတိပြုရန်: Database table အသစ်ဖြစ်သော 'couple_posts_new' ကို အသုံးပြုထားပါသည်။

// ၁။ Post တင်ခြင်း Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_couple_post'])) {
    $text = trim($_POST['post_text']);
    $image = "";

    // ဓာတ်ပုံ Upload စစ်ဆေးခြင်း
    if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = "cp_" . time() . "_" . uniqid() . "." . $ext;
            $upload_path = "../uploads/" . $filename;
            
            if (!is_dir('../uploads')) { mkdir('../uploads', 0777, true); }
            
            if (move_uploaded_file($_FILES['post_image']['tmp_name'], $upload_path)) {
                $image = "uploads/" . $filename;
            }
        }
    }

    // Database ထဲ ထည့်ခြင်း (table အသစ်ကိုသုံးပါ)
    if (!empty($text) || !empty($image)) {
        $stmt = $conn->prepare("INSERT INTO couple_posts_new (couple_id, user_id, post_text, post_image) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $couple_id, $user_id, $text, $image);
        $stmt->execute();
        $stmt->close();
        
        // Refresh လုပ်ခြင်း
        echo "<script>window.location.href='couple_dashboard.php?page=couple_post';</script>";
        exit;
    }
}
?>

<!-- UI Styling -->
<style>
    .post-wrapper { max-width: 500px; margin: 0 auto; padding: 10px; }
    .post-box { background: white; padding: 20px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); margin-bottom: 25px; border: 1px solid #fff0f3; }
    .diary-textarea { width: 100%; border: 1.5px solid #fce4ec; border-radius: 15px; padding: 15px; outline: none; transition: 0.3s; resize: none; background: #fffafb; }
    .diary-textarea:focus { border-color: #ff6584; }
    .btn-share { background: linear-gradient(135deg, #ff6584, #ff3366); color: white; border: none; padding: 10px 25px; border-radius: 50px; font-weight: bold; cursor: pointer; transition: 0.3s; }
    .btn-share:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(255,101,132,0.3); }
    
    .feed-item { background: white; padding: 20px; border-radius: 20px; margin-bottom: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-left: 5px solid #ff6584; animation: fadeIn 0.5s; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .post-img { width: 100%; border-radius: 15px; margin-top: 12px; }
    .username-tag { font-weight: 800; color: #4a2831; font-size: 14px; margin-bottom: 5px; display: block; }
</style>

<div class="post-wrapper">
    <!-- Post Input Form -->
    <div class="post-box">
        <form method="POST" enctype="multipart/form-data">
            <textarea name="post_text" placeholder="ဒီနေ့ အမှတ်တရလေးတစ်ခုခု ရေးပါ..." class="diary-textarea" rows="3"></textarea>
            <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
                <label style="cursor: pointer; color: #ff6584; font-weight: 600;">
                    <i class="fa-solid fa-image"></i> ဓာတ်ပုံထည့်မည်
                    <input type="file" name="post_image" accept="image/*" style="display:none;">
                </label>
                <button type="submit" name="submit_couple_post" class="btn-share">မျှဝေမည်</button>
            </div>
        </form>
    </div>

    <!-- Feed Container -->
    <div class="feed-container">
        <?php
        // Query မှာ table အသစ်ဖြစ်တဲ့ couple_posts_new ကိုသုံးပါ
        $posts = $conn->prepare("SELECT p.*, u.username 
                                 FROM couple_posts_new p 
                                 JOIN users u ON p.user_id = u.id 
                                 WHERE p.couple_id = ? 
                                 ORDER BY p.created_at DESC");
        $posts->bind_param("i", $couple_id);
        $posts->execute();
        $res = $posts->get_result();
        
        if ($res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) { ?>
                <div class="feed-item">
                    <span class="username-tag"><i class="fa-solid fa-user-heart"></i> <?php echo htmlspecialchars($row['username']); ?></span>
                    <p style="color: #666; font-size: 15px; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($row['post_text'])); ?></p>
                    <?php if (!empty($row['post_image'])) { ?>
                        <img src="../<?php echo htmlspecialchars($row['post_image']); ?>" class="post-img">
                    <?php } ?>
                </div>
            <?php }
        } else {
            echo "<p style='text-align:center; color:#ccc; margin-top:30px;'>အမှတ်တရလေးတွေ စတင်မျှဝေကြည့်ရအောင်... 💖</p>";
        }
        $posts->close();
        ?>
    </div>
</div>