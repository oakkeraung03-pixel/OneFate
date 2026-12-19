<?php
// user/couple_chat.php
// couple_dashboard.php ကနေ include လုပ်တာမို့ Session နဲ့ $conn က ပါပြီးသားဖြစ်ပါတယ် bro

$current_user_id = intval($user_id);

// =========================================================
// ၁။ ACTIVE DATE SESSION ကို ရှာဖွေခြင်း
// =========================================================
$partner_id = 0;
$partner_name = "My Partner";
$partner_avatar = "";
$date_request_id = 0;

$session_stmt = $conn->prepare("
    SELECT date_request_id, sender_id, receiver_id 
    FROM date_requests 
    WHERE (sender_id = ? OR receiver_id = ?) 
      AND UPPER(status) = 'COUPLE' 
    LIMIT 1
");
$session_stmt->bind_param("ii", $current_user_id, $current_user_id);
$session_stmt->execute();
$session_res = $session_stmt->get_result();

if ($row = $session_res->fetch_assoc()) {
    $date_request_id = intval($row['date_request_id']);
    $partner_id = ($current_user_id === intval($row['sender_id'])) ? intval($row['receiver_id']) : intval($row['sender_id']);
}
$session_stmt->close();

// တစ်ဖက်လူ (Partner) ရဲ့ Profile အချက်အလက်ကို ဆွဲထုတ်ခြင်း
if ($partner_id > 0) {
    $p_stmt = $conn->prepare("SELECT username, profile_photo FROM users WHERE id = ?");
    $p_stmt->bind_param("i", $partner_id);
    $p_stmt->execute();
    $p_res = $p_stmt->get_result()->fetch_assoc();
    if ($p_res) {
        $partner_name = $p_res['username'];
        $partner_avatar = $p_res['profile_photo'];
    }
    $p_stmt->close();
} else {
    echo "<div class='custom-page-card' style='text-align:center; padding:40px 20px;'>
            <i class='fa-solid fa-heart-crack' style='font-size:54px; color:var(--primary-pink); margin-bottom:15px;'></i>
            <h3>Date Chat သို့ ဝင်ရောက်ခွင့်မရှိပါ</h3>
            <p style='margin-top:10px; font-size:14px; color:var(--text-muted);'>သင်သည် လက်ရှိအချိန်တွင် မည်သူတစ်ဦးတစ်ယောက်နှင့်မျှ Date ဖြစ်မနေသေးပါဘူး bro။</p>
            <a href='couple_dashboard.php?page=discover' class='romantic-btn' style='display:inline-block; margin-top:20px; max-width:200px;'>Discover သို့သွားရန်</a>
          </div>";
    return;
}

// =========================================================
// 🔥 ၂။ REAL LOVE STREAK LOGIC
// =========================================================
$streak_count = 0;
try {
    $streak_stmt = $conn->prepare("
        SELECT DATE(created_at) as msg_date 
        FROM couple_messages 
        WHERE date_request_id = ? AND is_unsent = 0
        GROUP BY DATE(created_at) 
        ORDER BY msg_date DESC
    ");
    $streak_stmt->bind_param("i", $date_request_id);
    $streak_stmt->execute();
    $streak_res = $streak_stmt->get_result();
    
    $dates = [];
    while($d_row = $streak_res->fetch_assoc()) {
        $dates[] = $d_row['msg_date'];
    }
    $streak_stmt->close();
    
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    if (!empty($dates) && ($dates[0] == $today || $dates[0] == $yesterday)) {
        $streak_count = 1; 
        for ($i = 0; $i < count($dates) - 1; $i++) {
            $current_d = strtotime($dates[$i]);
            $next_d = strtotime($dates[$i+1]);
            if (($current_d - $next_d) / (60 * 60 * 24) == 1) {
                $streak_count++;
            } else {
                break;
            }
        }
    }
} catch (Exception $e) {
    $streak_count = 0;
}
?>

<style>
    /* 💬 PREMIUM CHAT BOX CONTAINER */
    .chat-wrapper {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 190px);
        min-height: 480px;
        background: #ffffff;
        border: 1px solid #f7d6de;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(255, 101, 132, 0.04);
        position: relative;
    }
    
    /* 👤 CHAT CUSTOM HEADER */
    .chat-header {
        background: linear-gradient(to right, #ffffff, #fff5f7);
        padding: 14px 22px;
        border-bottom: 1px solid #f7d6de;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .chat-header-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .chat-header-avatar-holder {
        width: 44px; height: 44px; background: #fff0f3; border-radius: 50%; overflow: hidden; border: 2px solid #ff6584; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 3px 10px rgba(255, 101, 132, 0.15);
    }
    .chat-header-title { font-size: 15.5px; font-weight: 700; color: #4a2831; }
    .chat-status-tag { font-size: 11px; color: #ff3366; font-weight: 600; display: flex; align-items: center; gap: 5px; margin-top: 1px; }
    .chat-status-tag::before { content: ''; display: inline-block; width: 6px; height: 6px; background-color: #2ecc71; border-radius: 50%; box-shadow: 0 0 8px #2ecc71; }

    /* 🔥 STREAK CHAT BADGE */
    .chat-streak-badge {
        display: flex; align-items: center; gap: 6px; background: linear-gradient(135deg, #ffefe5 0%, #ffe0cc 100%); border: 1px solid #ffb380; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 800; color: #e65c00;
        box-shadow: 0 3px 8px rgba(230, 92, 0, 0.08); animation: flamePulse 1.5s infinite ease-in-out;
    }
    @keyframes flamePulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.04); box-shadow: 0 4px 12px rgba(230, 92, 0, 0.15); }
        100% { transform: scale(1); }
    }

    /* 📜 CHAT BODY STREAM */
    .chat-body {
        flex: 1; padding: 22px; overflow-y: auto; background-color: #fff9fa; background-image: radial-gradient(#ffccd5 0.85px, transparent 0.85px), radial-gradient(#ffccd5 0.85px, #fff9fa 0.85px); background-size: 26px 26px; background-position: 0 0, 13px 13px; display: flex; flex-direction: column; gap: 14px; scroll-behavior: smooth;
    }

    /* 💭 CHAT BUBBLE CONTEXT STRUCTURE */
    .msg-row { display: flex; width: 100%; margin-bottom: 4px; }
    .msg-row.me { justify-content: flex-end; }
    .msg-row.partner { justify-content: flex-start; }

    .msg-flex-container { display: flex; align-items: center; gap: 8px; max-width: 70%; position: relative; }
    .msg-row.me .msg-flex-container { flex-direction: row-reverse; }
    .msg-row.partner .msg-flex-container { flex-direction: row; }

    .msg-bubble {
        padding: 11px 16px; font-size: 14.5px; line-height: 1.5; word-break: break-word; box-shadow: 0 2px 8px rgba(0,0,0,0.02); position: relative;
    }
    .msg-row.partner .msg-bubble { background: #ffffff; color: #4a2831; border-radius: 4px 18px 18px 18px; border: 1px solid #f2d6dc; }
    .msg-row.me .msg-bubble { background: linear-gradient(135deg, #ff6584 0%, #ff3366 100%); color: #ffffff; border-radius: 18px 4px 18px 18px; box-shadow: 0 4px 12px rgba(255, 51, 102, 0.18); }

    /* 🚫 Unsent Message Appearance */
    .msg-bubble.unsent-view { background: #f3f4f6 !important; color: #9ca3af !important; border: 1px dashed #d1d5db !important; font-style: italic !important; box-shadow: none !important; border-radius: 14px !important; }

    /* 🛠️ HOVER ACTIONS SYSTEM */
    .msg-flex-container:hover .msg-action-bar { display: flex; }

    .action-mini-btn { 
        background: #ffffff; border: 1px solid #f7d6de; width: 28px; height: 28px; border-radius: 50%; display: flex; justify-content: center; align-items: center; cursor: pointer; font-size: 11px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); transition: all 0.15s;
    }
    .action-mini-btn.btn-edit { color: #3b82f6; }
    .action-mini-btn.btn-edit:hover { background: #3b82f6; color: #ffffff; border-color: #3b82f6; }
    .action-mini-btn.btn-delete { color: #ef4444; }
    .action-mini-btn.btn-delete:hover { background: #ef4444; color: #ffffff; border-color: #ef4444; }

    .sticker-img { max-width: 110px; height: auto; border-radius: 12px; transition: transform 0.2s; }
    .sticker-img:hover { transform: scale(1.08); }

    .chat-img-view { max-width: 220px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); cursor: pointer; display: block; margin: 4px 0; }

    .msg-status-container { font-size: 10.5px; margin-top: 4px; display: flex; width: 100%; color: #9e7f86; padding: 0 4px; }
    .msg-row.me .msg-status-container { justify-content: flex-end; }
    .msg-row.partner .msg-status-container { justify-content: flex-start; }

    /* 🎛️ PICKERS PANEL */
    .picker-window {
        display: none; position: absolute; bottom: 74px; background: #ffffff; border: 1px solid #f7d6de; border-radius: 24px; padding: 16px; box-shadow: 0 12px 35px rgba(255,101,132,0.14); z-index: 999;
    }
    .sticker-grid img { width: 100%; height: 58px; object-fit: contain; cursor: pointer; transition: transform 0.15s ease; }
    .sticker-grid img:hover { transform: scale(1.2); }
    .emoji-grid span { font-size: 24px; cursor: pointer; text-align: center; transition: transform 0.12s ease; padding: 4px; }
    .emoji-grid span:hover { transform: scale(1.3); }

    /* ⌨️ CHAT FOOTER INPUT BAR */
    .chat-footer-bar { position: relative; background: #ffffff; padding: 14px 20px; border-top: 1px solid #f7d6de; display: flex; align-items: center; gap: 12px; }
    .chat-icon-action-btn { background: transparent; border: none; font-size: 22px; cursor: pointer; transition: transform 0.15s ease; display: flex; align-items: center; justify-content: center; }
    .chat-icon-action-btn:hover { transform: scale(1.18); }

    .chat-input-pill-field { flex: 1; border: 1.5px solid #f7d6de; padding: 12px 18px; border-radius: 25px; outline: none; font-size: 14.5px; background: #fffcfd; color: #4a2831; transition: all 0.2s; }
    .chat-input-pill-field:focus { border-color: #ff6584; background: #ffffff; box-shadow: 0 0 10px rgba(255, 101, 132, 0.08); }

    .chat-action-submit-btn {
        background: linear-gradient(135deg, #ff6584 0%, #ff3366 100%); color: white; border: none; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 12px rgba(255, 101, 132, 0.25); transition: all 0.2s; opacity: 0.5; pointer-events: none;
    }
    .chat-action-submit-btn.active { opacity: 1; pointer-events: auto; }

    /* 🏷️ EDIT RIBBON */
    .chat-edit-ribbon { display: none; background: #fff0f3; border-top: 1px solid #f7d6de; padding: 8px 22px; font-size: 12.5px; color: #ff3366; font-weight: 600; justify-content: space-between; align-items: center; }
    
    /* 🎙️ Mic Recording Pulsing */
    .recording-active { color: #ef4444 !important; animation: micPulse 1s infinite alternate; }
    @keyframes micPulse { 0% { transform: scale(1); opacity: 1; } 100% { transform: scale(1.2); opacity: 0.7; } }

    /* 🎙️ CUSTOM MODERN AUDIO PLAYER BUBBLE */
    .voice-player-bubble {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 16px;
        border-radius: 18px;
        min-width: 220px;
        user-select: none;
        box-shadow: 0 4px 12px rgba(255, 51, 102, 0.1);
    }

    /* တစ်ဖက်လူ ပို့တဲ့ အသံဖိုင် (ဘယ်ဘက်) */
    .msg-row.partner .voice-player-bubble {
        background: #ffffff;
        border: 1px solid #f2d6dc;
        color: #4a2831;
    }

    /* ကိုယ်ပို့တဲ့ အသံဖိုင် (ညာဘက်) */
    .msg-row.me .voice-player-bubble {
        background: linear-gradient(135deg, #ff6584 0%, #ff3366 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(255, 51, 102, 0.18);
    }

    /* Play/Pause Button */
    .audio-play-btn {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 14px;
        transition: transform 0.15s ease;
    }
    .msg-row.partner .audio-play-btn {
        background: #fff0f3;
        color: #ff3366;
    }
    .msg-row.me .audio-play-btn {
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }
    .audio-play-btn:hover {
        transform: scale(1.08);
    }

    /* Waveform simulation bars */
    .audio-wave-bars {
        display: flex;
        align-items: center;
        gap: 2.5px;
        flex: 1;
        height: 20px;
    }
    .wave-bar {
        width: 3px;
        border-radius: 2px;
        animation-play-state: paused;
    }
    .msg-row.partner .wave-bar { background: #ffccd5; }
    .msg-row.me .wave-bar { background: rgba(255, 255, 255, 0.4); }

    /* အသံဖွင့်နေချိန် wave တုန်ခါမယ့် animation */
    .audio-wave-bars.playing .wave-bar {
        animation: waveBounce 0.6s ease-in-out infinite alternate;
    }
    .msg-row.me .audio-wave-bars.playing .wave-bar { background: #ffffff; }
    .msg-row.partner .audio-wave-bars.playing .wave-bar { background: #ff3366; }

    @keyframes waveBounce {
        0% { height: 4px; }
        100% { height: 18px; }
    }

    /* Audio Duration Text */
    .audio-duration-txt {
        font-size: 11.5px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        opacity: 0.85;
    }

    /* 🎬 MOVIE INVITATION CARD LOOKS */
    .movie-invite-bubble {
        background: linear-gradient(135deg, #ff758c 0%, #ff7eb3 100%) !important;
        color: white !important;
        border: none !important;
        border-radius: 18px !important;
        padding: 14px 18px !important;
        max-width: 280px;
        box-shadow: 0 6px 20px rgba(255, 117, 140, 0.35) !important;
    }
    .movie-card-btn {
        display: block; width: 100%; text-align: center; background: #ffffff; color: #ff758c; font-weight: bold; border: none; padding: 8px 12px; border-radius: 10px; text-decoration: none; font-size: 13px; box-shadow: 0 4px 10px rgba(0,0,0,0.06); transition: all 0.2s; margin-top: 10px; cursor: pointer;
    }
    .movie-card-btn:hover { background: #fff0f2; transform: translateY(-1px); }
</style>

<div class="chat-wrapper">
    <div class="chat-header">
        <div class="chat-header-left">
            <div class="chat-header-avatar-holder">
                <?php if(!empty($partner_avatar) && file_exists("../" . $partner_avatar)): ?>
                    <img src="../<?php echo htmlspecialchars($partner_avatar); ?>" style="width:100%; height:100%; object-fit:cover;">
                <?php else: ?>
                    <i class="fa-solid fa-user" style="color: #ff6584; font-size: 16px;"></i>
                <?php endif; ?>
            </div>
            <div>
                <h4 class="chat-header-title"><?php echo htmlspecialchars($partner_name); ?></h4>
                <span class="chat-status-tag">Connected in Love Space</span>
            </div>
        </div>
        
        <div class="chat-streak-badge">
            <i class="fa-solid fa-fire"></i> <span id="liveStreakCounter"><?php echo $streak_count; ?></span>
        </div>
    </div>

    <div class="chat-body" id="chatStreamBox"></div>

    <div class="chat-edit-ribbon" id="editRibbonBar">
        <span><i class="fa-solid fa-pen-to-square"></i> စာသားကို ပြင်ဆင်နေပါသည်...</span>
        <i class="fa-solid fa-circle-xmark" style="cursor:pointer; font-size:16px; color:#9e7f86;" onclick="exitEditMode()"></i>
    </div>

    <div class="chat-footer-bar">
        <div id="stickerPickerWindow" class="picker-window" style="left: 20px; width: 280px;">
            <h5 style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px; font-weight: 700;"><i class="fa-solid fa-heart-pulse"></i> SEND PREMIUM STICKER</h5>
            <div class="sticker-grid" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px;">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f496/512.gif" onclick="sendSticker('sparkling_heart')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f80c/512.gif" onclick="sendSticker('heart_arrow')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f970/512.gif" onclick="sendSticker('heart_face')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f618/512.gif" onclick="sendSticker('blowing_kiss')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f917/512.gif" onclick="sendSticker('hugging')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f4af/512.gif" onclick="sendSticker('100_mark')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f431/512.gif" onclick="sendSticker('cute_cat')">
                <img src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f339/512.gif" onclick="sendSticker('red_rose')">
            </div>
        </div>

        <div id="emojiPickerWindow" class="picker-window" style="left: 65px; width: 260px;">
            <div class="emoji-grid" style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px;">
                <span onclick="insertEmoji('❤️')">❤️</span> <span onclick="insertEmoji('💖')">💖</span>
                <span onclick="insertEmoji('🥰')">🥰</span> <span onclick="insertEmoji('😘')">😘</span>
                <span onclick="insertEmoji('😍')">😍</span> <span onclick="insertEmoji('🌹')">🌹</span>
                <span onclick="insertEmoji('🌸')">🌸</span> <span onclick="insertEmoji('✨')">✨</span>
                <span onclick="insertEmoji('😂')">😂</span> <span onclick="insertEmoji('🥺')">🥺</span>
                <span onclick="insertEmoji('😭')">😭</span> <span onclick="insertEmoji('👍')">👍</span>
            </div>
        </div>

        <input type="file" id="chatImageInput" accept="image/*" style="display:none;" onchange="uploadImageFile(this)">

        <button type="button" onclick="toggleStickers(event)" class="chat-icon-action-btn" style="color: #ff6584;"><i class="fa-solid fa-face-smile-wink"></i></button>
        <button type="button" onclick="toggleEmojis(event)" class="chat-icon-action-btn" style="color: #ffca28;"><i class="fa-solid fa-laugh-beam"></i></button>
        
        <button type="button" onclick="document.getElementById('chatImageInput').click()" class="chat-icon-action-btn" style="color: #4b5563;" title="ပုံပို့ရန်"><i class="fa-solid fa-paperclip"></i></button>
        
        <button type="button" id="micRecordBtn" onclick="toggleVoiceRecording()" class="chat-icon-action-btn" style="color: #3b82f6;" title="အသံဖမ်းရန်"><i class="fa-solid fa-microphone"></i></button>

        <input type="text" id="chatMsgInput" class="chat-input-pill-field" placeholder="မင်းရဲ့ ချစ်သူဆီ စာတိုလေး ပို့လိုက်ပါ..." onkeypress="if(event.key === 'Enter') handleSendAction();" autocomplete="off">

        <button type="button" id="chatSendBtn" onclick="handleSendAction()" class="chat-action-submit-btn">
            <i class="fa-solid fa-paper-plane" id="chatSendIcon" style="font-size: 15px;"></i>
        </button>
    </div>
</div>

<div id="deleteOptionsModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.4); z-index:10000; justify-content:center; align-items:center; backdrop-filter:blur(3px);">
    <div style="background:#ffffff; padding:24px; border-radius:24px; width:88%; max-width:320px; text-align:center; box-shadow:0 15px 35px rgba(0,0,0,0.15);">
        <h4 style="margin-bottom:10px; font-weight:700; color:#4a2831; font-size:16px;">မက်ဆေ့ခ်ျဖျက်သိမ်းရန်</h4>
        <p style="font-size:13px; color:#9e7f86; margin-bottom:20px;">ဤစာတိုကို မည်သို့ ဖျက်လိုပါသနည်း?</p>
        <button onclick="confirmDeleteAction('for_me')" style="width:100%; padding:12px; margin-bottom:8px; border:none; background:#f3f4f6; color:#4b5563; font-weight:700; border-radius:14px; cursor:pointer; font-size:14px;">Delete For Me (ကိုယ့်ဆီကပဲဖျက်)</button>
        <button id="delEveryoneBtn" onclick="confirmDeleteAction('everyone')" style="width:100%; padding:12px; margin-bottom:16px; border:none; background:#fee2e2; color:#ef4444; font-weight:700; border-radius:14px; cursor:pointer; font-size:14px;">Unsent For Everyone (နှစ်ဦးလုံးအတွက်)</button>
        <span onclick="closeDeleteModal()" style="font-size:13.5px; color:#9e7f86; cursor:pointer; font-weight:600; display:inline-block;">မလုပ်တော့ပါ</span>
    </div>
</div>

<script>
const currentUserId = <?php echo $current_user_id; ?>;
const dateRequestId = <?php echo $date_request_id; ?>;
let globalPartnerLastRead = ""; 
let lastMsgId = 0; 

// State Controls
let isEditMode = false;
let editingMessageId = null;
let activeDeleteMessageId = null;

// Voice Recording States
let mediaRecorder = null;
let audioChunks = [];
let isRecording = false;

const msgInput = document.getElementById('chatMsgInput');
const sendBtn = document.getElementById('chatSendBtn');
const sendIcon = document.getElementById('chatSendIcon');
const editRibbonBar = document.getElementById('editRibbonBar');

msgInput.addEventListener('input', function() {
    if (this.value.trim().length > 0) {
        sendBtn.classList.add('active');
    } else {
        if(!isEditMode) sendBtn.classList.remove('active');
    }
});

function toggleStickers(e) {
    e.stopPropagation();
    document.getElementById('emojiPickerWindow').style.display = 'none';
    let s = document.getElementById('stickerPickerWindow');
    s.style.display = (s.style.display === 'block') ? 'none' : 'block';
}

function toggleEmojis(e) {
    e.stopPropagation();
    document.getElementById('stickerPickerWindow').style.display = 'none';
    let em = document.getElementById('emojiPickerWindow');
    em.style.display = (em.style.display === 'block') ? 'none' : 'block';
}

document.addEventListener('click', function() {
    document.getElementById('stickerPickerWindow').style.display = 'none';
    document.getElementById('emojiPickerWindow').style.display = 'none';
});

function insertEmoji(emoji) {
    msgInput.value += emoji;
    msgInput.focus();
    sendBtn.classList.add('active');
}

// 📥 FETCH STREAM REAL-TIME (With Image & Audio rendering block)
function fetchMessages() {
    fetch(`get_couple_messages.php?date_request_id=${dateRequestId}&last_id=0`)
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            let stream = document.getElementById('chatStreamBox');
            
            if (typeof data.streak_count !== 'undefined') {
                document.getElementById('liveStreakCounter').innerText = data.streak_count;
            }
            if (data.partner_last_read) {
                globalPartnerLastRead = data.partner_last_read;
            }

            let htmlBuffer = "";

            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    let isMe = (parseInt(msg.sender_id) === currentUserId);
                    let rowClass = isMe ? 'msg-row me' : 'msg-row partner';
                    let currentMsgId = parseInt(msg.message_id);
                    let isUnsent = (parseInt(msg.is_unsent) === 1);
                    let isEdited = (parseInt(msg.is_edited ?? 0) === 1);
                    
                    let contentHTML = "";
                    let actionHTML = "";

                    // ၁။ Content Layout သတ်မှတ်ခြင်း (IMAGE, AUDIO များကိုပါ ခွဲထုတ်ပုံဖော်ခြင်း)
                    if (isUnsent) {
                        let unsentLabel = isMe ? "🚫 You unsent a message" : "🚫 Partner unsent a message";
                        contentHTML = `<div class="msg-bubble unsent-view">${unsentLabel}</div>`;
                    } else if (msg.message_type === 'STICKER') {
                        contentHTML = `<img src="${msg.message_text}" class="sticker-img">`;
                    } else if (msg.message_type === 'IMAGE') {
                        contentHTML = `<img src="../${msg.message_text}" class="chat-img-view" onclick="window.open('../${msg.message_text}', '_blank')">`;
                    } else if (msg.message_type === 'AUDIO') {
                        let uniqueAudioId = `audio-player-${msg.message_id}`;
                        contentHTML = `
                            <div class="voice-player-bubble">
                                <audio id="${uniqueAudioId}" src="../${msg.message_text}" onloadedmetadata="initAudioDuration('${uniqueAudioId}')" ontimeupdate="updateAudioProgress('${uniqueAudioId}')" onended="resetAudioUI('${uniqueAudioId}')"></audio>
                                
                                <button class="audio-play-btn" id="btn-${uniqueAudioId}" onclick="toggleCustomAudio('${uniqueAudioId}')">
                                    <i class="fa-solid fa-play"></i>
                                </button>
                                
                                <div class="audio-wave-bars" id="wave-${uniqueAudioId}">
                                    <div class="wave-bar" style="height: 10px; animation-delay: 0.1s;"></div>
                                    <div class="wave-bar" style="height: 14px; animation-delay: 0.3s;"></div>
                                    <div class="wave-bar" style="height: 8px;  animation-delay: 0.5s;"></div>
                                    <div class="wave-bar" style="height: 16px; animation-delay: 0.2s;"></div>
                                    <div class="wave-bar" style="height: 11px; animation-delay: 0.4s;"></div>
                                    <div class="wave-bar" style="height: 6px;  animation-delay: 0.6s;"></div>
                                </div>
                                
                                <span class="audio-duration-txt" id="time-${uniqueAudioId}">0:00</span>
                            </div>
                        `;
                    } else {
                        // 🛠️ [CUSTOM ADDON] ဇာတ်ကားဖိတ်စာစာသား [MOVIE_INVITE|...] ဟုတ်မဟုတ် စစ်ထုတ်ခြင်း
                        if (msg.message_text.indexOf('[MOVIE_INVITE|') === 0) {
    let rawStr = msg.message_text.replace('[', '').replace(']', '');
    let parts = rawStr.split('|');
    let roomId = 0;
    let movieTitle = "ဇာတ်ကား";
    parts.forEach(part => {
        if (part.indexOf('room:') === 0) roomId = part.replace('room:', '');
        if (part.indexOf('title:') === 0) movieTitle = part.replace('title:', '');
    });

    // 💡 ဒီနေရာမှာ Partner ရောက်နေပြီလား စစ်ပါတယ်
    let partnerJoined = (msg.room_status === 'ACCEPTED');

    if (isMe) {
        contentHTML = `
            <div class="msg-bubble movie-invite-bubble">
                <div style="font-size:13px; font-weight:700; margin-bottom:4px;"><i class="fa-solid fa-film"></i> Movie Date Sent!</div>
                <div style="font-size:12px; opacity:0.9;">"${movieTitle}"</div>
                ${partnerJoined ? 
                    `<a href="watch_movie.php?room_id=${roomId}" class="movie-card-btn"><i class="fa-solid fa-play"></i> Partner ရောက်နေပြီ - အတူကြည့်မယ်!</a>` : 
                    `<button class="movie-card-btn" style="opacity:0.8; cursor:not-allowed;" disabled><i class="fa-solid fa-clock"></i> Partner ကို စောင့်နေဆဲ...</button>`
                }
            </div>`;
    } else {
        contentHTML = `
            <div class="msg-bubble movie-invite-bubble">
                <div style="font-size:13px; font-weight:700; margin-bottom:4px;"><i class="fa-solid fa-popcorn"></i> Movie Invitation!</div>
                <div style="font-size:12px; opacity:0.9;">ချစ်သူက "${movieTitle}" ကို အတူတူကြည့်ဖို့ ဖိတ်နေပါတယ်နော် 💕</div>
                <a href="watch_movie.php?room_id=${roomId}" class="movie-card-btn"><i class="fa-solid fa-play"></i> လက်ခံပြီး အတူကြည့်မယ်</a>
            </div>`;
    }

                        } else {
                            // ပုံမှန် စာသားများ ဖြစ်လျှင် မူလအတိုင်း ထုတ်ပြမည်
                            let editTag = isEdited ? `<span style="font-size:10px; opacity:0.5; display:block; text-align:right; margin-top:2px;">(edited)</span>` : '';
                            contentHTML = `<div class="msg-bubble">${escapeHTML(msg.message_text)}${editTag}</div>`;
                        }
                    }

                    // ၂။ Hover Action Buttons (Sticker, Image, Audio, Movie Invite တွေဆို Edit ခလုတ်ဖျောက်ထားမယ်)
                    let isMovieInvite = (msg.message_text.indexOf('[MOVIE_INVITE|') === 0);
                    let canEdit = (msg.message_type === 'TEXT' && !isMovieInvite);
                    if (isMe && !isUnsent) {
                        actionHTML = `
                            <div class="msg-action-bar">
                                ${canEdit ? `
                                <button class="action-mini-btn btn-edit" title="Edit" onclick="window.enterEditMode(${currentMsgId}, '${encodeURIComponent(msg.message_text)}', event)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>` : ''}
                                <button class="action-mini-btn btn-delete" title="Delete Options" onclick="window.openDeleteModal(${currentMsgId}, true, event)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        `;
                    } else if (!isUnsent) {
                        actionHTML = `
                            <div class="msg-action-bar">
                                <button class="action-mini-btn btn-delete" title="Delete For Me" onclick="window.openDeleteModal(${currentMsgId}, false, event)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        `;
                    }

                    // ၃။ Seen / Sent Badge Status
                    let metaHTML = "";
                    if (isMe && !isUnsent) {
                        let isSeen = false;
                        if (globalPartnerLastRead) {
                            let partnerReadTime = new Date(globalPartnerLastRead.replace(/-/g, "/"));
                            let msgTime = new Date(msg.created_at.replace(/-/g, "/"));
                            isSeen = (msgTime <= partnerReadTime);
                        }
                        metaHTML = `
                            <div class="msg-status-container">
                                <span style="color: ${isSeen ? '#2ecc71' : '#9e7f86'}; font-weight:600;">
                                    ${isSeen ? '<i class="fa-solid fa-check-double"></i> Seen' : '<i class="fa-solid fa-check"></i> Sent'}
                                </span>
                            </div>
                        `;
                    }

                    htmlBuffer += `
                        <div class="${rowClass}" id="msg-container-${currentMsgId}">
                            <div style="display:flex; flex-direction:column; width:100%; align-items: ${isMe ? 'flex-end' : 'flex-start'};">
                                <div class="msg-flex-container">
                                    ${actionHTML}
                                    ${contentHTML}
                                </div>
                                ${metaHTML}
                            </div>
                        </div>
                    `;
                });
                
                let isScrolledToBottom = stream.scrollHeight - stream.clientHeight <= stream.scrollTop + 100;
                let oldHTML = stream.innerHTML;
                
                if (oldHTML !== htmlBuffer) {
                    stream.innerHTML = htmlBuffer;
                    if (isScrolledToBottom && !isEditMode) {
                        stream.scrollTop = stream.scrollHeight;
                    }
                    // HTML အသစ်ဝင်လာပြီးတိုင်း audio duration တွေကို trigger ပေးခြင်း
                    document.querySelectorAll('audio').forEach(aud => {
                        if(aud.readyState >= 1) {
                            initAudioDuration(aud.id);
                        }
                    });
                }
            } else {
                stream.innerHTML = `<p style="text-align:center; color:var(--text-muted); font-size:13px; margin-top:40px;">နှစ်ယောက်တူတူ စကားစပြောလိုက်ပါဦး... 💕</p>`;
            }
        }
    }).catch(err => console.error("Error fetching chat:", err));
}

// 📸 FILE UPLOAD VIA AJAX
function uploadImageFile(input) {
    if (input.files && input.files[0]) {
        let file = input.files[0];
        let formData = new FormData();
        formData.append('date_request_id', dateRequestId);
        formData.append('chat_image', file);
        formData.append('message_type', 'IMAGE');

        fetch('send_couple_message.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                input.value = ""; 
                fetchMessages();
            } else {
                alert("ပုံတင်လို့မရပါ bro: " + data.message);
            }
        });
    }
}

// 🎙️ VOICE RECORDER CONTROLLER (JavaScript Audio API)
// အသံဖမ်းသည့် function
function toggleVoiceRecording() {
    let micBtn = document.getElementById('micRecordBtn');
    
    if (!isRecording) {
        navigator.mediaDevices.getUserMedia({ audio: true })
        .then(stream => {
            isRecording = true;
            micBtn.classList.add('recording-active');
            msgInput.placeholder = "အသံဖမ်းယူနေပါသည်...";
            msgInput.disabled = true;

            // 💡 အရေးကြီးဆုံး: MIME Type ကို သေချာသတ်မှတ်ပေးပါ
            const options = { mimeType: 'audio/webm;codecs=opus' };
            mediaRecorder = new MediaRecorder(stream, options);
            audioChunks = [];

            mediaRecorder.ondataavailable = e => {
                if (e.data.size > 0) {
                    audioChunks.push(e.data);
                }
            };

            mediaRecorder.onstop = () => {
                clearTimeout(recordingTimer);
                
                // 💡 Blob ဆောက်တဲ့နေရာမှာ chunks တွေကို သေချာစစ်ပါ
                let audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                
                let formData = new FormData();
                formData.append('date_request_id', dateRequestId);
                formData.append('chat_audio', audioBlob, 'voice.webm');
                formData.append('message_type', 'AUDIO');

                fetch('send_couple_message.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) { fetchMessages(); }
                    else { alert("အသံဖိုင်ပို့မရပါ: " + data.message); }
                });

                stream.getTracks().forEach(track => track.stop());
                
                isRecording = false;
                micBtn.classList.remove('recording-active');
                msgInput.placeholder = "မင်းရဲ့ ချစ်သူဆီ စာတိုလေး ပို့လိုက်ပါ...";
                msgInput.disabled = false;
            };

            // 💡 1000ms timeslice ကို ထည့်ပေးပါ
            mediaRecorder.start(1000); 

            recordingTimer = setTimeout(() => {
                if (isRecording) mediaRecorder.stop();
            }, 60000); 

        }).catch(err => {
            alert("Microphone ခွင့်ပြုချက် လိုအပ်ပါတယ်");
        });
    } else {
        isRecording = false;
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
        }
    }
}
// 🎙️ INITIALIZE AUDIO DURATION
window.initAudioDuration = function(audioId) {
    let audioElement = document.getElementById(audioId);
    let timeText = document.getElementById(`time-${audioId}`);
    if (!audioElement || !timeText) return;
    
    let duration = audioElement.duration;
    if (duration && !isNaN(duration) && duration !== Infinity) {
        let mins = Math.floor(duration / 60);
        let secs = Math.floor(duration % 60);
        if (secs < 10) secs = '0' + secs;
        timeText.innerText = `${mins}:${secs}`;
    }
};

// 🎙️ CUSTOM MODERN AUDIO PLAYER CONTROLS
window.toggleCustomAudio = function(audioId) {
    let audioElement = document.getElementById(audioId);
    let playBtnIcon = document.querySelector(`#btn-${audioId} i`);
    let waveContainer = document.getElementById(`wave-${audioId}`);
    
    if (!audioElement) return;

    document.querySelectorAll('audio').forEach(aud => {
        if (aud.id !== audioId && !aud.paused) {
            aud.pause();
            let otherBtnIcon = document.querySelector(`#btn-${aud.id} i`);
            if(otherBtnIcon) otherBtnIcon.className = "fa-solid fa-play";
            let otherWave = document.getElementById(`wave-${aud.id}`);
            if(otherWave) otherWave.classList.remove('playing');
        }
    });

    if (audioElement.paused) {
        audioElement.play();
        playBtnIcon.className = "fa-solid fa-pause";
        waveContainer.classList.add('playing');
    } else {
        audioElement.pause();
        playBtnIcon.className = "fa-solid fa-play";
        waveContainer.classList.remove('playing');
    }
};

window.updateAudioProgress = function(audioId) {
    let audioElement = document.getElementById(audioId);
    let timeText = document.getElementById(`time-${audioId}`);
    if (!audioElement || !timeText) return;

    let current = audioElement.currentTime;
    let duration = audioElement.duration || 0;
    
    let displayTime = current > 0 ? current : duration;
    
    if(!isNaN(displayTime)) {
        let mins = Math.floor(displayTime / 60);
        let secs = Math.floor(displayTime % 60);
        if (secs < 10) secs = '0' + secs;
        timeText.innerText = `${mins}:${secs}`;
    }
};

window.resetAudioUI = function(audioId) {
    let playBtnIcon = document.querySelector(`#btn-${audioId} i`);
    let waveContainer = document.getElementById(`wave-${audioId}`);
    
    if(playBtnIcon) playBtnIcon.className = "fa-solid fa-play";
    if(waveContainer) waveContainer.classList.remove('playing');
    initAudioDuration(audioId);
};

// ⌨️ WINDOW LEVEL ENTER EDIT MODE
window.enterEditMode = function(msgId, encodedText, event) {
    if(event) event.stopPropagation();
    isEditMode = true;
    editingMessageId = msgId;
    
    let originalText = decodeURIComponent(encodedText);
    msgInput.value = originalText;
    msgInput.focus();
    
    sendBtn.classList.add('active');
    sendIcon.className = "fa-solid fa-check"; 
    editRibbonBar.style.display = 'flex';
};

function exitEditMode() {
    isEditMode = false;
    editingMessageId = null;
    msgInput.value = "";
    sendBtn.classList.remove('active');
    sendIcon.className = "fa-solid fa-paper-plane";
    editRibbonBar.style.display = 'none';
    fetchMessages(); 
}

// 🚀 ACTION SUBMIT (SEND / UPDATE)
function handleSendAction() {
    if(isRecording) return; 
    let text = msgInput.value.trim();
    if (text === "") return;

    if (isEditMode) {
        let formData = new FormData();
        formData.append('action', 'edit_msg');
        formData.append('message_id', editingMessageId);
        formData.append('message_text', text);

        fetch('update_couple_message.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                exitEditMode();
            } else {
                alert("စာသားပြင်ဆင်၍မရပါ: " + data.message);
            }
        });
    } else {
        msgInput.value = "";
        sendBtn.classList.remove('active');
        submitMessageAPI(text, 'TEXT');
    }
}

// 🗑️ WINDOW LEVEL DELETE OPTIONS DIALOG
window.openDeleteModal = function(msgId, isMe, event) {
    if(event) event.stopPropagation();
    activeDeleteMessageId = msgId;
    
    let delEveryoneBtn = document.getElementById('delEveryoneBtn');
    if (!isMe) {
        delEveryoneBtn.style.display = 'none'; 
    } else {
        delEveryoneBtn.style.display = 'block';
    }
    document.getElementById('deleteOptionsModal').style.display = 'flex';
};

window.closeDeleteModal = function() {
    document.getElementById('deleteOptionsModal').style.display = 'none';
    activeDeleteMessageId = null;
};

window.confirmDeleteAction = function(type) {
    if (!activeDeleteMessageId) return;
    
    let formData = new FormData();
    formData.append('message_id', activeDeleteMessageId);
    
    if (type === 'for_me') {
        formData.append('action', 'delete_for_me');
    } else if (type === 'everyone') {
        formData.append('action', 'unsent_everyone');
    }

    fetch('update_couple_message.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            window.closeDeleteModal();
            fetchMessages(); 
        } else {
            alert("မက်ဆေ့ခ်ျဖျက်၍မရပါ: " + data.message);
        }
    });
};

function submitMessageAPI(content, type) {
    let formData = new FormData();
    formData.append('date_request_id', dateRequestId);
    formData.append('message_text', content);
    formData.append('message_type', type);

    fetch('send_couple_message.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            fetchMessages();
        } else {
            alert("Message ပို့မရပါ bro: " + data.message);
        }
    });
}

function sendSticker(stickerKey) {
    let stickerURLs = {
        'sparkling_heart': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f496/512.gif',
        'heart_arrow': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f80c/512.gif',
        'heart_face': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f970/512.gif',
        'blowing_kiss': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f618/512.gif',
        'hugging': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f917/512.gif',
        '100_mark': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f4af/512.gif',
        'cute_cat': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f431/512.gif',
        'red_rose': 'https://fonts.gstatic.com/s/e/notoemoji/latest/1f339/512.gif'
    };
    if (stickerURLs[stickerKey]) {
        submitMessageAPI(stickerURLs[stickerKey], 'STICKER');
    }
}

function escapeHTML(str) {
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

document.addEventListener("DOMContentLoaded", function() {
    fetchMessages();
    setInterval(fetchMessages, 2500); 
});
</script>