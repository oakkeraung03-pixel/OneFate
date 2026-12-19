<?php
// Error တွေကို ဖုံးမထားဘဲ အကုန်ပြခိုင်းရန်
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// 🛠️ db.php တကယ်ရှိမည့် နေရာလမ်းကြောင်းများ (မင်းရဲ့ project folder တည်ဆောက်ပုံအပေါ်မူတည်သည်)
$possible_paths = [
    '../db.php',                // user folder ရဲ့ အပြင်ဘက် (OneFate အောက်မှာရှိရင်)
    'db.php',                   // user folder ထဲမှာပဲ ရှိနေရင်
    '../../db.php',             // ထပ်ဆင့် folder အောက်မှာရှိရင်
    '../config/db.php',         // config folder ထဲမှာရှိရင်
    $_SERVER['DOCUMENT_ROOT'] . '/OneFate/db.php' // Absolute path
];

$connected = false;
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        include $path;
        $connected = true;
        break;
    }
}

header('Content-Type: application/json');

// Session ထဲမှာ user_id ရှိမရှိ စစ်ဆေးခြင်း
$user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

if ($user_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized user session']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $comment_text = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';

    if ($post_id > 0 && !empty($comment_text)) {
        // $conn variable ရှိမရှိ သေချာစစ်ရန်
        if (!$connected || !isset($conn)) {
            echo json_encode(['status' => 'error', 'message' => 'Database connection failed: db.php not found or $conn is not set']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, comment_text) VALUES (?, ?, ?)");
        if (!$stmt) {
            echo json_encode(['status' => 'error', 'message' => 'Prepare failed: ' . $conn->error]);
            exit;
        }

        $stmt->bind_param("iis", $post_id, $user_id, $comment_text);
        
        if ($stmt->execute()) {
            // ၁။ Comment မန့်တဲ့သူရဲ့ username ကို ယူရန်
            $u_stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
            $u_stmt->bind_param("i", $user_id);
            $u_stmt->execute();
            $u_res = $u_stmt->get_result();
            $user_data = $u_res->fetch_assoc();
            $u_stmt->close();

            $username = $user_data ? $user_data['username'] : 'Unknown';

            // ၂။ Post ပိုင်ရှင်ဆီသို့ Notification ပို့ရန်
            $post_owner_query = $conn->prepare("SELECT user_id FROM posts WHERE post_id = ?");
            $post_owner_query->bind_param("i", $post_id);
            $post_owner_query->execute();
            $owner_res = $post_owner_query->get_result();
            
            if ($owner_row = $owner_res->fetch_assoc()) {
                $post_owner_id = $owner_row['user_id'];

                // ကိုယ့် Post ကို ကိုယ်ပြန်မန့်ရင် Noti မပို့ရန် (တခြားသူဆိုမှ ပို့မည်)
                if ($post_owner_id != $user_id) {
                    $notif_type = 'COMMENT';
                    $notif_title = 'New Comment';
                    $notif_message = $username . ' commented on your post.';

                    $notif_stmt = $conn->prepare("
                        INSERT INTO notifications (user_id, sender_id, type, title, message, is_read, created_at) 
                        VALUES (?, ?, ?, ?, ?, 0, NOW())
                    ");
                    $notif_stmt->bind_param("iisss", $post_owner_id, $user_id, $notif_type, $notif_title, $notif_message);
                    $notif_stmt->execute();
                    $notif_stmt->close();
                }
            }
            $post_owner_query->close();

            // ၃။ Client ဘက်သို့ အောင်မြင်ကြောင်း JSON ပြန်ပေးရန်
            echo json_encode([
                'status' => 'success',
                'username' => $username,
                'comment_text' => htmlspecialchars($comment_text)
            ]);
            exit;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Execute failed: ' . $stmt->error]);
            exit;
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Post ID or comment text is missing']);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}