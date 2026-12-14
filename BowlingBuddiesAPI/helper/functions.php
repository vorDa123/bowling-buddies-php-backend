<?php
function time_to_decimal($time)
{
    $timeExploded = explode(':', $time);
    $hours = intval($timeExploded[0]);
    $minutes = intval($timeExploded[1]) / 60;

    $timeDecimal = $hours + $minutes;

    return $timeDecimal;
}

function decimal_to_time($timeDecimal)
{
    $hours = floor($timeDecimal);
    $fraction = $timeDecimal - $hours;
    $minutes = round($fraction * 60);

    if ($minutes >= 60) {
        $hours += 1;
        $minutes = 0;
    }

    return sprintf("%02d:%02d", (int) $hours, (int) $minutes);
}