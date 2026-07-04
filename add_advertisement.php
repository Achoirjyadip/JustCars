<?php
session_start();
require 'inc/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price_per_day'] ?? '';
    $location = $_POST['location'] ?? '';
    $seater = $_POST['seater'] ?? '';
    $type = $_POST['type'] ?? '';
    $mileage = $_POST['mileage'] ?? '';
    $rating = $_POST['rating'] ?? 0;

    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], "assets/uploads/$image");
    }

    if ($title && $price && $location) {
        $stmt = $conn->prepare("INSERT INTO cars (owner_id, title, description, price_per_day, location, image, seater, type, mileage, rating, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");
        $stmt->bind_param("issdssiddi", $user_id, $title, $description, $price, $location, $image, $seater, $type, $mileage, $rating);
        if($stmt->execute()){
            $success = "Car added successfully!";
        } else {
            $errors[] = "Database error!";
        }
    } else {
        $errors[] = "Please fill required fields!";
    }
}

// Fetch cars added by the logged-in user
$stmt2 = $conn->prepare("SELECT * FROM cars WHERE owner_id = ? ORDER BY created_at DESC");
$stmt2->bind_param("i", $user_id);
$stmt2->execute();
$my_ads = $stmt2->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Add Advertisement | JustCars</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.container { max-width:1000px; margin:40px auto; padding:20px; }
h2 { margin-bottom:20px; }
form { background:#fff; padding:20px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); margin-bottom:40px; }
form label { display:block; margin:10px 0 5px; }
form input, form textarea, form select { width:100%; padding:8px; margin-bottom:10px; border-radius:5px; border:1px solid #ccc; }
form button { padding:10px 20px; background:#000; color:#fff; border:none; border-radius:5px; cursor:pointer; }
form button:hover { background:#FFD700; color:#000; }
.car-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(250px,1fr)); gap:20px; }
.card { border:1px solid #ddd; padding:15px; border-radius:10px; background:#fff; text-align:center; }
.card img { width:100%; height:150px; object-fit:cover; border-radius:10px; }
.card h3 { margin:10px 0; font-size:1.1rem; }
.card a { display:inline-block; margin:5px 5px 0 0; padding:8px 12px; background:#000; color:#fff; text-decoration:none; border-radius:5px; }
.card a:hover { background:#FFD700; color:#000; }
.navbar { background:#000; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; }
.navbar a { color:#fff; text-decoration:none; margin-left:15px; }
.navbar a:hover { color:#FFD700; }
.message { margin:10px 0; color:green; }
.error { margin:10px 0; color:red; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo"><a href="index.php">JustCars</a></div>
    <div class="menu">
        <a href="index.php">Home</a>
        <a href="add_advertisement.php">Add Car</a>
        <a href="bookings.php">My Bookings</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <h2>Add New Car Advertisement</h2>

    <?php if(!empty($success)) echo "<p class='message'>$success</p>"; ?>
    <?php if(!empty($errors)) foreach($errors as $err) echo "<p class='error'>$err</p>"; ?>

    <form method="post" enctype="multipart/form-data">
        <label>Title*</label>
        <input type="text" name="title" required>

        <label>Description</label>
        <textarea name="description"></textarea>

        <label>Price per Day (₹)*</label>
        <input type="number" name="price_per_day" required step="0.01">

        <label>Location*</label>
        <input type="text" name="location" required>

        <label>Seater</label>
        <input type="number" name="seater">

        <label>Type</label>
        <input type="text" name="type">

        <label>Mileage (Km/L)</label>
        <input type="number" name="mileage" step="0.1">

        <label>Rating (0-5)</label>
        <input type="number" name="rating" step="0.1" max="5" min="0">

        <label>Image</label>
        <input type="file" name="image">

        <button type="submit">Add Car</button>
    </form>

    <!-- My Ads Section -->
    <h2>My Car Advertisements</h2>
    <div class="car-grid">
        <?php if($my_ads && $my_ads->num_rows > 0): ?>
            <?php while($row = $my_ads->fetch_assoc()): ?>
                <div class="card">
                    <img src="assets/uploads/<?php echo htmlspecialchars($row['image'] ?: 'no-image.png'); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p>Seater: <?php echo htmlspecialchars($row['seater']); ?> | Type: <?php echo htmlspecialchars($row['type']); ?></p>
                    <p>Price: ₹<?php echo number_format($row['price_per_day'],2); ?>/day</p>
                    <p>Mileage: <?php echo htmlspecialchars($row['mileage']); ?> Km/L | Rating: <?php echo number_format($row['rating'],1); ?></p>
                    <a href="edit_advertisement.php?id=<?php echo $row['id']; ?>">Edit</a>
                    <a href="delete_advertisement.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this ad?');">Delete</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>You haven't added any cars yet.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
