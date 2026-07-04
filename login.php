<?php
session_start();
require 'inc/config.php';
$msg = '';

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // First, check in admins table
    $stmt = $conn->prepare("SELECT id,username,password FROM admins WHERE username=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $stmt->store_result();

    if($stmt->num_rows > 0){
        $stmt->bind_result($id,$name,$hash);
        $stmt->fetch();
        if(password_verify($password,$hash)){
            // Admin login
            $_SESSION['admin_id'] = $id;
            $_SESSION['admin_name'] = $name;
            header("Location: admin_index.php");
            exit;
        } else {
            $msg = "Incorrect password.";
        }
    } else {
        // If not admin, check in users table
        $stmt = $conn->prepare("SELECT id,name,password FROM users WHERE email=?");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $stmt->store_result();

        if($stmt->num_rows > 0){
            $stmt->bind_result($id,$name,$hash);
            $stmt->fetch();
            if(password_verify($password,$hash)){
                // User login
                $_SESSION['user_id'] = $id;
                $_SESSION['user_name'] = $name;
                header("Location: index.php");
                exit;
            } else {
                $msg = "Incorrect password.";
            }
        } else {
            $msg = "Email not registered.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - JustCars</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main>
<div class="form-container">
    <h2>Login</h2>
    <?php if($msg) echo "<div class='form-message'>$msg</div>"; ?>
    <form method="post" action="">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>
    <p>Don't have an account? <a href="register.php">Register here</a></p>
</div>
</main>
</body>
</html>
