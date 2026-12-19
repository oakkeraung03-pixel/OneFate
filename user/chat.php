<?php
// user/chat.php
$my_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

$chat_partner_stmt = $conn->prepare("
    SELECT 
        date_requests.date_request_id, 
        users.id AS partner_id, 
        users.username, 
        users.profile_photo, 
        date_requests.current_theme
    FROM date_requests
    JOIN users ON users.id = IF(date_requests.sender_id = ?, date_requests.receiver_id, date_requests.sender_id)
    WHERE (date_requests.sender_id = ? OR date_requests.receiver_id = ?) 
      AND date_requests.status = 'ACCEPTED'
    ORDER BY date_requests.date_request_id DESC 
    LIMIT 1
");

$chat_partner_stmt->bind_param("iii", $my_id, $my_id, $my_id);
$chat_partner_stmt->execute();
$partner_data = $chat_partner_stmt->get_result()->fetch_assoc();
$chat_partner_stmt->close();

$date_request_id = $partner_data ? $partner_data['date_request_id'] : 0;
$partner_id = $partner_data ? $partner_data['partner_id'] : 0;
$partner_name = $partner_data ? $partner_data['username'] : '';
$partner_avatar = $partner_data ? $partner_data['profile_photo'] : '';
$initial_theme = ($partner_data && !empty($partner_data['current_theme'])) ? $partner_data['current_theme'] : 'default';
?>

<style>
    /* 🎨 CSS Variables ကို အခြေခံပြီး UI အသွင်အပြင်ကို Dynamic ပြောင်းလဲခြင်း */
    :root {
        --chat-bg: #121212;
        --chat-border: #282828;
        --chat-accent: #ff4757;
        --chat-bubble-out: #ff4757;
        --chat-header-bg: #181818;
    }

    /* Theme Stylesheets */
    .theme-cafe {
        --chat-bg: #1a1311;
        --chat-border: #3d2a25;
        --chat-accent: #b37d4e;
        --chat-bubble-out: #8c5835;
        --chat-header-bg: #261c19;
    }
    .theme-cinema {
        --chat-bg: #0f0d13;
        --chat-border: #2e203c;
        --chat-accent: #9c27b0;
        --chat-bubble-out: #673ab7;
        --chat-header-bg: #191423;
    }
    .theme-sunset {
        --chat-bg: #141115;
        --chat-border: #421e15;
        --chat-accent: #e67e22;
        --chat-bubble-out: #d35400;
        --chat-header-bg: #241411;
    }
    .theme-star {
        --chat-bg: #070b12;
        --chat-border: #1b263b;
        --chat-accent: #00bcd4;
        --chat-bubble-out: #1f4068;
        --chat-header-bg: #0d1b2a;
    }

    /* 🌍 UI Wrapper */
    .chat-wrapper { 
        max-width: 1150px; 
        margin: 20px auto; 
        background: var(--chat-bg); 
        border: 1px solid var(--chat-border); 
        border-radius: 24px; 
        display: flex; 
        flex-direction: column; 
        height: 78vh; 
        box-shadow: 0 12px 35px rgba(0,0,0,0.6); 
        overflow: hidden; 
        position: relative;
        transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .chat-header { 
        padding: 18px 24px; 
        background: var(--chat-header-bg); 
        border-bottom: 1px solid var(--chat-border); 
        display: flex; 
        align-items: center; 
        justify-content: space-between;
        z-index: 10;
        transition: background 0.5s;
    }
    .header-left { display: flex; align-items: center; gap: 14px; }
    .chat-partner-avatar { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; background: #333; border: 2px solid var(--chat-accent); transition: border 0.5s; }
    .chat-partner-info { display: flex; flex-direction: column; text-align: left; }
    .chat-partner-name { font-weight: 700; color: #fff; font-size: 17px; }
    .chat-status-tag { font-size: 11px; color: #2ed573; display: flex; align-items: center; gap: 5px; }
    
    .header-right { display: flex; align-items: center; gap: 12px; }
    
    /* 🔮 Propose Button */
    .btn-propose-helper {
        background: linear-gradient(135deg, #ec1c24, #ff4757);
        color: white;
        border: none;
        padding: 9px 16px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 12px rgba(255, 71, 87, 0.3);
        transition: transform 0.2s;
    }
    .btn-propose-helper:hover { transform: translateY(-2px); }

    .theme-select {
        background: #111;
        color: #fff;
        border: 1px solid var(--chat-border);
        padding: 9px 14px;
        border-radius: 10px;
        outline: none;
        font-size: 13px;
        cursor: pointer;
    }
    .theme-select:focus { border-color: var(--chat-accent); }

    /* 🌌 Dynamic Animations Area */
    .theme-animation-container {
        position: absolute;
        top: 80px; left: 0; width: 100%; height: calc(100% - 160px);
        pointer-events: none;
        overflow: hidden;
        z-index: 1;
    }

    .steam-bubble {
        position: absolute; bottom: -20px; background: rgba(179, 125, 78, 0.1);
        border-radius: 50%; animation: floatSteam 8s infinite linear; display: none;
    }
    @keyframes floatSteam {
        0% { transform: translateY(0) scale(0.5); opacity: 0; }
        50% { opacity: 0.5; }
        100% { transform: translateY(-500px) scale(1.5); opacity: 0; }
    }

    .popcorn-particle {
        position: absolute; bottom: -20px; font-size: 20px; animation: popUp 4s infinite ease-in-out; display: none;
    }
    @keyframes popUp {
        0% { transform: translateY(0) rotate(0deg); opacity: 0; }
        30% { opacity: 0.8; }
        70% { opacity: 0.4; }
        100% { transform: translateY(-600px) rotate(360deg); opacity: 0; }
    }

    .sunset-sun {
        position: absolute; top: 15%; right: 10%; width: 140px; height: 140px;
        background: radial-gradient(circle, #f39c12 20%, #e67e22 60%, transparent 100%);
        border-radius: 50%; filter: blur(4px); box-shadow: 0 0 40px #e67e22;
        animation: sunGlow 6s infinite alternate ease-in-out; display: none;
    }
    @keyframes sunGlow {
        0% { transform: scale(1); opacity: 0.6; }
        100% { transform: scale(1.15); opacity: 0.85; }
    }

    .shooting-star {
        position: absolute; top: 0; left: 50%; width: 2px; height: 2px;
        background: #fff; box-shadow: 0 0 10px #00bcd4, 0 0 20px #fff;
        transform: rotate(-45deg); animation: shoot 5s infinite linear; display: none;
    }
    @keyframes shoot {
        0% { transform: translateX(0) translateY(0) scale(0); opacity: 0; }
        10% { opacity: 1; scale(1); }
        30% { transform: translateX(-300px) translateY(300px); opacity: 0; }
        100% { transform: translateX(-300px) translateY(300px); opacity: 0; }
    }

    /* Chat Messages Body */
    .chat-body { flex: 1; padding: 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; background: transparent; z-index: 2; }
    .msg-bubble { max-width: 65%; padding: 12px 18px; border-radius: 18px; font-size: 15px; line-height: 1.45; word-break: break-word; position: relative; text-align: left; box-shadow: 0 3px 10px rgba(0,0,0,0.15); transition: background 0.5s; }
    
    /* 🕰 Message Meta Layer (Time + Status) */
    .msg-meta { font-size: 10px; color: rgba(255,255,255,0.4); display: flex; align-items: center; justify-content: flex-end; gap: 5px; margin-top: 5px; }
    .msg-bubble.incoming .msg-meta { justify-content: flex-start; }
    
    /* 📨 Sent / Seen Badge CSS */
    .status-badge-tick { font-weight: 500; display: inline-flex; align-items: center; gap: 2px; }
    .status-badge-tick.sent { color: rgba(255,255,255,0.4); }
    .status-badge-tick.seen { color: #2ed573; font-weight: bold; }

    .msg-bubble.incoming { background: #222; color: #fff; align-self: flex-start; border-bottom-left-radius: 4px; border: 1px solid var(--chat-border); }
    .msg-bubble.outgoing { background: var(--chat-bubble-out); color: #fff; align-self: flex-end; border-bottom-right-radius: 4px; }

    /* ❤️ Propose Special Box Bubble Style */
    .msg-bubble.propose-box {
        background: linear-gradient(135deg, #74091a, #b3122b) !important;
        border: 2px dashed #ff4757 !important;
        text-align: center !important;
        max-width: 500px;
        align-self: center !important;
        border-radius: 20px !important;
        box-shadow: 0 0 25px rgba(255, 71, 87, 0.5);
        padding: 20px;
    }
    .propose-title { font-size: 17px; font-weight: bold; color: #fff; margin-bottom: 10px; display: flex; align-items: center; justify-content: center; gap: 8px; letter-spacing: 1px; }
    .propose-actions { display: flex; justify-content: center; gap: 10px; margin-top: 15px; flex-wrap: wrap; }
    
    /* 💍 Action Buttons */
    .btn-act { border: none; padding: 8px 16px; border-radius: 20px; font-weight: bold; cursor: pointer; font-size: 13px; transition: transform 0.2s, box-shadow 0.2s; }
    .btn-act:hover { transform: scale(1.05); }
    .btn-accept { background: #2ed573; color: white; box-shadow: 0 4px 10px rgba(46, 213, 115, 0.3); }
    .btn-reject { background: #ff4757; color: white; box-shadow: 0 4px 10px rgba(255, 71, 87, 0.3); }
    .btn-moo { background: #ffa502; color: white; box-shadow: 0 4px 10px rgba(255, 165, 2, 0.3); }
    .status-badge { font-size: 12.5px; font-weight: bold; padding: 5px 14px; border-radius: 12px; margin-top: 10px; display: inline-block; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }

    .chat-footer { padding: 18px 24px; background: var(--chat-header-bg); border-top: 1px solid var(--chat-border); z-index: 10; transition: background 0.5s; }
    .chat-input-form { display: flex; gap: 12px; align-items: center; }
    .chat-input { flex: 1; background: #111; border: 1px solid var(--chat-border); border-radius: 30px; padding: 14px 24px; color: #fff; font-size: 14.5px; outline: none; transition: border 0.2s; }
    .chat-input:focus { border-color: var(--chat-accent); }
    
    .btn-chat-send { background: var(--chat-accent); color: #fff; border: none; width: 48px; height: 48px; border-radius: 50%; cursor: pointer; display: flex; justify-content: center; align-items: center; font-size: 18px; transition: all 0.2s; box-shadow: 0 4px 12px rgba(255,71,87,0.3); }
    .btn-chat-send:hover { transform: scale(1.05); }

    /* 💌 Heart Animation Layer */
    .heart-rain-container { position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; overflow: hidden; z-index: 999; }
    .falling-heart { position: absolute; color: #ff4757; font-size: 24px; animation: heartFall linear forwards; }
    @keyframes heartFall {
        0% { transform: translateY(-20px) rotate(0deg); opacity: 1; }
        100% { transform: translateY(80vh) rotate(360deg); opacity: 0; }
    }
</style>

<div class="chat-wrapper" id="chatMainContainer">
    <div class="heart-rain-container" id="heartRainLayer"></div>
    
    <div class="theme-animation-container">
        <div class="steam-bubble" style="left: 15%; animation-delay: 0s;"></div>
        <div class="steam-bubble" style="left: 45%; animation-delay: 2s;"></div>
        <div class="steam-bubble" style="left: 75%; animation-delay: 4s;"></div>
        
        <div class="popcorn-particle" style="left: 20%; animation-delay: 0.5s;">🍿</div>
        <div class="popcorn-particle" style="left: 60%; animation-delay: 1.8s;">🍿</div>
        <div class="popcorn-particle" style="left: 80%; animation-delay: 3s;">🍿</div>
        
        <div class="sunset-sun" id="sunsetSun"></div>
        
        <div class="shooting-star" style="top: 10%; left: 80%; animation-delay: 1s;"></div>
        <div class="shooting-star" style="top: 25%; left: 60%; animation-delay: 3.5s;"></div>
    </div>

    <div class="chat-header">
        <div class="header-left">
            <?php if (!empty($partner_avatar) && file_exists("../" . $partner_avatar)): ?>
                <img src="../<?php echo htmlspecialchars($partner_avatar); ?>" class="chat-partner-avatar">
            <?php else: ?>
                <div class="chat-partner-avatar" style="display:flex; justify-content:center; align-items:center;"><i class="fa-solid fa-user" style="color:#777;"></i></div>
            <?php endif; ?>
            <div class="chat-partner-info">
                <span class="chat-partner-name"><?php echo htmlspecialchars($partner_name); ?></span>
                <span class="chat-status-tag" id="statusNotice"><i class="fa-solid fa-circle" style="font-size:8px;"></i> Date Chatting... ❤️</span>
            </div>
        </div>
        
        <div class="header-right">
            <button class="btn-propose-helper" onclick="openProposeBox()">
                <i class="fa-solid fa-heart"></i> Propose လုပ်မယ်
            </button>

            <select class="theme-select" id="themeSelector" onchange="changeThemeAndSync(this.value)">
                <option value="default" <?php echo $initial_theme === 'default' ? 'selected' : ''; ?>>🌌 Default Dark</option>
                <option value="cafe" <?php echo $initial_theme === 'cafe' ? 'selected' : ''; ?>>☕ Coffee Shop</option>
                <option value="cinema" <?php echo $initial_theme === 'cinema' ? 'selected' : ''; ?>>🍿 Movie Theater</option>
                <option value="sunset" <?php echo $initial_theme === 'sunset' ? 'selected' : ''; ?>>🌅 Sunset Point</option>
                <option value="star" <?php echo $initial_theme === 'star' ? 'selected' : ''; ?>>🌌 Stargazing Deck</option>
            </select>
        </div>
    </div>

    <div class="chat-body" id="chatBody"></div>

    <div class="chat-footer">
        <form id="chatInputForm" class="chat-input-form" onsubmit="sendMessage(event)">
            <input type="hidden" id="dateRequestId" value="<?php echo $date_request_id; ?>">
            <input type="hidden" id="receiverId" value="<?php echo $partner_id; ?>">
            <input type="text" id="messageText" class="chat-input" placeholder="Typing..." autocomplete="off" required>
            <button type="submit" class="btn-chat-send">
                <i class="fa-solid fa-paper-plane"></i>
            </button>
        </form>
    </div>
</div>

<script>
const chatBody = document.getElementById('chatBody');
const dateRequestId = document.getElementById('dateRequestId').value;
const receiverId = document.getElementById('receiverId').value;
const messageInput = document.getElementById('messageText');
const themeSelector = document.getElementById('themeSelector');
const currentUserId = <?php echo $my_id; ?>;
let activeProposeCount = 0; 
let currentActiveTheme = 'default';

// 🎨 Local UI Theme ပြောင်းလဲခြင်း
function triggerVirtualTheme(theme) {
    if (currentActiveTheme === theme) return;
    currentActiveTheme = theme;

    const mainBox = document.getElementById('chatMainContainer');
    const statusNotice = document.getElementById('statusNotice');
    
    mainBox.classList.remove('theme-cafe', 'theme-cinema', 'theme-sunset', 'theme-star');
    
    document.querySelectorAll('.steam-bubble').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.popcorn-particle').forEach(el => el.style.display = 'none');
    document.getElementById('sunsetSun').style.display = 'none';
    document.querySelectorAll('.shooting-star').forEach(el => el.style.display = 'none');

    if(theme === 'cafe') {
        mainBox.classList.add('theme-cafe');
        statusNotice.innerHTML = '☕ Chatting at Café Shop...';
        document.querySelectorAll('.steam-bubble').forEach(el => el.style.display = 'block');
    } else if(theme === 'cinema') {
        mainBox.classList.add('theme-cinema');
        statusNotice.innerHTML = '🍿 Watching Movie Together...';
        document.querySelectorAll('.popcorn-particle').forEach(el => el.style.display = 'block');
    } else if(theme === 'sunset') {
        mainBox.classList.add('theme-sunset');
        statusNotice.innerHTML = '🌅 Romantic Sunset Date...';
        document.getElementById('sunsetSun').style.display = 'block';
    } else if(theme === 'star') {
        mainBox.classList.add('theme-star');
        statusNotice.innerHTML = '🌌 Stargazing Under the Stars...';
        document.querySelectorAll('.shooting-star').forEach(el => el.style.display = 'block');
    } else {
        statusNotice.innerHTML = '<i class="fa-solid fa-circle" style="font-size:8px;"></i> Date Chatting... ❤️';
    }
}

// 🌐 Theme ကို ပြောင်းပြီး တစ်ဖက်လူဆီ Sync ဖြစ်အောင် DB ထဲ လှမ်းသိမ်းခြင်း
function changeThemeAndSync(theme) {
    triggerVirtualTheme(theme);
    const formData = new FormData();
    formData.append('date_request_id', dateRequestId);
    formData.append('theme', theme);

    fetch('propose_action_handler.php', { method: 'POST', body: formData })
    .catch(err => console.error("Error syncing theme:", err));
}

function rainHearts() {
    const layer = document.getElementById('heartRainLayer');
    layer.innerHTML = ''; // အဟောင်းတွေ ရှင်းထုတ်မယ်
    for (let i = 0; i < 35; i++) {
        setTimeout(() => {
            const heart = document.createElement('div');
            heart.classList.add('falling-heart');
            heart.innerHTML = ['❤️', '💖', '💝', '💕'][Math.floor(Math.random() * 4)];
            heart.style.left = Math.random() * 100 + '%';
            heart.style.animationDuration = (Math.random() * 2 + 2) + 's';
            heart.style.fontSize = (Math.random() * 15 + 15) + 'px';
            layer.appendChild(heart);
            setTimeout(() => heart.remove(), 4000);
        }, i * 80);
    }
}

function openProposeBox() {
    const proposeText = prompt("ပြောချင်တဲ့ ရည်းစားစကား စာသားလေး ရေးလိုက်ပါ:");
    if (!proposeText || proposeText.trim() === '') return;
    sendSpecialMessage(proposeText.trim(), 'propose');
}

function sendSpecialMessage(text, type = 'text') {
    const formData = new FormData();
    formData.append('date_request_id', dateRequestId);
    formData.append('receiver_id', receiverId);
    formData.append('message', text);
    formData.append('msg_type', type); 

    fetch('date_chat_action.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            loadMessages();
        } else {
            alert("မအောင်မြင်ပါဘူး : " + data.message);
        }
    })
    .catch(err => console.error("Error sending special message:", err));
}

// 🔄 ၂ စက္ကန့်တစ်ကြိမ် စာ၊ Theme နှင့် Sent/Seen ကို Real-time ဆွဲယူစစ်ဆေးခြင်း
function loadMessages() {
    fetch(`date_chat_load.php?date_request_id=${dateRequestId}`)
    .then(res => res.json())
    .then(data => {
        const messages = data.messages || [];
        const remoteTheme = data.current_theme || 'default';
        
        // တစ်ဖက်လူ ပြောင်းလိုက်တဲ့ Theme ကို Real-time လိုက်ပြောင်းပေးခြင်း
        triggerVirtualTheme(remoteTheme);
        themeSelector.value = remoteTheme; 

        let chatHTML = '';
        let hasNewPropose = false;

        messages.forEach(msg => {
            // 🔥 Sent / Seen အခြေအနေစစ်ဆေးပြီး Icon သတ်မှတ်ခြင်း Logic
            let statusHtml = '';
            if (msg.msg_class === 'outgoing') {
                if (parseInt(msg.is_read) === 1) {
                    statusHtml = `<span class="status-badge-tick seen"><i class="fa-solid fa-eye"></i> Seen</span>`;
                } else {
                    statusHtml = `<span class="status-badge-tick sent"><i class="fa-solid fa-check"></i> Sent</span>`;
                }
            }

            if (msg.msg_type !== 'propose') {
                chatHTML += `
                    <div class="msg-bubble ${msg.msg_class}">
                        ${escapeHTML(msg.message)}
                        <div class="msg-meta">
                            <span class="time">${msg.formatted_time}</span>
                            ${statusHtml}
                        </div>
                    </div>`;
            } else {
                let actionArea = '';
                const pStatus = msg.propose_status || 'PENDING';
                
                if (parseInt(msg.sender_id) === currentUserId) {
                    if (pStatus === 'PENDING') actionArea = `<span class="status-badge" style="background:#555; color:#fff;">⏳ အဖြေကို စောင့်ဆိုင်းနေဆဲ...</span>`;
                    else if (pStatus === 'ACCEPTED') actionArea = `<span class="status-badge" style="background:#2ed573; color:#fff;">🎉 သူ လက်ခံလိုက်ပါပြီ!!</span>`;
                    else if (pStatus === 'REJECTED') actionArea = `<span class="status-badge" style="background:#ff4757; color:#fff;">💔 Ngrave ခံလိုက်ရပါတယ်</span>`;
                    else if (pStatus === 'MOO') actionArea = `<span class="status-badge" style="background:#ffa502; color:#fff;">🫣 သူ မူနေပါသေးတယ် ဟဲဟဲ</span>`;
                } else {
                    if (pStatus === 'PENDING') {
                        hasNewPropose = true;
                        actionArea = `
                            <div class="propose-actions">
                                <button class="btn-act btn-accept" onclick="respondPropose(${msg.chat_id}, 'ACCEPTED')">🌹 လက်ခံမည်</button>
                                <button class="btn-act btn-moo" onclick="respondPropose(${msg.chat_id}, 'MOO')">🫣 မူဦးမယ်</button>
                                <button class="btn-act btn-reject" onclick="respondPropose(${msg.chat_id}, 'REJECTED')">❌ Ngrave မည်</button>
                            </div>`;
                    } else if (pStatus === 'ACCEPTED') {
                        actionArea = `<span class="status-badge" style="background:#2ed573; color:#fff;">💖 သင် လက်ခံလိုက်ပါပြီ</span>`;
                    } else if (pStatus === 'REJECTED') {
                        actionArea = `<span class="status-badge" style="background:#ff4757; color:#fff;">❌ သင် ငြင်းပယ်လိုက်ပါသည်</span>`;
                    } else if (pStatus === 'MOO') {
                        actionArea = `
                            <div style="margin-top:10px;">
                                <span class="status-badge" style="background:#ffa502; color:#fff; margin-bottom:8px;">🫣 သင် မူနေဆဲ ဖြစ်သည်</span><br>
                                <button class="btn-act btn-accept" onclick="respondPropose(${msg.chat_id}, 'ACCEPTED')">🌹 စိတ်ပြောင်းပြီး လက်ခံမည်</button>
                            </div>`;
                    }
                }

                chatHTML += `
                    <div class="msg-bubble propose-box">
                        <div class="propose-title">💖 PROPOSE MESSAGE 💖</div>
                        <p style="font-size:16px; font-style:italic; margin:10px 0; color:#fff; text-align:center;">"${escapeHTML(msg.message)}"</p>
                        ${actionArea}
                        <div class="msg-meta" style="justify-content: center; margin-top: 10px;">
                            <span class="time">${msg.formatted_time}</span>
                            ${statusHtml}
                        </div>
                    </div>`;
            }
        });
        
        if (hasNewPropose && activeProposeCount === 0) {
            rainHearts();
            activeProposeCount = 1;
        } else if (!hasNewPropose) {
            activeProposeCount = 0;
        }

        const isAtBottom = chatBody.scrollHeight - chatBody.clientHeight <= chatBody.scrollTop + 100;
        chatBody.innerHTML = chatHTML;
        
        if (isAtBottom || chatBody.innerHTML == '') {
            chatBody.scrollTop = chatBody.scrollHeight;
        }
    })
    .catch(err => console.error("Error loading chat:", err));
}

// 💍 ခလုတ်နှိပ်လိုက်ရင် အလုပ်လုပ်မယ့် စနစ်အစစ်
function respondPropose(chatId, responseStatus) {
    const formData = new FormData();
    formData.append('chat_id', chatId);
    formData.append('status', responseStatus);

    fetch('propose_action_handler.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            if (responseStatus === 'ACCEPTED') rainHearts(); 
            loadMessages();
        } else {
            alert("တုံ့ပြန်မှု မအောင်မြင်ပါ!");
        }
    })
    .catch(err => console.error("Error responding to propose:", err));
}

function escapeHTML(str) {
    return str.replace(/[&<>'"]/g, tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag));
}

function sendMessage(e) {
    e.preventDefault();
    const message = messageInput.value.trim();
    if (message === '') return;

    sendSpecialMessage(message, 'text');
    messageInput.value = ''; 
}

// ကနဦး စတင်ခြင်း
triggerVirtualTheme('<?php echo $initial_theme; ?>');
loadMessages();
setInterval(loadMessages, 2000);
</script>