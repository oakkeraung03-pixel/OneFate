<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session ကို စတင်ပါ (session_start() မပါသေးပါက)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php';

// Session ထဲတွင် user_id ရှိမရှိ စစ်ဆေးပါ
if (!isset($_SESSION['user_id'])) {
    die("<script>alert('ကျေးဇူးပြု၍ Login ပြန်ဝင်ပါ။'); window.location.href = '../auth/login.php';</script>");
}

if (isset($_POST['submit_post'])) {
    $content = mysqli_real_escape_string($conn, $_POST['content']);
    
    // 💡 Session မှ admin user_id ကို ယူခြင်း
    $user_id = $_SESSION['user_id']; 
    
    $image_path = "";

    // 3. ပုံဖိုင် Upload လုပ်ခြင်း
    if (!empty($_FILES['post_image']['name'])) {
        $target_dir = "../uploads/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_extension = strtolower(pathinfo($_FILES["post_image"]["name"], PATHINFO_EXTENSION));
        $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;

        if (move_uploaded_file($_FILES["post_image"]["tmp_name"], $target_file)) {
            $image_path = $new_filename; 
        }
    }

    // 4. Database ထဲကို Insert လုပ်ခြင်း
    // အရေးကြီး: $user_id သည် session မှရလာသော သက်ဆိုင်ရာ user_id ဖြစ်ရမည်
    $sql = "INSERT INTO posts (user_id, content, image_url, visibility) VALUES ('$user_id', '$content', '$image_path', 'public')";
    
    if ($conn->query($sql)) {
        echo "<script>
                alert('Post တင်ခြင်း အောင်မြင်ပါသည်။');
                window.location.href = 'admin_dashboard.php?page=posts';
              </script>";
    } else {
        // Error ဖြစ်ပါက အကြောင်းရင်းကို alert တွင် ပြပေးမည်
        echo "<script>
                alert('Database Error: " . addslashes($conn->error) . "');
                window.history.back();
              </script>";
    }
}
?>