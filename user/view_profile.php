<?php
// view_profile.php
// single_dashboard.php ကနေ include လုပ်ထားတာမို့ $conn နဲ့ session တွေ အဆင်သင့်ပါပြီးသားဖြစ်ပါတယ် bro[cite: 3]

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connection ရှိမရှိ အရင်စစ်မယ်
if (!isset($conn)) {
    require_once '../config/db.php'; 
}

$target_user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$my_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

if ($target_user_id === 0) {
    echo "<p style='color: #ff4757; text-align: center; padding: 40px;'>အသုံးပြုသူ ရှာမတွေ့ပါ။</p>";
    return;
}

// target_user ရဲ့ အချက်အလက်တွေကို Database ကနေ ဆွဲထုတ်မယ်
$user_stmt = $conn->prepare("SELECT username, email, profile_photo, created_at FROM users WHERE id = ?");
$user_stmt->bind_param("i", $target_user_id);
$user_stmt->execute();
$user_info = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

if (!$user_info) {
    echo "<p style='color: #ff4757; text-align: center; padding: 40px;'>အသုံးပြုသူ အကောင့် မရှိတော့ပါ။</p>";
    return;
}

// 🔒 [GLOBAL SECURITY CHECK]
$my_active_stmt = $conn->prepare("
    SELECT COUNT(*) as active_count FROM date_requests 
    WHERE (sender_id = ? OR receiver_id = ?) 
      AND status IN ('PENDING', 'ACCEPTED', 'PROPOSED', 'ON_HOLD', 'pending', 'accepted', 'proposed', 'on_hold')
");
$my_active_stmt->bind_param("ii", $my_id, $my_id);
$my_active_stmt->execute();
$my_has_active_date = $my_active_stmt->get_result()->fetch_assoc()['active_count'] > 0;
$my_active_stmt->close();

$target_has_active_date = false; 
$target_active_stmt = $conn->prepare("
    SELECT COUNT(*) as active_count FROM date_requests 
    WHERE (sender_id = ? OR receiver_id = ?) 
      AND status IN ('PENDING', 'ACCEPTED', 'PROPOSED', 'ON_HOLD', 'pending', 'accepted', 'proposed', 'on_hold')
");
$target_active_stmt->bind_param("ii", $target_user_id, $target_user_id);
$target_active_stmt->execute();
$res_active = $target_active_stmt->get_result()->fetch_assoc();
if ($res_active) {
    $target_has_active_date = ($res_active['active_count'] > 0);
}
$target_active_stmt->close();

$target_general_status = null;
$status_check = $conn->prepare("
    SELECT status 
    FROM date_requests 
    WHERE (sender_id = ? OR receiver_id = ?) 
      AND status IN ('ACCEPTED', 'COUPLE') 
    LIMIT 1
");
$status_check->bind_param("ii", $target_user_id, $target_user_id);
$status_check->execute();
$res_status = $status_check->get_result()->fetch_assoc();
if ($res_status) {
    $target_general_status = $res_status['status'];
}
$status_check->close();

// =========================================================
// 🌟 📅 DATE ACTIONS PROCESSING
// =========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['date_form_action'])) {
    $action_type = $_POST['date_form_action'];
    $req_id = isset($_POST['date_request_id']) ? intval($_POST['date_request_id']) : 0;

    if ($action_type === 'SEND') {
        if ($my_has_active_date || $target_has_active_date) {
            echo "<script>alert('ချိန်းဆိုမှု အခြေအနေ မမှန်ကန်ပါ။ ⚠️'); window.location.href='single_dashboard.php?page=view_profile&id=" . $target_user_id . "';</script>";
            exit;
        }

        $msg = "Hey! Let's go on a date?";
        $d_type = 'CUSTOM';
        $status = 'PENDING';

        $date_stmt = $conn->prepare("INSERT INTO date_requests (sender_id, receiver_id, message, date_type, status) VALUES (?, ?, ?, ?, ?)");
        $date_stmt->bind_param("iisss", $my_id, $target_user_id, $msg, $d_type, $status);
        
        if ($date_stmt->execute()) {
            $noti_type = 'DATE_REQUEST';
            $noti_title = 'Date Request';
            $noti_msg = " က မင်းကို Date Request တစ်ခု လှမ်းပို့ထားပါတယ်! ❤️";
            
            $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, type, title, message, is_read) VALUES (?, ?, ?, ?, ?, 0)");
            $noti_stmt->bind_param("iisss", $target_user_id, $my_id, $noti_type, $noti_title, $noti_msg);
            $noti_stmt->execute();
            $noti_stmt->close();
        }
        $date_stmt->close();
    } 
    elseif ($action_type === 'CANCEL') {
        $cancel_stmt = $conn->prepare("DELETE FROM date_requests WHERE date_request_id = ? AND sender_id = ? AND status = 'PENDING'");
        $cancel_stmt->bind_param("ii", $req_id, $my_id);
        $cancel_stmt->execute();
        $cancel_stmt->close();
    } 
    elseif ($action_type === 'ACCEPT') {
        $accept_stmt = $conn->prepare("UPDATE date_requests SET status = 'ACCEPTED' WHERE date_request_id = ? AND receiver_id = ?");
        $accept_stmt->bind_param("ii", $req_id, $my_id);
        
        if ($accept_stmt->execute()) {
            $noti_type = 'DATE_REQUEST'; 
            $noti_title = 'Date Request Accepted';
            $noti_msg = " က မင်းရဲ့ Date Request ကို လက်ခံလိုက်ပါပြီ! 😍❤️";
            
            $noti_stmt = $conn->prepare("INSERT INTO notifications (user_id, sender_id, type, title, message, is_read) VALUES (?, ?, ?, ?, ?, 0)");
            $noti_stmt->bind_param("iisss", $target_user_id, $my_id, $noti_type, $noti_title, $noti_msg);
            $noti_stmt->execute(); 
            $noti_stmt->close();
        }
        $accept_stmt->close();
    } 
    elseif ($action_type === 'DECLINE') {
        $decline_stmt = $conn->prepare("UPDATE date_requests SET status = 'DECLINED' WHERE date_request_id = ? AND receiver_id = ?");
        $decline_stmt->bind_param("ii", $req_id, $my_id);
        $decline_stmt->execute();
        $decline_stmt->close();
    }

    echo "<script>window.location.href='single_dashboard.php?page=view_profile&id=" . $target_user_id . "';</script>";
    exit;
}

// =========================================================
// 🌟 🤝 FOLLOW LOGIC & COUNTERS
// =========================================================
$am_i_following = false;
$followers_count = 0;
$following_count = 0;

if ($my_id > 0 && $target_user_id > 0) {
    $follow_check = $conn->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $follow_check->bind_param("ii", $my_id, $target_user_id);
    $follow_check->execute();
    $am_i_following = $follow_check->get_result()->num_rows > 0;
    $follow_check->close();

    $follower_cnt = $conn->prepare("SELECT COUNT(*) as total FROM follows WHERE following_id = ?");
    $follower_cnt->bind_param("i", $target_user_id);
    $follower_cnt->execute();
    $followers_count = $follower_cnt->get_result()->fetch_assoc()['total'];
    $follower_cnt->close();

    $following_cnt = $conn->prepare("SELECT COUNT(*) as total FROM follows WHERE follower_id = ?");
    $following_cnt->bind_param("i", $target_user_id);
    $following_cnt->execute();
    $following_count = $following_cnt->get_result()->fetch_assoc()['total'];
    $following_cnt->close();
}

// =========================================================
// 🌸 📅 DATE LOGIC
// =========================================================
$date_status = null;
$date_request_id = 0;
$is_sender = false;

if ($my_id > 0 && $target_user_id > 0) {
    $date_check = $conn->prepare("
        SELECT date_request_id, sender_id, receiver_id, status 
        FROM date_requests 
        WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
          AND status IN ('PENDING', 'ACCEPTED', 'PROPOSED', 'ON_HOLD', 'COUPLE')
        ORDER BY date_request_id DESC LIMIT 1
    ");
    $date_check->bind_param("iiii", $my_id, $target_user_id, $target_user_id, $my_id);
    $date_check->execute();
    $date_res = $date_check->get_result()->fetch_assoc();
    $date_check->close();

    if ($date_res) {
        $date_status = $date_res['status'];
        $date_request_id = intval($date_res['date_request_id']);
        $is_sender = (intval($date_res['sender_id']) === $my_id);
    }
}

$posts_list = [];
$post_stmt = $conn->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC");
$post_stmt->bind_param("i", $target_user_id);
$post_stmt->execute();
$post_res = $post_stmt->get_result();
while ($row = $post_res->fetch_assoc()) {
    $posts_list[] = $row;
}
$post_stmt->close();
?>

<style>
    .profile-container { max-width: 650px; width: 100%; margin: 20px auto; padding: 0 15px; }
    .profile-card { background: #181818; border: 1px solid #282828; border-radius: 24px; padding: 30px; text-align: center; position: relative; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
    .profile-cover-placeholder { height: 100px; background: linear-gradient(135deg, #ff4757, #111); border-radius: 16px; margin-bottom: -60px; }
    
    .profile-avatar-wrapper { width: 110px; height: 110px; border-radius: 50%; background: #222; border: 4px solid #181818; margin: 0 auto 16px auto; overflow: hidden; display: flex; justify-content: center; align-items: center; position: relative; box-shadow: 0 8px 16px rgba(0,0,0,0.4); }
    .profile-avatar-wrapper img { width: 100%; height: 100%; object-fit: cover; }
    .profile-avatar-wrapper i { font-size: 50px; color: #555; }
    
    .profile-name { font-size: 24px; font-weight: 800; color: #fff; margin-bottom: 6px; }
    .profile-meta { font-size: 13px; color: #777; display: flex; justify-content: center; gap: 15px; margin-bottom: 15px; }
    
    .follow-stats-wrapper { display: flex; justify-content: center; gap: 24px; margin-bottom: 20px; font-size: 14px; color: #b3b3b3; }
    .follow-stats-item strong { color: #ff4757; font-size: 16px; font-weight: 700; }

    .profile-actions { display: flex; justify-content: center; gap: 12px; border-top: 1px solid #282828; padding-top: 20px; margin-top: 10px; flex-wrap: wrap; align-items: center; }
    .btn-back { background: #222; color: #bbb; border: 1px solid #333; padding: 10px 20px; border-radius: 20px; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; height: 40px; box-sizing: border-box; }
    .btn-back:hover { background: #282828; color: #fff; }
    
    .btn-action-date { background: #ff4757; color: #fff; border: none; padding: 0 24px; border-radius: 20px; font-size: 14px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: background 0.2s; text-decoration: none; height: 40px; box-sizing: border-box; }
    .btn-action-date:hover { background: #ff6b81; }
    .btn-date-cancel { background: #2f3542; color: #ff4757; border: 1px solid #ff4757; }
    .btn-date-cancel:hover { background: #ff4757; color: #fff; }
    .btn-date-accepted { background: #2ed573; color: #fff; font-weight: 700; }

    .btn-follow-toggle { color: #fff; border: none; padding: 0 24px; border-radius: 20px; font-size: 14px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; height: 40px; box-sizing: border-box; }

    .user-posts-title { font-size: 16px; font-weight: 700; color: #fff; margin: 30px 0 15px 0; text-align: left; display: flex; align-items: center; gap: 8px; }
</style>

<div class="profile-container">
    <div class="profile-cover-placeholder"></div>
    <div class="profile-card">
        <div class="profile-avatar-wrapper">
            <?php if (!empty($user_info['profile_photo']) && file_exists("../" . $user_info['profile_photo'])): ?>
                <img src="../<?php echo htmlspecialchars($user_info['profile_photo']); ?>" alt="User Profile">
            <?php else: ?>
                <i class="fa-solid fa-user"></i>
            <?php endif; ?>
        </div>
        
        <div class="profile-name"><?php echo htmlspecialchars($user_info['username']); ?></div>
        
        <?php if ($target_general_status === 'ACCEPTED'): ?>
            <div style="color: #ff4757; font-size: 13px; font-weight: bold; margin-bottom: 10px;">
                <i class="fa-solid fa-heart"></i> Currently on a Date Session ❤️
            </div>
        <?php elseif ($target_general_status === 'COUPLE'): ?>
            <div style="color: #ff007f; font-size: 13px; font-weight: bold; margin-bottom: 10px;">
                <i class="fa-solid fa-heart-pulse"></i> In a Relationship 💖
            </div>
        <?php endif; ?>

        <div class="profile-meta">
            <span><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($user_info['email']); ?></span>
            <span><i class="fa-regular fa-calendar"></i> Joined <?php echo date('M Y', strtotime($user_info['created_at'])); ?></span>
        </div>

        <div class="follow-stats-wrapper">
            <div class="follow-stats-item"><strong><?php echo $followers_count; ?></strong> Followers</div>
            <div class="follow-stats-item"><strong><?php echo $following_count; ?></strong> Following</div>
        </div>
        
        <div class="profile-actions">
            <a href="single_dashboard.php?page=home" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Back to Home
            </a>
            
            <?php if ($my_id !== $target_user_id): ?>
                <button type="button" id="followBtn" data-id="<?php echo $target_user_id; ?>" class="btn-follow-toggle" style="background: <?php echo $am_i_following ? '#333' : '#ff4757'; ?>; border: <?php echo $am_i_following ? '1px solid #444' : 'none'; ?>;">
                    <i class="fa-solid <?php echo $am_i_following ? 'fa-user-check' : 'fa-user-plus'; ?>"></i> 
                    <span id="followText"><?php echo $am_i_following ? 'Following' : 'Follow'; ?></span>
                </button>

                <button type="button" onclick="openReportModal(<?php echo $target_user_id; ?>)" 
                    style="background: #222; color: #ff4757; border: 1px solid #ff4757; padding: 0 15px; border-radius: 20px; font-size: 13px; cursor: pointer; height: 40px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa-solid fa-flag"></i> Report
                </button>

                <div id="dateActionContainer" style="display: inline-block;">
                    <form action="single_dashboard.php?page=view_profile&id=<?php echo $target_user_id; ?>" method="POST" id="dateInteractionForm" style="margin:0; display:inline-flex; gap:8px;">
                        <input type="hidden" name="date_request_id" value="<?php echo $date_request_id; ?>">
                        <input type="hidden" name="date_form_action" id="dateFormAction" value="">

                        <?php if ($target_has_active_date && $date_status === null): ?>
                            <button type="button" disabled style="background: #252525; color: #555; border: 1px solid #333; padding: 0 24px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: not-allowed; display: inline-flex; align-items: center; gap: 6px; height: 40px;">
                                <i class="fa-solid fa-lock"></i> ချိန်းဆိုမှု ပိတ်ထားပါသည် 🔒
                            </button>
                        <?php elseif ($my_has_active_date && $date_status === null): ?>
                            <button type="button" disabled style="background: #252525; color: #555; border: 1px solid #333; padding: 0 24px; border-radius: 20px; font-size: 13px; font-weight: bold; cursor: not-allowed; display: inline-flex; align-items: center; gap: 6px; height: 40px;">
                                <i class="fa-solid fa-heart-ban"></i> In Date Session 🔒
                            </button>
                        <?php else: ?>
                            <?php if ($date_status === null): ?>
                                <button type="button" onclick="submitDateForm('SEND', 'ဒီအသုံးပြုသူကို Date Request လှမ်းပို့မှာ သေချာလား?')" class="btn-action-date">
                                    <i class="fa-solid fa-calendar-heart"></i> Date မှာလား?
                                </button>
                            <?php elseif ($date_status === 'PENDING'): ?>
                                <?php if ($is_sender): ?>
                                    <button type="button" onclick="submitDateForm('CANCEL', 'ဒီချိန်းဆိုမှု Request ကို ပြန်ရုပ်သိမ်းမှာ သေချာလား ?')" class="btn-action-date btn-date-cancel">
                                        <i class="fa-solid fa-hourglass-start"></i> Waiting for Reply ⏳ (Cancel)
                                    </button>
                                <?php else: ?>
                                    <button type="button" onclick="submitDateForm('ACCEPT', 'ဒီ Date Request ကို လက်ခံမှာ သေချာလား ? ❤️')" class="btn-action-date" style="background:#2ed573;">လက်ခံမယ် 👍</button>
                                    <button type="button" onclick="submitDateForm('DECLINE', 'ဒီ Request ကို ငြင်းပယ်မှာ သေချာလား?')" class="btn-action-date" style="background:#ff4757;">ငြင်းမယ် ❌</button>
                                <?php endif; ?>
                            <?php elseif (in_array($date_status, ['ACCEPTED', 'PROPOSED', 'ON_HOLD'])): ?>
                                <a href="single_dashboard.php?page=chat" class="btn-action-date btn-date-accepted">
                                    <i class="fa-solid fa-comments"></i> Date Chat စမယ် 💬 ❤️
                                </a>
                            <?php elseif ($date_status === 'COUPLE'): ?>
                                <a href="single_dashboard.php?page=couple_chat" class="btn-action-date" style="background: linear-gradient(135deg, #ff007f, #ff4757);">
                                    <i class="fa-solid fa-heart-pulse"></i> Couple Room 💖
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="user-posts-title">
        <i class="fa-regular fa-newspaper" style="color: #ff4757;"></i> 
        <span><?php echo htmlspecialchars($user_info['username']); ?> ရဲ့ တင်ထားခဲ့သော Post များ (<?php echo count($posts_list); ?>)</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 20px;">
        <?php if (!empty($posts_list)): ?>
            <?php foreach ($posts_list as $post_data): 
                $p_id = $post_data['post_id'];
                
                // Total Likes စစ်မယ်
                $like_cnt_stmt = $conn->prepare("SELECT COUNT(*) as total FROM post_reactions WHERE post_id = ?");
                $like_cnt_stmt->bind_param("i", $p_id);
                $like_cnt_stmt->execute();
                $l_count = $like_cnt_stmt->get_result()->fetch_assoc()['total'];
                $like_cnt_stmt->close();

                // Total Comments စစ်မယ်
                $count_stmt = $conn->prepare("SELECT COUNT(*) as total_comments FROM comments WHERE post_id = ?");
                $count_stmt->bind_param("i", $p_id);
                $count_stmt->execute();
                $count_res = $count_stmt->get_result();
                $count_row = $count_res->fetch_assoc();
                $total_comments = $count_row['total_comments'];
                $count_stmt->close();
            ?>
                <div class="post-card" style="background: #181818; border: 1px solid #282828; border-radius: 16px; padding: 20px; text-align: left; display: flex; flex-direction: column; gap: 12px;">
                    
                    <!-- 🌟 Post Header (User Profile & Name & Date) -->
                    <div style="display: flex; align-items: center; gap: 10px; border-bottom: 1px solid #222; padding-bottom: 10px;">
                        <div style="width: 38px; height: 38px; border-radius: 50%; background: #222; overflow: hidden; display: flex; align-items: center; justify-content: center; border: 1px solid #333; flex-shrink: 0;">
                            <?php if (!empty($user_info['profile_photo']) && file_exists("../" . $user_info['profile_photo'])): ?>
                                <img src="../<?php echo htmlspecialchars($user_info['profile_photo']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fa-solid fa-user" style="color: #777; font-size: 15px;"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div style="color: #fff; font-size: 14px; font-weight: 700;"><?php echo htmlspecialchars($user_info['username']); ?></div>
                            <div style="color: #777; font-size: 11.5px;">
                                <i class="fa-regular fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($post_data['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($post_data['content'])): ?>
                        <p style="font-size: 14.5px; color: #e1e1e1; line-height: 1.5; white-space: pre-wrap; word-break: break-word; margin: 0;"><?php echo htmlspecialchars($post_data['content']); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($post_data['image_url'])): ?>
                        <?php $img_list = explode(',', $post_data['image_url']); ?>
                        <div style="display: grid; grid-template-columns: <?php echo count($img_list) > 1 ? '1fr 1fr' : '1fr'; ?>; gap: 10px; border-radius: 12px; overflow: hidden; margin-top: 5px;">
                            <?php foreach ($img_list as $img_path): ?>
                                <?php if (file_exists("../" . trim($img_path))): ?>
                                    <div style="width: 100%; display: flex; justify-content: center; background: #111; border-radius: 8px; overflow: hidden; border: 1px solid #282828;">
                                        <img src="../<?php echo htmlspecialchars(trim($img_path)); ?>" alt="Post Image" style="width: 100%; height: auto; max-height: 400px; object-fit: contain; display: block;">
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Likes Counter -->
                    <div style="font-size: 13px; color: #ff4757; font-weight: bold; margin-top: 5px; border-top: 1px solid #222; padding-top: 10px;">
                        <i class="fa-solid fa-heart"></i> <?php echo $l_count; ?> Likes
                    </div>

                    <!-- 🌟 Comment Bar & Toggle Section -->
                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #222; padding-top: 10px;">
                        <div onclick="toggleCommentSection(<?php echo $p_id; ?>)" style="display: flex; align-items: center; gap: 6px; cursor: pointer; color: #bbb;">
                            <i class="fa-regular fa-comment" style="font-size: 15px;"></i>
                            <span style="font-size: 13px; font-weight: 500;">
                                <?php echo $total_comments; ?> <?php echo ($total_comments <= 1) ? 'Comment' : 'Comments'; ?>
                            </span>
                        </div>
                        <div>
                            <?php if (isset($post_data['user_id']) && isset($_SESSION['user_id']) && $post_data['user_id'] == $_SESSION['user_id']): ?>
                                <span style="font-size: 12px; color: #888; font-style: italic;"><i class="fa-solid fa-user-check"></i> Your Post</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 💬 Comments Section (Updated with Nested Replies, Delete & Reactions) -->
                    <div id="comment-section-<?php echo $p_id; ?>" style="display: none; margin-top: 8px; border-top: 1px dashed #333; padding-top: 10px;">
                        
                        <!-- 🔄 Scrollable Comments Container -->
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
                                    renderCommentItemProfile($c_data, $conn, $my_id, $target_user_id);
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
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: #555; text-align: center; padding: 20px; background: #181818; border: 1px dashed #282828; border-radius: 16px;">ဘာ Post မှ တင်ထားခြင်းမရှိသေးပါ။</p>
        <?php endif; ?>
    </div>
</div>

<?php
// PHP Render Functions for Comments and Replies on Profile
function renderCommentItemProfile($c_data, $conn, $my_id, $post_owner_id) {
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
                    renderReplyItemProfile($r_data, $my_id, $post_owner_id);
                }
                $rep_stmt->close();
                ?>
            </div>
        </div>
    </div>
    <?php
}

function renderReplyItemProfile($r_data, $my_id, $post_owner_id) {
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

<div id="reportModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:9999; justify-content:center; align-items:center; padding: 20px;">
    <div style="background:#181818; padding:25px; border-radius:20px; width:100%; max-width:400px; border:1px solid #333; text-align: left;">
        <h3 style="color:#fff; margin-top:0;">Report အသုံးပြုသူ</h3>
        <p style="color:#888; font-size: 13px;">ဒီ User ကို ဘာလို့ Report ထုချင်တာလဲ ပြောပြပေးပါ bro။</p>
        
        <input type="hidden" id="report_target_user_id">
        
        <select id="report_reason" style="width:100%; padding:12px; margin:10px 0; background:#222; color:#fff; border:1px solid #444; border-radius: 8px;">
            <option value="SPAM">Spam လုပ်နေသည်</option>
            <option value="HARASSMENT">နှောင့်ယှက်နေသည်</option>
            <option value="INAPPROPRIATE">မသင့်တော်သော အကြောင်းအရာများ တင်သည်</option>
            <option value="FAKE">Fake Account ဖြစ်နေသည်</option>
        </select>
        
        <textarea id="report_desc" placeholder="အသေးစိတ် ပြောပြပေးပါ..." style="width:100%; padding:12px; background:#222; color:#fff; border:1px solid #444; border-radius: 8px; height: 80px;"></textarea>
        
        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <button onclick="submitUserReport()" style="flex:1; background:#ff4757; color:#fff; border:none; padding:12px; border-radius: 8px; cursor:pointer; font-weight:bold;">Report တင်မည်</button>
            <button onclick="document.getElementById('reportModal').style.display='none'" style="flex:1; background:#333; color:#fff; border:none; padding:12px; border-radius: 8px; cursor:pointer;">မလုပ်တော့ပါ</button>
        </div>
    </div>
</div>

<script>
function toggleCommentSection(postId) {
    let section = document.getElementById('comment-section-' + postId);
    if (section.style.display === 'none' || section.style.display === '') {
        section.style.display = 'block';
    } else {
        section.style.display = 'none';
    }
}

// 💬 Reply Box ဖွင့်ခြင်း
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

// ❤️ Comment Reaction Like/Unlike (react_comment.php ကို သုံးသည်)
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

function submitDateForm(actionType, confirmMessage) {
    if (confirmMessage && !confirm(confirmMessage)) {
        return;
    }
    document.getElementById('dateFormAction').value = actionType;
    document.getElementById('dateInteractionForm').submit();
}

document.addEventListener('DOMContentLoaded', function() {
    const followBtn = document.getElementById('followBtn');
    if (followBtn) {
        followBtn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-id');
            const followText = document.getElementById('followText');
            const icon = followBtn.querySelector('i');
            
            const formData = new FormData();
            formData.append('target_id', targetId);
            
            fetch('follow_action.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (data.action === 'followed') {
                        followBtn.style.background = '#333';
                        followBtn.style.border = '1px solid #444';
                        followText.innerText = 'Following';
                        icon.className = 'fa-solid fa-user-check';
                    } else if (data.action === 'unfollowed') {
                        followBtn.style.background = '#ff4757';
                        followBtn.style.border = 'none';
                        followText.innerText = 'Follow';
                        icon.className = 'fa-solid fa-user-plus';
                    }
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('တစ်စုံတစ်ရာ မှားယွင်းနေပါသည် ။');
            });
        });
    }
});

function openReportModal(targetUserId) {
    document.getElementById('report_target_user_id').value = targetUserId;
    document.getElementById('reportModal').style.display = 'flex';
}

function submitUserReport() {
    let targetUserId = document.getElementById('report_target_user_id').value;
    let reason = document.getElementById('report_reason').value;
    let desc = document.getElementById('report_desc').value;

    fetch('report_action.php', { 
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `reported_user_id=${targetUserId}&reason=${reason}&description=${desc}`
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        document.getElementById('reportModal').style.display = 'none';
        location.reload();
    })
    .catch(err => {
        console.error("Error:", err);
        alert("Report တင်ရာတွင် အမှားတစ်ခု ဖြစ်နေသည်!");
    });
}
</script>