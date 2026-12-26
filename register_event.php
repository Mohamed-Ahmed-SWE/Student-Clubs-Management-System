<?php
require "auth.php";
require_login();
check_csrf();

function back_to_events($message) {
    header("Location: user_events.php?msg=" . urlencode($message));
    exit();
}

$event_id = (int) ($_POST['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Lock the event, so two students cannot take the last place at the same moment.
$conn->begin_transaction();
$stmt = $conn->prepare("SELECT club_id, max_capacity, event_date, event_end_time FROM events WHERE id = ? FOR UPDATE");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if (!$event) {
    back_to_events("Event not found");
}

$stmt = $conn->prepare("SELECT id FROM club_memberships WHERE user_id = ? AND club_id = ?");
$stmt->bind_param("ii", $user_id, $event['club_id']);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    header("Location: user_clubs.php?msg=You must be a member of the club hosting this event to register");
    exit();
}

if (current_time() > $event['event_date'] . ' ' . $event['event_end_time']) {
    back_to_events("This event has ended.");
}

$stmt = $conn->prepare("SELECT id FROM event_registrations WHERE user_id = ? AND event_id = ?");
$stmt->bind_param("ii", $user_id, $event_id);
$stmt->execute();

if ($stmt->get_result()->num_rows > 0) {
    back_to_events("You are already registered for this event.");
}

$stmt = $conn->prepare("SELECT COUNT(*) AS registered_count FROM event_registrations WHERE event_id = ?");
$stmt->bind_param("i", $event_id);
$stmt->execute();

if ($stmt->get_result()->fetch_assoc()['registered_count'] >= $event['max_capacity']) {
    back_to_events("The event has reached its maximum capacity.");
}

$stmt = $conn->prepare("INSERT INTO event_registrations (user_id, event_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $event_id);
$stmt->execute();
$conn->commit();

back_to_events("Successfully registered for the event!");
