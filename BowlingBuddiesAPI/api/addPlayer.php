<?php
header("Content-Type: application/json");
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PATCH, OPTIONS');
header("Access-Control-Allow-Headers: *");

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "PATCH") {
    try {
        require_once "../connection.php";

        $inputJSON = file_get_contents('php://input');
        $data = json_decode($inputJSON, TRUE);

        $queryNewPlayer = "INSERT INTO players (id, reservationId, name, surname, email, phone, leader) VALUES (:id, :reservationId, :name, :surname, :email, :phone, :leader);";
        $stmt = $pdo->prepare($queryNewPlayer);
        $stmt->bindParam(":id", $data["id"]);
        $stmt->bindParam(":reservationId", $data["reservationId"]);
        $stmt->bindParam(":name", $data["name"]);
        $stmt->bindParam(":surname", $data["surname"]);
        $stmt->bindParam(":email", $data["email"]);
        $stmt->bindParam(":phone", $data["phone"]);
        $stmt->bindParam(":leader", $data["leader"]);
        $stmt->execute();

        $queryFetchJoinedPlayers = "SELECT joinedPlayers, openJoin FROM all_reservations WHERE id = :reservationId;";
        $stmt = $pdo->prepare($queryFetchJoinedPlayers);
        $stmt->bindParam(":reservationId", $data["reservationId"]);
        $stmt->execute();
        $joinedPlayersQueryResult = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $existingPlayers = $joinedPlayersQueryResult["joinedPlayers"] ?? "";
        $playersString = $existingPlayers . $data["id"] . ";";
        $openJoin = $joinedPlayersQueryResult["openJoin"] == 0 ? 1 : $joinedPlayersQueryResult["openJoin"];
        $queryUpdateReservation = "UPDATE all_reservations SET joinedPlayers = :joinedPlayers, openJoin = :openJoin WHERE id = :reservationId;";
        $stmt = $pdo->prepare($queryUpdateReservation);
        $stmt->bindParam(":joinedPlayers", $playersString);
        $stmt->bindParam(":openJoin", $openJoin);
        $stmt->bindParam(":reservationId", $data["reservationId"]);
        $stmt->execute();

        echo json_encode(["status" => "success", "message" => "Players successfully joined!"]);

        $pdo = null;
        $stmt = null;
        die();

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
} else {
    http_response_code(405);
    header('Allow: PATCH');
    echo json_encode(["error" => "Request method not supported"], JSON_UNESCAPED_UNICODE);
}