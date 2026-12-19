<?php
// user/manage_movies.php
if (!defined('ONEFATE_ADMIN')) { exit('No direct script access allowed'); }

// 🔗 DATABASE CONNECTION စစ်ဆေးခြင်း
if (!isset($conn)) {
    if (file_exists('../config/db.php')) { require_once '../config/db.php'; } 
    elseif (file_exists('config/db.php')) { require_once 'config/db.php'; }
}

$message = "";
$message_type = "";

// 📥 ၁။ MOVIE အသစ်ထည့်ခြင်းနှင့် (IMAGE & VIDEO) UPLOAD LOGIC
if (isset($_POST['add_movie'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $genre = $conn->real_escape_string($_POST['genre']);
    $duration_mins = intval($_POST['duration_mins']);
    $description = $conn->real_escape_string($_POST['description']);

    $thumbnail_path = ""; 
    $movie_url_path = "";
    $upload_error = false;

    // 📸 (က) THUMBNAIL IMAGE UPLOAD PROCESS
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] == 0) {
        $img_extensions = ['jpg', 'jpeg', 'png', 'webp'];
        $img_name = $_FILES['thumbnail']['name'];
        $img_tmp = $_FILES['thumbnail']['tmp_name'];
        $img_ext = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
        
        if (in_array($img_ext, $img_extensions)) {
            $img_dir = '../uploads/';
            if (!is_dir($img_dir)) { mkdir($img_dir, 0755, true); }
            
            $new_img_name = "thumb_" . time() . "_" . uniqid() . "." . $img_ext;
            if (move_uploaded_file($img_tmp, $img_dir . $new_img_name)) {
                $thumbnail_path = "uploads/" . $new_img_name; // Database path (relative)
            } else {
                $message = "❌ Cover ဓာတ်ပုံအား Upload တင်ရာတွင် အမှားအယွင်းရှိနေပါသည်။";
                $message_type = "danger";
                $upload_error = true;
            }
        } else {
            $message = "⚠️ JPG, JPEG, PNG, WEBP ဖိုင်အမျိုးအစားများသာ Cover အဖြစ် လက်ခံပါသည်။";
            $message_type = "warning";
            $upload_error = true;
        }
    } else {
        $message = "⚠️ Movie Cover ဓာတ်ပုံ ရွေးချယ်ပေးရန် လိုအပ်ပါသည်။";
        $message_type = "warning";
        $upload_error = true;
    }

    // 🎬 (ခ) MOVIE VIDEO FILE UPLOAD PROCESS
    if (!$upload_error && isset($_FILES['movie_file']) && $_FILES['movie_file']['error'] == 0) {
        $video_extensions = ['mp4', 'mkv', 'mov', 'webm'];
        $video_name = $_FILES['movie_file']['name'];
        $video_tmp = $_FILES['movie_file']['tmp_name'];
        $video_ext = strtolower(pathinfo($video_name, PATHINFO_EXTENSION));
        
        if (in_array($video_ext, $video_extensions)) {
            $video_dir = '../uploads/';
            if (!is_dir($video_dir)) { mkdir($video_dir, 0755, true); }
            
            $new_video_name = "video_" . time() . "_" . uniqid() . "." . $video_ext;
            if (move_uploaded_file($video_tmp, $video_dir . $new_video_name)) {
                $movie_url_path = "uploads/" . $new_video_name; // Database path (relative)
            } else {
                $message = "❌ ဗီဒီယိုဖိုင်အား ဆာဗာပေါ်သို့ ရွှေ့ပြောင်းရာတွင် အမှားအယွင်းရှိနေပါသည်။";
                $message_type = "danger";
                $upload_error = true;
            }
        } else {
            $message = "⚠️ MP4, MKV, MOV, WEBM ဗီဒီယိုဖိုင်အမျိုးအစားများသာ လက်ခံပါသည်။";
            $message_type = "warning";
            $upload_error = true;
        }
    } else if (!$upload_error) {
        if (!empty($_POST['movie_url_link'])) {
            $movie_url_path = $conn->real_escape_string($_POST['movie_url_link']);
        } else {
            $message = "⚠️ ရုပ်ရှင်ဗီဒီယိုဖိုင် Upload တင်ပါ သို့မဟုတ် Stream URL ထည့်ပေးပါ။";
            $message_type = "warning";
            $upload_error = true;
        }
    }
    
    // 💾 DATABASE ထဲသို့ ဒေတာ သိမ်းဆည်းခြင်း
    if (!$upload_error) {
        if (!empty($title) && !empty($thumbnail_path) && !empty($movie_url_path)) {
            $insert_query = "INSERT INTO movies (title, thumbnail, movie_url, genre, duration_mins, description) 
                             VALUES ('$title', '$thumbnail_path', '$movie_url_path', '$genre', $duration_mins, '$description')";
            
            if ($conn->query($insert_query)) {
                $message = "🎉 ရုပ်ရှင်ဖိုင်နှင့် အချက်အလက်များအားလုံးကို ဒေတာဘေ့စ်ထဲသို့ အောင်မြင်စွာ တင်ပြီးပါပြီ bro!";
                $message_type = "success";
            } else {
                $message = "❌ Database Error: " . $conn->error;
                $message_type = "danger";
            }
        } else {
            $message = "⚠️ လိုအပ်သော ဒေတာအချက်အလက်များ မပြည့်စုံသေးပါဗျာ။";
            $message_type = "warning";
        }
    }
}

// 🗑 ၂။ MOVIE ပြန်ဖျက်ခြင်း LOGIC
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $movie_id = intval($_GET['id']);
    
    $file_res = $conn->query("SELECT thumbnail, movie_url FROM movies WHERE movie_id = $movie_id");
    if ($file_res && $row = $file_res->fetch_assoc()) {
        // ဖိုင်လမ်းကြောင်းမှန်ကို ရှာပြီး ဖျက်ခြင်း (DB ထဲမှာ 'uploads/...' ရှိနေ၍ '../' ထပ်ဖြည့်သည်)
        if (strpos($row['thumbnail'], 'uploads/') === 0) { unlink("../" . $row['thumbnail']); }
        if (strpos($row['movie_url'], 'uploads/') === 0) { unlink("../" . $row['movie_url']); }
    }
    
    $delete_query = "DELETE FROM movies WHERE movie_id = $movie_id";
    if ($conn->query($delete_query)) {
        echo "<script>window.location.href='admin_dashboard.php?page=manage_movies';</script>";
        exit;
    }
}

// 📊 ၃။ MOVIES စာရင်းအား DATABASE မှ ဆွဲထုတ်ခြင်း
$movies_list = [];
$res = $conn->query("SELECT * FROM movies ORDER BY movie_id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $movies_list[] = $row;
    }
}
?>

<div style="font-family: 'Segoe UI', Roboto, sans-serif; color: #333;">
    <h2 style="color: var(--primary); margin-bottom: 20px; font-weight: 700;">
        <i class="fa-solid fa-film"></i> Movie Dates Directory System
    </h2>

    <?php if (!empty($message)): ?>
        <div style="padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 600;
            <?php 
                if($message_type === 'success') echo 'background: #d4edda; color: #155724; border: 1px solid #c3e6cb;';
                elseif($message_type === 'warning') echo 'background: #fff3cd; color: #856404; border: 1px solid #ffeeba;';
                else echo 'background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;';
            ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; align-items: start;">
        <div style="background: #ffffff; padding: 24px; border-radius: 20px; border: 1px solid var(--border-color); box-shadow: 0 4px 15px rgba(255, 71, 126, 0.02);">
            <h3 style="font-size: 16px; font-weight: 700; color: var(--text-main); margin-bottom: 18px;">
                <i class="fa-solid fa-circle-plus" style="color: var(--primary);"></i> Add New Movie (Live Upload)
            </h3>
            <form action="" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 14px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">Movie Title *</label>
                    <input type="text" name="title" required placeholder="ဥပမာ - Lu Lair Gyi" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">Thumbnail Cover Image *</label>
                    <input type="file" name="thumbnail" required accept="image/*" style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; background: #fafafa;">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">Upload Movie File (.mp4) *</label>
                    <input type="file" name="movie_file" accept="video/mp4,video/x-matroska,video/*" style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; background: #fafafa; margin-bottom: 5px;">
                    <span style="font-size: 11px; color: #888; display: block;">သို့မဟုတ် အင်တာနက် Link ရှိရင် အောက်တွင် ထည့်ပါ</span>
                    <input type="url" name="movie_url_link" placeholder="https://stream.com/video.mp4" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; margin-top: 5px;">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">Genre</label>
                        <input type="text" name="genre" value="Romantic" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">Duration (Mins)</label>
                        <input type="number" name="duration_mins" value="120" style="width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none;">
                    </div>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #555; margin-bottom: 5px;">Description</label>
                    <textarea name="description" rows="3" placeholder="ဒီဇာတ်လမ်းလေးကတော့..." style="width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 10px; font-size: 14px; outline: none; resize: none;"></textarea>
                </div>
                <button type="submit" name="add_movie" style="background: var(--primary); color: white; border: none; padding: 12px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; margin-top: 5px;">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Upload တင်ပြီး သိမ်းမည်
                </button>
            </form>
        </div>

        <div style="background: #ffffff; padding: 24px; border-radius: 20px; border: 1px solid var(--border-color); box-shadow: 0 4px 15px rgba(255, 71, 126, 0.02);">
            <h3 style="font-size: 16px; font-weight: 700; color: var(--text-main); margin-bottom: 18px;">
                <i class="fa-solid fa-clapperboard" style="color: var(--primary);"></i> Movies List (စုစုပေါင်း: <?php echo count($movies_list); ?> ကား)
            </h3>
            <div class="table-responsive" style="max-height: 550px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--border-color); text-align: left;">
                            <th style="padding-bottom: 10px;">Cover</th>
                            <th style="padding-bottom: 10px;">Movie Title</th>
                            <th style="padding-bottom: 10px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movies_list as $movie): 
                            $image_src = "../" . $movie['thumbnail'];
                            $video_src = (strpos($movie['movie_url'], 'http') === 0) ? $movie['movie_url'] : "../" . $movie['movie_url'];
                        ?>
                            <tr style="border-bottom: 1px solid #f1f1f1;">
                                <td style="padding: 10px 0;">
                                    <img src="<?php echo htmlspecialchars($image_src); ?>" style="width: 50px; height: 70px; object-fit: cover; border-radius: 6px;">
                                </td>
                                <td style="padding: 10px;">
                                    <strong><?php echo htmlspecialchars($movie['title']); ?></strong><br>
                                    <a href="<?php echo htmlspecialchars($video_src); ?>" target="_blank" style="font-size: 11px; color: #36a2eb;">Play</a>
                                </td>
                                <td style="text-align: center;">
                                    <a href="admin_dashboard.php?page=manage_movies&action=delete&id=<?php echo $movie['movie_id']; ?>" 
                                       onclick="return confirm('သေချာလား?')">🗑️</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>