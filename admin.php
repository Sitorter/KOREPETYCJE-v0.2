<?php
session_start();
include 'db.php';

$adminPassword = "maslo"; // zmień na swoje hasło
$msg = "";

// Obsługa logowania admina
if(isset($_POST['login'])){
    if($_POST['password'] === $adminPassword){
        $_SESSION['admin_logged'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $msg = "Błędne hasło!";
    }
}

// Obsługa anulowania wszystkich rezerwacji
if(isset($_POST['delete_all']) && isset($_SESSION['admin_logged']) && $_SESSION['admin_logged']){
    $conn->query("DELETE FROM reservations");
    $msg = "Wszystkie rezerwacje zostały usunięte!";
}

// Obsługa anulowania pojedynczej rezerwacji
if(isset($_GET['cancel_id']) && isset($_SESSION['admin_logged']) && $_SESSION['admin_logged']){
    $id = intval($_GET['cancel_id']);
    $stmt = $conn->prepare("DELETE FROM reservations WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $msg = "Rezerwacja usunięta!";
}

// Sprawdzenie, czy admin jest zalogowany
if(!isset($_SESSION['admin_logged'])){
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin logowanie</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
<h2>Logowanie administratora</h2>
<?php if($msg!="") echo "<p class='msg'>$msg</p>"; ?>
<form method="POST">
<label>Hasło:</label>
<input type="password" name="password" required>
<button type="submit" name="login">Zaloguj</button>
</form>
</div>
</body>
</html>
<?php
exit;
}

// Jeśli admin zalogowany, pokazujemy wszystkie rezerwacje
$result = $conn->query("SELECT r.id, r.day_of_week, r.start_time, r.end_time, r.is_cyclic, u.first_name, u.last_name FROM reservations r JOIN users u ON r.user_id=u.id ORDER BY day_of_week, start_time");
?>

<!DOCTYPE html>
<html>
<head>
<title>Panel Admina</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
<h2>Panel Administratora</h2>
<?php if($msg!="") echo "<p class='msg'>$msg</p>"; ?>

<form method="POST">
    <button type="submit" name="delete_all" onclick="return confirm('Czy na pewno chcesz usunąć wszystkie rezerwacje?')">Usuń wszystkie rezerwacje</button>
</form>

<table border="1" cellpadding="5">
<tr>
<th>Użytkownik</th>
<th>Dzień</th>
<th>Start</th>
<th>Koniec</th>
<th>Cykliczna</th>
<th>Akcje</th>
</tr>
<?php while($row = $result->fetch_assoc()): ?>
<tr>
<td><?php echo htmlspecialchars($row['first_name']." ".$row['last_name']); ?></td>
<td><?php echo $row['day_of_week']; ?></td>
<td><?php echo $row['start_time']; ?></td>
<td><?php echo $row['end_time']; ?></td>
<td><?php echo $row['is_cyclic'] ? "Tak" : "Nie"; ?></td>
<td><a href="admin.php?cancel_id=<?php echo $row['id']; ?>" onclick="return confirm('Usunąć tę rezerwację?')">Usuń</a></td>
</tr>
<?php endwhile; ?>
</table>
</div>
</body>
</html>
