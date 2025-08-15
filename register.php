<?php
session_start();
include 'db.php';

if(isset($_POST['register'])){
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO users (first_name,last_name,password) VALUES (?,?,?)");
    $stmt->bind_param("sss",$first_name,$last_name,$password);
    if($stmt->execute()){
        $_SESSION['user_id'] = $stmt->insert_id;
        header("Location: reservations.php");
    } else {
        echo "Błąd rejestracji.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="style.css">
<title>Rejestracja</title>
</head>
<body>
<div class="container">
    <h1>Rejestracja</h1>
    <form method="POST">
        <input type="text" name="first_name" placeholder="Imię" required>
        <input type="text" name="last_name" placeholder="Nazwisko" required>
        <input type="password" name="password" placeholder="Hasło" required>
        <button type="submit" name="register">Zarejestruj się</button>
        <p>Masz już konto? <a href="login.php">Zaloguj się</a></p>
    </form>
</div>
</body>
</html>
