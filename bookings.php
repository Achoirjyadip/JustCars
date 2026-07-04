<?php
session_start();
require 'inc/config.php';

// Ensure user logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$filter = $_GET['type'] ?? '';

// Fetch bookings
$sql = "SELECT b.*, c.title AS car_name, c.image, c.price_per_day 
        FROM bookings b 
        JOIN cars c ON c.id = b.car_id 
        WHERE b.user_id = ?";

if($filter === 'upcoming'){
    $sql .= " AND b.pickup_date >= CURDATE()";
}elseif($filter === 'previous'){
    $sql .= " AND b.return_date < CURDATE()";
}

$sql .= " ORDER BY b.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Bookings | JustCars</title>
<style>
body{font-family:'Segoe UI',sans-serif;margin:0;background:#fff;color:#222;}
.navbar{background:#000;color:#fff;padding:15px 30px;display:flex;justify-content:space-between;}
.navbar a{color:#fff;text-decoration:none;margin:0 10px;}
.navbar a:hover{color:#FFD700;}
.container{max-width:1100px;margin:40px auto;padding:0 20px;}
h2{text-align:center;margin-bottom:20px;color:#000;}
.booking-card{display:flex;align-items:center;background:#f9f9f9;border-left:5px solid #FFD700;margin-bottom:20px;border-radius:10px;box-shadow:0 4px 8px rgba(0,0,0,0.1);overflow:hidden;}
.booking-card img{width:200px;height:140px;object-fit:cover;}
.booking-info{flex:1;padding:15px 25px;}
.booking-info h3{margin-bottom:10px;color:#222;}
.booking-info p{margin:5px 0;}
.status{font-weight:bold;color:green;}
.cancel-btn{display:inline-block;background:#000;color:#fff;padding:8px 15px;text-decoration:none;border-radius:5px;font-size:14px;transition:0.3s;}
.cancel-btn:hover{background:#FFD700;color:#000;}
.no-bookings{text-align:center;color:#555;margin-top:40px;font-size:18px;}
</style>
</head>
<body>

<div class="navbar">
    <div class="logo"><a href="index.php">JustCars</a></div>
    <div class="menu">
        <a href="index.php">Home</a>
        <a href="bookings.php?type=upcoming">Upcoming</a>
        <a href="bookings.php?type=previous">Previous</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
<h2>My Bookings</h2>

<?php if($result->num_rows>0): ?>
    <?php while($row=$result->fetch_assoc()): ?>
        <div class="booking-card">
            <img src="assets/uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['car_name']); ?>">
            <div class="booking-info">
                <h3><?php echo htmlspecialchars($row['car_name']); ?></h3>
                <p><strong>From:</strong> <?php echo $row['pickup_date']; ?> to <?php echo $row['return_date']; ?></p>
                <p><strong>Total:</strong> ₹<?php echo number_format($row['total_amount'],2); ?></p>
                <p><strong>Status:</strong> <span class="status"><?php echo $row['status']; ?></span></p>
                <a href="cancel_booking.php?id=<?php echo $row['id']; ?>" class="cancel-btn">Cancel</a>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="no-bookings">You don’t have any bookings yet.</div>
<?php endif; ?>
</div>

</body>
</html>
