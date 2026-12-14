<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: *");

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    try {
        require_once "../connection.php";
        require_once "../session/config.php";

        $user = [];
        if (isset($_SESSION["user_id"])) {
            $userId = $_SESSION["user_id"];

            $query = "SELECT * FROM users WHERE id = :id;";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(":id", $userId);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            $registeredPlayer = $result["registeredPlayer"] = 1 ? true : false;

            if ($result) {
                $formattedUser = [
                    "id" => $result["id"],
                    "personalData" => [
                        "name" => $result["name"],
                        "surname" => $result["surname"],
                        "gender" => $result["gender"],
                        "dateOfBirth" => $result["dateOfBirth"],
                        "profileImage" => $result["profileImg"],
                        "oib" => $result["OIB"]
                    ],
                    "contactData" => [
                        "email" => $result["email"],
                        "phone" => $result["phone"]
                    ],
                    "registeredData" => [
                        "registeredPlayer" => $registeredPlayer,
                        "registeredClub" => $result["registeredClub"]
                    ],
                    "addressData" => [
                        "address" => $result["address"],
                        "city" => $result["city"],
                        "country" => $result["country"],
                        "address2" => $result["address2"],
                        "postalCode" => $result["postalCode"],
                        "state" => $result["state"]
                    ]
                ];
                $user[] = $formattedUser;

                $jsonResult = json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK);

                http_response_code(200);
                echo $jsonResult;
            } else {
                http_response_code(401);
                echo json_encode(["error" => "User not found"], JSON_UNESCAPED_UNICODE);
            }
        } else {
            http_response_code(401);
            echo json_encode(["logged_in" => false, "error" => "Unauthorized"], JSON_UNESCAPED_UNICODE);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
} else {
    http_response_code(405);
    header("Allow: GET");
    echo json_encode(["error" => "Request method not supported"], JSON_UNESCAPED_UNICODE);
}