<?php
session_start();
require 'inc/config.php';

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// Fetch total counts
$total_cars = $conn->query("SELECT COUNT(*) as cnt FROM cars")->fetch_assoc()['cnt'];
$total_users = $conn->query("SELECT COUNT(*) as cnt FROM users")->fetch_assoc()['cnt'];
$total_bookings = $conn->query("SELECT COUNT(*) as cnt FROM bookings")->fetch_assoc()['cnt'];

// Fetch latest 5 bookings
$latest_bookings = $conn->query("
    SELECT b.id, u.name AS user_name, c.title AS car_title, b.pickup_date, b.return_date, b.total_amount, b.status
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN cars c ON c.id = b.car_id
    ORDER BY b.created_at DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard | JustCars</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css">
<style>
body { font-family:'Segoe UI', sans-serif; background:#f5f5f5; margin:0; }
.navbar { background:#000; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; }
.navbar a { color:#fff; text-decoration:none; margin:0 10px; }
.navbar a:hover { color:#FFD700; }
.container { max-width:1200px; margin:40px auto; padding:20px; }
.cards { display:flex; gap:20px; flex-wrap:wrap; margin-bottom:40px; }
.card { background:#fff; padding:20px; border-radius:10px; flex:1; min-width:200px; text-align:center; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
.card h3 { margin:0; font-size:20px; }
.card p { font-size:16px; margin:10px 0 0 0; color:#555; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 2px 6px rgba(0,0,0,0.1);}
th, td { padding:12px; border-bottom:1px solid #ddd; text-align:left; }
th { background:#000; color:#fff; }
tr:hover { background:#f1f1f1; }
.button { display:inline-block; padding:6px 12px; background:#000; color:#fff; text-decoration:none; border-radius:5px; }
.button:hover { background:#FFD700; color:#000; }
</style>
</head>
<body>

<!-- Navbar -->
<div class="navbar">
    <div class="logo">JustCars Admin</div>
    <div>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <h2>Dashboard</h2>
    
    <!-- Stats cards -->
    <div class="cards">
        <div class="card">
            <h3>Total Cars</h3>
            <p><?php echo $total_cars; ?></p>
            <a href="manage_cars.php" class="button">Manage Cars</a>
        </div>
        <div class="card">
            <h3>Total Users</h3>
            <p><?php echo $total_users; ?></p>
            <a href="manage_users.php" class="button">Manage Users</a>
        </div>
        <div class="card">
            <h3>Total Bookings</h3>
            <p><?php echo $total_bookings; ?></p>
            <a href="manage_bookings.php" class="button">Manage Bookings</a>
        </div>
    </div>

    <!-- Latest Bookings Table -->
    <h3>Latest Bookings</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>User</th>
            <th>Car</th>
            <th>Pickup</th>
            <th>Return</th>
            <th>Amount (₹)</th>
            <th>Status</th>
        </tr>
        <?php if($latest_bookings && $latest_bookings->num_rows > 0): ?>
            <?php while($row = $latest_bookings->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                <td><?php echo htmlspecialchars($row['car_title']); ?></td>
                <td><?php echo $row['pickup_date']; ?></td>
                <td><?php echo $row['return_date']; ?></td>
                <td><?php echo number_format($row['total_amount'],2); ?></td>
                <td><?php echo $row['status']; ?></td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="7">No bookings yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

</body>
</html>
