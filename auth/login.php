<?php
// auth/login.php
// ၁။ ဘာမှားလဲ မျက်စိနဲ့ မြင်ရအောင် Error reporting ဖွင့်ခြင်း
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config/db.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // စစ်ဆေးချက် ၁ - ကွက်လပ်ရှိမရှိစစ်ခြင်း
    if (empty($email) || empty($password)) {
        $message = "<div class='alert-box error'>Email နှင့် Password ကို ပြည့်စုံစွာ ဖြည့်စွက်ပေးပါ။</div>";
    } else {
        // 🌟 စစ်ဆေးချက် ၂ - Schema အသစ်အရ (name အစား username) နှင့် role ကိုပါ တွဲယူရန် ပြင်ဆင်ခြင်း
        // SQL Query ကို အခုလို ပြင်ရေးပါ
$stmt = $conn->prepare("SELECT id, username, password_hash, role, is_banned, ban_reason FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 1) {
    $user = $result->fetch_assoc();
    
    // 🛑 [အသစ်ထည့်ရန်] Ban Status စစ်ဆေးခြင်း
    if ($user['is_banned'] == 1) {
        $message = "<div class='alert-box error' style='background: #fff0f1; color: #ff4757; border: 1px solid #ffccd5; padding: 15px; border-radius: 12px; margin-bottom: 20px;'>
                        <i class='fa-solid fa-ban' style='font-size: 24px;'></i><br>
                        <strong>အကောင့်ပိတ်ပင်ခံထားရပါသည်</strong><br>
                        <p style='font-size: 13px; margin-top: 5px;'>အကြောင်းရင်း: " . htmlspecialchars($user['ban_reason'] ?? 'မသတ်မှတ်ထားပါ') . "</p>
                    </div>";
    } 
    // Password စစ်ဆေးခြင်း (Ban မထားမှသာ Password ကို ဆက်စစ်မယ်)
    elseif (password_verify($password, $user['password_hash'])) {
        // Login အောင်မြင်ကြောင်း Session များသိမ်းခြင်း
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;

        // Role/Couple စစ်ဆေးပြီး Redirect လုပ်ခြင်း (ယခင်အတိုင်း)
        if ($user['role'] === 'ADMIN') {
            header("Location: ../user/admin_dashboard.php");
        } else {
            // ... (မင်းရဲ့ မူလ logic)
            header("Location: ../user/couple_dashboard.php");
        }
        exit;
    } else {
        $message = "<div class='alert-box error'>Email သို့မဟုတ် Password မှားယွင်းနေပါသည်။</div>";
    }
} else {
    $message = "<div class='alert-box error'>ဤ Email ဖြင့် အကောင့်မရှိသေးပါ။</div>";
}
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OneFate - Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }
        body { 
            background: linear-gradient(135deg, #fff5f5 0%, #fff0f3 50%, #ffeef2 100%); 
            display: flex; 
            justify-content: center; 
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }
        body::before, body::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(45deg, #ff6584, #ff8e53);
            opacity: 0.12;
            filter: blur(60px);
            z-index: 1;
        }
        body::before { width: 300px; height: 300px; top: -5px; left: -5px; }
        body::after { width: 400px; height: 400px; bottom: -5px; right: -5px; }

        .login-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 430px;
        }

        .login-box { 
            background: rgba(255, 255, 255, 0.95); 
            padding: 40px 35px; 
            border-radius: 30px; 
            box-shadow: 0px 15px 35px rgba(255, 101, 132, 0.1); 
            border: 1px solid rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
        }
        
        .brand-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .brand-logo {
            font-size: 38px;
            color: #ff6584;
            margin-bottom: 8px;
            display: inline-block;
            animation: pulse 2s infinite;
        }
        .brand-header h2 { 
            font-size: 26px;
            font-weight: 700; 
            color: #2d3436; 
            letter-spacing: -0.5px;
        }
        .brand-header p {
            font-size: 13px;
            color: #888;
            margin-top: 4px;
        }

        .form-group { 
            margin-bottom: 22px; 
            position: relative;
        }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            color: #4a4a4a; 
            font-size: 13px;
        }
        .input-wrapper {
            position: relative;
        }
        .input-wrapper i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #b2bec3;
            font-size: 16px;
            transition: color 0.2s;
        }
        .form-group input { 
            width: 100%; 
            padding: 14px 16px 14px 46px; 
            border: 1px solid #e2e8f0; 
            border-radius: 16px; 
            font-size: 14.5px; 
            background: #f8fafc;
            color: #2d3436;
            transition: all 0.2s ease;
        }
        .form-group input:focus { 
            border-color: #ff6584; 
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(255, 101, 132, 0.12);
            outline: none; 
        }
        .form-group input:focus + i {
            color: #ff6584;
        }

        .btn-submit { 
            background: linear-gradient(135deg, #ff6584 0%, #ff8e53 100%); 
            color: white; 
            border: none; 
            padding: 15px; 
            width: 100%; 
            border-radius: 16px; 
            font-size: 16px; 
            cursor: pointer; 
            font-weight: 600; 
            box-shadow: 0px 8px 20px rgba(255, 101, 132, 0.3);
            transition: all 0.3s ease; 
            margin-top: 10px;
        }
        .btn-submit:hover { 
            transform: translateY(-2px);
            box-shadow: 0px 12px 24px rgba(255, 101, 132, 0.4);
        }
        .btn-submit:active {
            transform: translateY(0);
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 14px;
            font-size: 13.5px;
            font-weight: 500;
            text-align: center;
            margin-bottom: 20px;
        }
        .alert-box.error {
            background: #fff0f1;
            color: #ff4757;
            border: 1px solid rgba(255, 71, 87, 0.15);
        }

        .switch-link { 
            text-align: center; 
            margin-top: 25px; 
            font-size: 13.5px; 
            color: #7f8c8d; 
        }
        .switch-link a { 
            color: #ff6584; 
            text-decoration: none; 
            font-weight: 600; 
            transition: color 0.2s;
        }
        .switch-link a:hover { 
            color: #e04050;
            text-decoration: underline;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.06); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-box">
        <div class="brand-header">
            <div class="brand-logo"><i class="fa-solid fa-heart-pulse"></i></div>
            <h2>Welcome to OneFate</h2>
            <p>Connect with your perfect match</p>
        </div>
        
        <?php if (!empty($message)): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        
        <form action="" method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <input type="email" name="email" required placeholder="Enter your email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <i class="fa-solid fa-envelope"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <input type="password" name="password" required placeholder="Enter your password">
                    <i class="fa-solid fa-lock"></i>
                </div>
            </div>
            
            <button type="submit" class="btn-submit">Sign In</button>
            
            <div class="switch-link">
                အကောင့်မရှိသေးဘူးလား? <a href="register.php">ဒီမှာအသစ်ဖွင့်ပါ</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>