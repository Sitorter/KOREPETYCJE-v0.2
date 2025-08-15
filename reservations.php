
<?php
session_start();
include 'db.php';
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$selectedDate = isset($_POST['date']) ? $_POST['date'] : date('Y-m-d');
$msg = "";

// Funkcja generująca dostępne sloty ręcznie
function getAvailableSlots($conn, $date){
    $slots = [];
    $dayMap = ['Monday'=>'Poniedziałek','Tuesday'=>'Wtorek','Wednesday'=>'Środa','Thursday'=>'Czwartek','Friday'=>'Piątek','Saturday'=>'Sobota','Sunday'=>'Niedziela'];
    $dayName = $dayMap[date('l', strtotime($date))];

    if($dayName == "Sobota") return [];

    if($dayName != "Niedziela"){
        $startTimes = ["16:30","17:40"];
        $dayEnd = strtotime("18:40");
    } else {
        $startTimes = ["12:45","13:45","14:45","15:45","16:45","17:45"];
        $dayEnd = strtotime("18:40");
    }

    foreach($startTimes as $slotStart){
        $possibleDurations = [];

        // Sprawdzamy osobno 1h i 2h
        $durationsToCheck = ($slotStart == "16:30") ? [1,2] : [1]; // 16:30 => 1h i 2h, 17:40 => tylko 1h
        foreach($durationsToCheck as $dur){
            $slotEnd = date("H:i", strtotime("+$dur hour", strtotime($slotStart)));
            if(strtotime($slotEnd) > $dayEnd) continue;

            $stmt = $conn->prepare("SELECT * FROM reservations WHERE day_of_week=? AND NOT (end_time <= ? OR start_time >= ?)");
            $stmt->bind_param("sss", $dayName, $slotStart, $slotEnd);
            $stmt->execute();
            $res = $stmt->get_result();
            if($res->num_rows == 0){
                $possibleDurations[] = $dur;
            }
        }

        if(!empty($possibleDurations)){
            $slots[$slotStart] = $possibleDurations;
        }
    }

    return $slots;
}

// Obsługa rezerwacji
if(isset($_POST['reserve'])){
    $start_time = $_POST['start_time'];
    $duration = $_POST['duration'];
    $end_time = date("H:i", strtotime("+$duration hour", strtotime($start_time)));

    $dayMap = ['Monday'=>'Poniedziałek','Tuesday'=>'Wtorek','Wednesday'=>'Środa','Thursday'=>'Czwartek','Friday'=>'Piątek','Saturday'=>'Sobota','Sunday'=>'Niedziela'];
    $day_of_week = $dayMap[date('l', strtotime($selectedDate))];
    $is_cyclic = isset($_POST['cyclic']) ? 1 : 0;

    // Sprawdzenie nakładania się
    $stmt = $conn->prepare("SELECT * FROM reservations WHERE day_of_week=? AND NOT (end_time <= ? OR start_time >= ?)");
    $stmt->bind_param("sss",$day_of_week,$start_time,$end_time);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        $msg = "Wybrany przedział czasowy nakłada się na istniejącą rezerwację!";
    } else {
        $stmt2 = $conn->prepare("INSERT INTO reservations (user_id, day_of_week, start_time, end_time, is_cyclic) VALUES (?,?,?,?,?)");
        $stmt2->bind_param("isssi", $_SESSION['user_id'], $day_of_week, $start_time, $end_time, $is_cyclic);
        $stmt2->execute();
        $msg = "Rezerwacja zapisana!";
    }
}

$availableSlots = getAvailableSlots($conn, $selectedDate);
?>

<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="style.css">
<title>Rezerwacje</title>
</head>
<body>
<div class="container">
<h1>Rezerwacje</h1>
<?php if($msg != "") echo "<p class='msg'>$msg</p>"; ?>

<form method="POST">
<label>Wybierz datę:</label>
<input type="date" name="date" value="<?php echo $selectedDate; ?>" required>
<button type="submit" name="select_date">Pokaż dostępne godziny</button>
</form>

<?php if(!empty($availableSlots)): ?>
<form method="POST">
<input type="hidden" name="date" value="<?php echo $selectedDate; ?>">

<select id="start_time" name="start_time" required onchange="updateDurations()">
<?php foreach($availableSlots as $start => $durations): ?>
<option value="<?php echo $start; ?>" data-durations="<?php echo implode(',', $durations); ?>"><?php echo $start; ?></option>
<?php endforeach; ?>
</select>

<select id="duration" name="duration" required></select>

<label><input type="checkbox" name="cyclic"> Rezerwacja cykliczna</label>
<button type="submit" name="reserve">Zarezerwuj</button>
</form>

<form method="GET" action="admin.php">
    <button type="submit">Sprawdź rezerwacje (Admin)</button>
</form>


<script>
function updateDurations(){
    const startSelect = document.getElementById('start_time');
    const durationSelect = document.getElementById('duration');
    const selectedOption = startSelect.options[startSelect.selectedIndex];
    const durations = selectedOption.dataset.durations.split(',');

    durationSelect.innerHTML = '';
    durations.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d;
        opt.text = d + ' godzina' + (d>1?'y':'');
        durationSelect.appendChild(opt);
    });
}
updateDurations(); // inicjalizacja przy załadowaniu
</script>

<?php elseif(date('l', strtotime($selectedDate)) == "Saturday"): ?>
<p>W sobotę rezerwacje tylko telefonicznie :)</p>
<?php else: ?>
<p>Brak dostępnych godzin w wybranym dniu.</p>
<?php endif; ?>

<h2>Twoje rezerwacje</h2>
<?php
$stmt = $conn->prepare("SELECT * FROM reservations WHERE user_id=? ORDER BY day_of_week,start_time");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()){
    echo $row['day_of_week']." ".$row['start_time']."-".$row['end_time'];
    if($row['is_cyclic']) echo " (cykliczna)";
    echo " <a href='cancel.php?id=".$row['id']."'>Anuluj</a><br>";
}
?>
</div>
</body>
</html>
