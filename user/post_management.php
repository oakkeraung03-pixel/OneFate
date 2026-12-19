<?php
// user/post_management.php

// လုံခြုံရေးအရ အပြင်ကနေ တိုက်ရိုက် ခေါ်ယူခြင်းကို တားဆီးရန်
if (!defined('ONEFATE_ADMIN')) {
    die("<p style='color: #ff477e; text-align: center; padding: 40px;'>တိုက်ရိုက်ဝင်ရောက်ခွင့်မရှိပါ bro။</p>");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database ချိတ်ဆက်မှုကို စစ်ဆေးခြင်း
if (!isset($conn)) {
    if (file_exists('../config/db.php')) {
        require_once '../config/db.php';
    } elseif (file_exists('config/db.php')) {
        require_once 'config/db.php';
    } else {
        die("<p style='color: #ff477e; text-align: center; padding: 40px;'>Database ဖိုင် ရှာမတွေ့ပါ bro။</p>");
    }
}

// 🔍 Search & Filter Logic 
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? trim($_GET['filter']) : 'all'; // all, active, banned

// Stats တွက်ချက်ခြင်း (Badges အတွက်)
$total_posts = $conn->query("SELECT COUNT(*) as total FROM posts")->fetch_assoc()['total'];
$active_posts = $conn->query("SELECT COUNT(*) as total FROM posts WHERE is_banned = 0")->fetch_assoc()['total'];
$banned_posts = $conn->query("SELECT COUNT(*) as total FROM posts WHERE is_banned = 1")->fetch_assoc()['total'];

// SQL Query တည်ဆောက်ခြင်း
$sql = "SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (p.content LIKE ? OR u.username LIKE ?)";
}
if ($filter === 'active') {
    $sql .= " AND p.is_banned = 0";
} elseif ($filter === 'banned') {
    $sql .= " AND p.is_banned = 1";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);

if (!empty($search)) {
    $search_param = "%" . $search . "%";
    $stmt->bind_param("ss", $search_param, $search_param);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<style>
    /* 💖 Romantic Pink & White Light Theme Styling */
    .pm-container { max-width: 100%; color: var(--text-main); }
    
    /* Header & Stats Badges */
    .pm-header { border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
    .pm-header h3 { margin: 0; color: var(--text-main); font-size: 20px; font-weight: 700; }
    .pm-header h3 i { color: var(--primary); }
    
    .pm-stats-wrapper { display: flex; gap: 12px; }
    .pm-stat-badge { background: var(--bg-card); border: 1px solid var(--border-color); padding: 8px 16px; border-radius: 12px; font-size: 13px; color: var(--text-muted); font-weight: 500; box-shadow: 0 2px 6px rgba(0,0,0,0.01); }
    .pm-stat-badge strong { color: #333333; font-size: 15px; margin-left: 5px; font-weight: 700; }

    /* Search & Filter Controls */
    .pm-controls-bar { display: flex; justify-content: space-between; align-items: center; gap: 15px; background: var(--bg-card); padding: 15px; border-radius: 16px; border: 1px solid var(--border-color); margin-bottom: 20px; flex-wrap: wrap; box-shadow: 0 4px 12px rgba(255, 71, 126, 0.02); }
    
    .pm-search-box { display: flex; background: #fdf2f4; border: 1px solid #f9dae0; border-radius: 25px; padding: 6px 16px; width: 320px; align-items: center; }
    .pm-search-box input { background: none; border: none; color: #333333; outline: none; width: 100%; font-size: 13.5px; }
    .pm-search-box input::placeholder { color: #a1888e; }
    .pm-search-box button { background: none; border: none; color: var(--primary); cursor: pointer; font-size: 14px; display: flex; align-items: center; }
    
    .pm-filter-tabs { display: flex; gap: 8px; }
    .pm-filter-btn { background: #f5f5f5; color: #555555; border: 1px solid #e0e0e0; padding: 8px 18px; border-radius: 20px; text-decoration: none; font-size: 13px; font-weight: 600; transition: all 0.2s ease; }
    .pm-filter-btn:hover { background: #eeeeee; color: #333333; }
    .pm-filter-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); box-shadow: 0 3px 10px rgba(255, 71, 126, 0.25); }

    /* Post Card Viewer Box */
    .pm-post-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; margin-bottom: 18px; display: flex; flex-direction: column; gap: 14px; box-shadow: 0 4px 15px rgba(255, 71, 126, 0.02); }
    .pm-post-info { display: flex; justify-content: space-between; align-items: center; font-size: 12.5px; color: var(--text-muted); border-bottom: 1px solid #fafafa; padding-bottom: 8px; }
    .pm-post-info strong { color: var(--primary); font-size: 14px; font-weight: 600; }
    .pm-post-text { font-size: 14.5px; color: #444444; line-height: 1.6; white-space: pre-wrap; word-break: break-word; margin: 0; }
    
    /* Images Grid inside Post */
    .pm-images-grid { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 5px; }
    .pm-images-grid img { max-width: 160px; height: auto; max-height: 200px; border-radius: 10px; border: 1px solid var(--border-color); object-fit: contain; background: #ffffff; padding: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); }
    
    /* Ban Reason Message Box */
    .pm-ban-reason { font-size: 13px; color: var(--primary); font-style: italic; background: #fff1f3; padding: 12px 16px; border-radius: 10px; border-left: 4px solid var(--primary); border-top: 1px solid #fcdade; border-right: 1px solid #fcdade; border-bottom: 1px solid #fcdade; margin-top: 5px; line-height: 1.5; }
    
    /* Card Footer & Action Controls */
    .pm-card-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f6f6f6; padding-top: 14px; margin-top: 5px; }
    .pm-btn-grp { display: flex; gap: 10px; }
    
    .pm-action-btn { border: none; padding: 8px 18px; border-radius: 20px; font-size: 12.5px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: all 0.2s ease; text-decoration: none; }
    
    .pm-btn-ban { background: var(--primary); color: #fff; box-shadow: 0 3px 10px rgba(255, 71, 126, 0.15); }
    .pm-btn-ban:hover { background: #e0366b; }
    
    .pm-btn-unban { background: var(--success); color: #fff; box-shadow: 0 3px 10px rgba(46, 213, 115, 0.15); }
    .pm-btn-unban:hover { background: #26bc62; }
    
    .pm-btn-delete { background: #f5f5f5; color: #666666; border: 1px solid #e0e0e0; }
    .pm-btn-delete:hover { background: #e5e5e5; color: #333333; }
</style>

<div class="pm-container">
    <div class="pm-header">
        <h3><i class="fa-solid fa-layer-group"></i> Manage User Total Posts</h3>
        <div class="pm-stats-wrapper">
            <div class="pm-stat-badge">အားလုံး: <strong><?php echo $total_posts; ?></strong></div>
            <div class="pm-stat-badge" style="border-color: #d1f7e1; background: #f2fdf7;">Active: <strong style="color: var(--success);"><?php echo $active_posts; ?></strong></div>
            <div class="pm-stat-badge" style="border-color: #ffe0eb; background: #fff5f8;">Banned: <strong style="color: var(--primary);"><?php echo $banned_posts; ?></strong></div>
        </div>
    </div>

    <div class="pm-controls-bar">
        <form method="GET" action="admin_dashboard.php" class="pm-search-box">
            <input type="hidden" name="page" value="posts">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <input type="text" name="search" placeholder="စာသား သို့မဟုတ် Username ဖြင့်ရှာရန်..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>

        <div class="pm-filter-tabs">
            <a href="admin_dashboard.php?page=posts&filter=all&search=<?php echo urlencode($search); ?>" class="pm-filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">အားလုံးပြရန်</a>
            <a href="admin_dashboard.php?page=posts&filter=active&search=<?php echo urlencode($search); ?>" class="pm-filter-btn <?php echo $filter === 'active' ? 'active' : ''; ?>">Active သီးသန့်</a>
            <a href="admin_dashboard.php?page=posts&filter=banned&search=<?php echo urlencode($search); ?>" class="pm-filter-btn <?php echo $filter === 'banned' ? 'active' : ''; ?>">Banned သီးသန့်</a>
        </div>
    </div>

    <div>
        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="pm-post-card">
                    <div class="pm-post-info">
                        <span><i class="fa-solid fa-circle-user" style="color: var(--primary);"></i> တင်သူ: <strong><?php echo htmlspecialchars($row['username']); ?></strong></span>
                        <span><i class="fa-regular fa-calendar-days"></i> <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></span>
                    </div>

                    <p class="pm-post-text"><?php echo htmlspecialchars($row['content']); ?></p>

                    <?php if (!empty($row['image_url'])): ?>
                        <div class="pm-images-grid">
                            <?php 
                            $images = explode(',', $row['image_url']);
                            foreach ($images as $img): 
                                $path = trim($img);
                                if (file_exists("../" . $path)):
                            ?>
                                <img src="../<?php echo htmlspecialchars($path); ?>" alt="Post Attachment">
                            <?php 
                                elseif (file_exists($path)): 
                            ?>
                                <img src="<?php echo htmlspecialchars($path); ?>" alt="Post Attachment">
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($row['is_banned'] == 1): ?>
                        <div class="pm-ban-reason">
                            <strong><i class="fa-solid fa-ban"></i> Ban ထားရခြင်း အကြောင်းရင်း:</strong> <?php echo htmlspecialchars($row['ban_reason']); ?>
                        </div>
                    <?php endif; ?>

                    <div class="pm-card-footer">
                        <div>
                            <?php if ($row['is_banned'] == 1): ?>
                                <span style="color: var(--primary); font-size: 12.5px; font-weight: bold;"><i class="fa-solid fa-lock"></i> Hidden From Users</span>
                            <?php else: ?>
                                <span style="color: var(--success); font-size: 12.5px; font-weight: bold;"><i class="fa-solid fa-eye"></i> Public View</span>
                            <?php endif; ?>
                        </div>

                        <div class="pm-btn-grp">
                            <button type="button" class="pm-action-btn pm-btn-delete" onclick="deletePost(<?php echo $row['post_id']; ?>)">
                                <i class="fa-regular fa-trash-can"></i> ဖျက်ပစ်မယ်
                            </button>

                            <?php if ($row['is_banned'] == 1): ?>
                                <button type="button" class="pm-action-btn pm-btn-unban" onclick="postAction(<?php echo $row['post_id']; ?>, 'unban')">
                                    <i class="fa-solid fa-lock-open"></i> Unban ပေးမယ်
                                </button>
                            <?php else: ?>
                                <button type="button" class="pm-action-btn pm-btn-ban" onclick="postAction(<?php echo $row['post_id']; ?>, 'ban')">
                                    <i class="fa-solid fa-hand"></i> Ban မယ်
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-muted); padding: 50px; background: var(--bg-card); border-radius: 16px; border: 1px dashed var(--border-color); font-weight: 500;">ရှာဖွေမှုနှင့် ကိုက်ညီသော Post မရှိပါ bro။ 😎</p>
        <?php endif; ?>
    </div>
</div>

<script>
// Ban / Unban Logic Handle
if (typeof postAction !== 'function') {
    function postAction(postId, action) {
        let reason = "";
        if (action === 'ban') {
            reason = prompt("ဒီ Post ကို Ban ရတဲ့ အကြောင်းရင်း ထည့်ပေးပါ bro:", "မသင့်တော်သော အကြောင်းအရာများ ပါဝင်ခြင်း");
            if (reason === null) return;
            if (reason.trim() === "") { alert("အကြောင်းပြချက် ထည့်ပေးရပါမယ် bro!"); return; }
        } else {
            if (!confirm("ဒီ Post ကို ပြန်ဖွင့်ပေးဖို့ သေချာလား bro?")) return;
        }

        const formData = new FormData();
        formData.append('post_id', postId);
        formData.append('action', action);
        formData.append('reason', reason);

        fetch('admin_ban_action.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') { alert(data.message); location.reload(); } 
            else { alert(data.message); }
        }).catch(err => console.error(err));
    }
}

// Force Delete Logic Handle
if (typeof deletePost !== 'function') {
    function deletePost(postId) {
        if (confirm("🚨 သတိပေးချက်: ဒီ Post ကို စနစ်ထဲကနေ လုံးဝ (အပြီးတိုင်) ဖျက်ပစ်မှာ ဖြစ်ပါတယ်။ သေချာလား bro?")) {
            const formData = new FormData();
            formData.append('post_id', postId);

            fetch('admin_delete_post_action.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') { alert(data.message); location.reload(); } 
                else { alert(data.message); }
            }).catch(err => console.error(err));
        }
    }
}
</script>
