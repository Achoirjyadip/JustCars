<?php
session_start();
require 'inc/config.php';

if(!isset($_SESSION['admin_id'])){
    exit('Unauthorized');
}

if(isset($_POST['id'], $_POST['field'], $_POST['value'])){
    $id = intval($_POST['id']);
    $field = $_POST['field'];
    $value = trim($_POST['value']);

    // Allow only specific fields to be updated
    $allowed = ['name', 'email'];
    if(!in_array($field, $allowed)){
        exit('Invalid field');
    }

    // Prepare and execute
    $stmt = $conn->prepare("UPDATE users SET $field=? WHERE id=?");
    $stmt->bind_param('si', $value, $id);

    if($stmt->execute()){
        echo 'success';
    } else {
        echo 'Database error';
    }
} else {
    echo 'Invalid request';
}
?>
