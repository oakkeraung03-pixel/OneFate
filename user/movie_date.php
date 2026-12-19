<?php
// user/movie_date.php
// dashboard ကနေ include လုပ်မှာမို့ database $conn နဲ့ $user_id ပါပြီးသားဖြစ်ပါတယ် bro

$current_user_id = intval($user_id);

// လက်ရှိ Active ဖြစ်နေတဲ့ Date Request ID ကို ရှာဖွေခြင်း
$date_request_id = 0;
$session_stmt = $conn->prepare("
    SELECT date_request_id FROM date_requests 
    WHERE (sender_id = ? OR receiver_id = ?) 
      AND UPPER(status) = 'COUPLE' 
    LIMIT 1
");
$session_stmt->bind_param("ii", $current_user_id, $current_user_id);
$session_stmt->execute();
$session_res = $session_stmt->get_result();
if ($row = $session_res->fetch_assoc()) {
    $date_request_id = intval($row['date_request_id']);
}
$session_stmt->close();

// ကန့်သတ်ချက် - ချစ်သူမရှိသေးရင် ပေးမကြည့်ပါဘူး
if ($date_request_id === 0) {
    echo "<div class='custom-page-card' style='text-align:center; padding:40px 20px; background:white; border-radius:20px; border:1px solid #f7d6de;'>
            <i class='fa-solid fa-heart-crack' style='font-size:54px; color:var(--primary-pink); margin-bottom:15px;'></i>
            <h3>Movie Date သို့ ဝင်ရောက်ခွင့်မရှိပါ</h3>
            <p style='color:var(--text-muted); font-size:14px; margin-top:10px;'>ABC လက်ရှိအချိန်တွင် သင်သည် မည်သူနှင့်မျှ Date ဖြစ်မနေသေးပါဘူး bro။</p>
          </div>";
    return;
}

// Database ထဲက ရုပ်ရှင်စာရင်းတွေကို ဆွဲထုတ်ခြင်း
$movies_query = "SELECT * FROM movies ORDER BY movie_id DESC";
$movies_res = $conn->query($movies_query);
?>

<style>
    .movie-gallery-container { padding: 10px; }
    .movie-section-title { font-size: 20px; font-weight: 800; color: #4a2831; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .movie-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 24px; }
    .movie-card { background: #ffffff; border: 1px solid #f7d6de; border-radius: 20px; overflow: hidden; box-shadow: 0 6px 15px rgba(255, 101, 132, 0.03); transition: transform 0.2s, box-shadow 0.2s; display: flex; flex-direction: column; }
    .movie-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(255, 101, 132, 0.08); }
    .movie-poster-wrapper { position: relative; width: 100%; height: 180px; background: #f3f4f6; }
    .movie-poster { width: 100%; height: 100%; object-fit: cover; }
    .movie-genre-badge { position: absolute; top: 12px; left: 12px; background: rgba(255, 255, 255, 0.9); color: #ff3366; padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; backdrop-filter: blur(3px); }
    .movie-card-body { padding: 16px; display: flex; flex-direction: column; flex: 1; }
    .movie-title { font-size: 16px; font-weight: 700; color: #4a2831; margin-bottom: 6px; }
    .movie-meta { font-size: 12px; color: #9e7f86; margin-bottom: 10px; }
    .movie-desc { font-size: 13px; color: #6b5156; line-height: 1.4; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .start-date-btn { margin-top: auto; background: linear-gradient(135deg, #ff6584 0%, #ff3366 100%); color: #ffffff; border: none; padding: 10px 16px; border-radius: 14px; font-weight: 700; font-size: 13.5px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(255, 51, 102, 0.15); transition: all 0.2s; }
    .start-date-btn:hover { opacity: 0.9; }
    .start-date-btn:disabled { background: #bdc3c7; box-shadow: none; cursor: not-allowed; }
</style>

<div class="movie-gallery-container">
    <div class="movie-section-title">
        <i class="fa-solid fa-film" style="color: #ff3366;"></i> Couple Movie Theater 🍿
    </div>

    <div class="movie-grid">
        <?php if($movies_res && $movies_res->num_rows > 0): ?>
            <?php while($movie = $movies_res->fetch_assoc()): ?>
                <div class="movie-card">
                    <div class="movie-poster-wrapper">
                        <img src="../<?php echo htmlspecialchars($movie['thumbnail']); ?>" 
                             class="movie-poster" 
                             alt="poster"
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1536440136628-849c177e76a1?w=500&auto=format&fit=crop&q=60';">
                        <span class="movie-genre-badge"><?php echo htmlspecialchars($movie['genre']); ?></span>
                    </div>
                    
                    <div class="movie-card-body">
                        <h4 class="movie-title"><?php echo htmlspecialchars($movie['title']); ?></h4>
                        <div class="movie-meta">
                            <i class="fa-regular fa-clock"></i> <?php echo intval($movie['duration_mins']); ?> mins
                        </div>
                        <p class="movie-desc"><?php echo htmlspecialchars($movie['description']); ?></p>
                        
                        <button type="button" class="start-date-btn" id="movieBtn_<?php echo $movie['movie_id']; ?>" onclick="startMovieDate(<?php echo $movie['movie_id']; ?>)">
                            <i class="fa-solid fa-play"></i> Invite to Watch
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="grid-column: 1/-1; text-align:center; color:var(--text-muted); padding:30px;">ရုပ်ရှင်ဇာတ်ကားများ မရှိသေးပါ bro။</p>
        <?php endif; ?>
    </div>
</div>

<script>
function startMovieDate(movieId) {
    const btn = document.getElementById('movieBtn_' + movieId);
    if (!btn) return;

    const dateRequestId = <?php echo isset($date_request_id) ? intval($date_request_id) : 0; ?>;

    if (dateRequestId === 0) {
        alert("Active Date Request မရှိသည့်အတွက် လုပ်ဆောင်၍မရပါ bro!");
        return;
    }

    btn.disabled = true;
    const originalContent = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';

    let formData = new FormData();
    formData.append('movie_id', movieId);
    formData.append('date_request_id', dateRequestId);

    fetch('ajax/start_movie_date.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            alert("ချစ်သူဆီ ရုပ်ရှင်ကြည့်ဖို့ ဖိတ်ခေါ်စာ ပို့လိုက်ပါပြီ bro!");
            window.location.href = "?page=couple_chat";
        } else {
            alert("Error: " + data.message);
            btn.disabled = false;
            btn.innerHTML = originalContent;
        }
    })
    .catch(err => {
        console.error("AJAX Error:", err);
        btn.disabled = false;
        btn.innerHTML = originalContent;
    });
}
</script>