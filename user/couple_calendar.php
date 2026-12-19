<?php
// user/couple_calendar.php
// couple_dashboard.php ကနေ include လုပ်ထားတာမို့ Session, $conn, $couple_id, $user_id တို့ ပါပြီးသားဖြစ်ပါတယ်

// 1. လက်ရှိ လနဲ့ နှစ်ကို သတ်မှတ်ခြင်း (URL ကလာရင် ယူမယ်၊ မလာရင် လက်ရှိလ/နှစ်)
$month = isset($_GET['month']) ? intval($_GET['month']) : intval(date('m'));
$year = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));

// ရှေ့လ/နောက်လ သွားဖို့အတွက် တွက်ချက်ခြင်း
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month == 0) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $month + 1;
$next_year = $year;
if ($next_month == 13) {
    $next_month = 1;
    $next_year++;
}

// 2. 📥 Database ကနေ ဒီလအတွက် Bucket List ချိန်းရက်တွေကို ဆွဲထုတ်ခြင်း
$calendar_events = [];
try {
    // ဥပမာ- '2026-06-%' ပုံစံဖြင့် စစ်ထုတ်ရန်
    $search_pattern = sprintf("%04d-%02d-%%", $year, $month);
    
    $cal_stmt = $conn->prepare("
        SELECT item_id, title, target_date, is_completed 
        FROM couple_bucket_list 
        WHERE date_request_id = ? AND target_date LIKE ?
    ");
    $cal_stmt->bind_param("is", $couple_id, $search_pattern);
    $cal_stmt->execute();
    $res = $cal_stmt->get_result();
    
    while ($row = $res->fetch_assoc()) {
        // ရက်စွဲအလိုက် Group ဖွဲ့ပြီး သိမ်းထားမည် (ဥပမာ- '2026-06-27' => [events...])
        $date_key = $row['target_date'];
        $calendar_events[$date_key][] = $row;
    }
    $cal_stmt->close();
} catch (Exception $e) {
    // Fail silently
}

// 3. ပြက္ခဒိန် ရက်တွက်ချက်မှုဆိုင်ရာများ
$first_day_of_month = mktime(0, 0, 0, $month, 1, $year);
$number_days = intval(date('t', $first_day_of_month));
$date_components = getdate($first_day_of_month);
$month_name = date('F', $first_day_of_month);
$day_of_week = $date_components['wday']; // 0 (Sun) မှ 6 (Sat)
?>

<style>
    .calendar-container { max-width: 750px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 24px; border: 1px solid var(--border-color); box-shadow: 0 8px 30px rgba(255,101,132,0.03); }
    .calendar-nav-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
    .calendar-nav-header h2 { font-size: 20px; font-weight: 800; color: var(--text-dark); }
    .nav-arrow { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 50%; border: 1px solid var(--border-color); color: var(--primary-pink); text-decoration: none; transition: all 0.2s; background: #fff; }
    .nav-arrow:hover { background: var(--primary-pink); color: #fff; }

    .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px; text-align: center; }
    .day-name { font-size: 11px; font-weight: 800; padding: 8px 0; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
    .day-name.sun { color: #ff4d4d; }
    .day-name.sat { color: #38a1f3; }

    /* Calendar Day Block */
    .day-cell { background: #fdfdfd; border: 1px solid #f3f3f3; border-radius: 14px; min-height: 85px; padding: 6px; display: flex; flex-direction: column; justify-content: flex-start; align-items: flex-start; position: relative; transition: all 0.2s; }
    .day-cell:hover { background: #fff9fa; border-color: var(--border-color); }
    .day-cell.empty { background: transparent; border: none; cursor: default; }
    
    /* Today Highlighter */
    .day-cell.is-today { border: 1.5px solid var(--primary-pink); background: #fff5f7; }
    .day-number { font-size: 13px; font-weight: 700; color: #444; margin-bottom: 4px; padding: 2px 6px; border-radius: 6px; }
    .day-cell.is-today .day-number { background: var(--primary-pink); color: white; }

    /* Event Badges Style (ဒီအပိုင်းက အဓိကပဲ bro!) */
    .event-stream { width: 100%; display: flex; flex-direction: column; gap: 4px; overflow: hidden; }
    .event-badge { font-size: 9.5px; font-weight: 700; padding: 3px 6px; border-radius: 6px; text-align: left; display: block; white-space: nowrap; text-overflow: ellipsis; overflow: hidden; text-decoration: none; border-left: 3px solid transparent; }
    
    /* မလုပ်ရသေးတဲ့အပြင် ရက်ကျော်သွားရင် (အနီရောင်) */
    .event-badge.overdue { background: #fee2e2; color: #ef4444; border-left-color: #ef4444; }
    /* လုပ်ဖို့ကျန်သေးတယ် (နဂိုရောင် - ခရမ်းရောင်သန်း) */
    .event-badge.pending { background: #f3e8ff; color: #7c3aed; border-left-color: #7c3aed; }
    /* လုပ်ဆောင်ပြီးသွားရင် (အစိမ်းရောင်) */
    .event-badge.completed { background: #dcfce7; color: #16a34a; border-left-color: #16a34a; text-decoration: line-through; }

    @media (max-width: 550px) {
        .day-cell { min-height: 65px; padding: 4px; }
        .event-badge { font-size: 8px; padding: 2px 3px; }
    }
</style>

<div class="calendar-container">
    
    <!-- Navigation Header -->
    <div class="calendar-nav-header">
        <a href="?page=couple_calendar&month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="nav-arrow">
            <i class="fa-solid fa-chevron-left"></i>
        </a>
        <h2><?php echo $month_name . " " . $year; ?></h2>
        <a href="?page=couple_calendar&month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="nav-arrow">
            <i class="fa-solid fa-chevron-right"></i>
        </a>
    </div>

    <!-- Calendar Layout Grid -->
    <div class="calendar-grid">
        <!-- Weekday Headers -->
        <div class="day-name sun">Sun</div>
        <div class="day-name">Mon</div>
        <div class="day-name">Tue</div>
        <div class="day-name">Wed</div>
        <div class="day-name">Thu</div>
        <div class="day-name">Fri</div>
        <div class="day-name sat">Sat</div>

        <?php
        // ၁ ရက်နေ့ မတိုင်ခင် လွတ်နေတဲ့ အကွက်တွေကို ဖြည့်ခြင်း
        for ($i = 0; $i < $day_of_week; $i++) {
            echo '<div class="day-cell empty"></div>';
        }

        // လအတွင်း ရှိသမျှရက်တွေကို Loop ပတ်ပြီး ထုတ်ခြင်း
        for ($current_day = 1; $current_day <= $number_days; $current_day++) {
            
            // နေ့ရက် Format အား 'YYYY-MM-DD' တည်ဆောက်ခြင်း
            $loop_date = sprintf("%04d-%02d-%02d", $year, $month, $current_day);
            $today_date = date('Y-m-d');
            
            $is_today = ($loop_date === $today_date);
            $day_cell_class = $is_today ? 'day-cell is-today' : 'day-cell';
            
            echo '<div class="' . $day_cell_class . '">';
            echo '<span class="day-number">' . $current_day . '</span>';
            
            echo '<div class="event-stream">';
            // 🎯 ဒီနေ့ရက်မှာရှိတဲ့ Bucket List Items များကို စစ်ဆေးပြီး Badge ထုတ်ပေးခြင်း
            if (isset($calendar_events[$loop_date])) {
                foreach ($calendar_events[$loop_date] as $event) {
                    $is_done = intval($event['is_completed']) === 1;
                    
                    // Logic: မလုပ်ရသေးဘူး၊ ချိန်းရက်က ဒီနေ့ထက် စောနေရင် = ရက်ကျော်ပြီ (Overdue)
                    if (!$is_done && (strtotime($loop_date) < strtotime($today_date))) {
                        $badge_class = 'event-badge overdue';
                    } elseif ($is_done) {
                        $badge_class = 'event-badge completed';
                    } else {
                        $badge_class = 'event-badge pending';
                    }
                    
                    // နှိပ်လိုက်ရင် အဲဒီ Bucket List စာမျက်နှာဆီ တန်းရောက်သွားအောင် Link ချိတ်ပေးထားပါတယ်
                    echo '<a href="?page=bucket_list" class="' . $badge_class . '" title="' . htmlspecialchars($event['title']) . '">';
                    echo htmlspecialchars($event['title']);
                    echo '</a>';
                }
            }
            echo '</div>'; // End event-stream
            
            echo '</div>'; // End day-cell
        }
        ?>
    </div>
</div>