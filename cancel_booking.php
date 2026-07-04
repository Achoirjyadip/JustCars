<?php
session_start();
require 'inc/config.php';

// 1️⃣ Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2️⃣ Check if booking ID is provided in the URL
if (isset($_GET['id'])) {
    $booking_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // 3️⃣ Update booking status to 'Cancelled' only if it belongs to the logged-in user
    $stmt = $conn->prepare("UPDATE bookings SET status='Cancelled' WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();

    // 4️⃣ Optional: check if the update was successful
    if ($stmt->affected_rows > 0) {
        $_SESSION['message'] = "Booking cancelled successfully.";
    } else {
        $_SESSION['message'] = "Unable to cancel booking. It may not exist or already cancelled.";
    }
}

// 5️⃣ Redirect back to bookings page
header("Location: bookings.php");
exit();
?>
