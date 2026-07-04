<?php
session_start();
require 'inc/config.php';
if(!isset($_SESSION['admin_id'])){
    header("Location: login.php");
    exit();
}

// Fetch all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users | Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/style.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body { background:#f0f2f5; color:#333; }
.navbar { background:#1a1a1a; color:#fff; padding:15px 30px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 6px rgba(0,0,0,0.2);}
.navbar a { color:#fff; text-decoration:none; margin-left:15px; transition:0.3s; }
.navbar a:hover { color:#FFD700; }
.container { max-width:1200px; margin:40px auto; padding:20px; background:#fff; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); }
table { width:100%; border-collapse:collapse; }
th, td { padding:15px; text-align:left; border-bottom:1px solid #ddd; }
th { background:#1a1a1a; color:#fff; text-transform:uppercase; letter-spacing:0.05em; }
tr:hover { background:#f1f1f1; cursor:pointer; }
input.edit-input { width:100%; padding:5px; border:1px solid #ccc; border-radius:4px; }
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
    <h2>Registered Users</h2>

    <!-- Search Input -->
    <input type="text" id="searchInput" placeholder="Search users...">

    <table id="usersTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Registered At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row=$users->fetch_assoc()): ?>
            <tr data-id="<?php echo $row['id']; ?>">
                <td><?php echo $row['id']; ?></td>
                <td class="editable" data-field="name"><?php echo htmlspecialchars($row['name']); ?></td>
                <td class="editable" data-field="email"><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo $row['created_at']; ?></td>
                <td>
                    <button class="button delete" onclick="confirmDelete(<?php echo $row['id']; ?>)">Delete</button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal">
    <div class="modal-content">
        <p>Are you sure you want to delete this user?</p>
        <button id="confirmDeleteBtn" class="button delete" style="margin-right:10px;">Yes, Delete</button>
        <button onclick="closeModal()" class="button" style="background:#6c757d;">Cancel</button>
    </div>
</div>

<script>
// Inline editing
document.querySelectorAll('.editable').forEach(cell => {
    cell.addEventListener('click', function() {
        if(this.querySelector('input')) return;
        const originalText = this.innerText;
        const input = document.createElement('input');
        input.type = 'text';
        input.value = originalText;
        input.classList.add('edit-input');
        this.innerHTML = '';
        this.appendChild(input);
        input.focus();

        input.addEventListener('blur', () => saveEdit(this, input.value, originalText));
        input.addEventListener('keydown', (e) => {
            if(e.key === 'Enter') saveEdit(this, input.value, originalText);
            if(e.key === 'Escape') this.innerText = originalText;
        });
    });
});

function saveEdit(cell, newValue, oldValue){
    if(newValue === oldValue){
        cell.innerText = oldValue;
        return;
    }
    const userId = cell.parentElement.getAttribute('data-id');
    const field = cell.getAttribute('data-field');

    fetch('update_user.php', {
        method:'POST',
        headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
        body:`id=${userId}&field=${field}&value=${encodeURIComponent(newValue)}`
    })
    .then(res => res.text())
    .then(data => {
        if(data==='success'){
            cell.innerText = newValue;
        } else {
            alert(data);
            cell.innerText = oldValue;
        }
    })
    .catch(() => {
        alert('Error updating');
        cell.innerText = oldValue;
    });
}

// Delete with modal
let deleteUserId = null;
function confirmDelete(id){
    deleteUserId = id;
    document.getElementById('deleteModal').style.display = 'flex';
}
function closeModal(){
    document.getElementById('deleteModal').style.display = 'none';
    deleteUserId = null;
}
document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
    if(!deleteUserId) return;
    fetch('delete_user.php?id='+deleteUserId)
    .then(res => res.text())
    .then(data => {
        if(data==='success'){
            document.querySelector(`tr[data-id='${deleteUserId}']`).remove();
        } else {
            alert(data);
        }
        closeModal();
    });
});

// Live search/filter
document.getElementById('searchInput').addEventListener('input', function(){
    const filter = this.value.toLowerCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>

</body>
</html>
