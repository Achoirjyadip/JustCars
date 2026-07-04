<?php
session_start();
require 'inc/config.php';

// Fetch unique car types and seaters for dynamic filters
$type_res = $conn->query("SELECT DISTINCT type FROM cars ORDER BY type ASC");
$car_types = []; 
while($t = $type_res->fetch_assoc()) { 
    $car_types[] = $t['type']; 
}

$seater_res = $conn->query("SELECT DISTINCT seater FROM cars ORDER BY seater ASC");
$car_seaters = []; 
while($s = $seater_res->fetch_assoc()) { 
    $car_seaters[] = $s['seater']; 
}

// Filters from GET
$types = $_GET['type'] ?? [];
$seaters = $_GET['seater'] ?? [];
$price_min = $_GET['price_min'] ?? '';
$price_max = $_GET['price_max'] ?? '';
$mileage = $_GET['mileage'] ?? '';

// Build SQL query
$sql = "SELECT c.*, u.name AS owner_name FROM cars c JOIN users u ON u.id=c.owner_id WHERE 1=1";
$params = [];

if($types){
    $in = implode(",", array_fill(0,count($types),'?'));
    $sql .= " AND c.type IN ($in)";
    $params = array_merge($params, $types);
}
if($seaters){
    $in = implode(",", array_fill(0,count($seaters),'?'));
    $sql .= " AND c.seater IN ($in)";
    $params = array_merge($params, $seaters);
}
if($price_min !== '') { $sql .= " AND c.price_per_day >= ?"; $params[] = $price_min; }
if($price_max !== '') { $sql .= " AND c.price_per_day <= ?"; $params[] = $price_max; }
if($mileage !== '') { $sql .= " AND c.mileage >= ?"; $params[] = $mileage; }

$sql .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
if($params){
    $types_str = str_repeat("s", count($params));
    $stmt->bind_param($types_str, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>JustCars</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo"><a href="index.php">JustCars</a></div>
    <div class="account-dropdown">
        <?php if(isset($_SESSION['user_name'])): ?>
            <button class="dropbtn">
                <span class="user-icon">&#128100;</span>
                <?php echo htmlspecialchars($_SESSION['user_name']); ?> &#x25BC;
            </button>
            <div class="dropdown-content">
                <a href="logout.php">Logout</a>
                <a href="bookings.php">My Bookings</a>
                <a href="add_advertisement.php">Add Advertisement</a>
                <a href="loyalty.php">Loyalty Points</a>
            </div>
        <?php else: ?>
            <a href="login.php" class="dropbtn">&#128100; Login / Register</a>
        <?php endif; ?>
    </div>
</nav>

<!-- Filter Button -->
<div class="filter-wrapper">
    <button class="filter-toggle">Filter Cars &#x25BC;</button>
    <div class="filter-popup">
        <form method="get">
            <label>Car Type:</label>
            <select name="type[]" multiple>
                <?php foreach($car_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>" <?php echo (isset($_GET['type']) && in_array($type,$_GET['type'])) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Seater:</label>
            <select name="seater[]" multiple>
                <?php foreach($car_seaters as $seater): ?>
                    <option value="<?php echo htmlspecialchars($seater); ?>" <?php echo (isset($_GET['seater']) && in_array($seater,$_GET['seater'])) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($seater); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Min Mileage (Km/L): <span id="mileageVal"><?php echo htmlspecialchars($mileage ?: 0); ?></span></label>
            <input type="range" name="mileage" min="0" max="30" step="0.5" value="<?php echo htmlspecialchars($mileage ?: 0); ?>" oninput="mileageVal.innerText = this.value">

            <label>Price Range (₹/day):</label>
            <input type="number" name="price_min" placeholder="Min" value="<?php echo htmlspecialchars($price_min); ?>">
            <input type="number" name="price_max" placeholder="Max" value="<?php echo htmlspecialchars($price_max); ?>">

            <button type="submit">Apply</button>
        </form>
    </div>
</div>

<!-- Main content -->
<main>
    <h2>Available Cars</h2>
    <div class="car-grid">
        <?php if($res && $res->num_rows > 0): ?>
            <?php while($row = $res->fetch_assoc()): ?>
                <div class="card">
                    <img src="assets/uploads/<?php echo htmlspecialchars($row['image'] ?: 'no-image.png'); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p class="small">Owner: <?php echo htmlspecialchars($row['owner_name']); ?> — Location: <?php echo htmlspecialchars($row['location']); ?></p>
                    <p>Seater: <?php echo htmlspecialchars($row['seater']); ?> | Type: <?php echo htmlspecialchars($row['type']); ?> | Mileage: <?php echo htmlspecialchars($row['mileage']); ?> Km/L</p>
                    <p>Rating: 
                        <?php $full = floor($row['rating']); for($i=0;$i<$full;$i++) echo '⭐'; echo " (" . number_format($row['rating'],1) . ")"; ?>
                    </p>
                    <p><strong>₹ <?php echo number_format($row['price_per_day'],2); ?> / day</strong></p>
                    <a class="button" href="<?php echo isset($_SESSION['user_id']) ? "car.php?id=".$row['id'] : "login.php"; ?>">
                        View & Book
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No cars match your filters.</p>
        <?php endif; ?>
    </div>
</main>

<script>
const filterWrapper = document.querySelector('.filter-wrapper');
const filterToggle = document.querySelector('.filter-toggle');
filterToggle.addEventListener('click', () => { filterWrapper.classList.toggle('active'); });
</script>
</body>
</html>
