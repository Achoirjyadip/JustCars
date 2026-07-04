<?php
session_start();
require 'inc/config.php';
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// Fetch bookings with car title, uploader, and booked by
$sql = "SELECT b.*, 
               c.title AS car_name, 
               o.name AS owner_name, 
               u.name AS booked_by
        FROM bookings b
        JOIN cars c ON b.car_id = c.id
        JOIN users u ON b.user_id = u.id
        JOIN users o ON c.owner_id = o.id
        ORDER BY b.created_at DESC";

$bookings = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Bookings | Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f0f2f5; color:#333; }
.navbar { background:#1a1a1a; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 6px rgba(0,0,0,0.2);}
.navbar a { color:#fff; text-decoration:none; margin-left:15px; transition:0.3s; }
.navbar a:hover { color:#FFD700; }
.container { max-width:1400px; margin:40px auto; padding:20px; background:#fff; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); overflow-x:auto; }
table { width:100%; border-collapse:collapse; min-width:800px; }
th, td { padding:15px; text-align:left; border-bottom:1px solid #ddd; }
th { background:#1a1a1a; color:#fff; text-transform:uppercase; letter-spacing:0.05em; }
tr:hover { background:#f1f1f1; cursor:pointer; }
select.edit-select { width:100%; padding:5px; border:1px solid #ccc; border-radius:4px; }
.button { padding:5px 10px; border:none; border-radius:6px; color:#fff; cursor:pointer; font-size:13px; text-decoration:none; }
.delete { background:#dc3545; }
.delete:hover { background:#c82333; }
#deleteModal { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background: rgba(0,0,0,0.5); justify-content:center; align-items:center; }
#deleteModal .modal-content { background:#fff; padding:30px; border-radius:12px; max-width:400px; text-align:center; box-shadow:0 4px 15px rgba(0,0,0,0.3); }
#searchInput { width:100%; padding:10px; margin-bottom:15px; border-radius:6px; border:1px solid #ccc; font-size:14px; }
</style>
</head>
<body>

<div class="navbar">
    <div>Admin Dashboard</div>
    <div>
        <a href="admin_index.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <h2>Manage Bookings</h2>

    <!-- Search Input -->
    <input type="text" id="searchInput" placeholder="Search bookings...">

    <table id="bookingsTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Car</th>
                <th>Uploaded By</th>
                <th>Booking Dates</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row=$bookings->fetch_assoc()): ?>
            <tr data-id="<?php echo $row['id']; ?>">
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['booked_by']); ?></td>
                <td><?php echo htmlspecialchars($row['car_name']); ?></td>
                <td><?php echo htmlspecialchars($row['owner_name']); ?></td>
                <td>
                    <?php 
                        $pickup = isset($row['pickup_date']) ? $row['pickup_date'] : '-';
                        $return = isset($row['return_date']) ? $row['return_date'] : '-';
                        echo $pickup . " to " . $return;
                    ?>
                </td>
                <td><?php echo isset($row['total_amount']) ? $row['total_amount'] : '-'; ?></td>
                <td>
                    <select class="edit-select" onchange="updateStatus(this, <?php echo $row['id']; ?>)">
                        <option value="Pending" <?php echo ($row['status']=='Pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo ($row['status']=='Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Cancelled" <?php echo ($row['status']=='Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </td>
                <td>
                    <button class="button delete" onclick="confirmDelete(<?php echo $row['id']; ?>)">Delete</button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Delete Modal -->
<div id="deleteModal">
    <div class="modal-content">
        <p>Are you sure you want to delete this booking?</p>
        <button id="confirmDeleteBtn" class="button delete" style="margin-right:10px;">Yes, Delete</button>
        <button onclick="closeModal()" class="button" style="background:#6c757d;">Cancel</button>
    </div>
</div>

<script>
// Update status via dropdown
function updateStatus(selectEl, bookingId){
    const newValue = selectEl.value;
    fetch('update_booking.php', {
        method:'POST',
        headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
        body:`id=${bookingId}&field=status&value=${encodeURIComponent(newValue)}`
    })
    .then(res => res.text())
    .then(data => {
        if(data!=='success'){
            alert(data);
        }
    })
    .catch(() => alert('Error updating status'));
}

// Delete with modal
let deleteBookingId = null;
function confirmDelete(id){
    deleteBookingId = id;
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeModal(){
    document.getElementById('deleteModal').style.display = 'none';
    deleteBookingId = null;
}
document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
    if(!deleteBookingId) return;
    fetch('delete_booking.php?id='+deleteBookingId)
    .then(res => res.text())
    .then(data => {
        if(data==='success'){
            document.querySelector(`tr[data-id='${deleteBookingId}']`).remove();
        } else {
            alert(data);
        }
        closeModal();
    });
});

// Live search/filter
document.getElementById('searchInput').addEventListener('input', function(){
    const filter = this.value.toLowerCase();
    document.querySelectorAll('#bookingsTable tbody tr').forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>

</body>
</html>
