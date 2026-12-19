<?php
// ၁။ Error reporting ဖွင့်ခြင်း
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ၂။ DB ချိတ်ဆက်ခြင်း
require_once '../config/db.php'; 

$message = "";
$redirect = false; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $birth_date = $_POST['birth_date'];

    // Password Strength စစ်ဆေးရန်
    $uppercase = preg_match('@[A-Z]@', $password);
    $lowercase = preg_match('@[a-z]@', $password);
    $number    = preg_match('@[0-9]@', $password);
    $specialChars = preg_match('@[^\w]@', $password);

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($birth_date)) {
        $message = "<div class='alert-box error'>Please fill in all the required fields.</div>";
    } elseif (!$uppercase || !$lowercase || !$number || !$specialChars || strlen($password) < 8) {
        $message = "<div class='alert-box error'>Password must be at least 8 characters and include uppercase, lowercase, number, and special character.</div>";
    } elseif ($password !== $confirm_password) {
        $message = "<div class='alert-box error'>Passwords do not match!</div>";
    } else {
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $check_email->store_result();

        if ($check_email->num_rows > 0) {
            $message = "<div class='alert-box error'>This email is already registered.</div>";
        } else {
            $day_english = date('l', strtotime($birth_date));
            $day_mapping = [
                'Sunday' => 'တနင်္ဂနွေ', 'Monday' => 'တနင်္လာ', 'Tuesday' => 'အင်္ဂါ',
                'Wednesday' => 'ဗုဒ္ဓဟူး', 'Thursday' => 'ကြာသပတေး', 'Friday' => 'သောကြာ', 'Saturday' => 'စနေ'
            ];
            $birth_day_name = $day_mapping[$day_english];
            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, birth_date, birth_day_name) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $email, $password_hash, $birth_date, $birth_day_name);

            if ($stmt->execute()) {
                $message = "<div class='alert-box success' style='color:green;'>Registration successful! Redirecting...</div>";
                $redirect = true; 
            } else {
                $message = "<div class='alert-box error'>Database Error: " . $conn->error . "</div>";
            }
            $stmt->close();
        }
        $check_email->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OneFate - Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php if ($redirect): ?> <meta http-equiv="refresh" content="3;url=login.php"> <?php endif; ?>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background: linear-gradient(135deg, #fff5f5 0%, #fff0f3 50%, #ffeef2 100%); display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .login-box { background: rgba(255, 255, 255, 0.95); padding: 40px 35px; border-radius: 30px; box-shadow: 0px 15px 35px rgba(255, 101, 132, 0.1); width: 100%; max-width: 430px; }
        .brand-header { text-align: center; margin-bottom: 30px; }
        .brand-logo { font-size: 38px; color: #ff6584; margin-bottom: 8px; }
        h2 { font-size: 26px; font-weight: 700; color: #2d3436; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #4a4a4a; font-size: 13px; }
        .input-wrapper { position: relative; }
        .input-wrapper i.left-icon { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #b2bec3; }
        /* Eye Icon Style */
        .input-wrapper i.eye-icon { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: #b2bec3; cursor: pointer; }
        .form-group input { width: 100%; padding: 14px 46px; border: 1px solid #e2e8f0; border-radius: 16px; background: #f8fafc; }
        .btn-submit { background: linear-gradient(135deg, #ff6584 0%, #ff8e53 100%); color: white; border: none; padding: 15px; width: 100%; border-radius: 16px; font-weight: 600; cursor: pointer; }
        .alert-box { padding: 10px; margin-bottom: 15px; border-radius: 10px; font-size: 13px; text-align: center; }
        .error { background: #fff0f1; color: #ff4757; }
        .switch-link { text-align: center; margin-top: 20px; font-size: 13.5px; color: #7f8c8d; }
        .switch-link a { color: #ff6584; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<div class="login-box">
    <div class="brand-header">
        <div class="brand-logo"><i class="fa-solid fa-heart-pulse"></i></div>
        <h2>Create Account</h2>
    </div>
    
    <?php if ($message): ?> <?php echo $message; ?> <?php endif; ?>

    <?php if (!$redirect): ?>
        <form action="" method="POST">
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <input type="text" name="username" required placeholder="Your name">
                    <i class="fa-solid fa-user left-icon"></i>
                </div>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <input type="email" name="email" required placeholder="example@email.com">
                    <i class="fa-solid fa-envelope left-icon"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <input type="password" name="password" id="password" required placeholder="••••••••">
                    <i class="fa-solid fa-lock left-icon"></i>
                    <i class="fa-solid fa-eye eye-icon" onclick="togglePassword('password')"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label>Confirm Password</label>
                <div class="input-wrapper">
                    <input type="password" name="confirm_password" id="confirm_password" required placeholder="••••••••">
                    <i class="fa-solid fa-lock left-icon"></i>
                    <i class="fa-solid fa-eye eye-icon" onclick="togglePassword('confirm_password')"></i>
                </div>
            </div>

            <div class="form-group">
                <label>Birth Date</label>
                <div class="input-wrapper">
                    <input type="date" name="birth_date" required style="padding-left: 16px;">
                </div>
            </div>
            <button type="submit" class="btn-submit">Sign Up</button>
        </form>
    <?php endif; ?>
</div>

<script>
    function togglePassword(id) {
        const input = document.getElementById(id);
        const icon = input.parentElement.querySelector('.eye-icon');
        if (input.type === "password") {
            input.type = "text";
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = "password";
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
</script>

</body>
</html>