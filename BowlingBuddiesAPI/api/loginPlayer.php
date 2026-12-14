<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: *");

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(["error" => "Email and password are required"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    try {
        require_once "../connection.php";
        require_once "../session/config.php";

        $query = "SELECT id, email, password FROM users WHERE email = :email;";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {
            http_response_code(200);
            echo json_encode(["success" => "Log in successful!"], JSON_UNESCAPED_UNICODE);
            $_SESSION["user_id"] = $user["id"];
        } else {
            http_response_code(401);
            echo json_encode(["error" => "Invalid email or password"], JSON_UNESCAPED_UNICODE);
        }
        $pdo = null;
        $stmt = null;

        die();
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
} else {
    http_response_code(405);
    header("Allow: POST");
    echo json_encode(["error" => "Request method not supported"], JSON_UNESCAPED_UNICODE);
}