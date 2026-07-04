<?php
require_once __DIR__ . '/config.php';
?>
<!doctype html>
<html lang="en">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width,initial-scale=1">
 <title>JustCars</title>
 <link rel="stylesheet" href="/JustCars/assets/css/styles.css">
</head>
<body>
<header class="site-header">
 <div class="container">
 <h1><a href="/JustCars/">JustCars</a></h1>
 <nav>
 <a href="/JustCars/">Home</a>
<?php if(!is_logged_in()): ?>
 <a href="/JustCars/register.php">Register</a>
 <a href="/JustCars/login.php">Login</a>
<?php else: ?>
<?php if(current_user_role() === 'owner'): ?>
 <a href="/JustCars/upload_car.php">Upload Car</a>
<?php endif; ?>
 <a href="/JustCars/dashboard.php">Dashboard</a>
 <a href="/JustCars/logout.php">Logout</a>
<?php endif; ?>
 </nav>
 </div>
</header>
<main class="container">