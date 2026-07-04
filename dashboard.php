<?php
require 'inc/config.php';
if(!is_logged_in()) { header('Location: login.php'); exit; }
require 'inc/header.php';
echo '<h2>Dashboard — Hello ' . htmlspecialchars($_SESSION['user_name']) . '</
h2>';
if(current_user_role() === 'owner'){
// show my cars and bookings for them
$stmt = $conn->prepare('SELECT * FROM cars WHERE owner_id=?');
$uid = current_user_id(); $stmt->bind_param('i',$uid); $stmt->execute();
$cars = $stmt->get_result();
echo '<h3>Your cars</h3><div class="car-grid">';
while($c = $cars->fetch_assoc()){
echo '<div class="card"><h4>'.htmlspecialchars($c['title']).'</h4>';
echo '<p class="small">₹ '.number_format($c['price_per_day'],2).' / day</
p>';
echo '<p><a class="button" href="car.php?id='.$c['id'].'">View</a></p></
div>';
}
echo '</div>';
// bookings where my cars were booked
$stmt2 = $conn->prepare('SELECT b.*, u.name AS renter_name, c.title FROM
bookings b JOIN cars c ON c.id=b.car_id JOIN users u ON u.id=b.renter_id WHERE
c.owner_id=? ORDER BY b.created_at DESC');
$stmt2->bind_param('i',$uid); $stmt2->execute(); $bookings = $stmt2-
>get_result();
echo '<h3>Bookings for your cars</h3>';
while($bk = $bookings->fetch_assoc()){
echo '<div class="card"><p>Car:
'.htmlspecialchars($bk['title']).' — Renter:
'.htmlspecialchars($bk['renter_name']).'</p>';
echo '<p class="small">'.htmlspecialchars($bk['start_date']).' to
'.htmlspecialchars($bk['end_date']).' — ₹'.number_format($bk['total_price'],
2).'</p></div>';
}
} else {
// renter: show my bookings
$uid = current_user_id();
$stmt = $conn->prepare('SELECT b.*, c.title, u.name AS owner_name FROM
bookings b JOIN cars c ON c.id=b.car_id JOIN users u ON u.id=c.owner_id WHERE
b.renter_id=? ORDER BY b.created_at DESC');
$stmt->bind_param('i',$uid); $stmt->execute(); $res = $stmt->get_result();
echo '<h3>Your bookings</h3>';
while($r = $res->fetch_assoc()){
echo '<div class="card"><p>Car: '.htmlspecialchars($r['title']).' — Owner:
'.htmlspecialchars($r['owner_name']).'</p>';
echo '<p class="small">'.htmlspecialchars($r['start_date']).' to
'.htmlspecialchars($r['end_date']).' — ₹'.number_format($r['total_price'],2).'</
p></div>';
}
?>
</main></body></html>