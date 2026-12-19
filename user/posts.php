<?php
// user/posts.php
// single_dashboard.php ကနေ include လုပ်တာမို့ Session နဲ့ $conn က ပါပြီးသားဖြစ်ပါတယ် bro

$post_success = false;
$post_error = "";
$current_session_user_id = intval($user_id); 

// =========================================================
// 🌟 ၁။ LIKE/UNLIKE HANDLING (With Case-Insensitive Check)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_like'])) {
    $p_id = intval($_POST['post_id']);
    
    // 💡 Database ထဲမှာ စာလုံးကြီး/သေး ဘယ်လိုပဲရှိရှိ မိအောင် UPPER() သုံးပြီး စစ်လိုက်ပါမယ် bro
    $check_like = $conn->prepare("SELECT reaction_id FROM post_reactions WHERE post_id = ? AND user_id = ? AND UPPER(reaction_type) = 'LIKE'");
    $check_like->bind_param("ii", $p_id, $current_session_user_id);
    $check_like->execute();
    $like_res = $check_like->get_result();
    
    if ($like_res->num_rows > 0) {
        // Unlike လုပ်ရင် ရှိသမျှ LIKE သတ်မှတ်ချက် အကုန်ဖျက်မယ်
        $unlike_stmt = $conn->prepare("DELETE FROM post_reactions WHERE post_id = ? AND user_id = ? AND UPPER(reaction_type) = 'LIKE'");
        $unlike_stmt->bind_param("ii", $p_id, $current_session_user_id);
        $unlike_stmt->execute();
        $unlike_stmt->close();
    } else {
        // 💡 မင်းရဲ့ Database Standard အတိုင်း စာလုံးအကြီး 'LIKE' အဖြစ် သတ်မှတ်ပြီး သိမ်းပေးလိုက်ပါတယ်
        $r_type = 'LIKE';
        $like_stmt = $conn->prepare("INSERT INTO post_reactions (post_id, user_id, reaction_type) VALUES (?, ?, ?)");
        $like_stmt->bind_param("iis", $p_id, $current_session_user_id, $r_type);
        
        if ($like_stmt->execute()) {
            $owner_stmt = $conn->prepare("SELECT user_id FROM posts WHERE post_id = ?");
            $owner_stmt->bind_param("i", $p_id);
            $owner_stmt->execute();
            $owner_res = $owner_stmt->get_result()->fetch_assoc();
            $post_owner_id = intval($owner_res['user_id']);
            $owner_stmt->close();

            if ($post_owner_id !== $current_session_user_id) {
                $noti_type = 'LIKE'; 
                $noti_title = 'New Reaction';
                $noti_msg = " က မင်းရဲ့ Post ကို Like ပေးခဲ့ပါတယ်။";
                
                $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, type, title, message, is_read) VALUES (?, ?, ?, ?, ?, 0)");
                $noti_stmt->bind_param("iisss", $post_owner_id, $current_session_user_id, $noti_type, $noti_title, $noti_msg);
                $noti_stmt->execute();
                $noti_stmt->close();
            }
        }
        $like_stmt->close();
    }
    $check_like->close();
    
    echo "<script>window.location.href='single_dashboard.php?page=".$page."';</script>";
    exit;
}

// =========================================================
// 🌟 ၂။ DATE REQUEST HANDLING (Duplicate Request Protection - FIXED)
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_date_request'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $msg = "Hey! Let's go on a date?";
    $d_type = 'CUSTOM'; 
    $status = 'PENDING';
    
    if ($receiver_id !== $current_session_user_id) {
        
        // 🔒 [CRITICAL FIXED] - ပို့မယ့်သူရော လက်ခံမယ့်သူမှာပါ Active ဖြစ်နေတဲ့ စောင့်ဆိုင်းဆဲ/ချိန်းဆိုဆဲ Request သီးသန့်စီ ခွဲစစ်ပါတယ် bro
        $check_req = $conn->prepare("
            SELECT 
                SUM(CASE WHEN sender_id = ? OR receiver_id = ? THEN 1 ELSE 0 END) AS sender_active,
                SUM(CASE WHEN sender_id = ? OR receiver_id = ? THEN 1 ELSE 0 END) AS receiver_active
            FROM date_requests 
            WHERE status IN ('PENDING', 'ACCEPTED', 'PROPOSED', 'ON_HOLD', 'pending', 'accepted', 'proposed', 'on_hold')
        ");
        $check_req->bind_param("iiii", $current_session_user_id, $current_session_user_id, $receiver_id, $receiver_id);
        $check_req->execute();
        $check_result = $check_req->get_result()->fetch_assoc();
        $check_req->close();

        $sender_busy = isset($check_result['sender_active']) ? intval($check_result['sender_active']) : 0;
        $receiver_busy = isset($check_result['receiver_active']) ? intval($check_result['receiver_active']) : 0;

        if ($sender_busy > 0) {
            echo "<script>alert('သင်သည် လက်ရှိ အခြားသူတစ်ဦးနှင့် ချိန်းဆိုမှု (သို့မဟုတ်) စောင့်ဆိုင်းဆဲ Request ရှိနေသဖြင့် ထပ်မံပေးပို့၍မရပါ bro! ⚠️'); window.location.href='single_dashboard.php?page=home';</script>";
            exit;
        }

        if ($receiver_busy > 0) {
            echo "<script>alert('၎င်းတစ်ဖက်လူတွင် လက်ရှိ အခြားသူတစ်ဦးနှင့် ချိန်းဆိုမှု (သို့မဟုတ်) စောင့်ဆိုင်းဆဲ Request ရှိနေပါသည်! ⚠️'); window.location.href='single_dashboard.php?page=home';</script>";
            exit;
        }

        $date_stmt = $conn->prepare("INSERT INTO date_requests (sender_id, receiver_id, message, date_type, status) VALUES (?, ?, ?, ?, ?)");
        $date_stmt->bind_param("iisss", $current_session_user_id, $receiver_id, $msg, $d_type, $status);
        
        if ($date_stmt->execute()) {
            $noti_type = 'DATE_REQUEST'; 
            $noti_title = 'Date Request';
            $noti_msg = " က မင်းကို Date Request တစ်ခု လှမ်းပို့ထားပါတယ်! ❤️";
            
            $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, type, title, message, is_read) VALUES (?, ?, ?, ?, ?, 0)");
            $noti_stmt->bind_param("iisss", $receiver_id, $current_session_user_id, $noti_type, $noti_title, $noti_msg);
            $noti_stmt->execute();
            $noti_stmt->close();

            echo "<script>alert('Date Request လှမ်းပို့လိုက်ပြီ! ❤️'); window.location.href='single_dashboard.php?page=home';</script>";
        }
        $date_stmt->close();
    }
    exit;
}

// =========================================================
// 🌟 ၃။ POST SUBMISSION WITH KEYWORD FILTERING
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_post'])) {
    $content = trim($_POST['content']);
    $visibility = isset($_POST['visibility']) ? $_POST['visibility'] : 'public';
    
    $is_banned = false;
    $res = $conn->query("SELECT word FROM banned_keywords");
    
    while($row = $res->fetch_assoc()) {
        if (mb_stripos($content, $row['word']) !== false) {
            $is_banned = true;
            break; 
        }
    }
    
    if ($is_banned) {
        $post_error = "မသင့်လျော်သော စကားလုံးများ ပါဝင်နေသဖြင့် Post တင်၍မရပါ။";
    } else {
        $uploaded_images = [];
        if (isset($_FILES['post_images']) && !empty($_FILES['post_images']['name'][0])) {
            $files = $_FILES['post_images'];
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $total_files = min(count($files['name']), 5); 

            for ($i = 0; $i < $total_files; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $file_tmp = $files['tmp_name'][$i];
                    $file_name = $files['name'][$i]; 
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_file_name = "post_" . $current_session_user_id . "_" . time() . "_" . $i . "." . $file_ext;
                        $target_path = '../uploads/' . $new_file_name;
                        
                        if (move_uploaded_file($file_tmp, $target_path)) {
                            $uploaded_images[] = 'uploads/' . $new_file_name;
                        }
                    }
                }
            }
        }

        if (!empty($content) || !empty($uploaded_images)) {
            $image_url_str = !empty($uploaded_images) ? implode(',', $uploaded_images) : null;
            $post_stmt = $conn->prepare("INSERT INTO posts (user_id, content, image_url, visibility) VALUES (?, ?, ?, ?)");
            $post_stmt->bind_param("isss", $current_session_user_id, $content, $image_url_str, $visibility);
            if ($post_stmt->execute()) {
                echo "<script>window.location.href='single_dashboard.php?page=home';</script>";
                exit;
            }
            $post_stmt->close();
        } else {
            $post_error = "Post တင်ရန် စာသား သို့မဟုတ် ဓာတ်ပုံ အနည်းဆုံး တစ်ခု ထည့်သွင်းပေးပါဦး!";
        }
    }
}
?>

<style>
    .more-menu-container { position: relative; display: inline-block; }
    .three-dots-btn { background: transparent; border: none; color: #b3b3b3; font-size: 18px; cursor: pointer; padding: 6px 10px; border-radius: 50%; transition: all 0.2s; }
    .three-dots-btn:hover { background: #282828; color: #fff; }
    
    .post-dropdown { display: none; position: absolute; right: 0; top: 35px; background: #222222; border: 1px solid #333; min-width: 150px; border-radius: 10px; box-shadow: 0px 8px 16px rgba(0,0,0,0.5); z-index: 100; overflow: hidden; }
    .post-dropdown button { width: 100%; background: transparent; border: none; padding: 10px 16px; color: #fff; text-align: left; font-size: 13px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: background 0.2s; }
    .post-dropdown button:hover { background: #333; }
    .post-dropdown button.delete-opt { color: #ff4757; }
    .post-dropdown button.delete-opt:hover { background: #3a1a1c; }

    .edit-modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); align-items: center; justify-content: center; }
    .modal-content { background: #181818; border: 1px solid #282828; padding: 24px; border-radius: 16px; width: 90%; max-width: 500px; display: flex; flex-direction: column; gap: 16px; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; color: #fff; }
    .modal-close { background: transparent; border: none; color: #aaa; font-size: 20px; cursor: pointer; }
    .modal-close:hover { color: #fff; }

    .post-user-link { text-decoration: none; transition: color 0.2s ease; }
    .post-user-link h5 { color: #ff6584 !important; margin: 0; transition: color 0.2s; }

    .privacy-select { background: #222; color: #e1e1e1; border: 1px solid #333; padding: 6px 12px; border-radius: 20px; font-size: 12.5px; font-weight: 600; cursor: pointer; outline: none; transition: all 0.2s; display: flex; align-items: center; }
    .privacy-select:focus { border-color: #ff4757; box-shadow: 0 0 5px rgba(255,71,87,0.3); }
    
    .privacy-badge { font-size: 11px; background: #252525; color: #aaa; padding: 3px 8px; border-radius: 12px; border: 1px solid #333; display: inline-flex; align-items: center; gap: 4px; font-weight: 600; }
    .privacy-badge.pb-followers { background: #1c2a38; color: #4ea8de; border-color: #2b4560; }
    .privacy-badge.pb-friends { background: #1c2d24; color: #2ed573; border-color: #253e30; }
</style>

<?php if ($page == 'post'): ?>
    <h2>Create Post</h2>
    <div class="feed-container" style="max-width: 600px; width: 100%; margin-top: 20px;">
        <?php if (!empty($post_error)): ?>
            <div class="alert-box error" style="padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; background: #ff475720; color: #ff4757; border: 1px solid #ff475740;"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $post_error; ?></div>
        <?php endif; ?>

        <form action="single_dashboard.php?page=post" method="POST" enctype="multipart/form-data" style="background: #181818; border: 1px solid #282828; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 14px;">
            <textarea name="content" placeholder="ဘာတွေ မျှဝေချင်လဲ..." style="width: 100%; min-height: 120px; background: #111; border: 1px solid #282828; border-radius: 12px; padding: 14px; color: #fff; font-size: 15px; resize: none; outline: none; font-family: inherit;"></textarea>
            
            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #282828; padding-top: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <label style="display: flex; align-items: center; gap: 8px; color: #b3b3b3; font-size: 14px; cursor: pointer;">
                        <i class="fa-regular fa-images" style="font-size: 20px; color: #ff4757;"></i> ဓာတ်ပုံများ ရွေးရန် (Max: 5)
                        <input type="file" name="post_images[]" accept="image/*" multiple style="display: none;" onchange="document.getElementById('file-count').innerText = this.files.length + ' files selected';">
                    </label>
                    <span id="file-count" style="font-size: 12px; color: #888;"></span>
                </div>
                
                <div style="display: flex; align-items: center; gap: 8px;">
                    <select name="visibility" class="privacy-select">
                        <option value="public">🌐 Public</option>
                        <option value="followers">👥 Followers Only</option>
                        <option value="friends">❤️ Friends Only (Mutual)</option>
                    </select>
                    <button type="submit" name="submit_post" style="background: #ff4757; color: white; border: none; padding: 10px 24px; border-radius: 20px; font-weight: bold; cursor: pointer;">Post တင်မယ်</button>
                </div>
            </div>
        </form>
    </div>
<?php endif; ?> 

<?php if ($page == 'home'): ?>
    <h2>Home Feed</h2>
    <div class="feed-container" style="max-width: 600px; margin: 0 auto; width: 100%; display: flex; flex-direction: column; gap: 24px; margin-top: 20px;">
        <?php
        try {
            $my_active_stmt = $conn->prepare("
                SELECT COUNT(*) as active_count FROM date_requests 
                WHERE (sender_id = ? OR receiver_id = ?) 
                  AND status IN ('PENDING', 'ACCEPTED', 'PROPOSED', 'ON_HOLD', 'pending', 'accepted', 'proposed', 'on_hold')
            ");
            $my_active_stmt->bind_param("ii", $current_session_user_id, $current_session_user_id);
            $my_active_stmt->execute();
            $my_has_active_date = $my_active_stmt->get_result()->fetch_assoc()['active_count'] > 0;
            $my_active_stmt->close();

            $feed_query = "
            SELECT posts.*, users.username, users.profile_photo 
            FROM posts 
            JOIN users ON posts.user_id = users.id 
            WHERE (
                posts.visibility = 'public'
                OR posts.user_id = $current_session_user_id
                OR (posts.visibility = 'followers' AND posts.user_id IN (
                    SELECT following_id FROM follows WHERE follower_id = $current_session_user_id
                ))
                OR (posts.visibility = 'friends' AND posts.user_id IN (
                    SELECT f1.following_id FROM follows f1 
                    JOIN follows f2 ON f1.following_id = f2.follower_id 
                    WHERE f1.follower_id = $current_session_user_id AND f2.following_id = $current_session_user_id
                ))
            )
            AND posts.is_banned = 0
            ORDER BY posts.created_at DESC";
                
            $feed_result = $conn->query($feed_query);

            if ($feed_result && $feed_result->num_rows > 0) {
                while ($post_data = $feed_result->fetch_assoc()) {
                    $p_id = $post_data['post_id'];
                    $p_user_id = intval($post_data['user_id']); 
                    $p_visibility = $post_data['visibility'];
                    
                    $like_cnt_stmt = $conn->prepare("SELECT COUNT(*) as total FROM post_reactions WHERE post_id = ? AND UPPER(reaction_type) = 'LIKE'");
                    $like_cnt_stmt->bind_param("i", $p_id);
                    $like_cnt_stmt->execute();
                    $l_count = $like_cnt_stmt->get_result()->fetch_assoc()['total'];
                    $like_cnt_stmt->close();

                    $user_liked_stmt = $conn->prepare("SELECT reaction_id FROM post_reactions WHERE post_id = ? AND user_id = ? AND UPPER(reaction_type) = 'LIKE'");
                    $user_liked_stmt->bind_param("ii", $p_id, $current_session_user_id);
                    $user_liked_stmt->execute();
                    $user_liked_res = $user_liked_stmt->get_result();
                    $is_liked = ($user_liked_res->num_rows > 0);
                    $user_liked_stmt->close();

                    $date_status_stmt = $conn->prepare("
                        SELECT status, sender_id FROM date_requests 
                        WHERE (sender_id = ? AND receiver_id = ?) 
                           OR (sender_id = ? AND receiver_id = ?) 
                        ORDER BY date_request_id DESC LIMIT 1
                    ");
                    $date_status_stmt->bind_param("iiii", $current_session_user_id, $p_user_id, $p_user_id, $current_session_user_id);
                    $date_status_stmt->execute();
                    $date_status_res = $date_status_stmt->get_result();

                    $date_interaction = null;
                    if ($date_status_res->num_rows > 0) {
                        $date_interaction = $date_status_res->fetch_assoc();
                    }
                    $date_status_stmt->close();
                    ?>
                    
                    <div id="post_<?php echo $p_id; ?>" class="post-card" style="background: #181818; border: 1px solid #282828; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 14px; position: relative;">
                        
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <a href="single_dashboard.php?page=view_profile&id=<?php echo $p_user_id; ?>" style="text-decoration: none;">
                                    <div style="width: 42px; height: 42px; background: #333; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #aaa; transition: transform 0.2s ease;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                        <?php if(!empty($post_data['profile_photo']) && file_exists("../" . $post_data['profile_photo'])): ?>
                                            <img src="../<?php echo htmlspecialchars($post_data['profile_photo']); ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover;">
                                        <?php else: ?>
                                            <i class="fa-solid fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                </a>

                                <div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <a href="single_dashboard.php?page=view_profile&id=<?php echo $p_user_id; ?>" class="post-user-link">
                                            <h5 style="font-size: 15px; color: #fff; font-weight: 600; margin: 0; transition: color 0.2s;"><?php echo htmlspecialchars($post_data['username']); ?></h5>
                                        </a>
                                        
                                        <?php if ($p_visibility === 'followers'): ?>
                                            <span class="privacy-badge pb-followers"><i class="fa-solid fa-users"></i> Followers</span>
                                        <?php elseif ($p_visibility === 'friends'): ?>
                                            <span class="privacy-badge pb-friends"><i class="fa-solid fa-heart"></i> Friends</span>
                                        <?php else: ?>
                                            <span class="privacy-badge"><i class="fa-solid fa-earth-asia"></i> Public</span>
                                        <?php endif; ?>
                                    </div>
                                    <span style="font-size: 12px; color: #777;"><?php echo date('d M Y, h:i A', strtotime($post_data['created_at'])); ?></span>
                                </div>
                            </div>

                            <div class="more-menu-container">
                                <button class="three-dots-btn" onclick="toggleDropdown(event, 'dropdown-<?php echo $p_id; ?>')">
                                    <i class="fa-solid fa-ellipsis"></i>
                                </button>
                                <div id="dropdown-<?php echo $p_id; ?>" class="post-dropdown">
                                    <?php if ($p_user_id === $current_session_user_id): ?>
                                        <button onclick="openEditModal(<?php echo $p_id; ?>, `<?php echo htmlspecialchars($post_data['content'], ENT_QUOTES, 'UTF-8'); ?>`, '<?php echo $p_visibility; ?>')">
                                            <i class="fa-solid fa-pen" style="color: #4ea8de;"></i> Edit Post
                                        </button>
                                        
                                        <form action="delete_post.php" method="POST" onsubmit="return confirm('ဒီ Post ကို တကယ်ဖျက်မှာလား?');" style="width:100%; margin:0;">
                                            <input type="hidden" name="post_id" value="<?php echo $p_id; ?>">
                                            <button type="submit" name="action_delete_post" class="delete-opt">
                                                <i class="fa-solid fa-trash-can"></i> Delete Post
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button onclick="reportPost(<?php echo $p_id; ?>, <?php echo $p_user_id; ?>)">
                                            <i class="fa-solid fa-flag" style="color: #e67e22;"></i> Report Post
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($post_data['content'])): ?>
                            <p style="font-size: 15px; color:rgb(10, 10, 10); line-height: 1.5; white-space: pre-wrap; word-break: break-word;"><?php echo htmlspecialchars($post_data['content']); ?></p>
                        <?php endif; ?>

                        <?php if (!empty($post_data['image_url'])): ?>
                            <?php $img_list = explode(',', $post_data['image_url']); ?>
                            <div style="display: grid; grid-template-columns: <?php echo count($img_list) > 1 ? '1fr 1fr' : '1fr'; ?>; gap: 10px; border-radius: 12px; overflow: hidden;">
                                <?php foreach ($img_list as $img_path): ?>
                                    <?php if (file_exists("../" . trim($img_path))): ?>
                                        <div style="width: 100%; display: flex; justify-content: center; background: #111; border-radius: 8px; overflow: hidden; border: 1px solid #282828;">
                                            <img src="../<?php echo htmlspecialchars(trim($img_path)); ?>" alt="Post Image" style="width: 100%; height: auto; max-height: 500px; object-fit: contain; display: block;">
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #282828; padding-top: 12px; margin-top: 5px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <button type="button" 
                                        onclick="likePost(event, <?php echo $p_id; ?>)" 
                                        id="like-btn-<?php echo $p_id; ?>" 
                                        style="background: transparent; border: none; color: <?php echo $is_liked ? '#ff4757' : '#b3b3b3'; ?>; cursor: pointer; font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 6px; padding: 0;">
                                    <i class="<?php echo $is_liked ? 'fa-solid' : 'fa-regular'; ?> fa-heart" style="font-size: 18px;"></i>
                                </button>
                                
                                <?php if ($l_count > 0): ?>
                                    <span onclick="showLikes(<?php echo $p_id; ?>)" style="color:rgb(12, 12, 12); font-size: 14px; font-weight: 600; cursor: pointer; transition: color 0.2s;" onmouseover="this.style.color='#ff6584'; this.style.textDecoration='underline';" onmouseout="this.style.color='#333'; this.style.textDecoration='none';">
                                        <?php echo $l_count; ?> Likes
                                    </span>
                                <?php else: ?>
                                    <span style="color: #555; font-size: 14px;">0 Likes</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($p_user_id !== $current_session_user_id): ?>
                                <?php 
                                if ($my_has_active_date && ($date_interaction === null || !in_array($date_interaction['status'], ['PENDING', 'ACCEPTED']))): 
                                ?>
                                    <button type="button" disabled style="background: #252525; color: #555; border: 1px solid #333; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: not-allowed; display: flex; align-items: center; gap: 6px;">
                                        <i class="fa-solid fa-heart-ban"></i> In Date Session
                                    </button>
                                <?php else: ?>
                                    
                                    <?php if ($date_interaction === null): ?>
                                        <form action="single_dashboard.php?page=home" method="POST" onsubmit="return confirm('<?php echo htmlspecialchars($post_data['username']); ?> ကို Date Request လှမ်းပို့မှာ သေချာလား?');" style="margin:0;">
                                            <input type="hidden" name="receiver_id" value="<?php echo $p_user_id; ?>">
                                            <button type="submit" name="action_date_request" style="background: #ff475720; color: #ff4757; border: 1px solid #ff475740; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                                                <i class="fa-solid fa-calendar-heart"></i> Date မှာလား?
                                            </button>
                                        </form>
                                    <?php elseif ($date_interaction['status'] === 'PENDING' || $date_interaction['status'] === 'pending'): ?>
                                        <?php if (intval($date_interaction['sender_id']) === $current_session_user_id): ?>
                                            <button type="button" disabled style="background: #252525; color: #777; border: 1px solid #333; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: not-allowed; display: flex; align-items: center; gap: 6px;">
                                                <i class="fa-solid fa-hourglass-start"></i> Pending ⏳
                                            </button>
                                        <?php else: ?>
                                            <a href="single_dashboard.php?page=view_profile&id=<?php echo $p_user_id; ?>" style="background: #2ed57320; color: #2ed573; border: 1px solid #2ed57340; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                                                <i class="fa-solid fa-bell"></i> Respond Request ✨
                                            </a>
                                        <?php endif; ?>
                                    <?php elseif ($date_interaction['status'] === 'ACCEPTED' || $date_interaction['status'] === 'accepted'): ?>
                                        <a href="single_dashboard.php?page=view_profile&id=<?php echo $p_user_id; ?>" style="background: #ff4757; color: #fff; border: none; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                                            <i class="fa-solid fa-heart"></i> Matched ❤️ Chat
                                        </a>
                                    <?php else: ?>
                                        <form action="single_dashboard.php?page=home" method="POST" onsubmit="return confirm('<?php echo htmlspecialchars($post_data['username']); ?> ကို Date Request အသစ် ပြန်ပို့မှာ သေချာလား?');" style="margin:0;">
                                            <input type="hidden" name="receiver_id" value="<?php echo $p_user_id; ?>">
                                            <button type="submit" name="action_date_request" style="background: #ff475720; color: #ff4757; border: 1px solid #ff475740; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: pointer; display: flex; align-items: center; gap: 6px;">
                                                <i class="fa-solid fa-calendar-heart"></i> Date ပြန်မှာလား?
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                <?php endif; ?>
                            <?php else: ?>
                                <!-- <span style="font-size: 12px; color: #555; font-style: italic;"><i class="fa-solid fa-user-check"></i> Your Post</span> -->
                            <?php endif; ?>
                        </div>

                        <?php
                        // Total Comments Count
                        $count_stmt = $conn->prepare("SELECT COUNT(*) as total_comments FROM comments WHERE post_id = ?");
                        $count_stmt->bind_param("i", $p_id);
                        $count_stmt->execute();
                        $count_res = $count_stmt->get_result();
                        $total_comments = $count_res->fetch_assoc()['total_comments'];
                        $count_stmt->close();
                        ?>

                        <!-- 🌟 Post Action Bar (Comment Count Toggle) -->
                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #282828; padding-top: 10px; margin-top: 10px;">
                            <div onclick="toggleCommentSection(<?php echo $p_id; ?>)" style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: #b3b3b3;">
                                <i class="fa-regular fa-comment" style="font-size: 15px;"></i>
                                <span style="font-size: 13px; font-weight: 500;">
                                    <?php echo $total_comments; ?> <?php echo ($total_comments <= 1) ? 'Comment' : 'Comments'; ?>
                                </span>
                            </div>
                            <div>
                                <?php if ($p_user_id == $current_session_user_id): ?>
                                    <span style="font-size: 12px; color: #888; font-style: italic;"><i class="fa-solid fa-user-check"></i> Your Post</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 💬 Comments Section (Updated with Replies, Delete & Reactions) -->
                        <div id="comment-section-<?php echo $p_id; ?>" style="display: none; margin-top: 8px; border-top: 1px dashed #333; padding-top: 10px;">
                            
                            <div id="comments-container-<?php echo $p_id; ?>" style="max-height: 250px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px; padding-right: 5px;">
                                <?php
                                $comm_stmt = $conn->prepare("
                                    SELECT comments.*, users.username, users.profile_photo 
                                    FROM comments 
                                    JOIN users ON comments.user_id = users.id 
                                    WHERE comments.post_id = ? AND (comments.parent_comment_id IS NULL OR comments.parent_comment_id = 0)
                                    ORDER BY comments.created_at ASC
                                ");
                                $comm_stmt->bind_param("i", $p_id);
                                $comm_stmt->execute();
                                $comm_result = $comm_stmt->get_result();

                                if ($comm_result->num_rows > 0) {
                                    while ($c_data = $comm_result->fetch_assoc()) {
                                        renderCommentItem($c_data, $conn, $current_session_user_id, $p_user_id);
                                    }
                                } else {
                                    echo "<span id='no-comment-$p_id' style='color: #777; font-size: 11.5px; font-style: italic; padding: 2px 0;'>မှတ်ချက် မရှိသေးပါ။</span>";
                                }
                                $comm_stmt->close();
                                ?>
                            </div>

                            <!-- Active Reply Indicator -->
                            <div id="reply-indicator-<?php echo $p_id; ?>" style="display: none; font-size: 11.5px; color: #ff4757; margin-bottom: 5px; padding-left: 5px;">
                                Replying to <span id="replying-to-name-<?php echo $p_id; ?>" style="font-weight: bold;"></span> 
                                <span onclick="cancelReply(<?php echo $p_id; ?>)" style="cursor: pointer; margin-left: 8px; color: #aaa;">✕ Cancel</span>
                            </div>

                            <!-- ✍️ Comment / Reply Input Form -->
                            <form onsubmit="submitComment(event, <?php echo $p_id; ?>)" style="display: flex; gap: 8px; align-items: center; background: #222; padding: 4px 4px 4px 12px; border-radius: 20px; border: 1px solid #333;">
                                <input type="hidden" id="parent-comment-id-<?php echo $p_id; ?>" value="">
                                <input type="text" id="comment-input-<?php echo $p_id; ?>" placeholder="Write a comment..." required 
                                       style="flex: 1; border: none; background: transparent; color: #fff; font-size: 12.5px; outline: none; padding: 6px 0;">
                                <button type="submit" 
                                        style="background: #ff4757; color: white; border: none; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">
                                    <i class="fa-regular fa-paper-plane" style="font-size: 12px;"></i>
                                </button>
                            </form>
                        </div>

                    </div>
                    <?php
                }
            } else {
                echo "<p style='color:#666; text-align:center;'>လောလောဆယ် မင်းမြင်တွေ့ခွင့်ရှိတဲ့ Post မရှိသေးပါဘူး။</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>
<?php endif; ?> 

<?php
// PHP Render Functions for Comments and Replies
function renderCommentItem($c_data, $conn, $my_id, $post_owner_id) {
    $c_id = $c_data['comment_id'];
    
    $l_q = $conn->prepare("SELECT COUNT(*) as total FROM comment_reactions WHERE comment_id = ?");
    $l_q->bind_param("i", $c_id);
    $l_q->execute();
    $c_likes = $l_q->get_result()->fetch_assoc()['total'];
    $l_q->close();

    $my_l = $conn->prepare("SELECT reaction_id FROM comment_reactions WHERE comment_id = ? AND user_id = ?");
    $my_l->bind_param("ii", $c_id, $my_id);
    $my_l->execute();
    $is_liked = $my_l->get_result()->num_rows > 0;
    $my_l->close();
    ?>
    <div class="comment-row-wrapper" id="comment-row-<?php echo $c_id; ?>" style="display: flex; gap: 8px; align-items: flex-start;">
        <div style="width: 28px; height: 28px; background: #222; border-radius: 50%; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #777;">
            <?php if(!empty($c_data['profile_photo']) && file_exists("../" . $c_data['profile_photo'])): ?>
                <img src="../<?php echo htmlspecialchars($c_data['profile_photo']); ?>" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                <i class="fa-solid fa-user" style="font-size: 11px;"></i>
            <?php endif; ?>
        </div>
        <div style="flex: 1;">
            <div style="background: #222; padding: 8px 12px; border-radius: 12px; display: inline-block; max-width: 100%;">
                <span style="color: #fff; font-size: 12px; font-weight: 600; display: block; margin-bottom: 2px;">
                    <?php echo htmlspecialchars($c_data['username']); ?>
                </span>
                <span style="color: #ccc; font-size: 12.5px; word-break: break-word;">
                    <?php echo htmlspecialchars($c_data['comment_text']); ?>
                </span>
            </div>
            
            <div style="display: flex; gap: 12px; font-size: 11px; color: #888; margin-top: 3px; padding-left: 4px; align-items: center;">
                <span onclick="reactComment(<?php echo $c_id; ?>)" style="cursor: pointer; color: <?php echo $is_liked ? '#ff4757' : '#888'; ?>; font-weight: bold;">
                    <i class="fa-solid fa-heart"></i> <span id="c-like-count-<?php echo $c_id; ?>"><?php echo $c_likes > 0 ? $c_likes : ''; ?></span> Like
                </span>
                <span onclick="showReplyBox(<?php echo $c_id; ?>, '<?php echo htmlspecialchars($c_data['username']); ?>')" style="cursor: pointer;">Reply</span>
                
                <?php if ($c_data['user_id'] == $my_id || $post_owner_id == $my_id): ?>
                    <span onclick="deleteComment(<?php echo $c_id; ?>)" style="cursor: pointer; color: #ff4757;">Delete</span>
                <?php endif; ?>
                
                <span><?php echo date('h:i A', strtotime($c_data['created_at'])); ?></span>
            </div>

            <div id="replies-container-<?php echo $c_id; ?>" style="display: flex; flex-direction: column; gap: 6px; margin-top: 6px; padding-left: 15px; border-left: 2px solid #333;">
                <?php
                $rep_stmt = $conn->prepare("
                    SELECT comments.*, users.username, users.profile_photo 
                    FROM comments 
                    JOIN users ON comments.user_id = users.id 
                    WHERE comments.parent_comment_id = ? 
                    ORDER BY comments.created_at ASC
                ");
                $rep_stmt->bind_param("i", $c_id);
                $rep_stmt->execute();
                $rep_res = $rep_stmt->get_result();
                while ($r_data = $rep_res->fetch_assoc()) {
                    renderReplyItem($r_data, $my_id, $post_owner_id);
                }
                $rep_stmt->close();
                ?>
            </div>
        </div>
    </div>
    <?php
}

function renderReplyItem($r_data, $my_id, $post_owner_id) {
    $r_id = $r_data['comment_id'];
    ?>
    <div id="comment-row-<?php echo $r_id; ?>" style="display: flex; gap: 6px; align-items: flex-start; margin-top: 4px;">
        <div style="width: 24px; height: 24px; background: #222; border-radius: 50%; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #777;">
            <?php if(!empty($r_data['profile_photo']) && file_exists("../" . $r_data['profile_photo'])): ?>
                <img src="../<?php echo htmlspecialchars($r_data['profile_photo']); ?>" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                <i class="fa-solid fa-user" style="font-size: 10px;"></i>
            <?php endif; ?>
        </div>
        <div style="flex: 1;">
            <div style="background: #252525; padding: 6px 10px; border-radius: 10px; display: inline-block; max-width: 100%;">
                <span style="color: #fff; font-size: 11.5px; font-weight: 600; display: block;">
                    <?php echo htmlspecialchars($r_data['username']); ?>
                </span>
                <span style="color: #ccc; font-size: 12px; word-break: break-word;">
                    <?php echo htmlspecialchars($r_data['comment_text']); ?>
                </span>
            </div>
            <div style="display: flex; gap: 10px; font-size: 10.5px; color: #888; margin-top: 2px; padding-left: 2px;">
                <?php if ($r_data['user_id'] == $my_id || $post_owner_id == $my_id): ?>
                    <span onclick="deleteComment(<?php echo $r_id; ?>)" style="cursor: pointer; color: #ff4757;">Delete</span>
                <?php endif; ?>
                <span><?php echo date('h:i A', strtotime($r_data['created_at'])); ?></span>
            </div>
        </div>
    </div>
    <?php
}
?>

<div id="updatePostModal" class="edit-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="font-size: 18px; font-weight: 600;"><i class="fa-solid fa-pen-to-square" style="color: #ff4757;"></i> Edit Your Post</h3>
            <button class="modal-close" onclick="closeEditModal()">&times;</button>
        </div>
        
        <form action="update_post.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
            <input type="hidden" name="post_id" id="modal_post_id">
            
            <textarea name="updated_content" id="modal_post_content" required style="width: 100%; min-height: 120px; background: #111; border: 1px solid #282828; border-radius: 12px; padding: 14px; color: #fff; font-size: 15px; resize: none; outline: none; font-family: inherit;"></textarea>
            
            <div style="display: flex; align-items: center; justify-content: space-between; background: #111; border: 1px solid #282828; padding: 10px 14px; border-radius: 12px;">
                <span style="font-size: 13px; color: #aaa; font-weight: 600;">Post Privacy:</span>
                <select name="updated_visibility" id="modal_post_visibility" class="privacy-select">
                    <option value="public">🌐 Public</option>
                    <option value="followers">👥 Followers Only</option>
                    <option value="friends">❤️ Friends Only (Mutual)</option>
                </select>
            </div>

            <div style="background: #111; border: 1px solid #282828; padding: 12px; border-radius: 12px;">
                <label style="display: flex; align-items: center; gap: 8px; color: #b3b3b3; font-size: 14px; cursor: pointer;">
                    <i class="fa-regular fa-images" style="font-size: 20px; color: #ff4757;"></i> ဓာတ်ပုံအသစ်လဲရန်/ထည့်ရန် (Max: 5)
                    <input type="file" name="update_images[]" accept="image/*" multiple style="display: none;" onchange="document.getElementById('update-file-count').innerText = this.files.length + ' files selected';">
                </label>
                <div id="update-file-count" style="font-size: 12px; color: #888; margin-top: 5px;"></div>
                <small style="color: #555; font-size: 11px; display: block; margin-top: 4px;">*ပုံအသစ်ရွေးလိုက်ရင် ယခင်ပုံဟောင်းနေရာမှာ အစားထိုးသွားပါမယ် ။</small>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeEditModal()" style="background: #282828; color: #fff; border: none; padding: 10px 20px; border-radius: 20px; font-weight: 600; cursor: pointer;">Cancel</button>
                <button type="submit" name="action_update_post" style="background: #ff4757; color: #fff; border: none; padding: 10px 24px; border-radius: 20px; font-weight: bold; cursor: pointer;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<div id="likesListModal" class="edit-modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="font-size: 16px; font-weight: 600;"><i class="fa-solid fa-heart" style="color: #ff4757;"></i> People who liked</h3>
            <button class="modal-close" onclick="closeLikesModal()">&times;</button>
        </div>
        <div id="likesModalBody" style="max-height: 300px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; padding: 5px 0;"></div>
    </div>
</div>

<script>
function toggleDropdown(event, id) {
    event.stopPropagation();
    document.querySelectorAll('.post-dropdown').forEach(el => {
        if(el.id !== id) el.style.display = 'none';
    });
    let d = document.getElementById(id);
    d.style.display = (d.style.display === 'block') ? 'none' : 'block';
}

document.addEventListener('click', () => {
    document.querySelectorAll('.post-dropdown').forEach(el => el.style.display = 'none');
});

function openEditModal(postId, content, visibility) {
    document.getElementById('modal_post_id').value = postId;
    document.getElementById('modal_post_content').value = content;
    document.getElementById('modal_post_visibility').value = visibility;
    document.getElementById('updatePostModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('updatePostModal').style.display = 'none';
}

function closeLikesModal() {
    document.getElementById('likesListModal').style.display = 'none';
}

function reportPost(postId, reportedUserId) {
    let reason = prompt("Report တင်ရတဲ့ အကြောင်းရင်းကို ပြောပြပေးပါ (ဥပမာ: SPAM, HARASSMENT):", "SPAM");
    if (reason === null || reason.trim() === "") return;

    const formData = new URLSearchParams();
    formData.append('post_id', postId);
    formData.append('reported_user_id', reportedUserId);
    formData.append('reason', reason);
    formData.append('description', 'Reported via dashboard');

    fetch('report_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: formData.toString()
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert('Report တင်ခြင်း အောင်မြင်ပါသည်။');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Server မှ အကြောင်းပြန်ချက် မရရှိပါ!');
    });
}

function showLikes(postId) {
    let modal = document.getElementById('likesListModal');
    let body = document.getElementById('likesModalBody');
    body.innerHTML = '<p style="color:#aaa; text-align:center; font-size:13px;">Loading...</p>';
    modal.style.display = 'flex';

    fetch(`get_post_likes.php?post_id=${postId}`)
        .then(res => res.json())
        .then(data => {
            body.innerHTML = '';
            if(data.success && data.data && data.data.length > 0) {
                data.data.forEach(user => {
                    let avatar = user.profile_photo ? `<img src="../${user.profile_photo}" style="width:100%; height:100%; object-fit:cover;">` : `<i class="fa-solid fa-user" style="color:#aaa; font-size:14px;"></i>`;
                    body.innerHTML += `
                        <div style="display: flex; align-items: center; background: #222; padding: 10px 14px; border-radius: 12px; border: 1px solid #333; gap:12px;">
                            <div style="width: 36px; height: 36px; background: #111; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; border: 1px solid #333;">${avatar}</div>
                            <span style="font-size: 14px; color: #fff; font-weight: 600;">${user.username}</span>
                        </div>`;
                });
            } else {
                body.innerHTML = '<p style="color:#aaa; text-align:center; font-size:13px; font-weight:600;">ဘယ်သူမှ Like မပေးရသေးပါ</p>';
            }
        }).catch((err) => {
            console.error(err);
            body.innerHTML = '<p style="color:red; text-align:center; font-size:13px; font-weight:600;">Error loading likes!</p>';
        });
}

function likePost(event, post_id) {
    event.preventDefault();

    let formData = new FormData();
    formData.append('action_like', 'true');
    formData.append('post_id', post_id);

    fetch('single_dashboard.php?page=home', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        let btn = document.getElementById('like-btn-' + post_id);
        let icon = btn.querySelector('i');
        
        if (icon.classList.contains('fa-regular')) {
            icon.classList.remove('fa-regular');
            icon.classList.add('fa-solid');
            btn.style.color = '#ff4757';
        } else {
            icon.classList.remove('fa-solid');
            icon.classList.add('fa-regular');
            btn.style.color = '#b3b3b3';
        }
    })
    .catch(error => console.error('Error:', error));
}


function showReplyBox(commentId, username) {
    let commentRow = document.getElementById('comment-row-' + commentId);
    let postSection = commentRow.closest('[id^="comment-section-"]');
    let postId = postSection.id.split('-')[2];

    document.getElementById('parent-comment-id-' + postId).value = commentId;
    let indicator = document.getElementById('reply-indicator-' + postId);
    let nameSpan = document.getElementById('replying-to-name-' + postId);
    
    nameSpan.innerText = username;
    indicator.style.display = 'block';
    
    let inputField = document.getElementById('comment-input-' + postId);
    inputField.focus();
    inputField.placeholder = "Reply to " + username + "...";
}

// ✕ Reply ပယ်ဖျက်ခြင်း
function cancelReply(postId) {
    document.getElementById('parent-comment-id-' + postId).value = '';
    document.getElementById('reply-indicator-' + postId).style.display = 'none';
    document.getElementById('comment-input-' + postId).placeholder = "Write a comment...";
}

// 💬 Comment တင်ခြင်း သို့မဟုတ် Reply တင်ခြင်း (Ajax with submit_comment.php)
function submitComment(event, postId) {
    event.preventDefault();
    let inputField = document.getElementById('comment-input-' + postId);
    let parentInput = document.getElementById('parent-comment-id-' + postId);
    let commentText = inputField.value.trim();
    let parentId = parentInput ? parentInput.value : '';
    
    if (!commentText) return;

    let formData = new FormData();
    formData.append('post_id', postId);
    formData.append('comment_text', commentText);
    if (parentId) {
        formData.append('parent_comment_id', parentId);
    }

    fetch('submit_comment.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            let noComment = document.getElementById('no-comment-' + postId);
            if (noComment) noComment.remove();

            if (data.parent_comment_id) {
                let repContainer = document.getElementById('replies-container-' + data.parent_comment_id);
                let newRep = document.createElement('div');
                newRep.id = 'comment-row-' + data.comment_id;
                newRep.style.cssText = "display: flex; gap: 6px; align-items: flex-start; margin-top: 4px;";
                newRep.innerHTML = `
                    <div style="width: 24px; height: 24px; background: #222; border-radius: 50%; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #777;">
                        ${data.profile_photo ? `<img src="../${data.profile_photo}" style="width:100%; height:100%; object-fit:cover;">` : `<i class="fa-solid fa-user" style="font-size: 10px;"></i>`}
                    </div>
                    <div style="flex: 1;">
                        <div style="background: #252525; padding: 6px 10px; border-radius: 10px; display: inline-block; max-width: 100%;">
                            <span style="color: #fff; font-size: 11.5px; font-weight: 600; display: block;">${data.username}</span>
                            <span style="color: #ccc; font-size: 12px; word-break: break-word;">${data.comment_text}</span>
                        </div>
                        <div style="display: flex; gap: 10px; font-size: 10.5px; color: #888; margin-top: 2px; padding-left: 2px;">
                            <span onclick="deleteComment(${data.comment_id})" style="cursor: pointer; color: #ff4757;">Delete</span>
                            <span>Just now</span>
                        </div>
                    </div>
                `;
                repContainer.appendChild(newRep);
                cancelReply(postId);
            } else {
                let container = document.getElementById('comments-container-' + postId);
                let newDiv = document.createElement('div');
                newDiv.id = 'comment-row-' + data.comment_id;
                newDiv.style.cssText = "display: flex; gap: 8px; align-items: flex-start;";
                newDiv.innerHTML = `
                    <div style="width: 28px; height: 28px; background: #222; border-radius: 50%; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: #777;">
                        ${data.profile_photo ? `<img src="../${data.profile_photo}" style="width:100%; height:100%; object-fit:cover;">` : `<i class="fa-solid fa-user" style="font-size: 11px;"></i>`}
                    </div>
                    <div style="flex: 1;">
                        <div style="background: #222; padding: 8px 12px; border-radius: 12px; display: inline-block; max-width: 100%;">
                            <span style="color: #fff; font-size: 12px; font-weight: 600; display: block; margin-bottom: 2px;">${data.username}</span>
                            <span style="color: #ccc; font-size: 12.5px; word-break: break-word;">${data.comment_text}</span>
                        </div>
                        <div style="display: flex; gap: 12px; font-size: 11px; color: #888; margin-top: 3px; padding-left: 4px; align-items: center;">
                            <span onclick="reactComment(${data.comment_id})" style="cursor: pointer; color: #888; font-weight: bold;">
                                <i class="fa-solid fa-heart"></i> <span id="c-like-count-${data.comment_id}"></span> Like
                            </span>
                            <span onclick="showReplyBox(${data.comment_id}, '${data.username}')" style="cursor: pointer;">Reply</span>
                            <span onclick="deleteComment(${data.comment_id})" style="cursor: pointer; color: #ff4757;">Delete</span>
                            <span>Just now</span>
                        </div>
                        <div id="replies-container-${data.comment_id}" style="display: flex; flex-direction: column; gap: 6px; margin-top: 6px; padding-left: 15px; border-left: 2px solid #333;"></div>
                    </div>
                `;
                container.appendChild(newDiv);
                container.scrollTop = container.scrollHeight;
            }
            inputField.value = '';
        } else {
            alert(data.message);
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Comment တင်ရာတွင် အမှားတစ်ခု ဖြစ်ပေါ်နေသည်!');
    });
}

// 🗑️ Comment ဖျက်ခြင်း (delete_comment.php ကို သုံးသည်)
function deleteComment(commentId) {
    if (!confirm('ဒီ comment ကို ဖျက်မှာ သေချာလား?')) return;

    let formData = new FormData();
    formData.append('comment_id', commentId);

    fetch('delete_comment.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            let row = document.getElementById('comment-row-' + commentId);
            if (row) row.remove();
        } else {
            alert(data.message);
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Comment ဖျက်ရာတွင် အမှားဖြစ်ပွားနေသည်!');
    });
}


function reactComment(commentId) {
    let formData = new FormData();
    formData.append('comment_id', commentId);

    fetch('react_comment.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            let likeSpan = document.getElementById('c-like-count-' + commentId);
            let likeBtnContainer = likeSpan.closest('span[onclick]');
            
            if (data.action === 'liked') {
                likeBtnContainer.style.color = '#ff4757';
            } else {
                likeBtnContainer.style.color = '#888';
            }
            likeSpan.innerText = data.total_likes > 0 ? data.total_likes : '';
        } else {
            alert(data.message);
        }
    })
    .catch(err => {
        console.error('Error:', err);
        alert('Reaction ပေးရာတွင် အမှားဖြစ်ပွားနေသည်!');
    });
}

function toggleCommentSection(postId) {
    let section = document.getElementById('comment-section-' + postId);
    if (section.style.display === 'none' || section.style.display === '') {
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}
</script>