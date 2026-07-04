<?php
session_start();
require 'inc/config.php';
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// Handle deletion
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM cars WHERE id=$id");
    header("Location: manage_cars.php");
    exit();
}

// Fetch all cars
$cars = $conn->query("SELECT c.*, u.name AS owner_name FROM cars c JOIN users u ON u.id=c.owner_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Cars | Admin</title>
<link rel="stylesheet" href="assets/style.css">
<style>
body{font-family:'Segoe UI';background:#f5f5f5;margin:0;}
.navbar{background:#000;color:#fff;padding:15px 30px;display:flex;justify-content:space-between;}
.navbar a{color:#fff;text-decoration:none;margin-left:10px;}
.navbar a:hover{color:#FFD700;}
.container{max-width:1200px;margin:40px auto;padding:20px;}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,0.1);}
th,td{padding:12px;border-bottom:1px solid #ddd;text-align:left;}
th{background:#000;color:#fff;}
tr:hover{background:#f1f1f1;}
.button{display:inline-block;padding:6px 12px;background:#000;color:#fff;text-decoration:none;border-radius:5px;}
.button:hover{background:#FFD700;color:#000;}
</style>
</head>
<body>

<div class="navbar">
    <div>Admin - Manage Cars</div>
    <div><a href="admin_index.php">Dashboard</a><a href="logout.php">Logout</a></div>
</div>

<div class="container">
    <h2>Cars</h2>
    <a href="add_advertisement.php" class="button">Add New Car</a>
    <table>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Owner</th>
            <th>Seater</th>
            <th>Type</th>
            <th>Price/Day</th>
            <th>Action</th>
        </tr>
        <?php while($row=$cars->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['title']); ?></td>
            <td><?php echo htmlspecialchars($row['owner_name']); ?></td>
            <td><?php echo $row['seater']; ?></td>
            <td><?php echo $row['type']; ?></td>
            <td>₹<?php echo number_format($row['price_per_day'],2); ?></td>
            <td>
                <a class="button" href="edit_advertisement.php?id=<?php echo $row['id']; ?>">Edit</a>
                <a class="button" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this car?');">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>
