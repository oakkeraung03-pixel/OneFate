<?php
// Session စတင်ခြင်း
session_start();

// Session Variable အားလုံးကို ရှင်းလင်းခြင်း
$_SESSION = array();

// Session Cookie ကိုပါ ဖျက်ဆီးခြင်း (လုံခြုံရေးအတွက် ပိုမိုစိတ်ချရစေရန်)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Session ကို လုံးဝ အပြီးတိုင် ဖျက်ဆီးခြင်း
session_destroy();

// Login Page သို့ ပြန်လည် လမ်းညွှန်ရွှေ့ပြောင်းခြင်း
header("Location: login.php");
exit;
?>