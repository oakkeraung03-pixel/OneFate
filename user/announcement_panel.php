<?php
// admin/announcement_panel.php

// ---------------------------------------------------------
// 🚨 ၁။ ANNOUNCEMENT အသစ်တင်ခြင်း Logic (Notification ပါ ပေါင်းထည့်ထားသည်)
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_announcement'])) {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);

    if (!empty($title) && !empty($message)) {
        // Announcement တင်ခြင်း
        $stmt = $conn->prepare("INSERT INTO announcements (title, message) VALUES (?, ?)");
        $stmt->bind_param("ss", $title, $message);
        
        if ($stmt->execute()) {
            // Notification table ထဲသို့ System အနေဖြင့် ပို့ခြင်း
            // sender_id = 0 သည် System ကို ကိုယ်စားပြုသည်
            $conn->query("INSERT INTO notifications (user_id, sender_id, title, message, type, is_read) 
                          SELECT id, 0, '$title', '$message', 'system', 0 FROM users");

            echo "<p style='color: green; font-weight: bold; padding: 10px; background: #e6f9ed; border-radius: 8px;'>🎉 Announcement ကို User အားလုံးဆီ အောင်မြင်စွာ ပို့လွှတ်ပြီးပါပြီ။</p>";
        } else {
            echo "<p style='color: red; padding: 10px; background: #ffebeb; border-radius: 8px;'>Error ဖြစ်သွားပါတယ် ဘရို။</p>";
        }
        $stmt->close();
    } else {
        echo "<p style='color: red; padding: 10px; background: #ffebeb; border-radius: 8px;'>ခေါင်းစဉ်နဲ့ အကြောင်းအရာကို ပြည့်စုံစွာ ဖြည့်ပါ။</p>";
    }
}

// ---------------------------------------------------------
// 🗑️ ၂။ ANNOUNCEMENT ဖျက်ခြင်း (DELETE Logic)
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delete_id = intval($_POST['delete_id']);
    
    if ($delete_id > 0) {
        $del_stmt = $conn->prepare("DELETE FROM announcements WHERE id = ?");
        $del_stmt->bind_param("i", $delete_id);
        if ($del_stmt->execute()) {
            $current_url = $_SERVER['REQUEST_URI'];
            echo "<script>window.location.href='{$current_url}';</script>";
            exit;
        } else {
            echo "<p style='color: red; padding: 10px; background: #ffebeb; border-radius: 8px;'>ဖျက်ရတာ အဆင်မပြေပါဘူး။</p>";
        }
        $del_stmt->close();
    }
}

// ---------------------------------------------------------
// 📋 ၃။ လက်ရှိရှိနေတဲ့ Announcement အဟောင်းတွေကို DB ထဲက ပြန်ဆွဲထုတ်ခြင်း
// ---------------------------------------------------------
$announcements_list = [];
try {
    $get_ann = $conn->query("SELECT id, title, message, created_at FROM announcements ORDER BY id DESC");
    if ($get_ann) {
        while ($row = $get_ann->fetch_assoc()) {
            $announcements_list[] = $row;
        }
    }
} catch (Exception $e) {
    // Fail silently
}
?>

<div style="background: #ffffff; padding: 24px; border-radius: 16px; border: 1px solid #f7d6dc; max-width: 700px; margin: 20px auto 0 auto; color: #333; font-family: sans-serif;">
    <h3 style="color: #ff477e; margin-bottom: 15px;"><i class="fa-solid fa-bullhorn"></i> Send Global Announcement</h3>
    <form action="" method="POST">
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Announcement Title (ခေါင်းစဉ်)</label>
            <input type="text" name="title" required placeholder="ဥပမာ - System Maintenance Alert" style="width: 100%; padding: 10px; border: 1px solid #f7d6dc; border-radius: 8px; box-sizing: border-box;">
        </div>
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Message (အကြောင်းအရာ)</label>
            <textarea name="message" rows="4" required placeholder="User တွေအကုန်လုံးကို အသိပေးချင်တဲ့ စာသားရိုက်ပါ..." style="width: 100%; padding: 10px; border: 1px solid #f7d6dc; border-radius: 8px; font-family: inherit; box-sizing: border-box;"></textarea>
        </div>
        <button type="submit" name="send_announcement" style="background: #ff477e; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; width: 100%; font-size: 15px;">
            Broadcast to All Users 🚀
        </button>
    </form>
</div>

<div style="background: #ffffff; padding: 24px; border-radius: 16px; border: 1px solid #e2e8f0; max-width: 700px; margin: 30px auto; color: #333; font-family: sans-serif;">
    <h3 style="color: #4a5568; margin-bottom: 15px;"><i class="fa-solid fa-list-check"></i> Manage Announcements (ကြေညာချက်ဟောင်းများ ဖျက်ရန်)</h3>
    
    <?php if (empty($announcements_list)): ?>
        <p style="color: #888; text-align: center; padding: 20px;">လက်ရှိမှာ ကြေညာချက် လုံးဝမရှိသေးပါ။</p>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
                <thead>
                    <tr style="background: #f7fafc; border-bottom: 2px solid #edf2f7;">
                        <th style="padding: 12px 10px; font-weight: 600; color: #4a5568;">ခေါင်းစဉ်/စာသား</th>
                        <th style="padding: 12px 10px; font-weight: 600; color: #4a5568; width: 120px;">ရက်စွဲ</th>
                        <th style="padding: 12px 10px; font-weight: 600; color: #4a5568; width: 90px; text-align: center;">လုပ်ဆောင်ချက်</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($announcements_list as $ann): ?>
                        <tr style="border-bottom: 1px solid #edf2f7;">
                            <td style="padding: 12px 10px; vertical-align: top;">
                                <strong style="color: #2d3748; display: block; margin-bottom: 4px;"><?php echo htmlspecialchars($ann['title']); ?></strong>
                                <span style="color: #718096; font-size: 13px; line-height: 1.4; display: block; max-width: 400px; word-wrap: break-word;">
                                    <?php echo htmlspecialchars($ann['message']); ?>
                                </span>
                            </td>
                            <td style="padding: 12px 10px; color: #a0aec0; vertical-align: top; font-size: 12px;">
                                <?php echo $ann['created_at']; ?>
                            </td>
                            <td style="padding: 12px 10px; text-align: center; vertical-align: middle;">
                                <form action="" method="POST" onsubmit="return confirm('ဒီ Announcement ကို ဖျက်ပစ်ဖို့ သေချာပြီလား?');" style="margin: 0; display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="delete_id" value="<?php echo $ann['id']; ?>">
                                    <button type="submit" style="background: #ff4757; color: white; border: none; padding: 6px 12px; border-radius: 6px; font-weight: bold; font-size: 12px; cursor: pointer;">
                                        <i class="fa-solid fa-trash"></i> ဖျက်မယ်
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>