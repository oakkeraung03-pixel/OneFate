<?php
// user/get_post_likes.php
header('Content-Type: application/json');

// 💡 ရှင်းလင်းချက် - မင်းရဲ့ Folder Structure အရ config ဖိုင်က config/db.php ထဲမှာ ရှိတာမို့ လမ်းကြောင်းမှန်အောင် ပြင်လိုက်ပါတယ် bro!
require_once '../config/db.php'; 

$response = ['success' => false, 'data' => []];

if (isset($_GET['post_id']) && !empty($_GET['post_id'])) {
    $post_id = intval($_GET['post_id']);

    try {
        // Database ထဲက reaction_type 'LIKE' (စာလုံးကြီး) နဲ့ ကွက်တိတိုက်စစ်ပြီး Likes ပေးသူတွေကို ဆွဲထုတ်ခြင်း
        $stmt = $conn->prepare("
            SELECT users.id AS user_id, users.username, users.profile_photo 
            FROM post_reactions 
            JOIN users ON post_reactions.user_id = users.id 
            WHERE post_reactions.post_id = ? 
              AND UPPER(post_reactions.reaction_type) = 'LIKE'
            ORDER BY post_reactions.reaction_id DESC
        ");
        
        $stmt->bind_param("i", $post_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $likes_data = [];
        while ($row = $result->fetch_assoc()) {
            $likes_data[] = [
                'user_id' => intval($row['user_id']),
                'username' => htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'),
                'profile_photo' => $row['profile_photo'] ? htmlspecialchars($row['profile_photo'], ENT_QUOTES, 'UTF-8') : ''
            ];
        }

        $response['success'] = true;
        $response['data'] = $likes_data;
        $stmt->close();

    } catch (Exception $e) {
        $response['error_message'] = $e->getMessage();
    }
}

echo json_encode($response);
exit;