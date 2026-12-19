<?php
// user/couple_bucket_list.php
// couple_dashboard.php ကနေ include လုပ်တာမို့ Session၊ $conn နဲ့ $couple_id ပါပြီးသားဖြစ်ပါတယ်

if (!isset($couple_id) || $couple_id === 0) {
    echo "<div style='text-align:center; padding:40px; background:white; border-radius:20px;'><h3>စုံတွဲများသာ အသုံးပြုနိုင်သော စာမျက်နှာ ဖြစ်ပါသည်</h3></div>";
    return;
}

// ---------------------------------------------------------
// 📥 Bucket List အသစ် ထည့်သွင်းခြင်း Logic
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_bucket'])) {
    $title = trim($_POST['bucket_title']);
    // ရက်စွဲ မရွေးထားရင် Database ထဲမှာ NULL အဖြစ် သတ်မှတ်ပါမယ်
    $target_date = !empty($_POST['target_date']) ? $_POST['target_date'] : null;
    
    if (!empty($title)) {
        // schema အသစ်အရ target_date ပါ ပေါင်းထည့်ထားပါတယ်
        $stmt = $conn->prepare("INSERT INTO couple_bucket_list (date_request_id, user_id, title, target_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $couple_id, $user_id, $title, $target_date);
        $stmt->execute();
        $stmt->close();
        
        // Refresh Page (လမ်းကြောင်းကို couple_dashboard.php သို့ ပြောင်းလဲထားသည်)
        echo "<script>window.location.href='couple_dashboard.php?page=bucket_list';</script>";
        exit;
    }
}

// ---------------------------------------------------------
// 🔄 Checkbox နှိပ်လျှင် AJAX ဖြင့် Complete/Uncomplete လုပ်မည့် Logic
// ---------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['toggle_item_id'])) {
    $item_id = intval($_POST['toggle_item_id']);
    $status = intval($_POST['status']); // 1 = Complete, 0 = Pending
    
    if ($item_id > 0) {
        $comp_by = ($status === 1) ? $user_id : null;
        
        // $couple_id နဲ့ ကိုက်ညီတဲ့ Item ကိုပဲ ပြင်ခွင့်ပေးရန် Security စစ်ထားခြင်း
        $update_stmt = $conn->prepare("UPDATE couple_bucket_list SET is_completed = ?, completed_by = ? WHERE item_id = ? AND date_request_id = ?");
        $update_stmt->bind_param("iiii", $status, $comp_by, $item_id, $couple_id);
        $update_stmt->execute();
        $update_stmt->close();
        
        echo json_encode(['success' => true]);
        exit;
    }
}

// ---------------------------------------------------------
// 📋 လက်ရှိ စုံတွဲနှစ်ယောက်လုံးရဲ့ Bucket List ဒေတာများကို ဆွဲထုတ်ခြင်း
// ---------------------------------------------------------
$bucket_items = [];
try {
    $query = "SELECT b.*, u.username as completed_by_name 
              FROM couple_bucket_list b 
              LEFT JOIN users u ON b.completed_by = u.id
              WHERE b.date_request_id = ? 
              ORDER BY b.is_completed ASC, b.item_id DESC";
              
    $get_list = $conn->prepare($query);
    $get_list->bind_param("i", $couple_id);
    $get_list->execute();
    $res = $get_list->get_result();
    while ($row = $res->fetch_assoc()) {
        $bucket_items[] = $row;
    }
    $get_list->close();
} catch (Exception $e) {
    // Fail silently
}
?>

<style>
    .bucket-container { max-width: 600px; margin: 0 auto; padding: 10px 10px 40px 10px; }
    .bucket-header { text-align: center; margin-bottom: 24px; }
    .bucket-header h2 { color: var(--primary-pink); font-size: 22px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .bucket-header p { color: var(--text-muted); font-size: 13px; margin-top: 4px; }
    
    .add-bucket-card { background: #fff; border: 1px solid var(--border-color); padding: 18px; border-radius: 20px; margin-bottom: 24px; box-shadow: 0 6px 18px rgba(255,101,132,0.02); }
    .bucket-form-flex { display: flex; flex-direction: column; gap: 12px; }
    .bucket-input-row { display: flex; gap: 10px; }
    .bucket-input { flex: 1; background: #fffcfd; border: 1px solid var(--border-color); padding: 12px 16px; border-radius: 14px; color: var(--text-dark); font-size: 14px; outline: none; transition: all 0.2s; }
    .bucket-input:focus { border-color: var(--primary-pink); background: #fff; }
    
    /* Target Date Input Styled */
    .bucket-date-picker { display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: var(--text-dark); background: #fdf8f9; padding: 8px 14px; border-radius: 10px; border: 1px dashed var(--border-color); width: fit-content; }
    .bucket-date-input { border: none; background: transparent; color: var(--primary-pink); font-weight: 600; outline: none; cursor: pointer; font-size: 12.5px; }
    
    .bucket-list-stream { display: flex; flex-direction: column; gap: 12px; }
    .bucket-card { background: #fff; border: 1px solid var(--border-color); padding: 16px; border-radius: 16px; display: flex; align-items: center; justify-content: space-between; gap: 15px; transition: all 0.2s; box-shadow: 0 4px 12px rgba(0,0,0,0.01); }
    .bucket-card.done { border-color: #2ed57350; background: #fafffa; }
    
    .bucket-checkbox { width: 22px; height: 22px; accent-color: #2ed573; cursor: pointer; }
    .bucket-text { font-size: 14.5px; font-weight: 600; color: var(--text-dark); word-break: break-word; }
    .bucket-text.strike { color: var(--text-muted); text-decoration: line-through; font-weight: 500; }
    
    .badge-container { display: flex; flex-direction: column; gap: 4px; margin-top: 4px; }
    .completed-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #2ed573; font-weight: 600; }
    .date-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; color: #9b59b6; font-weight: 600; background: #9b59b610; padding: 2px 8px; border-radius: 6px; width: fit-content; }
    .date-badge.passed { color: #e74c3c; background: #e74c3c10; }
</style>

<div class="bucket-container">
    
    <div class="bucket-header">
        <h2><i class="fa-solid fa-heart-circle-check"></i> Our Bucket List</h2>
        <p>တို့နှစ်ယောက် အတူတူဖြတ်သန်းမယ့် ရည်မှန်းချက်နဲ့ အိမ်မက်စာရင်းများ 💞</p>
    </div>

    <div class="add-bucket-card">
        <form action="" method="POST" class="bucket-form-flex">
            <div class="bucket-input-row">
                <input type="text" name="bucket_title" required placeholder="ဥပမာ - ရုပ်ရှင်အတူတူသွားကြည့်ရန်..." class="bucket-input">
                <button type="submit" name="add_bucket" class="romantic-btn" style="padding: 0 22px; font-size: 13.5px; border-radius: 14px;">
                    <i class="fa-solid fa-plus"></i> ထည့်မယ်
                </button>
            </div>
            
            <div class="bucket-date-picker">
                <label for="target_date"><i class="fa-solid fa-calendar-day" style="color: var(--primary-pink);"></i> ရက်ချိန်းသတ်မှတ်ရန်:</label>
                <input type="date" id="target_date" name="target_date" class="bucket-date-input">
            </div>
        </form>
    </div>

    <div class="bucket-list-stream">
        <?php if (empty($bucket_items)): ?>
            <div style="text-align:center; padding:40px 20px; color:var(--text-muted); font-size:14px; background:#fff; border-radius:20px; border:1px solid var(--border-color);">
                <i class="fa-solid fa-wand-magic-sparkles" style="font-size:32px; color:var(--primary-pink); margin-bottom:10px; display:block;"></i>
                Bucket List ထဲမှာ ဘာမှမရှိသေးပါဘူး bro။ တစ်ခုခုအရင်ထည့်လိုက်ပါ!
            </div>
        <?php else: ?>
            <?php foreach ($bucket_items as $item): 
                $is_done = intval($item['is_completed']) === 1;
                $has_date = !empty($item['target_date']);
                
                // ရက်ကျော်သွားခြင်း ရှိ/မရှိ စစ်ဆေးရန်
                $is_passed = false;
                if ($has_date && !$is_done) {
                    $is_passed = (strtotime($item['target_date']) < strtotime(date('Y-m-d')));
                }
            ?>
                <div class="bucket-card <?php echo $is_done ? 'done' : ''; ?>">
                    <div style="display: flex; align-items: center; gap: 14px; flex: 1; text-align: left;">
                        <label style="display: flex; align-items: center;">
                            <input type="checkbox" class="bucket-checkbox" data-id="<?php echo $item['item_id']; ?>" <?php echo $is_done ? 'checked' : ''; ?>>
                        </label>
                        
                        <div>
                            <span class="bucket-text <?php echo $is_done ? 'strike' : ''; ?>">
                                <?php echo htmlspecialchars($item['title']); ?>
                            </span>
                            
                            <div class="badge-container">
                                <?php if ($has_date): ?>
                                    <small class="date-badge <?php echo $is_passed ? 'passed' : ''; ?>">
                                        <i class="fa-solid <?php echo $is_passed ? 'fa-clock' : 'fa-calendar-heart'; ?>"></i> 
                                        <?php echo $is_passed ? 'ရက်ကျော်သွားပါပြီ - ' : 'ချိန်းရက် - '; ?>
                                        <?php echo date('d M Y', strtotime($item['target_date'])); ?>
                                    </small>
                                <?php endif; ?>

                                <?php if ($is_done): ?>
                                    <small class="completed-badge">
                                        <i class="fa-solid fa-circle-check"></i> Completed by: <?php echo ($item['completed_by'] == $user_id) ? 'You' : htmlspecialchars($item['completed_by_name'] ?? 'Partner'); ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
document.querySelectorAll('.bucket-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const itemId = this.getAttribute('data-id');
        const isChecked = this.checked ? 1 : 0;
        const card = this.closest('.bucket-card');
        const text = card.querySelector('.bucket-text');
        const badgeContainer = card.querySelector('.badge-container');

        const formData = new FormData();
        formData.append('toggle_item_id', itemId);
        formData.append('status', isChecked);

        fetch('couple_dashboard.php?page=bucket_list', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                if (isChecked === 1) {
                    text.classList.add('strike');
                    card.classList.add('done');
                    
                    let badge = card.querySelector('.completed-badge');
                    if(!badge) {
                        badge = document.createElement('small');
                        badge.className = 'completed-badge';
                        badgeContainer.appendChild(badge);
                    }
                    badge.innerHTML = `<i class="fa-solid fa-circle-check"></i> Completed by: You`;
                } else {
                    text.classList.remove('strike');
                    card.classList.remove('done');
                    const badge = card.querySelector('.completed-badge');
                    if(badge) badge.remove();
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            this.checked = !this.checked;
        });
    });
});
</script>