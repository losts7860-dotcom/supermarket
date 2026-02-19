<?php
session_start();
include "config.php";

// Redirect if already logged in
if(isset($_SESSION['role'])){
    header("Location: dashboard.php");
    exit();
}

$login_msg = "";

// Handle Login
if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $res = $conn->query("SELECT * FROM users WHERE username='$username'");
    if($res->num_rows > 0){
        $user = $res->fetch_assoc();
        if($password == $user['password']){
            $_SESSION['user'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: dashboard.php");
            exit();
        } else {
            $login_msg = "Incorrect password!";
        }
    } else {
        $login_msg = "User not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Supermarket Login</title>
</head>
<body style="margin:0;font-family:Arial;background:#f4f6f9;display:flex;justify-content:center;align-items:center;height:100vh;">

<div style="background:white;padding:40px;border-radius:10px;box-shadow:0 3px 10px rgba(0,0,0,0.2);width:350px;">
    <h2 style="text-align:center;color:#2c3e50;margin-top:0;">Supermarket Login</h2>

    <?php if($login_msg){ ?>
        <p style="color:red;font-weight:bold;text-align:center;"><?php echo $login_msg; ?></p>
    <?php } ?>

    <form method="POST" style="display:flex;flex-direction:column;gap:15px;">
        <div style="display:flex;flex-direction:column;">
            <label style="font-weight:bold;margin-bottom:5px;">Username</label>
            <input type="text" name="username" placeholder="Enter username" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
        </div>
        <div style="display:flex;flex-direction:column;">
            <label style="font-weight:bold;margin-bottom:5px;">Password</label>
            <input type="password" name="password" placeholder="Enter password" required style="padding:10px;border:1px solid #ccc;border-radius:5px;">
        </div>
        <button name="login" style="background:#27ae60;color:white;padding:10px 0;border:none;border-radius:5px;font-size:16px;cursor:pointer;box-shadow:0 2px 5px rgba(0,0,0,0.2);">Login</button>
    </form>
</div>

</body>
</html>