<?php
session_start();
include 'db.php';
if(isset($_GET['id'])){
    $id = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM reservations WHERE id=? AND user_id=?");
    $stmt->bind_param("ii",$id,$_SESSION['user_id']);
    $stmt->execute();
    header("Location: reservations.php");
}
?>
