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
    $confirmPassword = $_POST["confirmPassword"];
    $userId = bin2hex(random_bytes(10));

    $hashOptions = ["cost" => 12];
    $passwordHash = password_hash($password, PASSWORD_BCRYPT, $hashOptions);

    if ($password !== $confirmPassword) {
        http_response_code(400);
        echo json_encode(["error" => "Passwords are not the same"], JSON_UNESCAPED_UNICODE);
        exit();
    }

    try {
        require_once "../connection.php";
        require_once "../session/config.php";
        $query = "INSERT INTO users (id, email, password) VALUES (:id, :email, :password);";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":id", $userId);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $passwordHash);
        $stmt->execute();

        http_response_code(201);
        echo json_encode(["success" => "Registration successful!"], JSON_UNESCAPED_UNICODE);
        $_SESSION["user_id"] = $userId;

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