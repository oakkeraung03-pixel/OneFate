<?php
// search.php
if (!isset($conn)) die("Access Denied");

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
?>

<div class="custom-page-card">
    <div style="border-bottom: 2px solid var(--border-color); padding-bottom: 10px; margin-bottom: 20px;">
        <h3 style="color: var(--primary-pink); font-size: 18px;">
            <i class="fa-solid fa-search"></i> Search Results for: 
            <span style="color: var(--text-dark);">"<?php echo htmlspecialchars($search_query); ?>"</span>
        </h3>
    </div>

    <?php if (!empty($search_query)): ?>
        
        <div style="margin-bottom: 30px;">
            <h4 style="color: var(--text-dark); margin-bottom: 12px; font-size: 15px; border-left: 4px solid var(--primary-pink); padding-left: 10px;">People</h4>
            <?php
            // User ရှာခြင်း
            $stmt = $conn->prepare("SELECT id, username, profile_photo FROM users WHERE username LIKE ? LIMIT 5");
            $like_q = "%$search_query%";
            $stmt->bind_param("s", $like_q);
            $stmt->execute();
            $users = $stmt->get_result();
            
            if ($users->num_rows > 0):
                while ($u = $users->fetch_assoc()):
                    $avatar = (!empty($u['profile_photo']) && file_exists("../" . $u['profile_photo'])) ? "../" . $u['profile_photo'] : "../assets/default-avatar.png";
            ?>
                    <div style='display:flex; align-items:center; gap:15px; padding:12px; background: #fffcfd; border-radius:12px; margin-bottom:8px; border: 1px solid var(--border-color);'>
                        <img src='<?php echo htmlspecialchars($avatar); ?>' style='width:45px; height:45px; border-radius:50%; object-fit:cover; border: 2px solid var(--border-color);'>
                        <a href='single_dashboard.php?page=view_profile&id=<?php echo $u['id']; ?>' style='text-decoration:none; color:var(--text-dark); font-weight:700; font-size: 15px;'>
                            <?php echo htmlspecialchars($u['username']); ?>
                        </a>
                    </div>
            <?php 
                endwhile;
            else:
                echo "<p style='font-size:13px; color:var(--text-muted); font-style:italic;'>No matching users found.</p>";
            endif;
            $stmt->close();
            ?>
        </div>

        <div>
            <h4 style="color: var(--text-dark); margin-bottom: 12px; font-size: 15px; border-left: 4px solid var(--primary-pink); padding-left: 10px;">Posts</h4>
            <?php
            // Error တက်တဲ့နေရာကို ပြင်ထားပါတယ်။
            // မင်း table ထဲမှာ id မဟုတ်ဘဲ post_id သို့မဟုတ် တခြားနာမည်ဖြစ်နေရင် ဒီနေရာမှာ အစားထိုးပါ
            $stmt = $conn->prepare("SELECT content, created_at FROM posts WHERE content LIKE ? ORDER BY created_at DESC LIMIT 5");
            $stmt->bind_param("s", $like_q);
            $stmt->execute();
            $posts = $stmt->get_result();
            
            if ($posts->num_rows > 0):
                while ($p = $posts->fetch_assoc()):
            ?>
                    <div style='background:#ffffff; padding:15px; border-radius:12px; margin-bottom:12px; border: 1px solid #fce4ec; box-shadow: 0 2px 8px rgba(0,0,0,0.03);'>
                        <p style='font-size:14px; color:var(--text-dark); line-height: 1.5;'>
                            <?php 
                            $content = $p['content'];
                            echo htmlspecialchars(mb_substr($content, 0, 150)); 
                            echo mb_strlen($content) > 150 ? '...' : ''; 
                            ?>
                        </p>
                        <small style="color: var(--text-muted); font-size: 11px;"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></small>
                    </div>
            <?php 
                endwhile;
            else:
                echo "<p style='font-size:13px; color:var(--text-muted); font-style:italic;'>No matching posts found.</p>";
            endif;
            $stmt->close();
            ?>
        </div>

    <?php else: ?>
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            <i class="fa-solid fa-magnifying-glass" style="font-size: 40px; margin-bottom: 10px; opacity: 0.5;"></i>
            <p>Enter a username or keyword to start searching.</p>
        </div>
    <?php endif; ?>
</div>