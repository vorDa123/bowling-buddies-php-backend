<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: PATCH, OPTIONS");
header("Access-Control-Allow-Headers: *");

require_once "../helper/functions.php";

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "PATCH") {
    try {
        require_once "../connection.php";

        $inputJSON = file_get_contents("php://input");
        $data = json_decode($inputJSON, TRUE);

        $reservationID = $data["id"] ?? NULL;
        $center_id = $data["bowlingCenterInfo"]["id"];

        $queryReservationExist = "SELECT * FROM all_reservations WHERE id = :id;";
        $stmt = $pdo->prepare($queryReservationExist);
        $stmt->bindParam(":id", $reservationID);
        $stmt->execute();
        $reservationData = $stmt->fetch(PDO::FETCH_ASSOC);

        $queryBowlingCenters = "SELECT * FROM bowling_centers WHERE id = :id;";
        $stmt = $pdo->prepare($queryBowlingCenters);
        $stmt->bindParam(":id", $center_id);
        $stmt->execute();
        $bowlingCenterData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$bowlingCenterData) {
            http_response_code(404);
            echo json_encode(["error" => "Bowling center not found!"]);
            exit();
        }

        $reservationExists = !empty($reservationData);

        if ($reservationExists) {
            $email = $data["email"] ?? $reservationData["email"];
            $phone = $data["phone"] ?? $reservationData["phone"];
            $time = $data["startTime"] ?? $reservationData["startTime"];
            $duration = $data["duration"] ?? $reservationData["duration"];
            $players = $data["numberOfPlayers"] ?? $reservationData["numberOfPlayers"];
            $shoesNeeded = array_key_exists("shoesNeeded", $data) ? ($data["shoesNeeded"] == true ? 1 : 0) : $reservationData["shoesNeeded"];
            $openJoin = array_key_exists("openJoin", $data) ? ($data["openJoin"] == true ? 1 : 0) : $reservationData["openJoin"];

            $startTimeDecimal = time_to_decimal($time);
            $endTimeDecimal = $startTimeDecimal + $duration;
            $endTime = decimal_to_time($endTimeDecimal);

            if ($players <= 6) {
                $numberOfBookedLanes = 1;
            } elseif ($players > 6 && $players <= 12) {
                $numberOfBookedLanes = 2;
            }

            $singlePrice = $bowlingCenterData["PricePerPerson"];
            $price = $singlePrice * $players;
            $shoesPrice = $bowlingCenterData["ShoesPricePerPerson"] * $players;
            $priceWithShoes = $price + $shoesPrice;

            $queryUpdateReservation = "UPDATE all_reservations SET id = :id, startTime = :startTime, endTime = :endTime, singlePrice = :singlePrice, price = :price, shoesNeeded = :shoesNeeded, shoesPrice = :shoesPrice, priceWithShoes = :priceWithShoes, openJoin = :openJoin, duration = :duration, numberOfPlayers = :numberOfPlayers, email = :email, phone = :phone, numberOfBookedLanes = :numberOfBookedLanes WHERE id = :id;";
            $stmt = $pdo->prepare($queryUpdateReservation);

            $stmt->bindParam(":id", $reservationID);
            $stmt->bindParam(":startTime", $time);
            $stmt->bindParam(":endTime", $endTime);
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
            $stmt->bindParam(":numberOfBookedLanes", $numberOfBookedLanes);
            $stmt->execute();

            echo json_encode(["status" => "success", "message" => "Reservation successfully updated!"]);

            $pdo = NULL;
            $stmt = NULL;
            die();
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Reservation doesn't exist!"]);
            exit();
        }

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed: " . $e->getMessage()]);
        exit();
    }
} else {
    http_response_code(405);
    header("Allow: PATCH");
    echo json_encode(["error" => "Request method not supported"], JSON_UNESCAPED_UNICODE);
}