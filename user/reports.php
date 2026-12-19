<?php
// user/reports.php
if (!defined('ONEFATE_ADMIN')) {
    die("<p style='color: #ff477e; text-align: center; padding: 40px;'>တိုက်ရိုက်ဝင်ရောက်ခွင့်မရှိပါ bro။</p>");
}

if (!isset($conn)) {
    if (file_exists('../config/db.php')) { require_once '../config/db.php'; }
    // elseif (file_exists('config/db.php')) { require_once 'config/db.php'; }
}

// Action: Status Update လုပ်ခြင်း (Resolve / Review)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_update_status'])) {
    $r_id = intval($_POST['report_id']);
    $new_status = $_POST['status_value']; 
    
    $stmt = $conn->prepare("UPDATE reports SET status = ? WHERE report_id = ?");
    $stmt->bind_param("si", $new_status, $r_id);
    $stmt->execute();
    $stmt->close();
    echo "<script>location.href='admin_dashboard.php?page=reports';</script>";
    exit;
}

// SQL Query: Original logic အတိုင်း
$query = "SELECT r.*, u1.username as reporter_name, u2.username as target_name,
                 p.content as post_content, p.image_url as post_images, p.is_banned as post_banned_status
          FROM reports r
          JOIN users u1 ON r.reporter_id = u1.id
          JOIN users u2 ON r.reported_user_id = u2.id
          LEFT JOIN posts p ON r.post_id = p.post_id 
          WHERE r.status = 'PENDING'
          ORDER BY r.created_at DESC";

$result = $conn->query($query);
?>

<style>
    .rep-container { max-width: 100%; color: var(--text-main); }
    .rep-title-box h3 { color: var(--text-main); font-weight: 700; }
    .rep-title-box i { color: var(--primary); }
    .rep-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 16px; padding: 20px; margin-bottom: 20px; display: flex; flex-direction: column; gap: 14px; box-shadow: 0 4px 15px rgba(255, 71, 126, 0.03); }
    .rep-users-info { display: flex; justify-content: space-between; align-items: center; background: #fdf2f4; padding: 14px 18px; border-radius: 12px; border: 1px solid #f9dae0; }
    .user-block { display: flex; flex-direction: column; gap: 4px; }
    .user-block small { color: var(--text-muted); font-size: 11px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; }
    .user-block span { font-size: 15px; font-weight: 600; color: #333333; }
    .reason-tag { background: rgba(255, 71, 126, 0.12); color: var(--primary); padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; display: inline-block; border: 1px solid rgba(255, 71, 126, 0.1); }
    .desc-box { background: #fafafa; padding: 14px; border-radius: 10px; border-left: 4px solid var(--primary); color: #444444; font-size: 14px; line-height: 1.6; border-top: 1px solid #f0f0f0; border-right: 1px solid #f0f0f0; border-bottom: 1px solid #f0f0f0; }
    .reported-post-box { background: #fffcfc; border: 1px dashed #e8b3bc; border-radius: 12px; padding: 16px; }
    .reported-post-title { color: var(--primary); font-size: 12px; font-weight: 700; text-transform: uppercase; display: flex; align-items: center; gap: 6px; margin-bottom: 10px; letter-spacing: 0.3px; }
    .reported-post-content { color: #555555; font-size: 14px; line-height: 1.6; white-space: pre-wrap; word-break: break-word; margin: 0 0 10px 0; }
    .reported-img-grid { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
    .reported-img-wrapper { max-width: 160px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border-color); background: #ffffff; padding: 4px; box-shadow: 0 2px 8px rgba(0,0,0,0.02); transition: transform 0.2s; }
    .reported-img-wrapper img { width: 100%; height: auto; display: block; border-radius: 6px; object-fit: contain; }
    .rep-footer { display: flex; justify-content: space-between; align-items: center; padding-top: 14px; border-top: 1px solid #f5dee2; }
    .btn-action { border: none; padding: 9px 18px; border-radius: 20px; font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; }
    .btn-review-style { background: #e8e8e8; color: #555555; border: 1px solid #dddddd; }
    .btn-resolve-style { background: var(--success); color: #ffffff; box-shadow: 0 3px 10px rgba(46, 213, 115, 0.2); }
</style>

<div class="rep-container">
    <div class="rep-title-box" style="border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 25px;">
        <h3><i class="fa-solid fa-flag"></i> Reports & Flags (<?php echo $result ? $result->num_rows : 0; ?> Pending)</h3>
    </div>

    <div>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="rep-card">
                    <div style="margin-bottom: -5px;">
                        <?php if (empty($row['post_id'])): ?>
                            <span style="background: #fff0f2; color: #ff477e; padding: 4px 10px; border-radius: 6px; font-weight: bold; font-size: 11px; border: 1px solid #ffccd5;">
                                <i class="fa-solid fa-user"></i> USER ACCOUNT REPORT
                            </span>
                        <?php else: ?>
                            <span style="background: #e3f2fd; color: #36a2eb; padding: 4px 10px; border-radius: 6px; font-weight: bold; font-size: 11px; border: 1px solid #b3d7ff;">
                                <i class="fa-solid fa-file-lines"></i> POST CONTENT REPORT
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="rep-users-info">
                        <div class="user-block">
                            <small><i class="fa-solid fa-user"></i> Reporter</small>
                            <span><?php echo htmlspecialchars($row['reporter_name']); ?></span>
                        </div>
                        <div style="color: var(--primary); font-size: 14px;"><i class="fa-solid fa-heart-crack"></i></div>
                        <div class="user-block" style="text-align: right;">
                            <small><i class="fa-solid fa-user-slash"></i> Reported Target</small>
                            <span style="color: var(--primary);"><?php echo htmlspecialchars($row['target_name']); ?></span>
                        </div>
                    </div>

                    <div><span class="reason-tag">⚠️ Reason: <?php echo htmlspecialchars($row['reason']); ?></span></div>

                    <div class="desc-box">
                        <strong>အသေးစိတ်အကြောင်းပြချက်:</strong><br>
                        <?php echo !empty($row['description']) ? nl2br(htmlspecialchars($row['description'])) : 'အသေးစိတ် မရှိပါ။'; ?>
                    </div>

                    <?php if (!empty($row['post_id'])): // Post report မှသာ ပေါ်စေရန် ?>
                        <div class="reported-post-box">
                            <div class="reported-post-title"><i class="fa-solid fa-file-lines"></i> Reported Post Content</div>
                            <p class="reported-post-content"><?php echo !empty($row['post_content']) ? htmlspecialchars($row['post_content']) : 'စာသားမပါဝင်ပါ'; ?></p>
                            <?php if (!empty($row['post_images'])): ?>
                                <div class="reported-img-grid">
                                    <?php foreach (explode(',', $row['post_images']) as $img): $img_path = "../" . trim($img); if (file_exists($img_path)): ?>
                                        <div class="reported-img-wrapper"><a href="<?php echo htmlspecialchars($img_path); ?>" target="_blank"><img src="<?php echo htmlspecialchars($img_path); ?>"></a></div>
                                    <?php endif; endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="rep-footer">
                        <span style="font-size: 12px; color: var(--text-muted);"><i class="fa-regular fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></span>
                        <div style="display: flex; gap: 10px;">
                            <form method="POST" action="" style="margin:0;">
                                <input type="hidden" name="report_id" value="<?php echo $row['report_id']; ?>">
                                <input type="hidden" name="status_value" value="REVIEWED">
                                <button type="submit" name="action_update_status" class="btn-action btn-review-style">Mark Reviewed</button>
                            </form>
                            <form method="POST" action="" style="margin:0;">
                                <input type="hidden" name="report_id" value="<?php echo $row['report_id']; ?>">
                                <input type="hidden" name="status_value" value="RESOLVED">
                                <button type="submit" name="action_update_status" class="btn-action btn-resolve-style">Resolve</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; color: var(--text-muted); padding: 50px; background: var(--bg-card); border-radius: 16px; border: 1px dashed var(--border-color);">
                စစ်ဆေးရန် စောင့်ဆိုင်းနေသည့် Reports မရှိသေးပါဘူး bro။ 😎
            </div>
        <?php endif; ?>
    </div>
</div>