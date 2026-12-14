<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Credentials: true");
header('Access-Control-Allow-Methods: GET, OPTIONS');
header("Access-Control-Allow-Headers: *");

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    try {

        require_once "../connection.php";
        require_once "../session/config.php";

        // $urlQueryStringsString = $_SERVER["QUERY_STRING"];
        // $urlQueryStringsArray = [];
        // parse_str($urlQueryStringsString, $urlQueryStringsArray);
        // umjesto svega ovoga u komentaru mogu koristiti $_GET super globalnu varijablu, ona mi vec spremi u array sve query stringove

        $query = "SELECT all_reservations.*, bowling_center_work_hours.*, bowling_centers.id AS center_id, bowling_centers.name, bowling_centers.location, bowling_centers.center, bowling_centers.image, bowling_centers.lanes, bowling_centers.description, bowling_centers.email AS bc_email, bowling_centers.phone AS bc_phone, bowling_centers.MaxPlayersPerAlley, bowling_centers.PricePerPerson, bowling_centers.ShoesPricePerPerson
        FROM all_reservations
        LEFT JOIN bowling_centers ON all_reservations.center_id = bowling_centers.id
        LEFT JOIN bowling_center_work_hours ON all_reservations.center_id = bowling_center_work_hours.center_id";

        // Ako je poslan reservationType, dodajem WHERE uvjet
        if (isset($_SESSION["user_id"])) {
            $query .= " WHERE CONCAT(';', all_reservations.joinedPlayers) LIKE :player;";
            $playerPattern = "%;" . $_SESSION["user_id"] . ";%";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(":player", $playerPattern);
        } else if (isset($_GET["reservationType"])) {
            $reservationTypeParams = explode(",", $_GET["reservationType"]);
            $query .= " WHERE";
            $lastParameter = end($reservationTypeParams);
            foreach ($reservationTypeParams as $index => $param) {
                $query .= " all_reservations.reservationType = :reservationType" . $index;
                if ($param == $lastParameter) {
                    $query .= ";";
                } else {
                    $query .= " OR";
                }
            }
            $stmt = $pdo->prepare($query);
            foreach ($reservationTypeParams as $index => $param) {
                $queryParameter = ":reservationType" . $index;
                $stmt->bindValue($queryParameter, $param);
            }
        } else if (isset($_GET["reservationId"])) {
            $query .= " WHERE all_reservations.id = :reservationId;";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(":reservationId", $_GET["reservationId"]);
        } else {
            $query .= ";";
            $stmt = $pdo->prepare($query);
        }

        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $formattedResult = [];
        foreach ($result as $row) {

            $isWorkingOnMonday = isset($row['monday']);
            $isWorkingOnTuesday = isset($row['tuesday']);
            $isWorkingOnWednesday = isset($row['wednesday']);
            $isWorkingOnThursday = isset($row['thursday']);
            $isWorkingOnFriday = isset($row['friday']);
            $isWorkingOnSaturday = isset($row['saturday']);
            $isWorkingOnSunday = isset($row['sunday']);

            $workingTimeMonday = ($isWorkingOnMonday) ? explode('-', $row['monday']) : [NULL, NULL];
            $workingTimeTuesday = ($isWorkingOnTuesday) ? explode('-', $row['tuesday']) : [NULL, NULL];
            $workingTimeWednesday = ($isWorkingOnWednesday) ? explode('-', $row['wednesday']) : [NULL, NULL];
            $workingTimeThursday = ($isWorkingOnThursday) ? explode('-', $row['thursday']) : [NULL, NULL];
            $workingTimeFriday = ($isWorkingOnFriday) ? explode('-', $row['friday']) : [NULL, NULL];
            $workingTimeSaturday = ($isWorkingOnSaturday) ? explode('-', $row['saturday']) : [NULL, NULL];
            $workingTimeSunday = ($isWorkingOnSunday) ? explode('-', $row['sunday']) : [NULL, NULL];

            $reservationStartTime = substr($row['startTime'], 0, 5);
            $reservationEndTime = substr($row['endTime'], 0, 5);

            $shoesNeeded = $row["shoesNeeded"] == 1 ? true : false;
            $openJoin = $row["openJoin"] == 1 ? true : false;

            $playersQuery = "SELECT * FROM players WHERE reservationId = :reservationId;";
            $stmt = $pdo->prepare($playersQuery);
            $stmt->bindParam(":reservationId", $row["id"]);
            $stmt->execute();
            $players = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // $playersString = "";
            $playersArray = [];
            foreach ($players as $player) {
                // $playersString = $playersString . $player["id"] . ";";
                $leader = $player["leader"] == 1 ? true : false;
                $formattedPlayer = [
                    'id' => $player["id"],
                    'name' => $player["name"],
                    'surname' => $player["surname"],
                    'email' => $player["email"],
                    'phone' => $player["phone"],
                    'leader' => $leader
                ];
                $playersArray[] = $formattedPlayer;
            }

            $formattedRow = [
                'id' => $row['id'],
                'laneNumber' => $row['laneNumber'],
                'startTime' => $reservationStartTime,
                'endTime' => $reservationEndTime,
                'date' => $row['date'],
                'singlePrice' => $row['singlePrice'],
                'price' => $row['price'],
                'shoesNeeded' => $shoesNeeded,
                'shoesPrice' => $row['shoesPrice'],
                'priceWithShoes' => $row['priceWithShoes'],
                'openJoin' => $openJoin,
                'duration' => $row['duration'],
                'numberOfPlayers' => $row['numberOfPlayers'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'reservationType' => $row['reservationType'],
                'joinedPlayers' => $playersArray,
                'numberOfBookedLanes' => $row['numberOfBookedLanes'],
                'numberOfFreeLanes' => $row['numberOfFreeLanes'],
                'bowlingCenterInfo' => [
                    'id' => $row['center_id'],
                    'name' => $row['name'],
                    'location' => $row['location'],
                    'center' => $row['center'],
                    'img' => $row['image'],
                    'lanes' => $row['lanes'],
                    'description' => $row['description'],
                    'email' => $row['bc_email'],
                    'phone' => $row['bc_phone'],
                    'maxPlayersPerAlley' => $row['MaxPlayersPerAlley'],
                    'pricePerPerson' => $row['PricePerPerson'],
                    'shoesPricePerPerson' => $row['ShoesPricePerPerson'],
                    'workingInfo' => [
                        'monday' => [
                            'open' => $isWorkingOnMonday,
                            'startTime' => $workingTimeMonday[0],
                            'endTime' => $workingTimeMonday[1]
                        ],
                        'tuesday' => [
                            'open' => $isWorkingOnTuesday,
                            'startTime' => $workingTimeTuesday[0],
                            'endTime' => $workingTimeTuesday[1]
                        ],
                        'wednesday' => [
                            'open' => $isWorkingOnWednesday,
                            'startTime' => $workingTimeWednesday[0],
                            'endTime' => $workingTimeWednesday[1]
                        ],
                        'thursday' => [
                            'open' => $isWorkingOnThursday,
                            'startTime' => $workingTimeThursday[0],
                            'endTime' => $workingTimeThursday[1]
                        ],
                        'friday' => [
                            'open' => $isWorkingOnFriday,
                            'startTime' => $workingTimeFriday[0],
                            'endTime' => $workingTimeFriday[1]
                        ],
                        'saturday' => [
                            'open' => $isWorkingOnSaturday,
                            'startTime' => $workingTimeSaturday[0],
                            'endTime' => $workingTimeSaturday[1]
                        ],
                        'sunday' => [
                            'open' => $isWorkingOnSunday,
                            'startTime' => $workingTimeSunday[0],
                            'endTime' => $workingTimeSunday[1]
                        ],
                    ]
                ]
            ];
            $formattedResult[] = $formattedRow;
        }
        $jsonResult = json_encode($formattedResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_NUMERIC_CHECK);
        http_response_code(200);
        echo $jsonResult;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Query failed: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
} else {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(["error" => "Request method not supported"], JSON_UNESCAPED_UNICODE);
}
