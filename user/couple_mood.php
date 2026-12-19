<?php
// user/couple_mood.php
// couple_dashboard.php ကနေ include လုပ်မှာဖြစ်လို့ Session၊ $conn နဲ့ $couple_id၊ $partner_id ပါပြီးသားဖြစ်ရပါမယ်

if (!isset($couple_id) || $couple_id === 0) {
    echo "<div style='text-align:center; padding:40px; background:white; border-radius:20px;'><h3>စုံတွဲများသာ အသုံးပြုနိုင်သော စာမျက်နှာ ဖြစ်ပါသည်</h3></div>";
    return;
}

// ၁။ ကိုယ့်ရဲ့ Mood ကို Update လုပ်တဲ့ လုပ်ဆောင်ချက် (ဒီနေရာမှာ စစ်ဆေးမှု ပုံစံအသစ် ပြောင်းထားပါတယ်)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_mood'])) {
    $chosen_mood = trim($_POST['update_mood']); // button value ကို တိုက်ရိုက်ယူပါတယ်
    $allowed_moods = ['happy', 'sad', 'angry', 'miss_you', 'tired'];

    if (in_array($chosen_mood, $allowed_moods)) {
        // အရင်ရှိပြီးသား Mood ရှိမရှိ စစ်မယ်
        $check_stmt = $conn->prepare("SELECT mood_id FROM couple_moods WHERE date_request_id = ? AND user_id = ?");
        $check_stmt->bind_param("ii", $couple_id, $user_id);
        $check_stmt->execute();
        $has_mood = $check_stmt->get_result()->num_rows > 0;
        $check_stmt->close();

        if ($has_mood) {
            // ရှိပြီးသားဆို Update လုပ်မယ်
            $up_stmt = $conn->prepare("UPDATE couple_moods SET mood_type = ?, updated_at = CURRENT_TIMESTAMP WHERE date_request_id = ? AND user_id = ?");
            $up_stmt->bind_param("sii", $chosen_mood, $couple_id, $user_id);
            $up_stmt->execute();
            $up_stmt->close();
        } else {
            // မရှိသေးရင် Insert လုပ်မယ်
            $ins_stmt = $conn->prepare("INSERT INTO couple_moods (date_request_id, user_id, mood_type) VALUES (?, ?, ?)");
            $ins_stmt->bind_param("iis", $couple_id, $user_id, $chosen_mood);
            $ins_stmt->execute();
            $ins_stmt->close();
        }

        // ပြီးရင် Refresh ပြန်လုပ်မယ်
        echo "<script>window.location.href='couple_dashboard.php?page=mood_tracker';</script>";
        exit;
    }
}

// ၂။ လက်ရှိ ကိုယ့် Mood နဲ့ ချစ်သူ့ Mood ကို Database ကနေ ဆွဲထုတ်ခြင်း
$my_current_mood = '';
$partner_current_mood = '';
$partner_updated_at = '';

// ကိုယ့် Mood ဆွဲထုတ်ရန်
$m_stmt = $conn->prepare("SELECT mood_type FROM couple_moods WHERE date_request_id = ? AND user_id = ?");
$m_stmt->bind_param("ii", $couple_id, $user_id);
$m_stmt->execute();
if ($m_row = $m_stmt->get_result()->fetch_assoc()) {
    $my_current_mood = $m_row['mood_type'];
}
$m_stmt->close();

// ချစ်သူ့ Mood ဆွဲထုတ်ရန်
$p_stmt = $conn->prepare("SELECT mood_type, updated_at FROM couple_moods WHERE date_request_id = ? AND user_id = ?");
$p_stmt->bind_param("ii", $couple_id, $partner_id);
$p_stmt->execute();
if ($p_row = $p_stmt->get_result()->fetch_assoc()) {
    $partner_current_mood = $p_row['mood_type'];
    $partner_updated_at = $p_row['updated_at'];
}
$p_stmt->close();

// Mood array သတ်မှတ်ချက်
$mood_details = [
    'happy' => ['emoji' => '🥰', 'text' => 'ပျော်ရွှင်နေတယ်', 'bg' => '#fff0f3', 'color' => '#ff6584'],
    'sad' => ['emoji' => '😔', 'text' => 'ဝမ်းနည်းနေတယ်', 'bg' => '#cce5ff', 'color' => '#004085'],
    'angry' => ['emoji' => '😡', 'text' => 'စိတ်ဆိုးနေတယ်', 'bg' => '#f8d7da', 'color' => '#721c24'],
    'miss_you' => ['emoji' => '❤️', 'text' => 'လွမ်းနေတယ်နော်', 'bg' => '#ffe3e8', 'color' => '#ff3366'],
    'tired' => ['emoji' => '😴', 'text' => 'ပင်ပန်းနေတယ်', 'bg' => '#e2e3e5', 'color' => '#383d41']
];
?>

<style>
    .mood-container { max-width: 600px; margin: 0 auto; padding: 10px 10px 40px 10px; }
    .mood-card { background: #fff; border-radius: 20px; padding: 24px; border: 1px solid #f7d6de; box-shadow: 0 8px 24px rgba(255,101,132,0.03); margin-bottom: 24px; text-align: center; }
    .mood-selector { display: flex; justify-content: center; gap: 12px; flex-wrap: wrap; margin-top: 16px; }
    .mood-btn { background: #ffff; border: 1px solid #f7d6de; border-radius: 16px; padding: 12px 16px; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 6px; min-width: 85px; transition: all 0.2s; }
    .mood-btn span { font-size: 26px; }
    .mood-btn p { font-size: 11.5px; font-weight: 600; color: #4a2831; margin: 0; }
    .mood-btn:hover { border-color: #ff6584; transform: translateY(-2px); background: #fff0f3; }
    .mood-btn.selected { border-color: #ff6584; background: linear-gradient(135deg, #fff0f3, #ffe3e8); box-shadow: 0 4px 10px rgba(255,101,132,0.1); }
    .status-badge { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 30px; font-size: 16px; font-weight: bold; margin-top: 10px; }
</style>

<div class="mood-container">

    <!-- 🎭 PARTNER'S CURRENT MOOD (ချစ်သူ့ရဲ့လက်ရှိစိတ်ခံစားချက်) -->
    <div class="mood-card" style="border-width: 1.5px; border-color: #ff8a9f;">
        <h4 style="color:#4a2831; font-weight:700; margin-bottom:6px; font-size: 16px;">
            <i class="fa-solid fa-heart-pulse" style="color:#ff6584;"></i> <?php echo htmlspecialchars($partner_name); ?> လေးရဲ့ ဒီနေ့ Mood
        </h4>
        <p style="font-size:12px; color:var(--text-muted); margin-bottom:15px;">ချစ်သူ ဘယ်လိုခံစားနေရလဲဆိုတာ လှမ်းကြည့်ရအောင်</p>

        <?php if (!empty($partner_current_mood) && isset($mood_details[$partner_current_mood])): 
            $p_mood = $mood_details[$partner_current_mood]; ?>
            <div class="status-badge" style="background: <?php echo $p_mood['bg']; ?>; color: <?php echo $p_mood['color']; ?>;">
                <span><?php echo $p_mood['emoji']; ?></span>
                <?php echo $p_mood['text']; ?>
            </div>
            <p style="font-size:11px; color:var(--text-muted); margin-top:10px;">
                <i class="fa-regular fa-clock"></i> နောက်ဆုံးပြင်ဆင်မှု - <?php echo date("g:i a", strtotime($partner_updated_at)); ?>
            </p>
        <?php else: ?>
            <div class="status-badge" style="background: #e2e3e5; color: #383d41;">
                <span>🤷‍♂️</span> စိတ်ခံစားချက် မရွေးရသေးပါ
            </div>
        <?php endif; ?>
    </div>

    <!-- ✍️ MY MOOD SETTER (မိမိရဲ့စိတ်ခံစားချက်ကို သတ်မှတ်ရန်) -->
    <div class="mood-card">
        <h4 style="color:#4a2831; font-weight:700; margin-bottom:6px; font-size: 15px;">
            <i class="fa-solid fa-face-smile" style="color:#ff6584;"></i> မင်းကော အခု ဘယ်လိုခံစားနေရလဲ bro?
        </h4>
        <p style="font-size:12px; color:var(--text-muted);">မင်းနှိပ်လိုက်တဲ့ Mood က ချစ်သူ့ဆီ ချက်ချင်း ပြောင်းလဲပေါ်နေမှာပါ</p>

        <form method="POST">
            <div class="mood-selector">
                <?php foreach ($mood_details as $key => $value): ?>
                    <!-- အဓိက ပြင်ဆင်ချက် - name ကို update_mood ပေးပြီး value ကို သတ်မှတ်ထားပါတယ် -->
                    <button type="submit" name="update_mood" value="<?php echo $key; ?>" 
                            class="mood-btn <?php echo ($my_current_mood === $key) ? 'selected' : ''; ?>">
                        <span><?php echo $value['emoji']; ?></span>
                        <p><?php echo $value['text']; ?></p>
                    </button>
                <?php endforeach; ?>
            </div>
        </form>
    </div>

</div>