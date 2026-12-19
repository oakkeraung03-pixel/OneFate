<?php
// Error Display ကို ဖွင့်ထားခြင်း
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ၁။ Auth Check
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit;
}

// ၂။ DB Connect
if (file_exists('../config.php')) {
    require_once '../config.php';
} elseif (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} else {
    die("Error: Database configuration file ကို ရှာမတွေ့ပါ။");
}

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// Dashboard နေရာတွင် 'home' ကို Default Page အဖြစ် သတ်မှတ်ခြင်း
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

// =========================================================
// 🔒 [SECURITY CHECK 1] - လက်ရှိ User မှာ Active Date ရှိမရှိ စစ်ဆေးခြင်း
// =========================================================
$has_active_date = false;
if ($user_id > 0) {
    try {
        $check_active_date_stmt = $conn->prepare("
            SELECT date_request_id 
            FROM date_requests 
            WHERE (sender_id = ? OR receiver_id = ?) 
              AND status = 'ACCEPTED' 
            LIMIT 1
        ");
        $check_active_date_stmt->bind_param("ii", $user_id, $user_id);
        $check_active_date_stmt->execute();
        if ($check_active_date_stmt->get_result()->num_rows > 0) {
            $has_active_date = true;
        }
        $check_active_date_stmt->close();
    } catch (Exception $e) {
        $has_active_date = false;
    }
}

// =========================================================
// 🔒 [SECURITY CHECK 2] - တကယ် Couple ဖြစ်သွားပြီလား ဆိုတာကို စစ်ဆေးခြင်း
// =========================================================
$is_true_couple = false;
if ($user_id > 0) {
    try {
        $check_couple_stmt = $conn->prepare("
            SELECT couple_id 
            FROM couples_status 
            WHERE (user_one_id = ? OR user_two_id = ?) 
              AND (breakup_status = 'NONE' OR breakup_status IS NULL) 
            LIMIT 1
        ");
        $check_couple_stmt->bind_param("ii", $user_id, $user_id);
        $check_couple_stmt->execute();
        if ($check_couple_stmt->get_result()->num_rows > 0) {
            $is_true_couple = true;
        }
        $check_couple_stmt->close();
    } catch (Exception $e) {
        $is_true_couple = false;
    }
}

// =========================================================
// 🌟 🔔 NOTIFICATION BADGE COUNT (မဖတ်ရသေးသည့် Noti အရေအတွက်တွက်ခြင်း)
// =========================================================
$sidebar_noti_count = 0;
if ($user_id > 0) {
    try {
        $count_stmt = $conn->prepare("SELECT COUNT(*) as unread_total FROM notifications WHERE user_id = ? AND is_read = 0");
        $count_stmt->bind_param("i", $user_id);
        $count_stmt->execute();
        $sidebar_noti_count = $count_stmt->get_result()->fetch_assoc()['unread_total'];
        $count_stmt->close();
    } catch (Exception $e) {
        $sidebar_noti_count = 0;
    }
}

// MySqli Style ဖြင့် Sidebar Avatar ကို ဆွဲထုတ်ခြင်း
$top_avatar = "";
if ($user_id > 0) {
    try {
        $avatar_stmt = $conn->prepare("SELECT profile_photo FROM users WHERE id = ?");
        $avatar_stmt->bind_param("i", $user_id);
        $avatar_stmt->execute();
        $result = $avatar_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $top_avatar = $row['profile_photo'];
        }
        $avatar_stmt->close();
    } catch (Exception $e) {
        // Fail silently
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OneFate - Premium Home</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* 🎨 ROMANTIC SWEET PINK & MILKY WHITE THEME BACKGROUND */
        :root {
            --bg-gradient: linear-gradient(135deg, #fff5f7 0%, #fce4ec 100%); 
            --bg-card: #ffffff;         
            --primary-pink: #ff6584;    
            --primary-glowing: #ff3366; 
            --text-dark: #4a2831;       
            --text-muted: #9e7f86;      
            --border-color: #f7d6de;    
            --bg-hover: #fff0f3;        
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Roboto, sans-serif; }
        
        body { 
            background: var(--bg-gradient); 
            color: var(--text-dark); 
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            overflow-y: auto; 
        }

        .global-top-header { 
            width: 100%; 
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color); 
            padding: 12px 30px; 
            display: flex;
            justify-content: space-between; 
            align-items: center; 
            position: fixed; 
            top: 0; 
            left: 0; 
            z-index: 100; 
            height: 65px; 
            box-shadow: 0 4px 20px rgba(255, 101, 132, 0.05);
        }
        .global-top-header .brand-logo { 
            color: var(--primary-pink); 
            font-size: 26px; 
            font-weight: 900; 
            text-decoration: none; 
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 6px;
            text-shadow: 0 2px 4px rgba(255, 101, 132, 0.1);
        }
        .global-top-header .brand-logo i {
            font-size: 22px;
            animation: heartBeat 1.5s infinite alternate;
        }

        @keyframes heartBeat {
            0% { transform: scale(1); }
            100% { transform: scale(1.15); }
        }

        .header-right-actions { display: flex; align-items: center; gap: 16px; }
        .header-btn { 
            color: var(--text-dark); 
            font-size: 20px; 
            text-decoration: none; 
            position: relative; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            background: #ffffff;
            border: 1px solid var(--border-color);
            transition: all 0.2s ease-in-out; 
        }
        .header-btn:hover, .header-btn.active { color: white; background: var(--primary-pink); border-color: var(--primary-pink); box-shadow: 0 4px 12px rgba(255, 101, 132, 0.2); }
        .header-btn.active i { color: white; }
        
        .noti-badge { 
            background: var(--primary-glowing); 
            color: white; 
            font-size: 10px; 
            font-weight: bold; 
            padding: 2px 6px; 
            border-radius: 20px; 
            position: absolute; 
            top: -4px; 
            right: -4px; 
            box-shadow: 0 2px 6px rgba(255, 51, 102, 0.4); 
            border: 2px solid #ffffff;
        }

        .header-btn .user-avatar { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 2px solid var(--border-color); }
        .header-btn:hover .user-avatar { border-color: white; }

        .global-bottom-nav { 
            position: fixed; 
            bottom: 0; 
            left: 0; 
            width: 100%; 
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px);
            border-top: 1px solid var(--border-color); 
            z-index: 100; 
            height: 68px; 
            display: flex; 
            justify-content: space-around; 
            align-items: center; 
            padding-bottom: calc(env(safe-area-inset-bottom) / 2);
            box-shadow: 0 -4px 25px rgba(255, 101, 132, 0.06);
        }
        .nav-button-link { 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            justify-content: center; 
            color: var(--text-muted); 
            text-decoration: none; 
            font-size: 11px; 
            font-weight: 700; 
            gap: 4px; 
            flex: 1; 
            height: 100%; 
            position: relative; 
            transition: all 0.2s ease;
        }
        .nav-button-link i { font-size: 20px; transition: transform 0.2s ease; }
        .nav-button-link:hover { color: var(--primary-pink); }
        .nav-button-link:hover i { transform: translateY(-2px); }
        .nav-button-link.active { color: var(--primary-pink); }
        .nav-button-link.active i { color: var(--primary-pink); transform: scale(1.1); }
        
        .nav-noti-dot {
            position: absolute;
            top: 12px;
            right: 32%;
            width: 8px;
            height: 8px;
            background-color: var(--primary-glowing);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--primary-glowing);
            border: 1px solid #ffffff;
        }

        .main-layout { 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
            padding: 95px 24px 95px 24px; 
            align-items: center;
            width: 100%;
        }

        .content-frame { width: 100%; max-width: 680px; }

        .profile-container, .post-card, .discover-card, .custom-page-card { 
            background: var(--bg-card) !important; 
            border: 1px solid var(--border-color) !important; 
            border-radius: 20px !important; 
            padding: 26px; 
            box-shadow: 0 8px 24px rgba(255, 101, 132, 0.03) !important;
            color: var(--text-dark);
            margin-bottom: 24px;
        }

        .profile-header-flex { display: flex; align-items: center; gap: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px; }
        .profile-main-avatar { width: 85px; height: 85px; background: #fff0f3; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; color: var(--primary-pink); overflow: hidden; border: 3px solid var(--border-color); }
        .profile-main-avatar img { width: 100%; height: 100%; object-fit: cover; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group.full-width { grid-column: span 2; }
        .form-group label { font-size: 13px; font-weight: 700; color: var(--text-dark); }
        .form-group input, .form-group select, .form-group textarea { background: #fffcfd; border: 1px solid var(--border-color); padding: 12px; border-radius: 12px; color: var(--text-dark); font-size: 14px; outline: none; transition: border 0.2s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--primary-pink); box-shadow: 0 0 0 3px rgba(255,101,132,0.1); }
        .form-group input[readonly] { background: #fdf5f6; color: var(--text-muted); cursor: not-allowed; }
        
        .alert-box { padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-size: 13px; font-weight: 600; text-align: center; }
        .alert-box.success { background: #e6fced; color: #1ea24a; border: 1px solid #bbf7d0; }
        .alert-box.error { background: #ffebee; color: #d32f2f; border: 1px solid #ffcdd2; }
        
        .btn-save-profile, .romantic-btn { background: var(--primary-pink); color: white; border: none; padding: 14px; border-radius: 14px; font-weight: bold; font-size: 15px; cursor: pointer; transition: all 0.2s; display: block; text-align: center; text-decoration: none; width: 100%; box-shadow: 0 4px 12px rgba(255, 101, 132, 0.15); }
        .btn-save-profile:hover, .romantic-btn:hover { background: var(--primary-glowing); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(255, 101, 132, 0.25); }

        .discover-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 16px; }
        .discover-card { text-align: center; }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full-width { grid-column: span 1; }
            .main-layout { padding: 85px 14px 90px 14px; }
            .nav-noti-dot { right: 28%; }
        }
    </style>
</head>
<body>

    <header class="global-top-header">
        <a href="single_dashboard.php?page=home" class="brand-logo">
            <i class="fa-solid fa-heart"></i> OneFate
        </a>

        <div class="search-container" style="position: relative; flex: 1; max-width: 300px;">
    <i class="fa-solid fa-search" style="position: absolute; left: 12px; top: 12px; color: var(--primary-pink);"></i>
    <input type="text" id="live_search" placeholder="Search......." 
           style="width: 100%; padding: 8px 15px 8px 35px; border-radius: 20px; border: 1px solid var(--border-color); outline: none;">
    <div id="search_result_box" style="position: absolute; top: 45px; width: 100%; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); z-index: 1000; display: none; color: var(--text-dark);"></div>
</div>
        <div class="header-right-actions">
            
            <a href="single_dashboard.php?page=notifications" class="header-btn <?php echo $page == 'notifications' ? 'active' : ''; ?>">
                <i class="fa-solid fa-bell"></i>
                <?php if ($sidebar_noti_count > 0): ?>
                    <span class="noti-badge"><?php echo $sidebar_noti_count; ?></span>
                <?php endif; ?>
            </a>

            <a href="single_dashboard.php?page=profile" class="header-btn <?php echo $page == 'profile' ? 'active' : ''; ?>" title="My Profile">
                <?php if(!empty($top_avatar) && file_exists("../" . $top_avatar)): ?>
                    <img src="../<?php echo htmlspecialchars($top_avatar); ?>" class="user-avatar" alt="Avatar">
                <?php else: ?>
                    <i class="fa-solid fa-user-astronaut" style="font-size: 15px; color: var(--primary-pink);"></i>
                <?php endif; ?>
            </a>
            
            <a href="../auth/logout.php" class="header-btn" title="Logout" style="color: #d32f2f;">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </header>

    <nav class="global-bottom-nav">
        <a href="single_dashboard.php?page=home" class="nav-button-link <?php echo $page == 'home' ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            <span>Home</span>
        </a>
        <!-- <a href="single_dashboard.php?page=discover" class="nav-button-link <?php echo $page == 'discover' ? 'active' : ''; ?>">
            <i class="fa-solid fa-compass"></i>
            <span>Discover</span>
        </a> -->
        <a href="single_dashboard.php?page=post" class="nav-button-link <?php echo $page == 'post' ? 'active' : ''; ?>">
            <i class="fa-solid fa-square-plus"></i>
            <span>Post</span>
        </a>
        
        <a href="javascript:void(0);" onclick="handleDateChatClick('<?php echo $has_active_date ? 'true' : 'false'; ?>')" class="nav-button-link <?php echo $page == 'chat' ? 'active' : ''; ?>">
            <i class="fa-solid fa-heart-pulse"></i>
            <span>Date Chat</span>
            <span id="dateChatNotiDot" class="nav-noti-dot" style="display: none;"></span>
        </a>
        
        <a href="single_dashboard.php?page=friends" class="nav-button-link <?php echo $page == 'friends' ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-group"></i>
            <span>Friends</span>
        </a>
    </nav>

    <div class="main-layout">
        <div class="content-frame">
        
            <?php if ($page == 'home'): ?>

                <?php 
                    if (file_exists('./posts.php')) {
                        include './posts.php'; 
                    } else {
                        echo "<p style='color:red;'>Error: posts.php ဖိုင်ကို ရှာမတွေ့ပါ!</p>";
                    }
                ?>

                <?php elseif ($page == 'search'): ?>
                <?php 
                    if (file_exists('./search.php')) {
                        include './search.php'; 
                    } else {
                        echo "<p>Error: search.php file မတွေ့ပါဘူး။</p>";
                    }
                ?>

            <?php elseif ($page == 'profile'): ?>
                <?php 
                    if (file_exists('./profile.php')) {
                        include './profile.php'; 
                    } else {
                        echo "<p style='color:red;'>Error: profile.php ဖိုင်ကို ရှာမတွေ့ပါ!</p>";
                    }
                ?>

            <?php elseif ($page == 'discover'): ?>
                <div class="custom-page-card">
                    <h3 style="margin-bottom: 15px;"><i class="fa-solid fa-sparkles" style="color:var(--primary-pink);"></i> Discover New Matches</h3>
                    <div class="discover-grid">
                        <div class="discover-card">
                            <div style="width:70px; height:70px; background:#fff0f3; border-radius:50%; margin:0 auto 10px auto; display:flex; align-items:center; justify-content:center; color:var(--primary-pink); font-size:24px;"><i class="fa-solid fa-user-heart"></i></div>
                            <h4>Sweet User</h4>
                            <button style="background:var(--primary-pink); color:white; border:none; padding:8px 16px; border-radius:20px; font-weight:700; margin-top:10px; cursor:pointer; font-size:12px;">Connect</button>
                        </div>
                    </div>
                </div>

            <?php elseif ($page == 'post'): ?>
                <?php 
                    if (file_exists('./posts.php')) {
                        include './posts.php'; 
                    } else {
                        echo "<p style='color:red;'>Error: posts.php ဖိုင်ကို ရှာမတွေ့ပါ!</p>";
                    }
                ?>
            
            <?php elseif ($page == 'chat'): ?>
                <?php 
                    if ($has_active_date && file_exists('./chat.php')) {
                        include './chat.php'; 
                    } else {
                        echo "<div class='custom-page-card' style='text-align:center; padding:40px 20px;'>
                                <i class='fa-solid fa-heart-crack' style='font-size:54px; color:var(--primary-pink); margin-bottom:15px;'></i>
                                <h3>Date Chat သို့ ဝင်ရောက်ခွင့်မရှိပါ</h3>
                                <p style='margin-top:10px; font-size:14px; color:var(--text-muted);'>သင်သည် လက်ရှိအချိန်တွင် မည်သူတစ်ဦးတစ်ယောက်နှင့်မျှ Date ဖြစ်မနေသေးပါ။</p>
                                <a href='single_dashboard.php?page=discover' class='romantic-btn' style='display:inline-block; margin-top:20px; max-width:200px;'>Discover သို့သွားရန်</a>
                              </div>";
                    }
                ?>

            <?php elseif ($page == 'couple_dashboard'): ?>
                <?php 
                    if ($is_true_couple && file_exists('./couple_dashboard.php')) {
                        include './couple_dashboard.php'; 
                    } else {
                        echo "<div class='custom-page-card' style='text-align:center; padding:40px 20px;'>
                                <i class='fa-solid fa-heart-shield' style='font-size:54px; color:var(--primary-pink); margin-bottom:15px;'></i>
                                <h3>Couple Dashboard သို့ ဝင်ရောက်ခွင့်မရှိပါ</h3>
                                <p style='margin-top:10px; font-size:14px; color:var(--text-muted);'>သင်သည် အပြန်အလှန် Propose အောင်မြင်ထားသည့် Active Couple မဟုတ်သေးသဖြင့် ဤနေရာသို့ ဝင်ရောက်ခွင့်မရှိသေးပါ။ 🔒</p>
                                <a href='single_dashboard.php?page=chat' class='romantic-btn' style='display:inline-block; margin-top:20px; max-width:200px;'>Date Chat သို့သွားရန်</a>
                              </div>";
                    }
                ?>

            <?php elseif ($page == 'notifications'): ?>
                <?php 
                    if (file_exists('./noti.php')) {
                        include './noti.php'; 
                    } else {
                        echo "<p style='color:red;'>Error: noti.php ဖိုင်ကို ရှာမတွေ့ပါ!</p>";
                    }
                ?>

            <?php elseif ($page == 'friends'): ?>
                <?php 
                    if (file_exists('./friends.php')) {
                        include './friends.php'; 
                    } else {
                        echo "<p style='color:red;'>Error: friends.php ဖိုင်ကို ရှာမတွေ့ပါ !</p>";
                    }
                ?>

            <?php elseif ($page == 'view_profile'): ?>
                <?php 
                    if (file_exists('./view_profile.php')) {
                        include './view_profile.php'; 
                    } else {
                        echo "<p style='color:red;'>Error: view_profile.php ဖိုင်ကို ရှာမတွေ့ပါ!</p>";
                    }
                ?>
            
            <?php endif; ?>

        </div>
    </div>

    <script>
        function handleDateChatClick(hasDate) {
            if (hasDate === 'true') {
                window.location.href = "single_dashboard.php?page=chat";
            } else {
                alert("စိတ်မကောင်းပါဘူး ! သင်သည် လက်ရှိအချိန်တွင် အပြန်အလှန်လက်ခံထားသော Active Date မရှိသေးသဖြင့် Date Chat စနစ်ကို အသုံးပြု၍မရသေးပါခင်ဗျာ။ 💖");
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            const urlParams = new URLSearchParams(window.location.search);
            const currentPage = urlParams.get('page');

            function checkDateChatNotification() {
                if (currentPage === 'chat') {
                    const notiDot = document.getElementById('dateChatNotiDot');
                    if (notiDot) notiDot.style.display = 'none';
                    return; 
                }

                fetch('check_date_noti.php')
                .then(res => res.json())
                .then(data => {
                    const notiDot = document.getElementById('dateChatNotiDot');
                    if (notiDot) {
                        if (data.status === 'success' && data.unread === true) {
                            notiDot.style.display = 'block'; 
                        } else {
                            notiDot.style.display = 'none';
                        }
                    }
                })
                .catch(err => console.error("Error checking date chat notification:", err));
            }

            checkDateChatNotification();
            setInterval(checkDateChatNotification, 3000); 
        });

        document.getElementById('live_search').addEventListener('input', function() {
    let query = this.value;
    let resultBox = document.getElementById('search_result_box');

    if (query.length > 0) {
        // search_ajax.php ကို လှမ်းခေါ်ခြင်း
        fetch('search_ajax.php?q=' + encodeURIComponent(query))
        .then(response => response.text())
        .then(data => {
            resultBox.style.display = 'block';
            resultBox.innerHTML = data;
        });
    } else {
        resultBox.style.display = 'none';
    }
});

// အပြင်ဘက်ကို နှိပ်ရင် ရလဒ်ပုံး ပျောက်သွားအောင်
document.addEventListener('click', function(e) {
    if (!document.getElementById('live_search').contains(e.target)) {
        document.getElementById('search_result_box').style.display = 'none';
    }
});
    </script>
</body>
</html>