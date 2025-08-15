<?php
session_start();
include 'db.php';

if(isset($_POST['login'])){
    $first_name = $_POST['first_name'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE first_name=?");
    $stmt->bind_param("s",$first_name);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if($result && password_verify($password, $result['password'])){
        $_SESSION['user_id'] = $result['id'];
        header("Location: reservations.php");
    } else {
        echo "Błędne Imię lub hasło";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="style.css">
<title>Logowanie</title>
</head>
<body>
<div class="container">
    <h1>Logowanie</h1>
    <form method="POST">
        <input type="text" name="first_name" placeholder="Imię" required>
        <input type="password" name="password" placeholder="Hasło" required>
        <button type="submit" name="login">Zaloguj się</button>
        <p>Nie masz konta? <a href="register.php">Zarejestruj się</a></p>
    </form>
</div>
</body>
</html>
