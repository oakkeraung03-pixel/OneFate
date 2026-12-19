<?php
// user/update_post.php
ob_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// DB Config ချိတ်ဆက်မှု စစ်ဆေးခြင်း
if (file_exists('../config.php')) {
    require_once '../config.php';
} elseif (file_exists('../config/db.php')) {
    require_once '../config/db.php';
} else {
    die("Database connection failed in update_post.php");
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update_post'])) {
    $p_id = intval($_POST['post_id']);
    $updated_content = trim($_POST['updated_content']);
    
    $uploaded_images = [];
    $has_new_images = false;

    // 📸 ဓာတ်ပုံအသစ်များ အမှန်တကယ် ပါမပါ စစ်ဆေးခြင်း
    if (isset($_FILES['update_images']) && !empty($_FILES['update_images']['name'][0])) {
        $files = $_FILES['update_images'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $total_files = min(count($files['name']), 5); // အများဆုံး ၅ ပုံအထိ

        for ($i = 0; $i < $total_files; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $file_tmp = $files['tmp_name'][$i];
                $file_name = $files['name'][$i];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (in_array($file_ext, $allowed)) {
                    // ပုံအမည် မထပ်အောင် User ID + Time ဆင်ပေးခြင်း
                    $new_file_name = "post_" . $user_id . "_" . time() . "_upd_" . $i . "." . $file_ext;
                    if (move_uploaded_file($file_tmp, '../uploads/' . $new_file_name)) {
                        $uploaded_images[] = 'uploads/' . $new_file_name;
                        $has_new_images = true;
                    }
                }
            }
        }
    }

    // စာသား သို့မဟုတ် ဓာတ်ပုံ အနည်းဆုံး တစ်ခုခု ရှိရမည်
    if (!empty($updated_content) || $has_new_images) {
        
        if ($has_new_images) {
            // ပုံအသစ်ပါလာလျှင်: content ရော image_url ပါ update လုပ်မည်
            $image_url_str = implode(',', $uploaded_images);
            $update_stmt = $conn->prepare("UPDATE posts SET content = ?, image_url = ? WHERE post_id = ? AND user_id = ?");
            $update_stmt->bind_param("ssii", $updated_content, $image_url_str, $p_id, $user_id);
        } else {
            // ပုံအသစ်မပါလာလျှင်: စာသားတစ်ခုတည်းကိုသာ update လုပ်မည် (ပုံဟောင်းအတိုင်းကျန်ခဲ့မည်)
            $update_stmt = $conn->prepare("UPDATE posts SET content = ? WHERE post_id = ? AND user_id = ?");
            $update_stmt->bind_param("sii", $updated_content, $p_id, $user_id);
        }
        
        if ($update_stmt->execute()) {
            $update_stmt->close();
            header("Location: single_dashboard.php?page=home");
            exit;
        } else {
            $update_stmt->close();
            header("Location: single_dashboard.php?page=home&error=failed_to_update");
            exit;
        }
    } else {
        header("Location: single_dashboard.php?page=home&error=empty_content");
        exit;
    }
} else {
    header("Location: single_dashboard.php?page=home");
    exit;
}
ob_end_flush();
?>