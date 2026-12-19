<?php
// ⚠️ single_dashboard.php ထဲမှာ include လုပ်မှာဖြစ်လို့ session_start() နဲ့ auth check တွေကို ဒီမှာ ထပ်ရေးစရာမလိုတော့ပါဘူး။

global $conn; // single_dashboard.php ထဲက $conn ကို လှမ်းယူသုံးခြင်း

$update_success = false;
$update_error = "";
$user_id = $_SESSION['user_id'];

// 🌟 PROFILE UPDATE & PHOTO & MAP LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['page']) && $_GET['page'] === 'profile') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : ''; // 👈 Username လက်ခံခြင်း
    $gender = isset($_POST['gender']) ? $_POST['gender'] : 'OTHER';
    $bio = isset($_POST['bio']) ? trim($_POST['bio']) : '';
    $location = isset($_POST['location']) ? trim($_POST['location']) : '';
    $birth_date = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
    $birth_day_name = isset($_POST['birth_day_name']) ? $_POST['birth_day_name'] : '';
    
    // Live Map မှ ရရှိလာမည့် ညွှန်းကိန်းများ
    $latitude = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? $_POST['longitude'] : null;
    
    $profile_photo = isset($_POST['old_profile_photo']) ? $_POST['old_profile_photo'] : '';

    // Password Change Logic
if (isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // Database မှ လက်ရှိ Password Hash ကို စစ်ဆေးခြင်း
    $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?"); // password အစား password_hash ကိုသုံးမည်
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $db_pass = $row['password_hash']; // password_hash ကို ပြန်ယူခြင်း
    $stmt->close();

    if (!password_verify($current_pass, $db_pass)) {
        $update_error = "လက်ရှိ Password မှားယွင်းနေပါသည်။";
    } elseif ($new_pass !== $confirm_pass) {
        $update_error = "Password အသစ်နှစ်ခု မတူညီပါ။";
    } else {
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        // Database ထဲသို့ password_hash အသစ်ကို သိမ်းဆည်းခြင်း
        $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?"); // password အစား password_hash ကိုသုံးမည်[cite: 1]
        $update_stmt->bind_param("si", $hashed_pass, $user_id);
        if ($update_stmt->execute()) {
            $update_success = true; // အောင်မြင်ကြောင်းပြရန်
        }
        $update_stmt->close();
    }
}
    

    // 🛑 Validation: Username မဖြစ်မနေ ထည့်ခိုင်းခြင်း
    if (empty($username)) {
        $update_error = "User Name ဖြည့်စွက်ရန် လိုအပ်ပါသည် bro!";
    } else {
        try {
            // 🛑 Validation: တခြားသူတွေ ယူထားပြီးသား User Name ဖြစ်နေလား စစ်ဆေးခြင်း
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $check_stmt->bind_param("si", $username, $user_id);
            $check_stmt->execute();
            $check_stmt->store_result();
            
            if ($check_stmt->num_rows > 0) {
                $update_error = "ဒီ User Name ကို တခြားသူတစ်ယောက် ယူထားပြီးသား ဖြစ်နေလို့ တခြားနာမည်တစ်ခု ပြောင်းပေးပါ bro!";
            }
            $check_stmt->close();

            // Error မရှိမှသာ Database ထဲ Update လုပ်မည်
            if (empty($update_error)) {
                // 📸 Photo Upload Handler
                if (isset($_FILES['profile_photo_file']) && $_FILES['profile_photo_file']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp_path = $_FILES['profile_photo_file']['tmp_name'];
                    $file_name = $_FILES['profile_photo_file']['name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

                    if (in_array($file_ext, $allowed_extensions)) {
                        $new_file_name = "user_" . $user_id . "_" . time() . "." . $file_ext;
                        
                        if (move_uploaded_file($file_tmp_path, '../uploads/' . $new_file_name)) {
                            $profile_photo = 'uploads/' . $new_file_name;
                        }
                    }
                }

                // 📝 Database SQL Update လုပ်ခြင်း (username အသစ်ပါ ထည့်သွင်းထားသည်)
                $stmt = $conn->prepare("UPDATE users SET username = ?, gender = ?, bio = ?, profile_photo = ?, location = ?, birth_date = ?, birth_day_name = ?, latitude = ?, longitude = ? WHERE id = ?");
                $stmt->bind_param("sssssssddi", $username, $gender, $bio, $profile_photo, $location, $birth_date, $birth_day_name, $latitude, $longitude, $user_id);
                
                if ($stmt->execute()) {
                    $update_success = true;
                    // Sidebar နဲ့ Header မှာပါ နာမည်နဲ့ Avatar ချက်ချင်း လိုက်ပြောင်းသွားအောင် Session တွေကိုပါ Update လုပ်ပေးလိုက်မယ် bro
                    $_SESSION['username'] = $username;
                    $top_avatar = $profile_photo; 
                } else {
                    $update_error = "Update မအောင်မြင်ပါ: " . $stmt->error;
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            $update_error = "Error: " . $e->getMessage();
        }
    }
}

// PROFILE DATA FETCHING (Form ထဲမှာ Data ဟောင်းတွေ ပြန်ပြဖို့ ဆွဲထုတ်ခြင်း)
$user_data = [];
try {
    $stmt = $conn->prepare("SELECT username, email, role, status, birth_date, birth_day_name, gender, bio, profile_photo, location, latitude, longitude FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();
} catch (Exception $e) {
    $update_error = "Data ဆွဲထုတ်ရာတွင် အဆင်မပြေပါ: " . $e->getMessage();
}

// Map အတွက် default coordinate သတ်မှတ်ခြင်း (မရှိပါက ရန်ကုန်ကို ဗဟိုပြုထားမည်)
$default_lat = !empty($user_data['latitude']) ? $user_data['latitude'] : 16.8409;
$default_lng = !empty($user_data['longitude']) ? $user_data['longitude'] : 96.1735;
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    #liveMap {
        width: 100%;
        height: 300px;
        border-radius: 12px;
        border: 1px solid #282828;
        margin-top: 8px;
    }
    /* Profile Posts Feed သီးသန့် Style */
    .profile-posts-section { max-width: 600px; width: 100%; margin: 40px auto 20px auto; display: flex; flex-direction: column; gap: 20px; }
    .profile-post-card { background: #181818; border: 1px solid #282828; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 14px; }
</style>

<h2>Edit Profile</h2>

<div class="profile-container">
    <?php if ($update_success): ?>
        <div class="alert-box success"><i class="fa-solid fa-circle-check"></i> Profile၊ User Name နှင့် Live Location ကို သိမ်းဆည်းပြီးပါပြီ bro!</div>
    <?php endif; ?>
    <?php if (!empty($update_error)): ?>
        <div class="alert-box error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $update_error; ?></div>
    <?php endif; ?>

    <div class="profile-header-flex">
        <div class="profile-main-avatar">
            <?php if(!empty($user_data['profile_photo']) && file_exists("../" . $user_data['profile_photo'])): ?>
                <img src="../<?php echo htmlspecialchars($user_data['profile_photo']); ?>" alt="Profile">
            <?php else: ?>
                <i class="fa-solid fa-user"></i>
            <?php endif; ?>
        </div>
        <div>
            <h3><?php echo htmlspecialchars($user_data['username'] ?? $user_name); ?></h3>
            <!-- <p style="color: #ff4757; font-size: 13px; font-weight: bold; margin-top: 4px; text-transform: uppercase;">
                ROLE: <?php echo htmlspecialchars($user_data['role'] ?? 'USER'); ?>
            </p> -->
        </div>
    </div>

    <form action="single_dashboard.php?page=profile" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 20px;">
        <input type="hidden" name="old_profile_photo" value="<?php echo htmlspecialchars($user_data['profile_photo'] ?? ''); ?>">
        
        <input type="hidden" name="latitude" id="map_lat" value="<?php echo $default_lat; ?>">
        <input type="hidden" name="longitude" id="map_lng" value="<?php echo $default_lng; ?>">

        <div class="form-grid">
            <!-- 🌟 ပြင်ဆင်လိုက်သော နေရာ: User Name Input Field ကို အပေါ်ဆုံးမှာ ထည့်ပေးထားပါတယ် -->
            <div class="form-group">
                <label>User Name</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" required placeholder="Enter new username">
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" readonly style="background-color: #222; color: #888; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Gender</label>
                <select name="gender">
                    <option value="MALE" <?php echo (isset($user_data['gender']) && $user_data['gender'] === 'MALE') ? 'selected' : ''; ?>>Male</option>
                    <option value="FEMALE" <?php echo (isset($user_data['gender']) && $user_data['gender'] === 'FEMALE') ? 'selected' : ''; ?>>Female</option>
                    <option value="OTHER" <?php echo (isset($user_data['gender']) && $user_data['gender'] === 'OTHER') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Birth Date</label>
                <input type="date" name="birth_date" value="<?php echo htmlspecialchars($user_data['birth_date'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label>Birth Day Name (နေ့နံ)</label>
                <select name="birth_day_name">
                    <option value="Sunday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Sunday') ? 'selected' : ''; ?>>တနင်္ဂနွေ</option>
                    <option value="Monday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Monday') ? 'selected' : ''; ?>>တနင်္လာ</option>
                    <option value="Tuesday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Tuesday') ? 'selected' : ''; ?>>အင်္ဂါ</option>
                    <option value="Wednesday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Wednesday') ? 'selected' : ''; ?>>ဗုဒ္ဓဟူး</option>
                    <option value="Thursday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Thursday') ? 'selected' : ''; ?>>ကြာသပတေး</option>
                    <option value="Friday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Friday') ? 'selected' : ''; ?>>သောကြာ</option>
                    <option value="Saturday" <?php echo (isset($user_data['birth_day_name']) && $user_data['birth_day_name'] === 'Saturday') ? 'selected' : ''; ?>>စနေ</option>
                </select>
            </div>

            <div class="form-group">
                <label>Location Text (တည်နေရာအမည်)</label>
                <input type="text" name="location" id="locationName" value="<?php echo htmlspecialchars($user_data['location'] ?? ''); ?>" placeholder="e.g., Yangon, Myanmar">
            </div>

            <div class="form-group">
                <label>Upload Profile Photo</label>
                <input type="file" name="profile_photo_file" accept="image/*" style="padding: 8px;">
            </div>

            <div class="form-group full-width">
                <label><i class="fa-solid fa-map-location-dot" style="color:#ff4757;"></i> Live Map Selector (မြေပုံပေါ်တွင် ကလစ်နှိပ်ပါ)</label>
                <div id="liveMap"></div>
            </div>

            <div class="form-group full-width">
                <label>Biography</label>
                <textarea name="bio"><?php echo htmlspecialchars($user_data['bio'] ?? ''); ?></textarea>
            </div>
        </div>

        <button type="submit" class="btn-save-profile"><i class="fa-solid fa-floppy-disk"></i> Save Profile & Live Location</button>
        <div style="margin-top: 30px; border-top: 1px solid #282828; padding-top: 20px;">
    <h4 style="color: #fff; margin-bottom: 15px;">Change Password</h4>
    
    <!-- Password Fields များကို class ပေးထားပါ -->
    <div class="form-group" style="position: relative;">
        <label>Current Password</label>
        <input type="password" name="current_password" id="current_pass" placeholder="Old Password">
        <i class="fa-solid fa-eye" onclick="togglePass('current_pass', this)" style="position: absolute; right: 10px; top: 38px; cursor: pointer; color: #888;"></i>
    </div>
    
    <div class="form-group" style="position: relative;">
        <label>New Password</label>
        <input type="password" name="new_password" id="new_pass" placeholder="New Password">
        <i class="fa-solid fa-eye" onclick="togglePass('new_pass', this)" style="position: absolute; right: 10px; top: 38px; cursor: pointer; color: #888;"></i>
    </div>
    
    <div class="form-group" style="position: relative;">
        <label>Confirm New Password</label>
        <input type="password" name="confirm_password" id="confirm_pass" placeholder="Confirm Password">
        <i class="fa-solid fa-eye" onclick="togglePass('confirm_pass', this)" style="position: absolute; right: 10px; top: 38px; cursor: pointer; color: #888;"></i>
    </div>

    <button type="submit" name="change_password" class="btn-save-profile" style="background: #ff4757;">
        <i class="fa-solid fa-key"></i> Update Password
    </button>
</div>
    </form>
</div>

<div class="profile-posts-section">
    <h3 style="color: #fff; font-size: 18px; font-weight: 600; margin-bottom: 5px; display: flex; align-items: center; gap: 10px;">
        <i class="fa-regular fa-images" style="color: #ff4757;"></i> သင်တင်ခဲ့သော Post များ
    </h3>
    
    <?php
    try {
        $my_posts_query = "SELECT posts.*, users.username, users.profile_photo 
                           FROM posts 
                           JOIN users ON posts.user_id = users.id 
                           WHERE posts.user_id = ? 
                           ORDER BY posts.created_at DESC";
                           
        $my_posts_stmt = $conn->prepare($my_posts_query);
        $my_posts_stmt->bind_param("i", $user_id);
        $my_posts_stmt->execute();
        $my_posts_result = $my_posts_stmt->get_result();

        if ($my_posts_result && $my_posts_result->num_rows > 0) {
            while ($post_data = $my_posts_result->fetch_assoc()) {
                $p_id = $post_data['post_id'];
                
                $like_cnt_stmt = $conn->prepare("SELECT COUNT(*) as total FROM post_reactions WHERE post_id = ?");
                $like_cnt_stmt->bind_param("i", $p_id);
                $like_cnt_stmt->execute();
                $l_count = $like_cnt_stmt->get_result()->fetch_assoc()['total'];
                $like_cnt_stmt->close();
                ?>
                
                <div class="profile-post-card">
    <?php if ($post_data['is_banned'] == 1): ?>
        <div style="background: #2a1a1a; color: #ff4757; padding: 12px; border-radius: 12px; font-size: 13px; margin-bottom: 12px; border: 1px solid #ff4757; display: flex; align-items: center; gap: 8px;">
            <i class="fa-solid fa-ban"></i> 
            <span>ဤ Post ကို Admin မှ တားမြစ်ထားပါသည်။</span>
        </div>
    <?php endif; ?>

    <div style="display: flex; align-items: center; gap: 12px;">
        <div style="width: 40px; height: 40px; background: #333; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #aaa;">
            <?php if(!empty($post_data['profile_photo']) && file_exists("../" . $post_data['profile_photo'])): ?>
                <img src="../<?php echo htmlspecialchars($post_data['profile_photo']); ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
                <i class="fa-solid fa-user"></i>
            <?php endif; ?>
        </div>
        <div>
            <h5 style="font-size: 14px; color: #fff; font-weight: 600; margin: 0;"><?php echo htmlspecialchars($post_data['username']); ?></h5>
            <span style="font-size: 11px; color: #777;"><?php echo date('d M Y, h:i A', strtotime($post_data['created_at'])); ?></span>
        </div>
    </div>
    
    <?php if (!empty($post_data['content'])): ?>
        <p style="font-size: 14.5px; color: #e1e1e1; line-height: 1.5; white-space: pre-wrap; word-break: break-word; margin: 10px 0;"><?php echo htmlspecialchars($post_data['content']); ?></p>
    <?php endif; ?>

    <div style="opacity: <?php echo ($post_data['is_banned'] == 1) ? '0.5' : '1'; ?>;">
        <?php if (!empty($post_data['image_url'])): ?>
            <?php $img_list = explode(',', $post_data['image_url']); ?>
            <div style="display: grid; grid-template-columns: <?php echo count($img_list) > 1 ? '1fr 1fr' : '1fr'; ?>; gap: 10px; border-radius: 12px; overflow: hidden;">
                <?php foreach ($img_list as $img_path): ?>
                    <?php if (file_exists("../" . trim($img_path))): ?>
                        <div style="width: 100%; display: flex; justify-content: center; background: #111; border-radius: 8px; overflow: hidden; border: 1px solid #282828;">
                            <img src="../<?php echo htmlspecialchars(trim($img_path)); ?>" alt="Post Image" style="width: 100%; height: auto; max-height: 400px; object-fit: contain; display: block;">
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #282828; padding-top: 10px; margin-top: 12px;">
        <span style="color: #b3b3b3; font-size: 13px;">
            <i class="fa-solid fa-heart" style="color: #ff4757;"></i> <?php echo $l_count > 0 ? $l_count . ' Likes' : '0 Likes'; ?>
        </span>
        
        <?php if ($post_data['is_banned'] == 1): ?>
            <span style="font-size: 11px; color: #ff4757; font-weight: bold;"><i class="fa-solid fa-circle-exclamation"></i> BANNED</span>
        <?php else: ?>
            <span style="font-size: 11px; color: #555; font-style: italic;"><i class="fa-solid fa-user-check"></i> Your Post</span>
        <?php endif; ?>
    </div>
</div>

                <?php
            }
        } else {
            echo "<p style='color:#666; text-align:center; padding: 30px; background: #181818; border-radius: 16px; border: 1px solid #282828;'>သင်တင်ထားသော Post မရှိသေးပါဘူး bro။</p>";
        }
        $my_posts_stmt->close();
    } catch (Exception $e) {
        echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
    }
    ?>
</div>

<script>
var startLat = <?php echo $default_lat; ?>;
var startLng = <?php echo $default_lng; ?>;

var map = L.map('liveMap').setView([startLat, startLng], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap'
}).addTo(map);

var marker = L.marker([startLat, startLng], {draggable: true}).addTo(map);

marker.on('dragend', function (e) {
    var latlng = marker.getLatLng();
    updateFormCoordinates(latlng.lat, latlng.lng);
});

map.on('click', function (e) {
    marker.setLatLng(e.latlng);
    updateFormCoordinates(e.latlng.lat, e.latlng.lng);
});

function updateFormCoordinates(lat, lng) {
    document.getElementById('map_lat').value = lat.toFixed(8);
    document.getElementById('map_lng').value = lng.toFixed(8);
    
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
    .then(response => response.json())
    .then(data => {
        if(data && data.display_name) {
            var addressParts = data.address;
            var cityOrState = addressParts.suburb || addressParts.city || addressParts.state || "Unknown Location";
            document.getElementById('locationName').value = cityOrState;
        }
    }).catch(err => console.log(err));
}

function togglePass(inputId, icon) {
    let input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash'); // မျက်လုံးပိတ်တဲ့ပုံစံ
    } else {
        input.type = "password";
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye'); // မျက်လုံးဖွင့်တဲ့ပုံစံ
    }
}
</script>