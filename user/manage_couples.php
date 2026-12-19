<?php
// admin/manage_couples.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------------------------------------------------------
// 📊 ၁။ STATS & COUNTING LOGIC (ဒေတာအရေအတွက် တွက်ချက်ခြင်း)
// ---------------------------------------------------------
$total_requests = 0;
$accepted_couples = 0;
$pending_requests = 0;

// စုစုပေါင်း Request အရေအတွက်
$res_total = $conn->query("SELECT COUNT(*) as count FROM date_requests");
if ($res_total) {
    $total_requests = $res_total->fetch_assoc()['count'];
}

// အောင်မြင်သွားသော စုံတွဲများ (Accepted)
$res_accepted = $conn->query("SELECT COUNT(*) as count FROM date_requests WHERE status = 'accepted'");
if ($res_accepted) {
    $accepted_couples = $res_accepted->fetch_assoc()['count'];
}

// စောင့်ဆိုင်းဆဲ Request များ (Pending)
$res_pending = $conn->query("SELECT COUNT(*) as count FROM date_requests WHERE status = 'pending'");
if ($res_pending) {
    $pending_requests = $res_pending->fetch_assoc()['count'];
}

// ---------------------------------------------------------
// 📋 ၂။ စုံတွဲများနှင့် Request စာရင်းများကို DB မှ ဆွဲထုတ်ခြင်း
// ---------------------------------------------------------
$couples_list = [];
try {
    // ပို့တဲ့သူ (Sender) ရော လက်ခံတဲ့သူ (Receiver) ရဲ့ နာမည်တွေကိုပါ သိရအောင် Users Table နှင့် နှစ်ခါ JOIN ထားပါသည်
    $query = "SELECT r.*, 
                     u1.username as sender_name, u1.email as sender_email,
                     u2.username as receiver_name, u2.email as receiver_email
              FROM date_requests r
              JOIN users u1 ON r.user_id = u1.id
              JOIN users u2 ON r.partner_id = u2.id
              ORDER BY r.created_at DESC";
              
    $res_list = $conn->query($query);
    if ($res_list) {
        while ($row = $res_list->fetch_assoc()) {
            $couples_list[] = $row;
        }
    }
} catch (Exception $e) {
    // Fail silently
}
?>

<div style="font-family: 'Segoe UI', Roboto, sans-serif; color: #333; padding: 10px;">
    
    <h2 style="color: #ff477e; margin-bottom: 20px; font-weight: 700;">
        <i class="fa-solid fa-heart-pulse"></i> Matches & Couples Management
    </h2>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
        
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #f7d6dc; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <span style="color: #888; font-size: 13px; font-weight: 600; text-transform: uppercase;">Total Connection Requests</span>
                    <h3 style="margin: 5px 0 0 0; font-size: 28px; color: #2d3748;"><?php echo $total_requests; ?></h3>
                </div>
                <div style="background: #ffebeb; pading: 12px; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 12px; color: #ff477e;">
                    <i class="fa-solid fa-code-merge style='font-size: 20px;'"></i>
                </div>
            </div>

            <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #c6f6d5; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <span style="color: #888; font-size: 13px; font-weight: 600; text-transform: uppercase;">Successful Couples (အောင်မြင်)</span>
                    <h3 style="margin: 5px 0 0 0; font-size: 28px; color: #22c55e;"><?php echo $accepted_couples; ?></h3>
                </div>
                <div style="background: #e6f9ed; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 12px; color: #22c55e;">
                    <i class="fa-solid fa-heart"></i>
                </div>
            </div>

            <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #feebc8; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <span style="color: #888; font-size: 13px; font-weight: 600; text-transform: uppercase;">Pending Requests (စောင့်ဆိုင်းဆဲ)</span>
                    <h3 style="margin: 5px 0 0 0; font-size: 28px; color: #ed8936;"><?php echo $pending_requests; ?></h3>
                </div>
                <div style="background: #fffaf0; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 12px; color: #ed8936;">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
            </div>
        </div>

        <div style="background: #ffffff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center;">
            <h4 style="margin: 0 0 15px 0; color: #4a5568; font-size: 14px; text-align: center; font-weight: 600;">Match Success Rate Chart</h4>
            <div style="width: 180px; height: 180px; relative;">
                <canvas id="couplesChart"></canvas>
            </div>
        </div>

    </div>

    <div style="background: #ffffff; padding: 24px; border-radius: 16px; border: 1px solid #e2e8f0;">
        <h3 style="color: #2d3748; margin-bottom: 15px; font-size: 16px;"><i class="fa-solid fa-list"></i> Connection History Logs (ချိတ်ဆက်မှု မှတ်တမ်းစာရင်း)</h3>
        
        <?php if (empty($couples_list)): ?>
            <p style="color: #888; text-align: center; padding: 30px;">App ထဲမှာ ချိတ်ဆက်မှု မှတ်တမ်း လုံးဝမရှိသေးပါ bro။</p>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
                    <thead>
                        <tr style="background: #f7fafc; border-bottom: 2px solid #edf2f7;">
                            <th style="padding: 12px; font-weight: 600; color: #4a5568;">Sender (တောင်းဆိုသူ)</th>
                            <th style="padding: 12px; text-align: center; color: #a0aec0; width: 50px;"></th>
                            <th style="padding: 12px; font-weight: 600; color: #4a5568;">Receiver (လက်ခံသူ)</th>
                            <th style="padding: 12px; font-weight: 600; color: #4a5568; width: 130px;">ချိတ်ဆက်သည့်ရက်</th>
                            <th style="padding: 12px; font-weight: 600; color: #4a5568; width: 110px; text-align: center;">အခြေအနေ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($couples_list as $row): 
                            $is_accepted = $row['status'] === 'accepted';
                        ?>
                            <tr style="border-bottom: 1px solid #edf2f7; transition: background 0.2s;" onmouseover="this.style.background='#fffafc'" onmouseout="this.style.background='transparent'">
                                <td style="padding: 12px;">
                                    <strong style="color: #2d3748; display: block;"><?php echo htmlspecialchars($row['sender_name']); ?></strong>
                                    <small style="color: #718096;"><?php echo htmlspecialchars($row['sender_email']); ?></small>
                                </td>
                                
                                <td style="padding: 12px; text-align: center; vertical-align: middle;">
                                    <i class="fa-solid <?php echo $is_accepted ? 'fa-heart' : 'fa-arrow-right'; ?>" style="color: <?php echo $is_accepted ? '#ff477e' : '#a0aec0'; ?>; font-size: 16px;"></i>
                                </td>
                                
                                <td style="padding: 12px;">
                                    <strong style="color: #2d3748; display: block;"><?php echo htmlspecialchars($row['receiver_name']); ?></strong>
                                    <small style="color: #718096;"><?php echo htmlspecialchars($row['receiver_email']); ?></small>
                                </td>
                                
                                <td style="padding: 12px; color: #718096; font-size: 13px; vertical-align: middle;">
                                    <?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?>
                                </td>
                                
                                <td style="padding: 12px; text-align: center; vertical-align: middle;">
                                    <?php if ($is_accepted): ?>
                                        <span style="background: #c6f6d5; color: #22c55e; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block;">
                                             💞 Couple
                                        </span>
                                    <?php else: ?>
                                        <span style="background: #feebc8; color: #b7791f; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block;">
                                             ⏳ Pending
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('couplesChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Couples (Accepted)', 'Pending Requests'],
        datasets: [{
            data: [<?php echo $accepted_couples; ?>, <?php echo $pending_requests; ?>],
            backgroundColor: ['#22c55e', '#ed8936'],
            borderWidth: 2,
            borderColor: '#ffffff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false // နေရာသက်သာအောင် Legend ကို ပိတ်ထားပြီး အပေါ်က Card အရောင်နဲ့ ကြည့်ခိုင်းခြင်း
            }
        },
        cutout: '70%' // Donut Hole Size
    }
});
</script>
