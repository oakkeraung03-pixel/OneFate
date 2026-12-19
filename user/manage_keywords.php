<?php
/**
 * manage_keywords.php
 * Premium Admin UI for Banned Keywords Management
 */

// Keyword အသစ်ထည့်ခြင်း
if (isset($_POST['add_word'])) {
    $new_word = trim($_POST['new_word']);
    if (!empty($new_word)) {
        $stmt = $conn->prepare("INSERT INTO banned_keywords (word) VALUES (?)");
        $stmt->bind_param("s", $new_word);
        $stmt->execute();
        $stmt->close();
        echo "<script>window.location.href='admin_dashboard.php?page=manage_keywords';</script>";
        exit;
    }
}

// Keyword ဖျက်ခြင်း
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM banned_keywords WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    echo "<script>window.location.href='admin_dashboard.php?page=manage_keywords';</script>";
    exit;
}

// Keyword စာရင်းထုတ်ယူခြင်း
$keywords = $conn->query("SELECT * FROM banned_keywords ORDER BY id DESC");
?>

<div class="table-section">
    <div class="table-header" style="margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
        <h3 style="font-size: 18px; color: var(--text-main); font-weight: 700;">
            <i class="fa-solid fa-shield-halved" style="color: var(--primary); margin-right: 8px;"></i> Banned Keywords Management
        </h3>
        
        <form method="POST" style="display:flex; gap:10px; background: #fff; padding: 5px; border-radius: 12px; border: 1px solid var(--border-color);">
            <input type="text" name="new_word" placeholder="စကားလုံးအသစ် ထည့်ရန်..." required 
                   style="padding: 10px 15px; border: none; outline: none; border-radius: 8px; width: 250px; background: #fdfdfd;">
            <button type="submit" name="add_word" style="background: linear-gradient(135deg, var(--primary), #ff6b95); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: 600; transition: 0.3s; box-shadow: 0 4px 15px rgba(255, 71, 126, 0.3);">
                <i class="fa-solid fa-plus"></i> Add
            </button>
        </form>
    </div>

    <div class="table-responsive">
        <table style="width: 100%; border-collapse: separate; border-spacing: 0 10px;">
            <thead>
                <tr>
                    <th style="padding: 14px 16px; color: var(--primary); font-weight: 700;">Keyword</th>
                    <th style="padding: 14px 16px; color: var(--primary); font-weight: 700; text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($keywords->num_rows > 0): ?>
                    <?php while($row = $keywords->fetch_assoc()): ?>
                    <tr style="background: #fff; transition: all 0.2s; box-shadow: 0 2px 10px rgba(0,0,0,0.02);">
                        <td style="padding: 16px; font-weight: 600; border-radius: 12px 0 0 12px;"><?php echo htmlspecialchars($row['word']); ?></td>
                        <td style="padding: 16px; text-align: right; border-radius: 0 12px 12px 0;">
                            <a href="admin_dashboard.php?page=manage_keywords&delete=<?php echo $row['id']; ?>" 
                               onclick="return confirm('ဒီစကားလုံးကို တကယ်ဖျက်မှာလား?');"
                               style="color: #ff4757; background: #fff0f3; padding: 8px 16px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;">
                               <i class="fa-solid fa-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2" style="text-align: center; padding: 40px; color: #888; background: #fff; border-radius: 12px;">စကားလုံးစာရင်း မရှိသေးပါ။</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .table-section {
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 8px 32px 0 rgba(255, 71, 126, 0.1);
        padding: 30px;
        border-radius: 24px;
    }
    input[name="new_word"]:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 4px rgba(255, 71, 126, 0.1);
    }
    tr:hover { transform: scale(1.01); }
</style>