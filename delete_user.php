<?php
session_start();
require 'inc/config.php';

if(!isset($_SESSION['admin_id'])){
    exit('Unauthorized');
}

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param('i', $id);

    if($stmt->execute()){
        echo 'success';
    } else {
        echo 'Database error';
    }
} else {
    echo 'Invalid request';
}
?>
