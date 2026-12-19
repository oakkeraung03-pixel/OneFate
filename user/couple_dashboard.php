<?php
// user/couple_dashboard.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Auth Check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit;
}

// 2. Database Connection
if (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} elseif (file_exists('../config.php')) {
    require_once '../config.php';
} else {
    die("Database configuration file missing.");
}

$user_id = intval($_SESSION['user_id']);
$user_name = $_SESSION['user_name'];

// 3. Dynamic Page Handler
$page = isset($_GET['page']) ? trim($_GET['page']) : 'couple_home';

// =========================================================
// 🔒 COUPLE SECURITY GATE & DYNAMIC AUTOMATIC BREAKUP
// =========================================================
$is_true_couple = false;
$couple_id = 0; 
$partner_id = 0;
$partner_name = "My Love";
$anniversary_date = "";
$b_status = 'NONE';
$b_requested_by = null;
$b_expires_at = null;

// ⏰ AUTOMATIC CRON LOGIC (သတ်မှတ်ရက် ကျော်မှသာ အလိုအလျောက် ဖြတ်မည့် Logic)
try {
    $now_str = date('Y-m-d H:i:s');
    // breakup_expires_at က NULL မဟုတ်ဘဲ အခုလက်ရှိအချိန်ထက် ငယ်မှသာ (အချိန်ကျော်မှသာ) စစ်ထုတ်မည်
    $auto_stmt = $conn->prepare("SELECT couple_id, user_one_id, user_two_id FROM couples_status WHERE breakup_status IN ('PENDING', 'REJECTED_WAITING') AND breakup_expires_at IS NOT NULL AND breakup_expires_at <= ?");
    $auto_stmt->bind_param("s", $now_str);
    $auto_stmt->execute();
    $auto_res = $auto_stmt->get_result();
    while($auto_row = $auto_res->fetch_assoc()) {
        $c_id = $auto_row['couple_id'];
        $u1 = $auto_row['user_one_id'];
        $u2 = $auto_row['user_two_id'];
        
        // သတ်မှတ်ရက် ကျော်သွားပြီဖြစ်၍ နှစ်ယောက်ကြားက request ရော status ရော အပြီးဖျက်ပစ်မည်
        $conn->query("DELETE FROM date_requests WHERE (sender_id = $u1 AND receiver_id = $u2) OR (sender_id = $u2 AND receiver_id = $u1)");
        $conn->query("DELETE FROM couples_status WHERE couple_id = $c_id");
    }
    $auto_stmt->close();
} catch (Exception $e) {}

// လက်ရှိ User သည် Couple ဟုတ်မဟုတ် ပြန်လည်စစ်ဆေးခြင်း
try {
    $check_couple_stmt = $conn->prepare("
        SELECT couple_id, user_one_id, user_two_id, relationship_start_date,
               breakup_status, breakup_requested_by, breakup_expires_at 
        FROM couples_status 
        WHERE (user_one_id = ? OR user_two_id = ?) 
        LIMIT 1
    ");
    $check_couple_stmt->bind_param("ii", $user_id, $user_id);
    $check_couple_stmt->execute();
    $couple_res = $check_couple_stmt->get_result();
    
    if ($row = $couple_res->fetch_assoc()) {
        $is_true_couple = true;
        $couple_id = intval($row['couple_id']);
        $partner_id = ($row['user_one_id'] == $user_id) ? $row['user_two_id'] : $row['user_one_id'];
        $anniversary_date = $row['relationship_start_date']; 
        
        $b_status = $row['breakup_status'] ?? 'NONE';
        $b_requested_by = $row['breakup_requested_by'] ? intval($row['breakup_requested_by']) : null;
        $b_expires_at = $row['breakup_expires_at'] ?? null;
    }
    $check_couple_stmt->close();
} catch (Exception $e) {
    $is_true_couple = false;
}

if (!$is_true_couple) {
    header("Location: single_dashboard.php");
    exit;
}

// 💡 [CHAT READ LOGIC]
if ($page === 'couple_chat' && $partner_id > 0) {
    try {
        $update_read_stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $update_read_stmt->bind_param("ii", $partner_id, $user_id);
        $update_read_stmt->execute();
        $update_read_stmt->close();
    } catch (Exception $e) {
        // Handle error silently
    }
}

// ကိုယ့်ရဲ့ Profile ပုံကို ဆွဲထုတ်ခြင်း
$my_profile = "";
$my_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
$my_stmt->bind_param("i", $user_id);
$my_stmt->execute();
if ($my_res = $my_stmt->get_result()->fetch_assoc()) {
    $my_profile = $my_res['profile_photo'] ?? "";
}
$my_stmt->close();

// Partner ၏ Username နှင့် Profile ပုံကို ဆွဲထုတ်ခြင်း
$partner_profile = "";
if ($partner_id > 0) {
    $p_stmt = $conn->prepare("SELECT username, profile_photo FROM users WHERE id = ?");
    $p_stmt->bind_param("i", $partner_id);
    $p_stmt->execute();
    $p_res = $p_stmt->get_result()->fetch_assoc();
    if ($p_res) {
        $partner_name = $p_res['username'];
        $partner_profile = $p_res['profile_photo'] ?? "";
    }
    $p_stmt->close();
}

// 📸 GLOBAL DIARY PHOTOS (Database column name 'post_image' အတိုင်း ဆွဲထုတ်ထားပါသည်)
$diary_photos = [];
try {
    $photo_stmt = $conn->prepare("SELECT post_image FROM couple_posts WHERE (user_id = ? OR user_id = ?) AND post_image IS NOT NULL AND post_image != '' ORDER BY post_id DESC LIMIT 3");
    $photo_stmt->bind_param("ii", $user_id, $partner_id);
    $photo_stmt->execute();
    $photo_res = $photo_stmt->get_result();
    while($p_row = $photo_res->fetch_assoc()){
        $diary_photos[] = $p_row['post_image'];
    }
    $photo_stmt->close();
} catch(Exception $e){}

$js_anniversary = !empty($anniversary_date) ? date('Y-m-d H:i:s', strtotime($anniversary_date)) : date('Y-m-d H:i:s');

// Daily Love Q&A
$love_questions = [
    "ဒီနေ့ လက်တွဲဖော်ကို စိတ်ချမ်းသာအောင် ဘာလုပ်ပေးခဲ့လဲ? 💕",
    "ချစ်သူဆီက အကြားချင်ဆုံး စကားတစ်ခွန်းက ဘာလဲ? 💬",
    "နှစ်ယောက်တူတူ သွားခဲ့ဖူးတဲ့နေရာတွေထဲက အမှတ်တရဆုံးနေရာ? 🗺️",
    "ချစ်သူရဲ့ ဘယ်လိုအကျင့်လေးကို အသည်းအယဉ်ဆုံးလဲ? 🥰",
    "နောက်တစ်ခေါက် Date သွားရင် ဘယ်ကိုသွားချင်လဲ? ☕"
];
$today_question = $love_questions[date('d') % count($love_questions)];

// =========================================================
// 🔔 DYNAMIC NOTIFICATION BADGE LOGIC
// =========================================================
$unread_chats = 0; 
if ($page !== 'couple_chat') {
    try {
        $chat_noti_stmt = $conn->prepare("SELECT COUNT(*) as unread FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $chat_noti_stmt->bind_param("ii", $partner_id, $user_id);
        $chat_noti_stmt->execute();
        if ($chat_noti_res = $chat_noti_stmt->get_result()->fetch_assoc()) {
            $unread_chats = intval($chat_noti_res['unread']);
        }
        $chat_noti_stmt->close();
    } catch (Exception $e) {
        $unread_chats = 0;
    }
}

$diary_has_noti = false; 
$bucket_has_noti = false; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OneFate - Couple Space</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-gradient: linear-gradient(135deg, #fff5f7 0%, #fce4ec 100%);
            --bg-card: #ffffff;
            --primary-pink: #ff6584;
            --primary-glowing: #ff3366;
            --text-dark: #4a2831;
            --text-muted: #9e7f86;
            --border-color: #f7d6de;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, sans-serif; }
        body { background: var(--bg-gradient); color: var(--text-dark); min-height: 100vh; display: flex; flex-direction: column; }

        /* HEADER */
        .global-top-header {
            width: 100%; background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color); padding: 12px 24px;
            display: flex; justify-content: space-between; align-items: center;
            position: fixed; top: 0; left: 0; z-index: 100; height: 65px;
        }
        .global-top-header .brand-logo {
            color: var(--primary-pink); font-size: 26px; font-weight: 900; text-decoration: none;
            display: flex; align-items: center; gap: 6px;
        }
        .header-right-actions { display: flex; align-items: center; gap: 12px; }
        
        .header-btn {
            font-size: 16px; text-decoration: none; display: flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; border-radius: 50%; background: #ffffff;
            border: 1px solid #fbcbd4; transition: all 0.2s; cursor: pointer;
        }
        .breakup-btn { color: #e74c3c; }
        .breakup-btn:hover { background: #e74c3c; color: white; transform: scale(1.05); }
        .logout-btn { color: #555; }
        .logout-btn:hover { background: #7f8c8d; color: white; transform: scale(1.05); }

        /* MAIN HOLDER */
        .main-layout-container { flex: 1; padding: 100px 16px 100px 16px; display: flex; justify-content: center; width: 100%; }
        .inner-content { width: 100%; max-width: 900px; }

        /* COUPLE HOME VIEW STYLE */
        .couple-wrapper { display: flex; flex-direction: column; align-items: center; gap: 24px; width: 100%; }
        
        .welcome-box {
            background: #fff9fa; border: 1px solid var(--border-color); border-radius: 20px;
            padding: 24px; text-align: center; width: 100%; max-width: 600px;
            box-shadow: 0 4px 15px rgba(255,101,132,0.03);
        }
        .welcome-box h2 { font-size: 22px; margin-bottom: 8px; color: var(--text-dark); }
        .welcome-box p { color: var(--text-muted); font-size: 13.5px; }

        /* 🚨 BREAKUP ALERT STRIP DESIGN */
        .breakup-alert-strip {
            width: 100%; max-width: 600px; padding: 15px; border-radius: 14px;
            background: #fef2f2; border: 1px dashed #f87171; color: #991b1b;
            font-size: 13px; text-align: center; display: flex; flex-direction: column; gap: 10px;
            align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(220,38,38,0.05);
        }

        /* WIDGET DESIGN */
        .profile-match-widget {
            display: flex; align-items: center; justify-content: center; gap: 24px;
            background: white; padding: 20px 40px; border-radius: 50px;
            border: 1px solid var(--border-color); box-shadow: 0 8px 20px rgba(255,101,132,0.05);
            width: 100%; max-width: 600px; margin: -5px 0;
        }
        .avatar-wrapper { display: flex; flex-direction: column; align-items: center; gap: 8px; }
        
        .avatar-circle {
            width: 80px; height: 80px; border-radius: 50%; 
            background: linear-gradient(135deg, #ff8a9f, #ff6584);
            color: white; display: flex; align-items: center; justify-content: center;
            font-size: 26px; font-weight: 700; border: 3px solid white;
            box-shadow: 0 4px 12px rgba(255,101,132,0.2); text-transform: uppercase;
            overflow: hidden;
        }
        .avatar-circle img { width: 100%; height: 100%; object-fit: cover; }
        .avatar-name { font-size: 14px; font-weight: 700; color: var(--text-dark); }
        .heart-connector { font-size: 28px; color: var(--primary-pink); animation: pulse 1.2s infinite; }

        @keyframes pulse {
            0% { transform: scale(1); filter: drop-shadow(0 0 2px rgba(255,101,132,0.4)); }
            50% { transform: scale(1.15); filter: drop-shadow(0 0 8px rgba(255,101,132,0.7)); }
            100% { transform: scale(1); filter: drop-shadow(0 0 2px rgba(255,101,132,0.4)); }
        }

        .dashboard-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; width: 100%; max-width: 600px; }
        @media (max-width: 600px) { .dashboard-grid { grid-template-columns: 1fr; } }

        .feature-card {
            background: #fff9fa; border: 1px solid var(--border-color); border-radius: 20px;
            padding: 24px; text-align: center; width: 100%; max-width: 600px;
            box-shadow: 0 4px 15px rgba(255,101,132,0.03);
        }
        .feature-card:hover { transform: translateY(-3px); }
        .feature-card h3 { font-size: 15px; margin-bottom: 12px; color: var(--text-dark); }
        .feature-card p { font-size: 13px; color: var(--text-muted); line-height: 1.5; }
        
        .huge-text { font-size: 28px; font-weight: 800; color: var(--primary-pink); margin-top: 8px; letter-spacing: -0.5px; }
        .live-seconds { font-size: 16px; color: var(--primary-glowing); font-weight: bold; }
        
        .question-text { font-size: 14px; font-weight: 700; color: #7c3aed; background: #f3e8ff; padding: 10px; border-radius: 12px; margin-top: 8px; line-height: 1.4; }

        .chat-frame-box { width: 100%; background: white; border: 1px solid var(--border-color); border-radius: 24px; overflow: hidden; box-shadow: 0 8px 24px rgba(0,0,0,0.02); }

        /* PREMIUM BOTTOM NAV BAR */
        .couple-bottom-nav {
            position: fixed; bottom: 0; left: 0; width: 100%; height: 68px;
            background: rgba(255, 255, 255, 0.96); backdrop-filter: blur(12px);
            border-top: 1px solid var(--border-color); display: flex;
            justify-content: space-around; align-items: center; z-index: 1000;
            box-shadow: 0 -4px 15px rgba(0,0,0,0.02); padding: 0 5px;
        }
        .nav-link {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #555555; text-decoration: none; font-size: 11px; font-weight: 600; gap: 5px; flex: 1; height: 100%;
            transition: all 0.2s; position: relative;
        }
        .nav-link i { font-size: 19px; color: #555555; }
        .nav-link:hover { color: var(--primary-pink); }
        .nav-link:hover i { color: var(--primary-pink); }
        .nav-link.active { color: var(--primary-pink); }
        .nav-link.active i { color: var(--primary-glowing); }

        /* 🔴 NOTIFICATION BADGES DESIGN */
        .icon-wrapper { position: relative; display: inline-block; }
        
        .noti-dot {
            position: absolute; top: -2px; right: -4px;
            width: 8px; height: 8px; background-color: #ff3b30;
            border-radius: 50%; border: 1px solid #ffffff;
            box-shadow: 0 0 6px rgba(255,59,48,0.6);
        }
        
        .noti-badge {
            position: absolute; top: -5px; right: -10px;
            background-color: #ff3b30; color: white;
            font-size: 9px; font-weight: bold;
            min-width: 15px; height: 15px; padding: 0 4px;
            border-radius: 10px; display: flex; align-items: center;
            justify-content: center; border: 1.5px solid #ffffff;
            box-shadow: 0 2px 5px rgba(255,59,48,0.4);
        }

        @media (max-width: 480px) {
            .nav-link { font-size: 9.5px; gap: 3px; }
            .nav-link i { font-size: 17px; }
            .noti-badge { top: -4px; right: -8px; font-size: 8px; min-width: 13px; height: 13px; }
            .noti-dot { top: -1px; right: -2px; width: 7px; height: 7px; }
        }

        /* Love Counter Container အသစ် */
.love-counter-box {
    background: white;
    padding: 30px;
    border-radius: 30px;
    text-align: center;
    border: 1px solid var(--border-color);
    box-shadow: 0 8px 25px rgba(255,101,132,0.08);
    width: 100%;
    max-width: 300px;
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* အသည်းပုံကြီးအတွက် */
.heart-shape-bg {
    font-size: 120px;
    color: #ffe6eb; /* အသည်းအရောင်ဖျော့ */
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 0;
}

/* စာသားများကို အပေါ်ရောက်အောင်လုပ်ခြင်း */
.counter-content {
    position: relative;
    z-index: 1;
}

.huge-text-fancy {
    font-size: 24px;
    font-weight: 800;
    color: var(--primary-pink);
    margin-top: 10px;
}
    </style>
</head>
<body>

    <header class="global-top-header">
        <a href="?page=couple_home" class="brand-logo"><i class="fa-solid fa-heart-pulse"></i> OneFate</a>
        <div class="header-right-actions">
            <!-- <span style="font-size: 12px; font-weight: bold; color: var(--primary-pink); background: #fff0f3; padding: 5px 12px; border-radius: 20px;">
                <i class="fa-solid fa-infinity"></i> Space of Us
            </span> -->
            <button class="header-btn breakup-btn" title="Breakup (လမ်းခွဲရန်)" onclick="triggerBreakup()"><i class="fa-solid fa-heart-crack"></i></button>
            <a href="../auth/logout.php" class="header-btn logout-btn" title="Logout (ထွက်ရန်)" onclick="return confirm('အကောင့်ထဲက ထွက်မှာ သေချာလား?');">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </header>

    <div class="main-layout-container">
        <div class="inner-content">

            <?php if ($page === 'couple_home'): ?>
                <div class="couple-wrapper">
                    
                    <!-- DYNAMIC NOTIFICATION STRIP -->
                    <?php if ($b_status === 'PENDING'): ?>
                        <div class="breakup-alert-strip">
                            <?php if ($b_requested_by === $user_id): ?>
                                <div>⚠️ သင်က <b>လမ်းခွဲခွင့်တောင်းဆိုထားပါတယ်</b>။ တစ်ဖက်က ဘာမှမတုန့်ပြန်ရင် ၃ ရက်အတွင်း အလိုအလျောက် ပျက်ပြယ်ပါမည်။</div>
                                <button onclick="handleBreakupAction('cancel')" style="background:#ef4444; color:white; border:none; padding:6px 14px; font-weight:bold; border-radius:8px; cursor:pointer; font-size:11.5px;">တောင်းဆိုမှုအား ပြန်လည် Cancel လုပ်မည် ↩️</button>
                            <?php else: ?>
                                <div>💔 <b><?php echo htmlspecialchars($partner_name); ?></b> ဘက်က လမ်းခွဲဖို့ Request လုပ်ထားပါတယ်။</div>
                                <div style="display:flex; gap:10px; margin-top:5px;">
                                    <button onclick="handleBreakupAction('reject')" style="background:#2563eb; color:white; border:none; padding:6px 14px; font-weight:bold; border-radius:8px; cursor:pointer; font-size:11.5px;">မခွဲချင်ဘူး (၇ ရက် စဉ်းစားချိန်ယူမည်) ⏳</button>
                                    <button onclick="handleBreakupAction('accept_now')" style="background:#dc2626; color:white; border:none; padding:6px 14px; font-weight:bold; border-radius:8px; cursor:pointer; font-size:11.5px;">လက်ခံပြီး အခုပဲလမ်းခွဲမည် 💔</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($b_status === 'REJECTED_WAITING'): ?>
                        <div class="breakup-alert-strip" style="background:#fffbeb; border-color:#f59e0b; color:#78350f;">
                            <?php if ($b_requested_by === $user_id): ?>
                                <div>⏳ တစ်ဖက်လူက မခွဲချင်သေးလို့ Ngyn ပယ်ထားပါတယ်။ <b>၇ ရက် စဉ်းစားချိန်</b> အတွင်း သင့်စိတ်မပြောင်းလဲပါက Auto ပြတ်ပါမည်။</div>
                                <button onclick="handleBreakupAction('cancel')" style="background:#ea580c; color:white; border:none; padding:6px 14px; font-weight:bold; border-radius:8px; cursor:pointer; font-size:11.5px;">စိတ်ပြောင်းသွားပြီ (ပြန်ချစ်မယ်) ↩️</button>
                            <?php else: ?>
                                <div>⏳ သင်က လမ်းခွဲမှုကို ငြင်း ဆိုထားသဖြင့် <b>၇ ရက် စဉ်းစားချိန်</b> အတွင်း ရောက်ရှိနေပါသည်။</div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="welcome-box">
                        <h2>✨ Welcome to Our Universe ✨</h2>
                        <p>နေရာလေးက မင်းနဲ့ <b><?php echo htmlspecialchars($partner_name); ?></b> တို့နှစ်ယောက်တည်းအတွက် သီးသန့်ဖြစ်ပါတယ်</p>
                    </div>

                    <div class="profile-match-widget">
                        <div class="avatar-wrapper">
                            <div class="avatar-circle">
                                <?php 
                                if (!empty($my_profile)) {
                                    $my_img_cleaned = str_replace('uploads/', '', $my_profile);
                                    $my_img_src = "../uploads/" . $my_img_cleaned;
                                    if (file_exists("../uploads/" . $my_img_cleaned)) {
                                        echo '<img src="' . htmlspecialchars($my_img_src) . '" alt="You">';
                                    } else {
                                        echo mb_substr(htmlspecialchars($user_name), 0, 1, 'utf-8');
                                    }
                                } else {
                                    echo mb_substr(htmlspecialchars($user_name), 0, 1, 'utf-8');
                                }
                                ?>
                            </div>
                            <span class="avatar-name">You</span>
                        </div>
                        
                        <div class="heart-connector">
                            <i class="fa-solid fa-heart"></i>
                        </div>
                        
                        <div class="avatar-wrapper">
                            <div class="avatar-circle" style="background: linear-gradient(135deg, #ff6584, #ff3366);">
                                <?php 
                                if (!empty($partner_profile)) {
                                    $partner_img_cleaned = str_replace('uploads/', '', $partner_profile);
                                    $partner_img_src = "../uploads/" . $partner_img_cleaned;
                                    if (file_exists("../uploads/" . $partner_img_cleaned)) {
                                        echo '<img src="' . htmlspecialchars($partner_img_src) . '" alt="Partner">';
                                    } else {
                                        echo mb_substr(htmlspecialchars($partner_name), 0, 1, 'utf-8');
                                    }
                                } else {
                                    echo mb_substr(htmlspecialchars($partner_name), 0, 1, 'utf-8');
                                }
                                ?>
                            </div>
                            <span class="avatar-name"><?php echo htmlspecialchars($partner_name); ?></span>
                        </div>
                    </div>

                
                    <div class="dashboard-grid">
                        <!-- <div class="feature-card">
                            <h3>❤️ Love Counter</h3>
                            <p>တို့နှစ်ယောက် အတူလက်တွဲခဲ့သည့်အချိန်-</p>
                            <div class="huge-text" id="liveLoveClock">Calculating...</div>
                        </div> -->

                        <div class="love-counter-box">
    <i class="fa-solid fa-heart heart-shape-bg"></i>
    <div class="counter-content">
        <h3>❤️ Love Counter</h3>
        <p style="font-size: 12px;">အတူလက်တွဲခဲ့သည့်အချိန်</p>
        <div class="huge-text-fancy" id="liveLoveClock">Calculating...</div>
    </div>
</div>

                        <!-- <div class="feature-card">
                            <h3>🔮 Daily Q&A</h3>
                            <p>ဒီနေ့အတွက် နှစ်ယောက်အတူ ဖြေကြည့်ဖို့ မေးခွန်း-</p>
                            <div class="question-text"><?php echo htmlspecialchars($today_question); ?></div>
                        </div> -->
                    </div>
                </div>

                <script>
                    const anniversaryTime = new Date("<?php echo $js_anniversary; ?>").getTime();

                    function runLoveClock() {
                        const now = new Date().getTime();
                        const diff = now - anniversaryTime;

                        if (diff < 0) {
                            document.getElementById('liveLoveClock').innerHTML = "0D 0H 0M <span class='live-seconds'>0S</span>";
                            return;
                        }

                        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                        const seconds = Math.floor((diff % (1000 * 60)) / 1000);

                        document.getElementById('liveLoveClock').innerHTML = 
                            `${days}d ${hours}h ${minutes}m <span class='live-seconds'>${seconds}s</span>`;
                    }
                    setInterval(runLoveClock, 1000);
                    runLoveClock();
                </script>

            <?php elseif ($page === 'post'): ?>
                <?php 
                    if (file_exists('./couple_diary.php')) { include './couple_diary.php'; } 
                    else { echo '<div style="background:white; padding:60px; text-align:center; border-radius:20px; border:1px solid var(--border-color);"><p style="color:var(--text-muted);">user/couple_diary.php ဖိုင်မရှိပါ။</p></div>'; }
                ?>
            <?php elseif ($page === 'couple_chat'): ?>
                <div class="chat-frame-box">
                    <?php 
                        if (file_exists('./couple_chat.php')) { include './couple_chat.php'; } 
                        else { echo '<div style="padding: 60px; text-align: center; color: var(--text-muted);">Chat ဖိုင်ကို ရှာမတွေ့ပါဘူး။</div>'; }
                    ?>
                </div>
            <?php elseif ($page === 'bucket_list'): ?>
                <?php 
                    if (file_exists('./couple_bucket_list.php')) { include './couple_bucket_list.php'; } 
                    else { echo '<div style="background:white; padding:60px; text-align:center; border-radius:20px;">ဖိုင်မရှိပါ</div>'; }
                ?>
            <?php elseif ($page === 'couple_calendar'): ?>
                <?php 
                    if (file_exists('./couple_calendar.php')) { include './couple_calendar.php'; } 
                    else { echo '<div style="background:white; padding:60px; text-align:center; border-radius:20px;">Calendar ဖိုင်မရှိပါ</div>'; }
                ?>
        <?php elseif ($page === 'couple_post'): ?>
    <!-- <?php 
        if (file_exists('./couple_post.php')) { 
            include './couple_post.php'; 
        } else { 
            echo '<div style="padding:40px; text-align:center;">couple_post.php ဖိုင်ကို ရှာမတွေ့ပါဘူး bro။</div>'; 
        }
    ?> -->

<?php elseif ($page === 'couple_chat'): ?>
            <?php elseif ($page === 'mood_tracker'): ?>
                <?php 
                    if (file_exists('./couple_mood.php')) { include './couple_mood.php'; } 
                    else { echo '<div style="background:white; padding:60px; text-align:center; border-radius:20px;">Mood ဖိုင်မရှိပါ</div>'; }
                ?>
            <?php elseif ($page === 'movie_date'): ?>
                <?php 
                    if (file_exists('./movie_date.php')) { include './movie_date.php'; } 
                    else { echo '<div style="background:white; padding:60px; text-align:center; border-radius:20px; border:1px solid var(--border-color);"><p style="color:var(--text-muted);">user/movie_date.php ဖိုင်မရှိသေးပါ bro။</p></div>'; }
                ?>
            <?php elseif ($page === 'cosmic_match'): ?>
                <div class="couple-wrapper">
                    <?php 
                        if (file_exists('./couple_cosmic.php')) { include './couple_cosmic.php'; } 
                        else { echo '<div style="background:white; padding:60px; text-align:center; border-radius:20px;">Cosmic ဖိုင်မရှိပါ</div>'; }
                    ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- PREMIUM BOTTOM NAV BAR -->
    <nav class="couple-bottom-nav">
        <a href="?page=couple_home" class="nav-link <?php echo ($page === 'couple_home') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-house"></i></span><span>Home</span>
        </a>
        <a href="?page=post" class="nav-link <?php echo ($page === 'post') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-book"></i><?php if ($diary_has_noti): ?><span class="noti-dot"></span><?php endif; ?></span><span>Diary</span>
        </a>
        <a href="?page=couple_chat" class="nav-link <?php echo ($page === 'couple_chat') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-comments"></i><?php if ($unread_chats > 0): ?><span class="noti-badge"><?php echo $unread_chats > 9 ? '9+' : $unread_chats; ?></span><?php endif; ?></span><span>Chat</span>
        </a>
        <a href="?page=bucket_list" class="nav-link <?php echo ($page === 'bucket_list') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-square-check"></i><?php if ($bucket_has_noti): ?><span class="noti-dot"></span><?php endif; ?></span><span>Bucket List</span>
        </a>
        <a href="?page=couple_calendar" class="nav-link <?php echo ($page === 'couple_calendar') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-calendar-days"></i></span><span>Calendar</span>
        </a>
        <a href="?page=mood_tracker" class="nav-link <?php echo ($page === 'mood_tracker') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-face-smile"></i></span><span>Moods</span>
        </a>
        <!-- <a href="?page=couple_post" class="nav-link <?php echo ($page === 'couple_post') ? 'active' : ''; ?>">
    <span class="icon-wrapper"><i class="fa-solid fa-pen-nib"></i></span><span>Post</span>
</a> -->
        <a href="?page=movie_date" class="nav-link <?php echo ($page === 'movie_date') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-video"></i></span><span>Movie Date</span>
        </a>
        <a href="?page=cosmic_match" class="nav-link <?php echo ($page === 'cosmic_match') ? 'active' : ''; ?>">
            <span class="icon-wrapper"><i class="fa-solid fa-star-and-crescent"></i></span><span>Cosmic</span>
        </a>
    </nav>

    <!-- 💔 BREAK UP MEMORY FLOW MODAL -->
    <div id="breakUpMemoryModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(20, 10, 15, 0.85); z-index:99999; justify-content:center; align-items:center; backdrop-filter:blur(8px); padding:20px;">
    <div style="background:#ffffff; padding:30px; border-radius:28px; width:100%; max-width:460px; box-shadow:0 20px 50px rgba(0,0,0,0.3); text-align:center; animation: modalFadeIn 0.4s ease; position:relative;">
        
        <button onclick="closeBreakUpModal()" style="position:absolute; top:15px; right:15px; background:#f1f1f1; border:none; width:32px; height:32px; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; color:#555; transition:0.2s;">
            <i class="fa-solid fa-times"></i>
        </button>

        <div style="width:70px; height:70px; background:#fff0f3; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 15px; border:2px dashed #ef4444;">
            <i class="fa-solid fa-heart-crack" style="font-size:32px; color:#ef4444;"></i>
        </div>
        
        <h3 style="color:#4a2831; font-weight:800; font-size:20px; margin-bottom:5px;">တကယ်ပဲ လမ်းခွဲတော့မှာလား bro?</h3>
        <p style="font-size:13px; color:#9e7f86; margin-bottom:20px;">မခွဲခင် သင်တို့တူတူ ဖြတ်သန်းခဲ့တဲ့ ချိုမြိန်ခဲ့တဲ့ အမှတ်တရလေးတွေကို ပြန်ကြည့်ပါဦး...</p>
        
        <?php if (!empty($diary_photos)): ?>
            <div style="display:flex; justify-content:center; gap:12px; margin-bottom:18px;">
                <?php foreach($diary_photos as $img_p): 
                    $cleaned_path = "../uploads/" . str_replace('uploads/', '', $img_p);
                ?>
                    <img src="<?php echo htmlspecialchars($cleaned_path); ?>" style="width:90px; height:90px; object-fit:cover; border-radius:14px; border:3px solid #fff; box-shadow:0 6px 14px rgba(0,0,0,0.15);" alt="Memory">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="background:linear-gradient(135deg, #fff5f7 0%, #fff0f3 100%); border:1px solid #f7d6de; padding:20px; border-radius:20px; text-align:left; margin-bottom:25px; max-height:220px; overflow-y:auto;">
            <div style="display:flex; flex-direction:column; gap:12px;" id="memoryItemsContainer"></div>
        </div>

        <div style="display:flex; flex-direction:column; gap:10px;">
            <button id="finalBreakUpBtn" onclick="confirmFinalBreakUp()" style="width:100%; padding:14px; border:none; background:#ef4444; color:#ffffff; font-weight:800; border-radius:16px; cursor:pointer; font-size:14.5px; box-shadow:0 4px 15px rgba(239,68,68,0.3);">
                အမှတ်တရတွေကို ဖျက်ဆီးပြီး လမ်းခွဲမယ် 💔
            </button>
            <button onclick="closeBreakUpModal()" style="width:100%; padding:12px; border:1px solid #d1d5db; background:#ffffff; color:#4b5563; font-weight:700; border-radius:16px; cursor:pointer; font-size:14px;">
                စိတ်ပြောင်းသွားပြီ (ပြန်ချစ်မယ်) 💕
            </button>
        </div>
    </div>
</div>

    <script>
        const activeCoupleId = <?php echo $couple_id; ?>;
        const partnerUsername = "<?php echo htmlspecialchars($partner_name); ?>";
        const globalAnniversaryStr = "<?php echo $js_anniversary; ?>";

        function triggerBreakup() {
            if (activeCoupleId <= 0) {
                alert("သင်ဟာ လက်ရှိမှာ ဘယ်သူနဲ့မှ Couple ဖြစ်မနေပါဘူး bro။");
                return;
            }

            // 💡 Realtime တွက်ချက်ခြင်း
            const anniTime = new Date(globalAnniversaryStr).getTime();
            const nowTime = new Date().getTime();
            let totalDays = 0;
            if (nowTime > anniTime) {
                totalDays = Math.floor((nowTime - anniTime) / (1000 * 60 * 60 * 24));
            }

            let container = document.getElementById('memoryItemsContainer');
            container.innerHTML = `
                <div style="display:flex; align-items:center; gap:10px; font-size:13.5px; color:#4a2831; font-weight:600;">
                    <i class="fa-solid fa-heart-pulse" style="color:#ff3366;"></i>
                    <span>အတူတူ လက်တွဲခဲ့ကြတာ: <b style="color:#ff3366; font-size:15px;">${totalDays}</b> ရက်တိုင်တိုင်</span>
                </div>
                <div style="display:flex; align-items:center; gap:10px; font-size:13.5px; color:#4a2831; font-weight:600;">
                    <i class="fa-solid fa-comments" style="color:#ff6584;"></i>
                    <span>${partnerUsername} နဲ့အတူ ပြောခဲ့ဖူးတဲ့ စကားလုံးများ</span>
                </div>
                <div style="display:flex; align-items:center; gap:10px; font-size:13.5px; color:#4a2831; font-weight:600;">
                    <i class="fa-solid fa-star" style="color:#ffb800;"></i>
                    <span>Diary, Bucket List တွေထဲမှာ ရေးထိုးခဲ့ဖူးတဲ့ အနာဂတ်အိမ်မက်များ</span>
                </div>
                <p style="font-size:12px; color:#ef4444; font-style:italic; margin-top:8px; border-top:1px dashed #f7d6de; padding-top:8px; text-align:center;">
                    "တကယ်ပဲ ဒီအမှတ်တရ ကမ္ဘာလေးကို ဖျက်ဆီးပစ်လိုက်တော့မှာလား?"
                </p>
            `;

            document.getElementById('breakUpMemoryModal').style.display = 'flex';
        }

        function closeBreakUpModal() {
            document.getElementById('breakUpMemoryModal').style.display = 'none';
        }

        function confirmFinalBreakUp() {
            let formData = new FormData();
            formData.append('couple_id', activeCoupleId);
            formData.append('action', 'request');
            sendRequest(formData);
        }

        function handleBreakupAction(actionType) {
            if(!confirm("သင် သေချက်ချာဖြစ်ပါသလား?")) return;
            let formData = new FormData();
            formData.append('couple_id', activeCoupleId);
            formData.append('action', actionType);
            sendRequest(formData);
        }

        function sendRequest(formData) {
            fetch('break_up_action.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) { alert(data.message); window.location.reload(); } 
                else { alert("Error: " + data.message); }
            }).catch(err => console.error("Action error:", err));
        }
    </script>
</body>
</html>