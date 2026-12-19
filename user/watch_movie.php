<?php
// user/watch_movie.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (file_exists('../config/db.php')) { include '../config/db.php'; }
elseif (file_exists('../config.php')) { include '../config.php'; }

if (!isset($conn) && isset($db)) { $conn = $db; }
if (!isset($conn) && isset($connect)) { $conn = $connect; }

if (!isset($conn)) { die("Database Connection ကို ရှာမတွေ့ပါ bro။"); }

$user_id = intval($_SESSION['user_id']);
$room_id = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;

if ($room_id <= 0) { die("Invalid Movie Room ID!"); }

// Update Online Status
$conn->query("UPDATE users SET last_active = NOW() WHERE id = $user_id");

$room = null;
$room_query = "SELECT * FROM movie_dates WHERE id = ? LIMIT 1";
if ($stmt = $conn->prepare($room_query)) {
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$room) { die("ရုပ်ရှင်အခန်း Room ID ($room_id) ကို ရှာမတွေ့ပါ bro။"); }

// Partner ID ရှာခြင်း
// Partner ID ရှာခြင်း
$couple_id = $room['couple_id'];
$partner_id = 0;
// Screenshot အရ column နာမည်က user_one_id နဲ့ user_two_id ဖြစ်ပါတယ်
$c_stmt = $conn->query("SELECT user_one_id, user_two_id FROM couples_status WHERE couple_id = $couple_id");
if ($c_row = $c_stmt->fetch_assoc()) {
    $partner_id = ($c_row['user_one_id'] == $user_id) ? $c_row['user_two_id'] : $c_row['user_one_id'];
}

$movie_id = intval($room['movie_id']);
$movie = null;
$movie_query = "SELECT * FROM movies WHERE movie_id = ? LIMIT 1";
if ($m_stmt = $conn->prepare($movie_query)) {
    $m_stmt->bind_param("i", $movie_id);
    $m_stmt->execute();
    $movie = $m_stmt->get_result()->fetch_assoc();
    $m_stmt->close();
}

if (!$movie) { die("Movies Table ထဲမှာ Movie ID ($movie_id) ကို ရှာမတွေ့ပါ bro။"); }

if ($room['room_status'] === 'PENDING') {
    $conn->query("UPDATE movie_dates SET room_status = 'ACCEPTED' WHERE id = $room_id");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Date Night - <?php echo htmlspecialchars($movie['title'] ?? 'Movie'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/peerjs@1.5.2/dist/peerjs.min.js"></script>
    <style>
        :root { --primary: #ff6584; --secondary: #9b51e0; --bg: #0f0f12; --card: #1e1e26; }
        body { margin: 0; background: var(--bg); color: #fff; font-family: 'Poppins', sans-serif; display: flex; flex-direction: column; height: 100vh; }
        .navbar { background: rgba(30, 30, 38, 0.8); backdrop-filter: blur(10px); padding: 15px 30px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--primary); }
        .back-btn { color: #fff; text-decoration: none; font-weight: 500; font-size: 14px; }
        .main-container { flex: 1; padding: 20px; display: flex; flex-direction: column; align-items: center; gap: 20px; }
        .video-wrapper { width: 100%; max-width: 950px; background: #000; border-radius: 20px; padding: 5px; border: 3px solid transparent; background-image: linear-gradient(var(--bg), var(--bg)), linear-gradient(45deg, var(--primary), var(--secondary)); background-origin: border-box; background-clip: padding-box, border-box; box-shadow: 0 10px 40px rgba(255, 101, 132, 0.2); position: relative; }
        video { width: 100%; border-radius: 15px; display: block; }
        .voice-section { width: 100%; max-width: 950px; background: var(--card); padding: 20px; border-radius: 20px; display: flex; justify-content: space-around; align-items: center; border: 1px solid #333; }
        .mic-box { text-align: center; display: flex; flex-direction: column; gap: 10px; }
        .voice-btn { width: 65px; height: 65px; border-radius: 50%; border: none; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; cursor: pointer; font-size: 24px; transition: 0.4s; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
        .voice-btn:hover { transform: scale(1.1); box-shadow: 0 0 20px var(--primary); }
        .sync-badge { background: rgba(0,0,0,0.4); padding: 5px 15px; border-radius: 20px; font-size: 12px; color: #2ecc71; border: 1px solid #2ecc71; }
    </style>
</head>
<body>

<div class="navbar">
    <a href="couple_dashboard.php?page=couple_chat" class="back-btn"><i class="fa-solid fa-heart"></i> Back to Chat</a>
    <div style="font-weight: 700; color: var(--primary); letter-spacing: 1px;">♥ <?php echo htmlspecialchars($movie['title'] ?? 'Movie'); ?> ♥</div>
    <div class="sync-badge">Sync Active</div>
</div>

<div class="main-container">
    <div class="video-wrapper">
        <video id="sharedVideo" controls playsinline src="/OneFate/<?php echo ltrim(htmlspecialchars($movie['movie_url']), '/'); ?>"></video>
    </div>

    <div class="voice-section">
        <div class="mic-box">
            <button id="myMicBtn" class="voice-btn" onclick="toggleMute()"><i class="fa-solid fa-microphone"></i></button>
            <span style="font-size: 12px; color: #aaa;">You (Me)</span>
        </div>
        <div class="mic-box">
            <button class="voice-btn" style="background: linear-gradient(135deg, #6c5ce7, #a29bfe);"><i class="fa-solid fa-microphone"></i></button>
            <span style="font-size: 12px; color: #aaa;">Partner</span>
        </div>
    </div>
</div>

<script>
const roomId = <?php echo $room_id; ?>;
const userId = <?php echo $user_id; ?>;
const partnerId = <?php echo $partner_id; ?>;
const video = document.getElementById('sharedVideo');
let isUpdatingFromServer = false;

// PeerJS Voice Logic
const peer = new Peer('user_' + userId);
let localStream;

navigator.mediaDevices.getUserMedia({ audio: true, video: false }).then(stream => {
    localStream = stream;
    const call = peer.call('user_' + partnerId, stream);
    call.on('stream', remoteStream => { const audio = new Audio(); audio.srcObject = remoteStream; audio.play(); });
});

// ... အပေါ်က code အတိုင်းပဲ ...
peer.on('call', call => {
    call.answer(localStream);
    call.on('stream', remoteStream => {
        const audio = new Audio();
        audio.srcObject = remoteStream;
        
        // Fix: Browser က အသံမထွက်ရင် ဒီမှာ Click တစ်ချက်လောက်ပေးလိုက်ပါ
        // သို့မဟုတ် ဒီလို auto-play စမ်းကြည့်ပါ
        audio.play().catch(e => {
            console.log("Autoplay blocked, user interaction required.");
            // ဒါမှမဟုတ် အသံကို unmuted လုပ်ပေးတဲ့ UI လေး တစ်ခုခု ထည့်ပေးရမယ်
        });
    });
});

function toggleMute() {
    let track = localStream.getAudioTracks()[0];
    track.enabled = !track.enabled;
    document.getElementById('myMicBtn').innerHTML = track.enabled ? '<i class="fa-solid fa-microphone"></i>' : '<i class="fa-solid fa-microphone-slash"></i>';
}

// Sync Logic
function sendSyncAction(isPlaying, currentTime) {
    let formData = new FormData();
    formData.append('room_id', roomId); formData.append('is_playing', isPlaying); formData.append('current_time', currentTime);
    fetch('ajax/sync_movie_status.php', { method: 'POST', body: formData });
}

video.addEventListener('play', () => { if (!isUpdatingFromServer) sendSyncAction(1, video.currentTime); });
video.addEventListener('pause', () => { if (!isUpdatingFromServer) sendSyncAction(0, video.currentTime); });

setInterval(() => {
    fetch(`ajax/sync_movie_status.php?room_id=${roomId}`).then(res => res.json()).then(data => {
        if (data.success && parseInt(data.last_action_by) !== userId) {
            isUpdatingFromServer = true;
            if (Math.abs(video.currentTime - data.current_time_seconds) > 1.5) video.currentTime = data.current_time_seconds;
            if (parseInt(data.is_playing) === 1) video.play(); else video.pause();
            setTimeout(() => { isUpdatingFromServer = false; }, 500);
        }
    });
}, 2000);
</script>
</body>
</html>