<?php
// Used by the add and edit event pages. Returns an error message, or "" when the event is valid.
function event_error($name, $description, $club_id, $category, $max_capacity, $date, $starttime, $endtime, $clubs) {
    if (empty($name) || empty($description) || empty($club_id) || empty($category) || empty($max_capacity) || empty($date) || empty($starttime) || empty($endtime)) {
        return "All fields are required.";
    }

    if (!in_array($club_id, array_column($clubs, 'id'))) {
        return "Choose a club from the list.";
    }

    if (filter_var($max_capacity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) === false) {
        return "The capacity must be a whole number, 1 or more.";
    }

    $day = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$day || $day->format('Y-m-d') !== $date) {
        return "Invalid date.";
    }

    $start = DateTime::createFromFormat('!H:i', $starttime);
    $end = DateTime::createFromFormat('!H:i', $endtime);
    if (!$start || !$end || $start->format('H:i') !== $starttime || $end->format('H:i') !== $endtime) {
        return "Invalid time format.";
    }

    if ($end < $start->modify('+20 minutes')) {
        return "The end time must be at least 20 minutes later than the start time.";
    }

    return "";
}
