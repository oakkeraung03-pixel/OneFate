<?php
// user/friends.php
// single_dashboard.php ကနေ include လုပ်တာမို့ Session နဲ့ $conn က ပါပြီးသားဖြစ်ပါတယ် bro

$my_id = intval($user_id); // လက်ရှိ Login ဝင်ထားတဲ့ မိမိ ID

// =========================================================
// 🌟 FOLLOW / UNFOLLOW ACTION HANDLE LOGIC
// =========================================================
if (isset($_GET['action']) && isset($_GET['target_id'])) {
    $action = $_GET['action'];
    $target_id = intval($_GET['target_id']);
    
    if ($target_id > 0 && $target_id !== $my_id) {
        if ($action === 'follow') {
            // Check အရင်လုပ်မယ် (Duplicate မဖြစ်အောင်)
            $check_stmt = $conn->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
            $check_stmt->bind_param("ii", $my_id, $target_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows == 0) {
                // Insert လုပ်မယ်
                $ins_stmt = $conn->prepare("INSERT INTO follows (follower_id, following_id, created_at) VALUES (?, ?, NOW())");
                $ins_stmt->bind_param("ii", $my_id, $target_id);
                $ins_stmt->execute();
                $ins_stmt->close();
                
                // Optional: Notification table ရှိရင် ဒီနေရာမှာ Noti သွားထည့်လို့ရပါတယ် bro
            }
            $check_stmt->close();
        } elseif ($action === 'unfollow') {
            // Delete လုပ်မယ်
            $del_stmt = $conn->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
            $del_stmt->bind_param("ii", $my_id, $target_id);
            $del_stmt->execute();
            $del_stmt->close();
        }
        
        // Page ကို ပြန် Refresh လုပ်ပြီး ရှင်းထုတ်မယ် (URL မှာ parameter တွေ ရှုပ်မနေအောင်)
        echo "<script>window.location.href='single_dashboard.php?page=friends';</script>";
        exit;
    }
}

// =========================================================
// 👥 DATA RETRIEVAL (WITH FOLLOW BACK CHECK)
// =========================================================

// ၁။ ကိုယ့်ကို Follow လုပ်ထားတဲ့သူများ (Followers) ကို ဆွဲထုတ်ခြင်း 
// (ကိုယ်ကပါ ပြန် Follow ထားသလား သိနိုင်အောင် LEFT JOIN rules ပါ ထည့်ထားပါတယ် bro)
$followers_list = [];
$followers_stmt = $conn->prepare("
    SELECT u.id, u.username, u.profile_photo, u.email,
           (SELECT COUNT(*) FROM follows f2 WHERE f2.follower_id = ? AND f2.following_id = u.id) as am_i_following
    FROM follows f
    JOIN users u ON f.follower_id = u.id 
    WHERE f.following_id = ? 
    ORDER BY f.created_at DESC
");
$followers_stmt->bind_param("ii", $my_id, $my_id);
$followers_stmt->execute();
$followers_res = $followers_stmt->get_result();
while ($row = $followers_res->fetch_assoc()) {
    $followers_list[] = $row;
}
$followers_stmt->close();

// ၂။ ကိုယ်က ပြန် Follow လုပ်ထားတဲ့သူများ (Following) ကို ဆွဲထုတ်ခြင်း
$following_list = [];
$following_stmt = $conn->prepare("
    SELECT u.id, u.username, u.profile_photo, u.email 
    FROM follows f
    JOIN users u ON f.following_id = u.id 
    WHERE f.follower_id = ? 
    ORDER BY f.created_at DESC
");
$following_stmt->bind_param("i", $my_id);
$following_stmt->execute();
$following_res = $following_stmt->get_result();
while ($row = $following_res->fetch_assoc()) {
    $following_list[] = $row;
}
$following_stmt->close();
?>

<style>
    .friends-container { max-width: 700px; margin: 0 auto; width: 100%; margin-top: 20px; padding: 0 15px; }
    
    /* 🌟 Tab Navigation စတိုင်လ် */
    .friends-tabs { display: flex; background: #181818; border: 1px solid #282828; border-radius: 14px; padding: 6px; margin-bottom: 20px; gap: 6px; }
    .tab-btn { flex: 1; background: transparent; border: none; color: #b3b3b3; padding: 12px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .tab-btn:hover { color: #fff; background: #222; }
    .tab-btn.active { background: #ff4757; color: #fff; box-shadow: 0 4px 12px rgba(255, 71, 87, 0.3); }

    /* 🌟 User Card စတိုင်လ် */
    .friend-card { background: #181818; border: 1px solid #282828; border-radius: 16px; padding: 16px; display: flex; align-items: center; justify-content: space-between; transition: transform 0.2s, border-color 0.2s; margin-bottom: 12px; gap: 10px; }
    .friend-card:hover { transform: translateY(-2px); border-color: #383838; }
    
    .friend-info-link { display: flex; align-items: center; gap: 14px; text-decoration: none; color: inherit; flex: 1; min-width: 0; }
    .friend-avatar { width: 46px; height: 46px; background: #333; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #aaa; border: 2px solid #282828; flex-shrink: 0; }
    .friend-avatar img { width: 100%; height: 100%; object-fit: cover; }
    
    .friend-details { min-width: 0; }
    .friend-details h4 { font-size: 15px; color: #fff; font-weight: 600; margin: 0 0 4px 0; transition: color 0.2s; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .friend-info-link:hover .friend-details h4 { color: #ff4757; text-decoration: underline; }
    .friend-details span { font-size: 12px; color: #777; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    /* 🌟 Actions Area စတိုင်လ် */
    .friend-actions { display: flex; align-items: center; gap: 8px; }
    .btn-view-pf { background: #222; color: #bbb; border: 1px solid #333; padding: 8px 14px; border-radius: 20px; font-size: 12.5px; font-weight: 600; text-decoration: none; transition: all 0.2s; white-space: nowrap; }
    .btn-view-pf:hover { background: #333; color: #fff; }
    
    /* Follow Back & Following Button စတိုင်လ်များ */
    .btn-follow-back { background: #ff4757; color: #fff; border: 1px solid #ff4757; padding: 8px 14px; border-radius: 20px; font-size: 12.5px; font-weight: 600; text-decoration: none; transition: all 0.2s; white-space: nowrap; display: flex; align-items: center; gap: 4px; }
    .btn-follow-back:hover { background: #e04050; border-color: #e04050; box-shadow: 0 4px 10px rgba(255,71,87,0.2); }
    
    .btn-is-following { background: #1c2d24; color: #2ed573; border: 1px solid #253e30; padding: 8px 14px; border-radius: 20px; font-size: 12.5px; font-weight: 600; text-decoration: none; transition: all 0.2s; white-space: nowrap; display: flex; align-items: center; gap: 4px; }
    .btn-is-following:hover { background: #3a1a1c; color: #ff4757; border-color: #502023; }
    .btn-is-following:hover span { display: none; }
    .btn-is-following:hover::after { content: 'Unfollow'; }
    
    .tab-content { display: none; }
    .tab-content.active-content { display: block; animation: fadeIn 0.3s ease; }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<div class="friends-container">
    <h2>Network & Friends</h2>
    <p style="color: #777; font-size: 14px; margin-top: -5px; margin-bottom: 20px;">မင်းနဲ့ ချိတ်ဆက်ထားတဲ့ OneFate Community က အသုံးပြုသူများ</p>

    <div class="friends-tabs">
        <button class="tab-btn active" onclick="switchTab(event, 'followers-tab')">
            <i class="fa-solid fa-users"></i> Followers (<?php echo count($followers_list); ?>)
        </button>
        <button class="tab-btn" onclick="switchTab(event, 'following-tab')">
            <i class="fa-solid fa-user-tag"></i> Following (<?php echo count($following_list); ?>)
        </button>
    </div>

    <div id="followers-tab" class="tab-content active-content">
        <?php if (!empty($followers_list)): ?>
            <?php foreach ($followers_list as $f_user): ?>
                <div class="friend-card">
                    <a href="single_dashboard.php?page=view_profile&id=<?php echo $f_user['id']; ?>" class="friend-info-link">
                        <div class="friend-avatar">
                            <?php if (!empty($f_user['profile_photo']) && file_exists("../" . $f_user['profile_photo'])): ?>
                                <img src="../<?php echo htmlspecialchars($f_user['profile_photo']); ?>" alt="Profile">
                            <?php else: ?>
                                <i class="fa-solid fa-user"></i>
                            <?php endif; ?>
                        </div>
                        <div class="friend-details">
                            <h4><?php echo htmlspecialchars($f_user['username']); ?></h4>
                            <span><?php echo htmlspecialchars($f_user['email']); ?></span>
                        </div>
                    </a>
                    
                    <div class="friend-actions">
                        <?php if ($f_user['am_i_following'] > 0): ?>
                            <a href="single_dashboard.php?page=friends&action=unfollow&target_id=<?php echo $f_user['id']; ?>" class="btn-is-following">
                                <i class="fa-solid fa-user-check"></i> <span>Following</span>
                            </a>
                        <?php else: ?>
                            <a href="single_dashboard.php?page=friends&action=follow&target_id=<?php echo $f_user['id']; ?>" class="btn-follow-back">
                                <i class="fa-solid fa-user-plus"></i> Follow Back
                            </a>
                        <?php endif; ?>
                        
                        <a href="single_dashboard.php?page=view_profile&id=<?php echo $f_user['id']; ?>" class="btn-view-pf">View Profile</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 40px 20px; color: #555;">
                <i class="fa-solid fa-users-slash" style="font-size: 36px; margin-bottom: 10px;"></i>
                <p>ကိုယ့်ကို Follow လုပ်ထားတဲ့သူ လောလောဆယ် မရှိသေးပါဘူး bro။</p>
            </div>
        <?php endif; ?>
    </div>

    <div id="following-tab" class="tab-content">
        <?php if (!empty($following_list)): ?>
            <?php foreach ($following_list as $f_user): ?>
                <div class="friend-card">
                    <a href="single_dashboard.php?page=view_profile&id=<?php echo $f_user['id']; ?>" class="friend-info-link">
                        <div class="friend-avatar">
                            <?php if (!empty($f_user['profile_photo']) && file_exists("../" . $f_user['profile_photo'])): ?>
                                <img src="../<?php echo htmlspecialchars($f_user['profile_photo']); ?>" alt="Profile">
                            <?php else: ?>
                                <i class="fa-solid fa-user"></i>
                            <?php endif; ?>
                        </div>
                        <div class="friend-details">
                            <h4><?php echo htmlspecialchars($f_user['username']); ?></h4>
                            <span><?php echo htmlspecialchars($f_user['email']); ?></span>
                        </div>
                    </a>
                    
                    <div class="friend-actions">
                        <a href="single_dashboard.php?page=friends&action=unfollow&target_id=<?php echo $f_user['id']; ?>" class="btn-is-following">
                            <i class="fa-solid fa-user-check"></i> <span>Following</span>
                        </a>
                        <a href="single_dashboard.php?page=view_profile&id=<?php echo $f_user['id']; ?>" class="btn-view-pf">View Profile</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 40px 20px; color: #555;">
                <i class="fa-solid fa-user-minus" style="font-size: 36px; margin-bottom: 10px;"></i>
                <p>ကိုယ်က Follow လုပ်ထားတဲ့သူ လောလောဆယ် မရှိသေးပါဘူး bro။</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
function switchTab(event, tabId) {
    const tabButtons = document.getElementsByClassName("tab-btn");
    for (let i = 0; i < tabButtons.length; i++) {
        tabButtons[i].classList.remove("active");
    }
    
    const tabContents = document.getElementsByClassName("tab-content");
    for (let i = 0; i < tabContents.length; i++) {
        tabContents[i].classList.remove("active-content");
    }
    
    event.currentTarget.classList.add("active");
    document.getElementById(tabId).classList.add("active-content");
}
</script>