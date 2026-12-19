<?php
// 🔒 လုံခြုံရေးအရ admin_dashboard.php ကနေ ဆွဲမခေါ်ဘဲ တိုက်ရိုက်ဝင်လာရင် ပိတ်ထားရန်
if (!defined('ONEFATE_ADMIN')) { die('Direct access not allowed.'); }

// -------------------------------------------------------------
// 🗑️ USER MANAGEMENT BACKEND LOGICS
// -------------------------------------------------------------

// ၁။ User ဖျက်သိမ်းခြင်း Logic
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = intval($_GET['id']);
    // Admin ကို သွားမဖျက်မိစေရန် စစ်ဆေးခြင်း
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        echo "<script>alert('User ကို အောင်မြင်စွာ ဖျက်သိမ်းပြီးပါပြီ bro။'); window.location.href='admin_dashboard.php?page=users';</script>";
        exit;
    }
}

// ၂။ User Status (Active / Inactive) Toggle လုပ်ခြင်း Logic
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $current_status = $_GET['current'];
    $new_status = ($current_status === 'active') ? 'inactive' : 'active';
    
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $user_id);
    if ($stmt->execute()) {
        echo "<script>window.location.href='admin_dashboard.php?page=users';</script>";
        exit;
    }
}

// ၃။ User ကို Ban / Unban လုပ်ခြင်း Logic (GET Request Handle)
if (isset($_GET['action']) && in_array($_GET['action'], ['ban', 'unban']) && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'ban') {
        $reason = isset($_GET['reason']) ? trim($_GET['reason']) : 'စည်းကမ်းဖောက်ဖျက်ခြင်း';
        $stmt = $conn->prepare("UPDATE users SET is_banned = 1, ban_reason = ? WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("si", $reason, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET is_banned = 0, ban_reason = NULL WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("i", $user_id);
    }
    
    if ($stmt->execute()) {
        echo "<script>window.location.href='admin_dashboard.php?page=users';</script>";
        exit;
    }
}

// 👥 Database မှ ရိုးရိုး Users များကို ဆွဲထုတ်ခြင်း (is_banned, ban_reason ပါ ဆွဲထုတ်ထားသည်)
$users_list = [];
$res_users = $conn->query("SELECT id, username, email, gender, birth_day_name, status, is_banned, ban_reason FROM users WHERE role = 'user' ORDER BY id DESC");
if ($res_users) {
    while ($row = $res_users->fetch_assoc()) {
        $users_list[] = $row;
    }
}
?>

<section class="table-section">
    <div class="table-header">
        <h3><i class="fa-solid fa-users-gear"></i> Total Active & Inactive Users</h3>
    </div>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Gender</th>
                    <th>Dayborn</th>
                    <th>Status</th>
                    <th>Account Ban</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users_list) > 0): ?>
                    <?php foreach ($users_list as $user): ?>
                        <tr style="<?php echo ($user['is_banned'] == 1) ? 'background-color: rgba(255, 71, 126, 0.03);' : ''; ?>">
                            <td>
                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                <?php if ($user['is_banned'] == 1): ?>
                                    <br><span style="color: var(--primary); font-size: 11px; font-style: italic;"><i class="fa-solid fa-triangle-exclamation"></i> Banned: <?php echo htmlspecialchars($user['ban_reason']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['gender'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($user['birth_day_name'] ?? '-'); ?></td>
                            <td>
                                <a href="admin_dashboard.php?page=users&action=toggle_status&id=<?php echo $user['id']; ?>&current=<?php echo $user['status']; ?>" style="text-decoration: none;" title="Click to toggle status">
                                    <span class="status-badge <?php echo ($user['status'] === 'active') ? 'active' : 'pending'; ?>">
                                        <?php echo htmlspecialchars($user['status']); ?>
                                    </span>
                                </a>
                            </td>
                            <td>
                                <?php if ($user['is_banned'] == 1): ?>
                                    <a href="admin_dashboard.php?page=users&action=unban&id=<?php echo $user['id']; ?>" 
                                       class="status-badge active" 
                                       style="background: var(--success); text-decoration: none; display: inline-flex; align-items: center; gap: 4px;" 
                                       onclick="return confirm('ဒီ user ကို ပြန်ဖွင့် (Unban) ပေးဖို့ သေချာလား bro?');">
                                        <i class="fa-solid fa-user-check"></i> Unban ပေးမယ်
                                    </a>
                                <?php else: ?>
                                    <a href="#" 
                                       class="status-badge pending" 
                                       style="background: var(--primary); color: white; border-color: var(--primary); text-decoration: none; display: inline-flex; align-items: center; gap: 4px;" 
                                       onclick="triggerUserBan(event, <?php echo $user['id']; ?>)">
                                        <i class="fa-solid fa-user-slash"></i> Ban မယ်
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <a href="view_profile.php?id=<?php echo $user['id']; ?>" class="edit-btn" title="View Profile">
                                    <i class="fa-solid fa-user-tie"></i>
                                </a>
                                <a href="admin_dashboard.php?page=users&action=delete&id=<?php echo $user['id']; ?>" class="delete-btn" onclick="return confirm('ဒီ user ကို စနစ်ထဲကနေ လုံးဝဖျက်ပစ်ဖို့ သေချာလား bro?');" title="Delete User">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 30px;">
                            စနစ်ထဲတွင် မှတ်ပုံတင်ထားသော User မရှိသေးပါဘူးဗျာ။
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
function triggerUserBan(event, userId) {
    event.preventDefault(); // Default link execution ကို တားဆီးရန်
    
    let reason = prompt("ဒီ User Account ကို Ban ရတဲ့ အကြောင်းရင်း ထည့်ပေးပါ bro:", "စည်းကမ်းဖောက်ဖျက်ခြင်း");
    
    if (reason === null) return; // Cancel နှိပ်ရင် ဘာမှမလုပ်ဘူး
    if (reason.trim() === "") { 
        alert("အကြောင်းပြချက် မဖြစ်မနေ ထည့်ပေးရပါမယ် bro!"); 
        return; 
    }
    
    // URL တည်ဆောက်ပြီး စနစ်ကို redirect လုပ်ပြီး Backend logic ဆီ ပို့လိုက်ခြင်း
    window.location.href = 'admin_dashboard.php?page=users&action=ban&id=' + userId + '&reason=' + encodeURIComponent(reason);
}
</script>
