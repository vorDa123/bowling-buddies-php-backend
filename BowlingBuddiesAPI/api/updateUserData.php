<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: PATCH, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "PATCH") {
    try {
        require_once "../connection.php";
        require_once "../session/config.php";

        $inputJSON = file_get_contents("php://input");
        $data = json_decode($inputJSON, TRUE);
        // echo json_encode(["debug_data" => $data]);
        // exit();

        $userId = $_SESSION["user_id"];

        $registeredPlayer = empty($data["registeredData"]["registeredClub"]) ? 0 : 1;

        $queryUpdateUserData = "UPDATE users SET name = :name, surname = :surname, gender = :gender, dateOfBirth = :dateOfBirth, profileImg = :profileImg, OIB = :oib, email = :email, phone = :phone, registeredPlayer = :registeredPlayer, registeredClub = :registeredClub, address = :address, city = :city, country = :country, address2 = :address2, postalCode = :postalCode, state = :state WHERE id = :userId;";

        $stmt = $pdo->prepare($queryUpdateUserData);
        $stmt->bindParam(":name", $data["personalData"]["name"]);
        $stmt->bindParam(":surname", $data["personalData"]["surname"]);
        $stmt->bindParam(":gender", $data["personalData"]["gender"]);
        $stmt->bindParam(":dateOfBirth", $data["personalData"]["dateOfBirth"]);
        $stmt->bindParam(":profileImg", $data["personalData"]["profileimage"]);
        $stmt->bindParam(":oib", $data["personalData"]["oib"]);
        $stmt->bindParam(":email", $data["contactData"]["email"]);
        $stmt->bindParam(":phone", $data["contactData"]["phone"]);
        $stmt->bindParam(":registeredPlayer", $registeredPlayer);
        $stmt->bindParam(":registeredClub", $data["registeredData"]["registeredClub"]);
        $stmt->bindParam(":address", $data["addressData"]["address"]);
        $stmt->bindParam(":city", $data["addressData"]["city"]);
        $stmt->bindParam(":country", $data["addressData"]["country"]);
        $stmt->bindParam(":address2", $data["addressData"]["address2"]);
        $stmt->bindParam(":postalCode", $data["addressData"]["postcode"]);
        $stmt->bindParam(":state", $data["addressData"]["state"]);
        $stmt->bindParam(":userId", $userId);
        $stmt->execute();

        http_response_code(201);
        echo json_encode(["status" => "Success", "message" => "User data successfully updated"], JSON_UNESCAPED_UNICODE);

        $pdo = null;
        $stmt = null;
        die();

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        exit();
    }
} else {
    http_response_code(401);
    echo json_encode(["error" => "Requested method not supported"], JSON_UNESCAPED_UNICODE);
    header("Allow: PATCH");
    exit();
}
