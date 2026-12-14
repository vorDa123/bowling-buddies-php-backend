<?php
/* Ovo je spajanje na bazu koristeći PDO objekt ili OOP način */
$dsn = "mysql:host=localhost;dbname=bowling_buddies_db";
$dbusername = "root";
$dbpassword = "";

try {
    $pdo = new PDO($dsn, $dbusername, $dbpassword);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}


/* Ovo je proceduralni način spajanja na bazu */
// $connection = mysqli_connect("localhost", "root", "", "bowling_buddies_db");
// $query = "SELECT * FROM all_reservations";
// $result = mysqli_query($connection, $query);

// while ($row = mysqli_fetch_array($result)) {
//     echo "<hr/>";
//     echo "<p> Reservation ID:".$row['id']."</p>";
//     echo "<p> Center ID:".$row['center_id']."</p>";
//     echo "<p> startTime:".$row['startTime']."</p>";
// };

// mysqli_close($connection);