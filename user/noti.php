<?php
global $conn;

if (!isset($user_id) || $user_id == 0) {
    $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
}

// 🌟 Read All Logic
if (isset($_GET['action']) && $_GET['action'] === 'read_all') {
    $read_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $read_stmt->bind_param("i", $user_id);
    $read_stmt->execute();
    $read_stmt->close();
    echo "<script>window.location.href='single_dashboard.php?page=notifications';</script>";
    exit();
}

// 🌟 Notifications ဆွဲထုတ်ခြင်း
$notifications = [];
if ($user_id > 0) {
    try {
        $fetch_stmt = $conn->prepare("
            SELECT n.*, u.username as sender_name, u.profile_photo as sender_avatar 
            FROM notifications n
            LEFT JOIN users u ON n.sender_id = u.id
            WHERE n.user_id = ? 
            ORDER BY n.created_at DESC
        ");
        $fetch_stmt->bind_param("i", $user_id);
        $fetch_stmt->execute();
        $result = $fetch_stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        $fetch_stmt->close();
    } catch (Exception $e) {
        // Fail silently
    }
}

$announcements = [];
$ann_stmt = $conn->prepare("SELECT title, message, created_at FROM announcements ORDER BY created_at DESC");
$ann_stmt->execute();
$ann_res = $ann_stmt->get_result();
while ($row = $ann_res->fetch_assoc()) {
    $row['type'] = 'system'; // System type လို့သတ်မှတ်ပေးမယ်
    $announcements[] = $row;
}
$ann_stmt->close();

// Time Helper
if (!function_exists('time_ago')) {
    function time_ago($timestamp) {
        $time_ago = strtotime($timestamp);
        $current_time = time();
        $time_difference = $current_time - $time_ago;
        $seconds = $time_difference;
        $minutes = round($seconds / 60);
        $hours = round($seconds / 3600);
        $days = round($seconds / 86400);
        if($seconds <= 60) return "ခုနကတင်";
        else if($minutes <= 60) return $minutes . " မိနစ်ခန့်က";
        else if($hours <= 24) return $hours . " နာရီခန့်က";
        else return $days . " ရက်ခန့်က";
    }
}
?>

<style>
    :root {
        --bg-card: #151515; --bg-item: #1c1c1c; --bg-unread: #1e191a;
        --border-color: #222222; --border-item: #282828;
        --primary: #ff4757; --primary-hover: #ff6b81;
        --text-main: #ffffff; --text-muted: #777777;
    }
    .notif-hub-wrapper { width: 100%; max-width: 750px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 24px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6); overflow: hidden; display: flex; flex-direction: column; height: 80vh; max-height: 650px; margin: 20px auto; }
    .notif-hub-header { height: 75px; padding: 0 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; }
    .notif-hub-title { font-size: 20px; font-weight: 800; display: flex; align-items: center; gap: 12px; color: var(--text-main); }
    .notif-badge-count { background: var(--primary); color: #fff; font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 20px; }
    .clear-all-btn { background: none; border: none; color: var(--primary); font-size: 13.5px; font-weight: 600; cursor: pointer; text-decoration: none; }
    .clear-all-btn:hover { color: var(--primary-hover); text-decoration: underline; }
    .notif-tabs { height: 55px; display: flex; align-items: center; gap: 8px; padding: 0 24px; background: #111111; border-bottom: 1px solid var(--border-color); flex-shrink: 0; }
    .tab-btn { background: none; border: none; color: var(--text-muted); padding: 6px 14px; font-size: 13.5px; font-weight: 600; border-radius: 10px; cursor: pointer; transition: all 0.2s; }
    .tab-btn.active { color: var(--text-main); background: #222222; border: 1px solid #333; }
    .notif-scroll-area { flex: 1; padding: 24px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
    .notif-row { background: var(--bg-item); border: 1px solid var(--border-item); border-radius: 16px; padding: 18px 20px; display: flex; gap: 16px; align-items: center; transition: all 0.2s; text-align: left; }
    .notif-row.unread { background: var(--bg-unread); border-color: rgba(255, 71, 87, 0.2); }
    .notif-avatar-link { width: 46px; height: 46px; border-radius: 50%; overflow: hidden; display: flex; justify-content: center; align-items: center; background: #333; border: 2px solid var(--primary); flex-shrink: 0; transition: transform 0.2s; }
    .notif-avatar-link:hover { transform: scale(1.08); }
    .notif-avatar-link img { width: 100%; height: 100%; object-fit: cover; }
    .notif-avatar-link i { font-size: 20px; color: #aaa; }
    .notif-details { flex: 1; }
    .notif-message { font-size: 14px; color: #e0e0e0; line-height: 1.5; margin-bottom: 4px; }
    .notif-message a { color: var(--primary); text-decoration: none; font-weight: bold; }
    .notif-message a:hover { text-decoration: underline; }
    .notif-timestamp { font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
    .hidden { display: none !important; }
</style>

<div class="notif-hub-wrapper">
    <div class="notif-hub-header">
        <div class="notif-hub-title">
            <i class="fa-solid fa-bell" style="color: var(--primary);"></i>
            <span>Notifications Hub</span>
            <span class="notif-badge-count"><?php echo count(array_filter($notifications, function($n) { return $n['is_read'] == 0; })); ?> New</span>
        </div>
        <?php if(count(array_filter($notifications, function($n) { return $n['is_read'] == 0; })) > 0): ?>
            <a href="single_dashboard.php?page=notifications&action=read_all" class="clear-all-btn">Mark all as read</a>
        <?php endif; ?>
    </div>

    <div class="notif-tabs">
        <button class="tab-btn active" onclick="filterNotif('all', this)">All Activity</button>
        <button class="tab-btn" onclick="filterNotif('unread', this)">Unread</button>
        <button class="tab-btn" onclick="filterNotif('system', this)">System</button>
    </div>

    <div class="notif-scroll-area" id="notifList">
    <?php 
    // နှစ်ခုပေါင်းပြီး ပေါင်းစပ်တဲ့ array တစ်ခုဖန်တီးမယ်
    $all_items = array_merge($notifications, $announcements);
    // created_at အရ အသစ်ဆုံးကို အပေါ်တင်မယ်
    usort($all_items, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    ?>

    <?php if (!empty($all_items)): ?>
        <?php foreach ($all_items as $item): 
            $is_system = (isset($item['type']) && $item['type'] === 'system');
            $unread_class = (!$is_system && $item['is_read'] == 0) ? 'unread data-unread' : '';
            $type_class = $is_system ? 'data-system' : 'data-general';
        ?>
            <div class="notif-row <?php echo $unread_class; ?> <?php echo $type_class; ?>">
                
                <?php if ($is_system): ?>
                    <div class="notif-avatar-link" style="border-color: #ffa500; border-radius: 12px;">
                        <i class="fa-solid fa-server" style="color: #ffa500;"></i>
                    </div>
                <?php else: ?>
                    <a href="single_dashboard.php?page=view_profile&id=<?php echo $item['sender_id']; ?>" class="notif-avatar-link">
                        <?php if(!empty($item['sender_avatar']) && file_exists("../" . $item['sender_avatar'])): ?>
                            <img src="../<?php echo htmlspecialchars($item['sender_avatar']); ?>" alt="User Avatar">
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <div class="notif-details">
                    <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 2px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;">
                    <?php echo htmlspecialchars($item['title'] ?? ''); ?>
                </div>
                    <div class="notif-message">
                        <?php if (!$is_system): ?>
                            <a href="single_dashboard.php?page=view_profile&id=<?php echo $item['sender_id']; ?>">
                            <?php echo htmlspecialchars($item['sender_name'] ?? 'Unknown'); ?>
                            </a>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($item['message'] ?? ''); ?>
                    </div>
                    <div class="notif-timestamp">
                        <i class="fa-regular fa-clock"></i> <?php echo time_ago($item['created_at']); ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="color:#555; text-align:center; padding: 40px;">အသိပေးချက်များ မရှိသေးပါ</p>
    <?php endif; ?>
</div>
</div>

<script>
    function filterNotif(type, currentTab) {
        // Tab ခလုတ်များ အားလုံးမှ active class ဖယ်ရှားခြင်း
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        currentTab.classList.add('active');
        
        const rows = document.querySelectorAll('.notif-row');
        rows.forEach(row => {
            if (type === 'all') {
                row.classList.remove('hidden');
            } else if (type === 'unread') {
                row.classList.contains('data-unread') ? row.classList.remove('hidden') : row.classList.add('hidden');
            } else if (type === 'system') {
                // system tab နှိပ်ရင် data-system class ပါတဲ့ဟာတွေပဲ ပြမယ်
                row.classList.contains('data-system') ? row.classList.remove('hidden') : row.classList.add('hidden');
            }
        });
    }
</script>