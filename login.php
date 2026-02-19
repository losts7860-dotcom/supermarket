<?php
session_start();
include "config.php";

if(isset($_POST['login'])){
    $u = $_POST['username'];
    $p = $_POST['password'];

    $q = $conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");
    $r = $q->fetch_assoc();

    if($r){
        $_SESSION['user'] = $u;
        $_SESSION['role'] = $r['role'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Login</title>
</head>
<body style="font-family:Arial;background:#f4f6f9;margin:0;">
<div style="width:300px;margin:100px auto;padding:20px;background:white;border-radius:10px;box-shadow:0 2px 5px rgba(0,0,0,0.2);">
<h2 style="text-align:center;">Supermarket Login</h2>
<form method="POST">
<input name="username" placeholder="Username" style="width:100%;padding:10px;margin:5px 0;"><br>
<input type="password" name="password" placeholder="Password" style="width:100%;padding:10px;margin:5px 0;"><br>
<button name="login" style="width:100%;padding:10px;background:#2980b9;color:white;border:none;border-radius:5px;">Login</button>
</form>
<?php if(isset($error)) echo "<p style='color:red;text-align:center;'>$error</p>"; ?>
</div>
</body>
</html>