<?php
require_once '../config/db.php'; // မင်းရဲ့ db connection file လမ်းကြောင်းမှန်အောင် ပြင်ပါ

$new_password = "oakker123"; // ဒီနေရာမှာ မင်းပေးချင်တဲ့ Password အသစ်ကို ထည့်ပါ
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
$email = "oakker@gmail.com";

$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed_password, $email);

if ($stmt->execute()) {
    echo "Password အောင်မြင်စွာ ပြောင်းလဲလိုက်ပါပြီ။ အခု '123' နဲ့ login ဝင်ကြည့်ပါ။";
} else {
    echo "Error: " . $conn->error;
}
?>