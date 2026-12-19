<?php
// user/couple_diary.php
// couple_dashboard.php ကနေ include လုပ်တာမို့ $conn နဲ့ $couple_id ပါပြီးသားဖြစ်ပါတယ်

if (!isset($couple_id) || $couple_id === 0) {
    echo "<div style='text-align:center; padding:40px; background:white; border-radius:20px;'><h3>စုံတွဲများသာ အသုံးပြုနိုင်သော စာမျက်နှာ ဖြစ်ပါသည်</h3></div>";
    return;
}

// ၁။ POST (ဒိုင်ယာရီ) တင်သည့် လုပ်ဆောင်ချက်ကို ကိုင်တွယ်ခြင်း
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post'])) {
    $post_text = trim($_POST['post_text']);
    $post_image = "";

    // ဓာတ်ပုံ Upload တင်ခြင်း စစ်ဆေးချက်
    if (isset($_FILES['post_image']) && $_FILES['post_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['post_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $filename = "diary_" . time() . "_" . uniqid() . "." . $ext;
            $upload_path = "../uploads/" . $filename;
            
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['post_image']['tmp_name'], $upload_path)) {
                $post_image = "uploads/" . $filename;
            }
        }
    }

    // စာ သို့မဟုတ် ပုံ တစ်ခုခုပါမှ Database ထဲ ထည့်မယ်
    if (!empty($post_text) || !empty($post_image)) {
        // date_request_id နေရာတွင် မင်းရဲ့ schema အသစ်အရ $couple_id ကို သုံးစွဲထားပါတယ်
        $ins_stmt = $conn->prepare("INSERT INTO couple_posts (date_request_id, user_id, post_text, post_image) VALUES (?, ?, ?, ?)");
        $ins_stmt->bind_param("iiss", $couple_id, $user_id, $post_text, $post_image);
        $ins_stmt->execute();
        $ins_stmt->close();
        
        echo "<script>window.location.href='couple_dashboard.php?page=post';</script>";
        exit;
    }
}
?>

<style>
    .diary-container { max-width: 600px; margin: 0 auto; padding: 0px 0px 40px 0px; }
    .create-post-card { background: #fff; border-radius: 20px; padding: 20px; border: 1px solid #f7d6de; box-shadow: 0 8px 24px rgba(255,101,132,0.03); margin-bottom: 24px; }
    .diary-textarea { width: 100%; border: 1px solid #f7d6de; border-radius: 14px; padding: 14px; outline: none; font-size: 14.5px; resize: none; background: #fffcfd; color: #4a2831; font-family: inherit; }
    .diary-textarea:focus { border-color: #ff6584; background: #fff; box-shadow: 0 0 10px rgba(255, 101, 132, 0.05); }
    .post-feed-card { background: #fff; border-radius: 20px; border: 1px solid #f7d6de; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.01); text-align: left; }
    .post-user-img { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid #ff6584; }
    .post-display-img { width: 100%; border-radius: 14px; margin-top: 14px; max-height: 450px; object-fit: cover; border: 1px solid #fcf0f2; }
    .image-upload-btn { background: #fff0f3; color: #ff6584; padding: 9px 18px; border-radius: 20px; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; transition: background 0.2s; }
    .image-upload-btn:hover { background: #ffe3e8; }
</style>

<div class="diary-container">
    <!-- ✍️ Create Post Form -->
    <div class="create-post-card">
        <form method="POST" enctype="multipart/form-data">
            <h5 style="color:#4a2831; font-weight:700; margin-bottom:12px; font-size: 15px; text-align: left;">
                <i class="fa-solid fa-pen-nib" style="color:#ff6584;"></i> တို့နှစ်ယောက်ရဲ့ အမှတ်တရကမ္ဘာလေး
            </h5>
            <textarea name="post_text" rows="3" class="diary-textarea" placeholder="ဒီနေ့ တို့နှစ်ယောက် ဘာအမှတ်တရလေးတွေ ဖန်တီးခဲ့ကြလဲ..."></textarea>
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 14px; flex-wrap: wrap; gap: 10px;">
                <label class="image-upload-btn">
                    <input type="file" name="post_image" accept="image/*" style="display:none;" onchange="document.getElementById('file-chosen').innerText = this.files[0].name">
                    <i class="fa-solid fa-image"></i> ဓာတ်ပုံထည့်ရန်
                </label>
                <span id="file-chosen" style="font-size:11.5px; color:var(--text-muted); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>
                <button type="submit" name="submit_post" class="romantic-btn" style="padding: 9px 24px; font-size: 13px; border-radius: 20px;">မျှဝေမည်</button>
            </div>
        </form>
    </div>

    <!-- 📜 Diary Stream Feeds -->
    <div id="diaryFeedStream">
        <?php
        $feed_stmt = $conn->prepare("
            SELECT p.*, u.username, u.profile_photo 
            FROM couple_posts p
            JOIN users u ON p.user_id = u.id
            WHERE p.date_request_id = ?
            ORDER BY p.created_at DESC
        ");
        $feed_stmt->bind_param("i", $couple_id);
        $feed_stmt->execute();
        $feed_res = $feed_stmt->get_result();

        if ($feed_res->num_rows === 0) {
            echo "<div style='text-align:center; padding:40px 20px; color:#9e7f86; font-size:14px; background:#fff; border-radius:20px; border:1px solid #f7d6de;'>
                    <i class='fa-solid fa-heart-pulse' style='font-size:32px; color:#ff6584; margin-bottom:10px; display:block;'></i>
                    တို့နှစ်ယောက်ကြားမှာ အမှတ်တရ Post လေးတွေ မရှိသေးပါဘူးရှင်။ အပေါ်ကနေ စတင်ရေးသားလိုက်ပါ။
                  </div>";
        }

        while ($post = $feed_res->fetch_assoc()) {
            ?>
            <div class="post-feed-card">
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <img src="../<?php echo !empty($post['profile_photo']) ? htmlspecialchars($post['profile_photo']) : 'assets/default_user.png'; ?>" class="post-user-img">
                    <div>
                        <h6 style="margin:0; font-weight:700; color:#4a2831; font-size:14px;"><?php echo htmlspecialchars($post['username']); ?></h6>
                        <span style="font-size:11px; color:var(--text-muted);"><?php echo date("F j, Y, g:i a", strtotime($post['created_at'])); ?></span>
                    </div>
                </div>
                
                <?php if(!empty($post['post_text'])): ?>
                    <p style="font-size:14.5px; line-height:1.6; color:#4a2831; margin:0; white-space:pre-wrapピー;"><?php echo htmlspecialchars($post['post_text']); ?></p>
                <?php endif; ?>
                
                <?php if(!empty($post['post_image'])): ?>
                    <img src="../<?php echo htmlspecialchars($post['post_image']); ?>" class="post-display-img">
                <?php endif; ?>
            </div>
            <?php
        }
        $feed_stmt->close();
        ?>
    </div>
</div>