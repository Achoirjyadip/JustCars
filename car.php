<?php
session_start();
require 'inc/config.php';

// Ensure car ID is passed
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$car_id = $_GET['id'];

// Fetch car details
$stmt = $conn->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();

if (!$car) {
    echo "Car not found.";
    exit();
}

$message = '';

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $pickup_date = $_POST['pickup_date'];
    $return_date = $_POST['return_date'];
    $user_id = $_SESSION['user_id'];

    // Validate dates
    if (!$pickup_date || !$return_date) {
        $message = "Please select both pickup and return dates.";
    } elseif ($pickup_date > $return_date) {
        $message = "Return date cannot be before pickup date.";
    } else {
        // Check for conflicting bookings
        $stmt2 = $conn->prepare("
            SELECT COUNT(*) AS count 
            FROM bookings 
            WHERE car_id = ? AND status = 'Confirmed' 
            AND (
                (pickup_date <= ? AND return_date >= ?) OR
                (pickup_date <= ? AND return_date >= ?) OR
                (pickup_date >= ? AND return_date <= ?)
            )
        ");
        $stmt2->bind_param("issssss", $car_id, $return_date, $pickup_date, $return_date, $pickup_date, $pickup_date, $return_date);
        $stmt2->execute();
        $res = $stmt2->get_result()->fetch_assoc();

        if ($res['count'] > 0) {
            $message = "Sorry! This car is already booked for the selected dates.";
        } else {
            // Calculate number of days
            $days = (strtotime($return_date) - strtotime($pickup_date)) / (60 * 60 * 24);
            if ($days < 1) $days = 1;

            $total_amount = $days * $car['price_per_day'];

            // Insert booking into database
            $sql = "INSERT INTO bookings (user_id, car_id, pickup_date, return_date, total_amount, status, created_at)
                    VALUES (?, ?, ?, ?, ?, 'Confirmed', NOW())";
            $stmt3 = $conn->prepare($sql);
            $stmt3->bind_param("iissd", $user_id, $car_id, $pickup_date, $return_date, $total_amount);
            $stmt3->execute();

            $message = "Booking successful! Total: ₹" . number_format($total_amount, 2);
        }
    }
}

$today = date('Y-m-d'); // Current date for min attribute
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Car | JustCars</title>
    <style>
        body { font-family:'Segoe UI', sans-serif; background:#fff; color:#222; margin:0; }
        .navbar { background:#000; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; }
        .navbar a { color:#fff; text-decoration:none; margin:0 10px; }
        .navbar a:hover { color:#FFD700; }
        .container { max-width:900px; margin:40px auto; padding:25px; background:#f9f9f9; border-radius:12px; box-shadow:0 4px 8px rgba(0,0,0,0.1); }
        .car-details { display:flex; gap:25px; }
        img { width:300px; height:200px; object-fit:cover; border-radius:10px; }
        h2 { margin:0; }
        form { margin-top:20px; background:#fff; padding:20px; border-radius:10px; }
        input { width:100%; padding:10px; margin-top:8px; border:1px solid #ddd; border-radius:5px; }
        .btn { display:inline-block; background:#000; color:#fff; padding:10px 20px; margin-top:15px; border-radius:5px; text-decoration:none; }
        .btn:hover { background:#FFD700; color:#000; }
        .price { font-size:18px; margin-top:15px; }
        .message { padding:10px; margin:15px 0; background:#f0f0f0; border-radius:5px; }
    </style>
</head>
<body>

<div class="navbar">
    <div class="logo"><a href="index.php">JustCars</a></div>
    <div class="menu">
        <a href="index.php">Home</a>
        <a href="bookings.php">My Bookings</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login / Register</a>
        <?php endif; ?>
    </div>
</div>

<div class="container">
    <div class="car-details">
        <img src="assets/uploads/<?php echo htmlspecialchars($car['image']); ?>" alt="<?php echo htmlspecialchars($car['title']); ?>">
        <div>
            <h2><?php echo htmlspecialchars($car['title']); ?></h2>
            <p><strong>Type:</strong> <?php echo htmlspecialchars($car['type']); ?></p>
            <p><strong>Seater:</strong> <?php echo htmlspecialchars($car['seater']); ?></p>
            <p class="price">₹<?php echo number_format($car['price_per_day'],2); ?> / day</p>
        </div>
    </div>

    <?php if($message) echo "<div class='message'>$message</div>"; ?>

    <form method="post">
        <label>Pickup Date:</label>
        <input type="date" name="pickup_date" min="<?php echo $today; ?>" required>

        <label>Return Date:</label>
        <input type="date" name="return_date" min="<?php echo $today; ?>" required>

        <button type="submit" class="btn">Book Now</button>
    </form>
</div>

<script>
// Set return date min to pickup date dynamically
const pickup = document.querySelector('input[name="pickup_date"]');
const returnDate = document.querySelector('input[name="return_date"]');

pickup.addEventListener('change', () => {
    returnDate.value = pickup.value;
    returnDate.min = pickup.value;
});
</script>

</body>
</html>
