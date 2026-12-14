<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

require_once "../session/config.php";
require_once "../helper/functions.php";

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // $email = $_POST["email"] ?? NULL;
    // $phone = $_POST["phone"] ?? NULL;
    // $time = $_POST["time"] ?? NULL;
    // $duration = $_POST["duration"] ?? NULL;
    // $players = $_POST["players"] ?? 1;
    // $shoesNeeded = $_POST["shoesNeeded"] ? 1 : 0;
    // $openJoin = $_POST["openJoin"] ? 1 : 0;
    // $center_id = $_POST["center_id"] ?? NULL;
    // $rawDate = $_POST["date"] ?? NULL;

    $inputJSON = file_get_contents('php://input');
    $data = json_decode($inputJSON, TRUE);
    // echo json_encode([
    //     "debug_raw_input" => $inputJSON,
    //     "debug_decoded" => $data,
    //     "numberOfPlayers" => count($data["joinedPlayers"])
    // ]);
    // exit();

    if ($data === null) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON payload"]);
        exit();
    }

    if (isset($data["joinedPlayers"])) {
        $numberOfPlayers = count($data["joinedPlayers"]);
    }

    $email = $data["email"] ?? NULL;
    $phone = $data["phone"] ?? NULL;
    $time = $data["startTime"] ?? NULL;
    $duration = $data["duration"] ?? NULL;
    $players = $numberOfPlayers ?? ($data["numberOfPlayers"] ?? 1);
    $shoesNeeded = $data["shoesNeeded"] == true ? 1 : 0;
    $openJoin = $data["openJoin"] == true ? 1 : 0;
    $center_id = $data["bowlingCenterInfo"]["id"] ?? ($data["center_id"] ?? bin2hex(random_bytes(10)));
    $rawDate = $data["date"] ?? NULL;
    $reservationID = (!empty($data["id"])) ? $data["id"] : bin2hex(random_bytes(10));

    $date = $rawDate ? date('Y-m-d', strtotime($rawDate)) : date('Y-m-d');

    try {
        require_once "../connection.php";
        $userId = $_SESSION["user_id"];
        $queryBowlingCenters = "SELECT * FROM bowling_centers WHERE id = :id;";
        $stmt = $pdo->prepare($queryBowlingCenters);
        $stmt->bindParam(":id", $center_id);
        $stmt->execute();
        $bowlingCenterData = $stmt->fetch(PDO::FETCH_ASSOC);

        $queryReservationExist = "SELECT * FROM all_reservations WHERE id = :id;";
        $stmt = $pdo->prepare($queryReservationExist);
        $stmt->bindParam(":id", $data["id"]);
        $stmt->execute();
        $reservationToCheck = $stmt->fetch(PDO::FETCH_ASSOC);

        $reservationExists = !empty($reservationToCheck);

        $playersString = $userId . ";";
        if ($reservationExists) {
            $playersQuery = "SELECT * FROM players WHERE reservationId = :reservationId;";
            $stmt = $pdo->prepare($playersQuery);
            $stmt->bindParam(":reservationId", $data["id"]);
            $stmt->execute();
            $playersQueryResult = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($playersQueryResult as $player) {
                $playersString = $playersString . $player["id"] . ";";
            }
        }

        $queryGetUser = "SELECT id, name, surname, email, phone FROM users WHERE id = :id;";
        $stmt = $pdo->prepare($queryGetUser);
        $stmt->bindParam(":id", $userId);
        $stmt->execute();
        $player = $stmt->fetch(PDO::FETCH_ASSOC);


        $queryNewPlayer = "INSERT INTO players (id, reservationId, name, surname, email, phone, leader) VALUES (:id, :reservationId, :name, :surname, :email, :phone, :leader);";
        $stmt = $pdo->prepare($queryNewPlayer);
        $stmt->bindParam(":id", $player["id"]);
        $stmt->bindParam(":reservationId", $reservationID);
        $stmt->bindParam(":name", $player["name"]);
        $stmt->bindParam(":surname", $player["surname"]);
        $stmt->bindParam(":email", $player["email"]);
        $stmt->bindParam(":phone", $player["phone"]);
        $stmt->bindParam(":leader", $player["leader"]);
        $stmt->execute();

        $singlePrice = $bowlingCenterData["PricePerPerson"];
        $price = $singlePrice * $players;
        $shoesPrice = $bowlingCenterData["ShoesPricePerPerson"] * $players;
        $priceWithShoes = $price + $shoesPrice;

        $startTimeDecimal = time_to_decimal($time);
        $endTimeDecimal = $startTimeDecimal + $duration;

        $endTime = decimal_to_time($endTimeDecimal);

        $laneNumber = NULL;
        $joinedPlayers = $playersString;

        if ($players <= 6) {
            $numberOfBookedLanes = 1;
        } elseif ($players > 6 && $players <= 12) {
            $numberOfBookedLanes = 2;
        }
        $numberOfFreeLanes = NULL;

        $maxNumberOfPlayers = $numberOfBookedLanes * 6;

        $joinedPlayersArray = explode(";", $joinedPlayers);
        $numberOfJoinedPlayers = count($joinedPlayersArray) - 1;

        if ($openJoin = 1 && $players == $numberOfJoinedPlayers) {
            $reservationType = "full";
        } else if ($openJoin = 1 && $numberOfJoinedPlayers < $players) {
            $reservationType = "join";
        } else {
            $reservationType = "booked";
        }

        if ($reservationExists) {
            $queryUpdateReservation = "UPDATE all_reservations SET id = :id, center_id = :center_id, laneNumber = :laneNumber, startTime = :startTime, endTime = :endTime, `date` = :date, singlePrice = :singlePrice, price = :price, shoesNeeded = :shoesNeeded, shoesPrice = :shoesPrice, priceWithShoes = :priceWithShoes, openJoin = :openJoin, duration = :duration, numberOfPlayers = :numberOfPlayers, email = :email, phone = :phone, reservationType = :reservationType, joinedPlayers = :joinedPlayers, numberOfBookedLanes = :numberOfBookedLanes, numberOfFreeLanes = :numberOfFreeLanes WHERE id = :id;";
            $stmt = $pdo->prepare($queryUpdateReservation);
        } else {
            $queryCreateReservation = "INSERT INTO all_reservations (id, center_id, laneNumber, startTime, endTime, `date`, singlePrice, price, shoesNeeded, shoesPrice, priceWithShoes, openJoin, duration, numberOfPlayers, email, phone, reservationType, joinedPlayers, numberOfBookedLanes, numberOfFreeLanes) VALUES (:id, :center_id, :laneNumber, :startTime, :endTime, :date, :singlePrice, :price, :shoesNeeded, :shoesPrice, :priceWithShoes, :openJoin, :duration, :numberOfPlayers, :email, :phone, :reservationType, :joinedPlayers, :numberOfBookedLanes, :numberOfFreeLanes);";
            $stmt = $pdo->prepare($queryCreateReservation);
        }
        $stmt->bindParam(":id", $reservationID);
        $stmt->bindParam(":center_id", $center_id);
        $stmt->bindParam(":laneNumber", $laneNumber);
        $stmt->bindParam(":startTime", $time);
        $stmt->bindParam(":endTime", $endTime);
        $stmt->bindParam(":date", $date);
        $stmt->bindParam(":singlePrice", $singlePrice);
        $stmt->bindParam(":price", $price);
        $stmt->bindParam(":shoesNeeded", $shoesNeeded);
        $stmt->bindParam(":shoesPrice", $shoesPrice);
        $stmt->bindParam(":priceWithShoes", $priceWithShoes);
        $stmt->bindParam(":openJoin", $openJoin);
        $stmt->bindParam(":duration", $duration);
        $stmt->bindParam(":numberOfPlayers", $players);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":reservationType", $reservationType);
        $stmt->bindParam(":joinedPlayers", $joinedPlayers);
        $stmt->bindParam(":numberOfBookedLanes", $numberOfBookedLanes);
        $stmt->bindParam(":numberOfFreeLanes", $numberOfFreeLanes);
        $stmt->execute();

        echo json_encode(["status" => "success", "message" => "Reservation successfully created!"]);

        $pdo = NULL;
        $stmt = NULL;
        die();
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            "error" => "Query failed: " . $e->getMessage(),
            "sql_info" => $e->errorInfo
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
} else {
    http_response_code(405);
    header("Allow: POST");
    echo json_encode(["error" => "Request method not supported"], JSON_UNESCAPED_UNICODE);
}