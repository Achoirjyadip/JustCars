<?php
require 'inc/config.php';
if(!is_logged_in() || current_user_role() !== 'owner'){
header('Location: login.php'); exit;
}
if($_SERVER['REQUEST_METHOD'] === 'POST'){
$title = $_POST['title'];
$desc = $_POST['description'];
$price = $_POST['price_per_day'];
$location = $_POST['location'];
// handle upload
$imgName = null;
if(isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK){
$tmp = $_FILES['image']['tmp_name'];
$ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
$imgName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
move_uploaded_file($tmp, __DIR__ . '/assets/uploads/' . $imgName);
}
$stmt = $conn->prepare('INSERT INTO cars
(owner_id,title,description,price_per_day,image,location) VALUES
(?,?,?,?,?,?)');
$uid = current_user_id();
$stmt->bind_param('issdss',$uid,$title,$desc,$price,$imgName,$location);
if($stmt->execute()){
$msg = 'Car uploaded.';
} else {
$error = 'Upload failed: ' . $conn->error;
}
}
require 'inc/header.php';
?>
<h2>Upload a Car</h2>
<div class="card">
    <?php if(!empty($msg)) echo '<p class="small">'.htmlspecialchars($msg).'</
p>'; ?>
<?php if(!empty($error)) echo '<p class="small">'.htmlspecialchars($error).'</
p>'; ?>
 <form method="post" enctype="multipart/form-data">
 <div class="form-row"><input name="title" placeholder="Car title e.g.
Hyundai i20" required></div>
 <div class="form-row"><input name="location" placeholder="City or area"
required></div>
 <div class="form-row"><input name="price_per_day" placeholder="Price per
day" required></div>
 <div class="form-row"><textarea name="description" placeholder="Short
description"></textarea></div>
 <div class="form-row"><input type="file" name="image" accept="image/*"></
div>
 <button class="button" type="submit">Upload</button>
 </form>
</div>
</main></body></html>
