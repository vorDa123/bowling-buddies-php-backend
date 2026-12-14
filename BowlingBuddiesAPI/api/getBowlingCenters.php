<?php
header("Content-Type: application/json");
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header("Access-Control-Allow-Headers: *");

if ($_SERVER["REQUEST_METHOD"] == "OPTIONS") {
    http_response_code(200);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    try {

        require_once "../connection.php";

        $query = "SELECT bowling_center_work_hours.*, bowling_centers.id AS center_id,bowling_centers.name, bowling_centers.location,bowling_centers.center,bowling_centers.image,bowling_centers.lanes,bowling_centers.description,bowling_centers.email,bowling_centers.phone,bowling_centers.MaxPlayersPerAlley,bowling_centers.PricePerPerson,bowling_centers.ShoesPricePerPerson
        FROM bowling_centers
        LEFT JOIN bowling_center_work_hours ON bowling_centers.id = bowling_center_work_hours.center_id;";
        $stmt = $pdo->prepare($query);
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

            $formattedRow = [
                'id' => $row['center_id'],
                'name' => $row['name'],
                'location' => $row['location'],
                'center' => $row['center'],
                'img' => $row['image'],
                'lanes' => $row['lanes'],
                'description' => $row['description'],
                'email' => $row['email'],
                'phone' => $row['phone'],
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
